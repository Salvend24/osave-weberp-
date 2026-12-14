<?php
declare(strict_types=1);

namespace App\Services;

use App\Repositories\StokRepository;
use PDO;

/**
 * Retur Tanpa Struk (Unconditional Return):
 * - Nominal > Rp50.000 wajib PIN Override Store Manager di cabang yang sama
 * - Klasifikasi barang: LAYAK_JUAL (kembali ke stok) atau RUSAK_WASTE (beban waste)
 * - Transaksi ACID + Jurnal Beban Retur + Audit Log permanen
 */
class ReturnService
{
    public function __construct(
        private PDO $db,
        private StokRepository $stokRepo,
        private JournalBridgeService $journalService,
        private AuditLogService $auditService,
        private float $returLimitKasir = 50000.00
    ) {}

    public function processUnconditionalReturn(
        int $branchId,
        int $kasirId,
        int $productId,
        int $qtyPcs,
        string $kondisi,
        string $alasan,
        ?string $pinManajer = null
    ): array {
        if ($qtyPcs <= 0) {
            throw new \InvalidArgumentException('Jumlah retur harus lebih dari 0 pcs.');
        }
        if (!in_array($kondisi, ['LAYAK_JUAL', 'RUSAK_WASTE'], true)) {
            throw new \InvalidArgumentException('Kondisi fisik barang tidak valid.');
        }

        $stmtProd = $this->db->prepare("SELECT * FROM produk WHERE id = :id AND aktif = 1");
        $stmtProd->execute([':id' => $productId]);
        $produk = $stmtProd->fetch();
        if (!$produk) {
            throw new \RuntimeException('Produk tidak ditemukan.');
        }

        $nilaiRefund = round((float)$produk['harga_edlp'] * $qtyPcs, 2);
        $nilaiHpp    = round((float)$produk['hpp_rata_rata'] * $qtyPcs, 2);
        $disetujuiOleh = null;

        // Cek apakah melampaui batas nominal kasir (Rp50.000)
        if ($nilaiRefund > $this->returLimitKasir) {
            if ($pinManajer === null || trim($pinManajer) === '') {
                throw new \RuntimeException(
                    'Nilai retur Rp ' . number_format($nilaiRefund, 0, ',', '.') .
                    ' melebihi batas kasir (Rp ' . number_format($this->returLimitKasir, 0, ',', '.') .
                    '). Wajib input PIN Override Store Manager!'
                );
            }

            // Validasi PIN terhadap Store Manager (id_peran = 5) di CABANG YANG SAMA
            $stmtMgr = $this->db->prepare("
                SELECT id, nama_lengkap, pin_manajer
                FROM pengguna
                WHERE id_cabang = :cabang AND id_peran = 5 AND aktif = 1 AND pin_manajer IS NOT NULL
            ");
            $stmtMgr->execute([':cabang' => $branchId]);
            $managers = $stmtMgr->fetchAll();

            foreach ($managers as $mgr) {
                if (password_verify($pinManajer, $mgr['pin_manajer'])) {
                    $disetujuiOleh = (int)$mgr['id'];
                    break;
                }
            }

            if ($disetujuiOleh === null) {
                // Catat percobaan PIN gagal ke Audit Log
                $this->auditService->log($kasirId, $branchId, 'RETUR_PIN_GAGAL', 'retur_barang', null, [
                    'id_produk'    => $productId,
                    'qty_pcs'      => $qtyPcs,
                    'nilai_refund' => $nilaiRefund,
                ]);
                throw new \RuntimeException('PIN Store Manager tidak valid atau bukan milik cabang ini! Percobaan telah dicatat di Audit Log.');
            }
        }

        $this->db->beginTransaction();
        try {
            $noRetur = 'RTR-' . $branchId . '-' . date('YmdHis') . '-' . random_int(10, 99);

            $stmt = $this->db->prepare("
                INSERT INTO retur_barang
                    (no_retur, id_cabang, id_produk, id_kasir, disetujui_oleh, jml_pcs, nilai_refund, kondisi, alasan)
                VALUES
                    (:no_retur, :cabang, :produk, :kasir, :approved, :qty, :refund, :kondisi, :alasan)
            ");
            $stmt->execute([
                ':no_retur' => $noRetur,
                ':cabang'   => $branchId,
                ':produk'   => $productId,
                ':kasir'    => $kasirId,
                ':approved' => $disetujuiOleh,
                ':qty'      => $qtyPcs,
                ':refund'   => $nilaiRefund,
                ':kondisi'  => $kondisi,
                ':alasan'   => $alasan !== '' ? $alasan : 'Retur Tanpa Struk (Unconditional Return)',
            ]);
            $returId = (int)$this->db->lastInsertId();

            // 1. Jurnal Pengembalian Uang Tunai: Debit Beban Retur (4201), Kredit Kas Toko (1101)
            $journalLines = [
                [
                    'kode_akun'  => '4201',
                    'debit'      => $nilaiRefund,
                    'kredit'     => 0.0,
                    'keterangan' => "Retur Tanpa Struk {$noRetur} ({$produk['sku']} x{$qtyPcs})",
                ],
                [
                    'kode_akun'  => '1101',
                    'debit'      => 0.0,
                    'kredit'     => $nilaiRefund,
                    'keterangan' => "Refund Kas Tunai {$noRetur}",
                ],
            ];

            // 2. Penanganan Persediaan berdasarkan Kondisi Fisik
            if ($kondisi === 'LAYAK_JUAL') {
                // Kembalikan barang ke stok eceran cabang
                $this->stokRepo->addPcsStock($branchId, $productId, $qtyPcs);
                if ($nilaiHpp > 0) {
                    $journalLines[] = [
                        'kode_akun'  => '1201',
                        'debit'      => $nilaiHpp,
                        'kredit'     => 0.0,
                        'keterangan' => "Pengembalian Persediaan Layak Jual {$noRetur}",
                    ];
                    $journalLines[] = [
                        'kode_akun'  => '5101',
                        'debit'      => 0.0,
                        'kredit'     => $nilaiHpp,
                        'keterangan' => "Koreksi HPP Retur Layak Jual {$noRetur}",
                    ];
                }
            } else {
                // RUSAK_WASTE: Barang tidak kembali ke rak; catat beban waste / shrinkage
                if ($nilaiHpp > 0) {
                    $journalLines[] = [
                        'kode_akun'  => '5201',
                        'debit'      => $nilaiHpp,
                        'kredit'     => 0.0,
                        'keterangan' => "Beban Barang Rusak / Waste {$noRetur}",
                    ];
                    $journalLines[] = [
                        'kode_akun'  => '5101',
                        'debit'      => 0.0,
                        'kredit'     => $nilaiHpp,
                        'keterangan' => "Reklasifikasi HPP ke Waste {$noRetur}",
                    ];
                }
            }

            $this->journalService->postBalanced($branchId, 'RETUR_BARANG', $returId, $journalLines);

            $this->auditService->log($kasirId, $branchId, 'RETUR_TANPA_STRUK', 'retur_barang', $returId, [
                'no_retur'       => $noRetur,
                'produk'         => $produk['sku'],
                'qty_pcs'        => $qtyPcs,
                'nilai_refund'   => $nilaiRefund,
                'kondisi'        => $kondisi,
                'disetujui_oleh' => $disetujuiOleh,
            ]);

            $this->db->commit();

            return [
                'id_retur'     => $returId,
                'no_retur'     => $noRetur,
                'nilai_refund' => $nilaiRefund,
                'kondisi'      => $kondisi,
                'pin_verified' => $disetujuiOleh !== null,
            ];
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }
}
