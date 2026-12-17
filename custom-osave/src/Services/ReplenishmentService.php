<?php
declare(strict_types=1);

namespace App\Services;

use App\Repositories\StokRepository;
use PDO;

/**
 * Distribusi Gudang Pusat (DC) -> Cabang (Auto-Replenishment & Stock Transfer)
 */
class ReplenishmentService
{
    public function __construct(
        private PDO $db,
        private StokRepository $stokRepo,
        private AuditLogService $auditService,
        private ?JournalBridgeService $journalService = null
    ) {}

    public function createTransferFromDc(
        int $dcBranchId,
        int $targetBranchId,
        int $userId,
        int $productId,
        int $qtyKarton
    ): array {
        if ($targetBranchId === $dcBranchId) {
            throw new \InvalidArgumentException('Cabang tujuan tidak boleh sama dengan Gudang Pusat.');
        }
        if ($qtyKarton <= 0) {
            throw new \InvalidArgumentException('Jumlah kirim harus lebih dari 0 karton.');
        }

        $this->db->beginTransaction();
        try {
            $dcStock = $this->stokRepo->lockBranchStock($dcBranchId, $productId);
            if (!$dcStock || (int)$dcStock['jml_karton'] < $qtyKarton) {
                throw new \RuntimeException('Stok karton di Gudang Pusat (DC) tidak mencukupi.');
            }

            // Kurangi stok DC saat pengiriman (barang berstatus DALAM_PENGIRIMAN / in-transit)
            $this->stokRepo->updateStock(
                $dcBranchId,
                $productId,
                (int)$dcStock['jml_karton'] - $qtyKarton,
                (int)$dcStock['jml_pcs']
            );

            $noTransfer = 'TRF-' . date('YmdHis') . '-' . random_int(10, 99);
            $stmt = $this->db->prepare("
                INSERT INTO transfer_stok (no_transfer, dari_cabang, ke_cabang, dibuat_oleh, status, tgl_kirim)
                VALUES (:no, :dari, :ke, :uid, 'DALAM_PENGIRIMAN', NOW())
            ");
            $stmt->execute([
                ':no'   => $noTransfer,
                ':dari' => $dcBranchId,
                ':ke'   => $targetBranchId,
                ':uid'  => $userId,
            ]);
            $transferId = (int)$this->db->lastInsertId();

            $this->db->prepare("
                INSERT INTO detail_transfer_stok (id_transfer, id_produk, jml_karton_kirim)
                VALUES (:tid, :pid, :qty)
            ")->execute([
                ':tid' => $transferId,
                ':pid' => $productId,
                ':qty' => $qtyKarton,
            ]);

            $this->auditService->log($userId, $dcBranchId, 'KIRIM_TRANSFER_STOK', 'transfer_stok', $transferId, [
                'no_transfer' => $noTransfer,
                'ke_cabang'   => $targetBranchId,
                'id_produk'   => $productId,
                'jml_karton'  => $qtyKarton,
            ]);

            $this->db->commit();
            return ['id' => $transferId, 'no_transfer' => $noTransfer];
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function confirmReceiveTransfer(int $transferId, int $managerId, int $branchId): void
    {
        $stmt = $this->db->prepare("SELECT * FROM transfer_stok WHERE id = :id");
        $stmt->execute([':id' => $transferId]);
        $trf = $stmt->fetch();
        if (!$trf) {
            throw new \RuntimeException('Dokumen transfer stok tidak ditemukan.');
        }
        if ((int)$trf['ke_cabang'] !== $branchId) {
            throw new \RuntimeException('Anda tidak berhak mengonfirmasi transfer milik cabang lain.');
        }
        if ($trf['status'] !== 'DALAM_PENGIRIMAN') {
            throw new \RuntimeException('Transfer sudah diterima atau dibatalkan.');
        }

        $this->db->beginTransaction();
        try {
            $stmtDet = $this->db->prepare("SELECT * FROM detail_transfer_stok WHERE id_transfer = :tid");
            $stmtDet->execute([':tid' => $transferId]);
            $items = $stmtDet->fetchAll();

            foreach ($items as $it) {
                $qty = (int)$it['jml_karton_kirim'];
                $this->db->prepare("UPDATE detail_transfer_stok SET jml_karton_terima = :qty WHERE id = :id")
                    ->execute([':qty' => $qty, ':id' => $it['id']]);
                $this->stokRepo->addCartonStock($branchId, (int)$it['id_produk'], $qty);
            }

            $this->db->prepare("
                UPDATE transfer_stok
                SET status = 'DITERIMA', diterima_oleh = :uid, tgl_terima = NOW()
                WHERE id = :id
            ")->execute([':uid' => $managerId, ':id' => $transferId]);

            $this->auditService->log($managerId, $branchId, 'TERIMA_TRANSFER_STOK', 'transfer_stok', $transferId, [
                'no_transfer' => $trf['no_transfer'],
            ]);

            $this->db->commit();
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Stock Opname Cabang / DC:
     * Membandingkan stok sistem dengan hasil hitung fisik aktual.
     * Jika ada selisih -> update stok_cabang (+ sync osave_core.locstock)
     * serta otomatis posting jurnal penyesuaian persediaan (PENYESUAIAN) & Audit Log.
     */
    public function recordStockOpname(
        int $branchId,
        int $userId,
        int $productId,
        int $aktualKarton,
        int $aktualPcs,
        string $catatan = ''
    ): array {
        if ($aktualKarton < 0 || $aktualPcs < 0) {
            throw new \InvalidArgumentException('Jumlah fisik karton dan pcs tidak boleh negatif.');
        }

        $this->db->beginTransaction();
        try {
            $stock = $this->stokRepo->lockBranchStock($branchId, $productId);
            if (!$stock) {
                throw new \RuntimeException('Produk belum memiliki data stok di cabang ini.');
            }

            $isiPerKarton   = max(1, (int)$stock['isi_per_karton']);
            $sistemTotalPcs = ((int)$stock['jml_karton'] * $isiPerKarton) + (int)$stock['jml_pcs'];
            $aktualTotalPcs = ($aktualKarton * $isiPerKarton) + $aktualPcs;
            $selisihPcs     = $aktualTotalPcs - $sistemTotalPcs;
            $nilaiSelisih   = round(abs($selisihPcs) * (float)$stock['hpp_rata_rata'], 2);

            $this->stokRepo->updateStock($branchId, $productId, $aktualKarton, $aktualPcs);

            if ($selisihPcs !== 0 && $nilaiSelisih > 0 && $this->journalService instanceof JournalBridgeService) {
                $ketNote = $catatan !== '' ? " ({$catatan})" : '';
                if ($selisihPcs < 0) {
                    // Shrinkage / barang kurang: Debit Beban Waste (5201), Kredit Persediaan (1201)
                    $lines = [
                        [
                            'kode_akun'  => '5201',
                            'debit'      => $nilaiSelisih,
                            'kredit'     => 0.0,
                            'keterangan' => "Selisih Kurang Stock Opname {$stock['sku']} ({$selisihPcs} pcs){$ketNote}",
                        ],
                        [
                            'kode_akun'  => '1201',
                            'debit'      => 0.0,
                            'kredit'     => $nilaiSelisih,
                            'keterangan' => "Penyesuaian Persediaan Opname {$stock['sku']}",
                        ],
                    ];
                } else {
                    // Surplus / barang lebih: Debit Persediaan (1201), Kredit Koreksi Waste (5201)
                    $lines = [
                        [
                            'kode_akun'  => '1201',
                            'debit'      => $nilaiSelisih,
                            'kredit'     => 0.0,
                            'keterangan' => "Selisih Lebih Stock Opname {$stock['sku']} (+{$selisihPcs} pcs){$ketNote}",
                        ],
                        [
                            'kode_akun'  => '5201',
                            'debit'      => 0.0,
                            'kredit'     => $nilaiSelisih,
                            'keterangan' => "Koreksi Surplus Opname {$stock['sku']}",
                        ],
                    ];
                }
                $this->journalService->postBalanced($branchId, 'PENYESUAIAN', (int)$stock['id'], $lines);
            }

            $this->auditService->log($userId, $branchId, 'STOCK_OPNAME', 'stok_cabang', (int)$stock['id'], [
                'sku'           => $stock['sku'],
                'sistem_pcs'    => $sistemTotalPcs,
                'aktual_pcs'    => $aktualTotalPcs,
                'selisih_pcs'   => $selisihPcs,
                'nilai_selisih' => $nilaiSelisih,
                'catatan'       => $catatan,
            ]);

            $this->db->commit();
            return [
                'sku'           => $stock['sku'],
                'nama_produk'   => $stock['nama_produk'],
                'selisih_pcs'   => $selisihPcs,
                'nilai_selisih' => $nilaiSelisih,
            ];
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }
}
