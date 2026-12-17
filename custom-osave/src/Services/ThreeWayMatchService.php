<?php
declare(strict_types=1);

namespace App\Services;

use App\Repositories\StokRepository;
use PDO;

/**
 * Pengadaan, Blind Receiving, dan 3-Way Matching (PO = Penerimaan = Faktur Pemasok)
 */
class ThreeWayMatchService
{
    public function __construct(
        private PDO $db,
        private StokRepository $stokRepo,
        private JournalBridgeService $journalService,
        private AuditLogService $auditService,
        private float $poApprovalLimit = 10000000.00,
        private ?PDO $dbCore = null
    ) {}

    public function createPurchaseOrder(
        int $supplierId,
        int $dcBranchId,
        int $userId,
        array $items
    ): array {
        if (empty($items)) {
            throw new \InvalidArgumentException('Minimal pilih 1 item produk untuk PO.');
        }

        $this->db->beginTransaction();
        try {
            $totalNilai = 0.0;
            $validItems = [];
            foreach ($items as $it) {
                $pid   = (int)($it['id_produk'] ?? 0);
                $qty   = (int)($it['jml_pesan_karton'] ?? 0);
                $harga = (float)($it['harga_beli_karton'] ?? 0);
                if ($pid > 0 && $qty > 0 && $harga > 0) {
                    $sub = round($qty * $harga, 2);
                    $totalNilai += $sub;
                    $validItems[] = [
                        'id_produk'         => $pid,
                        'jml_pesan_karton'  => $qty,
                        'harga_beli_karton' => $harga,
                        'subtotal'          => $sub,
                    ];
                }
            }
            if (empty($validItems)) {
                throw new \InvalidArgumentException('Item PO tidak valid.');
            }

            $needsApproval = $totalNilai > $this->poApprovalLimit;
            $status        = $needsApproval ? 'MENUNGGU_PERSETUJUAN' : 'DISETUJUI';
            $noPo          = 'PO-' . date('Ymd') . '-' . random_int(100, 999);

            $stmt = $this->db->prepare("
                INSERT INTO pesanan_pembelian
                    (no_po, id_pemasok, id_cabang_tujuan, dibuat_oleh, status, total_nilai, tgl_pesan)
                VALUES
                    (:no_po, :sup, :dc, :uid, :status, :total, CURDATE())
            ");
            $stmt->execute([
                ':no_po'  => $noPo,
                ':sup'    => $supplierId,
                ':dc'     => $dcBranchId,
                ':uid'    => $userId,
                ':status' => $status,
                ':total'  => $totalNilai,
            ]);
            $poId = (int)$this->db->lastInsertId();

            $stmtDet = $this->db->prepare("
                INSERT INTO detail_pesanan_pembelian (id_po, id_produk, jml_pesan_karton, harga_beli_karton, subtotal)
                VALUES (:po, :pid, :qty, :harga, :sub)
            ");
            foreach ($validItems as $vi) {
                $stmtDet->execute([
                    ':po'    => $poId,
                    ':pid'   => $vi['id_produk'],
                    ':qty'   => $vi['jml_pesan_karton'],
                    ':harga' => $vi['harga_beli_karton'],
                    ':sub'   => $vi['subtotal'],
                ]);
            }

            $this->auditService->log($userId, $dcBranchId, 'BUAT_PO', 'pesanan_pembelian', $poId, [
                'no_po'          => $noPo,
                'total_nilai'    => $totalNilai,
                'status'         => $status,
                'needs_approval' => $needsApproval,
            ]);

            $this->db->commit();
            $this->mirrorPoToWebErpCore($supplierId, $noPo, $status, $validItems);
            return ['id' => $poId, 'no_po' => $noPo, 'status' => $status, 'total' => $totalNilai];
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function approvePurchaseOrder(int $poId, int $ownerId): void
    {
        $stmt = $this->db->prepare("
            UPDATE pesanan_pembelian
            SET status = 'DISETUJUI', disetujui_oleh = :uid
            WHERE id = :id AND status = 'MENUNGGU_PERSETUJUAN'
        ");
        $stmt->execute([':uid' => $ownerId, ':id' => $poId]);
        if ($stmt->rowCount() === 0) {
            throw new \RuntimeException('PO tidak ditemukan atau sudah diproses sebelumnya.');
        }
        $this->auditService->log($ownerId, 1, 'APPROVE_PO_BESAR', 'pesanan_pembelian', $poId);
        $this->mirrorPoStatusToWebErpCore($poId, 'Authorised');
    }

    /**
     * Blind Receiving di Gudang Pusat (DC):
     * Staf gudang menginput hitungan fisik aktual tanpa melihat Qty PO.
     */
    public function recordBlindReceiving(int $poId, int $dcStaffId, array $receivedItems, string $catatan = ''): array
    {
        $stmtPo = $this->db->prepare("SELECT * FROM pesanan_pembelian WHERE id = :id");
        $stmtPo->execute([':id' => $poId]);
        $po = $stmtPo->fetch();
        if (!$po || !in_array($po['status'], ['DISETUJUI', 'DITERIMA_SEBAGIAN'], true)) {
            throw new \RuntimeException('PO tidak valid atau belum disetujui.');
        }

        $this->db->beginTransaction();
        try {
            $noTerima = 'GRN-' . date('Ymd') . '-' . random_int(100, 999);
            $stmtGr = $this->db->prepare("
                INSERT INTO penerimaan_barang (no_terima, id_po, diterima_oleh, catatan)
                VALUES (:no, :po, :uid, :catatan)
            ");
            $stmtGr->execute([
                ':no'      => $noTerima,
                ':po'      => $poId,
                ':uid'     => $dcStaffId,
                ':catatan' => $catatan !== '' ? $catatan : 'Blind Receiving DC',
            ]);
            $grId = (int)$this->db->lastInsertId();

            $stmtDet = $this->db->prepare("
                INSERT INTO detail_penerimaan_barang (id_penerimaan, id_produk, jml_aktual_karton, no_batch, tgl_kadaluarsa)
                VALUES (:gr, :pid, :qty, :batch, :exp)
            ");

            $count = 0;
            foreach ($receivedItems as $it) {
                $pid   = (int)($it['id_produk'] ?? 0);
                $qty   = (int)($it['jml_aktual_karton'] ?? 0);
                $batch = trim((string)($it['no_batch'] ?? ''));
                $exp   = trim((string)($it['tgl_kadaluarsa'] ?? ''));
                if ($pid > 0 && $qty > 0) {
                    $stmtDet->execute([
                        ':gr'    => $grId,
                        ':pid'   => $pid,
                        ':qty'   => $qty,
                        ':batch' => $batch !== '' ? $batch : 'BCH-' . date('Ymd'),
                        ':exp'   => $exp !== '' ? $exp : date('Y-m-d', strtotime('+12 months')),
                    ]);
                    // Tambah stok karton di Gudang Pusat (DC)
                    $this->stokRepo->addCartonStock(
                        (int)$po['id_cabang_tujuan'],
                        $pid,
                        $qty,
                        $exp !== '' ? $exp : null
                    );
                    $count++;
                }
            }

            if ($count === 0) {
                throw new \InvalidArgumentException('Minimal masukkan 1 kuantitas fisik yang diterima.');
            }

            $this->db->prepare("UPDATE pesanan_pembelian SET status = 'DITERIMA' WHERE id = :id")
                ->execute([':id' => $poId]);

            $this->auditService->log($dcStaffId, (int)$po['id_cabang_tujuan'], 'BLIND_RECEIVING', 'penerimaan_barang', $grId, [
                'no_terima' => $noTerima,
                'id_po'     => $poId,
            ]);

            $this->db->commit();
            $this->mirrorPoStatusToWebErpCore($poId, 'Completed', $receivedItems);
            return ['id' => $grId, 'no_terima' => $noTerima];
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Validasi 3-Way Matching otomatis:
     * Bandingkan detail PO, detail Penerimaan Fisik (GRN), dan Nilai Tagihan Faktur Pemasok.
     * Jika ada selisih -> otomatis HOLD (DITAHAN_SELISIH).
     * Jika cocok -> TERPOSTING + Jurnal Persediaan & Utang Usaha (AP).
     */
    public function verifyAndPostPurchaseInvoice(
        int $poId,
        int $grId,
        string $noFakturPemasok,
        float $nilaiTagihan,
        float $ppnMasukan,
        int $financeUserId
    ): array {
        $stmtPo = $this->db->prepare("
            SELECT po.*, s.tempo_hari
            FROM pesanan_pembelian po
            JOIN pemasok s ON s.id = po.id_pemasok
            WHERE po.id = :id
        ");
        $stmtPo->execute([':id' => $poId]);
        $po = $stmtPo->fetch();
        if (!$po) {
            throw new \RuntimeException('PO tidak ditemukan.');
        }

        // Ambil detail PO dan detail GRN untuk pencocokan kuantitas & nilai
        $stmtPoDet = $this->db->prepare("SELECT id_produk, jml_pesan_karton, harga_beli_karton FROM detail_pesanan_pembelian WHERE id_po = :po");
        $stmtPoDet->execute([':po' => $poId]);
        $poLines = $stmtPoDet->fetchAll();

        $stmtGrDet = $this->db->prepare("SELECT id_produk, SUM(jml_aktual_karton) AS total_aktual FROM detail_penerimaan_barang WHERE id_penerimaan = :gr GROUP BY id_produk");
        $stmtGrDet->execute([':gr' => $grId]);
        $grMap = [];
        foreach ($stmtGrDet->fetchAll() as $row) {
            $grMap[(int)$row['id_produk']] = (int)$row['total_aktual'];
        }

        $selisihNotes = [];
        $nilaiGrBerdasarkanHargaPo = 0.0;

        foreach ($poLines as $line) {
            $pid      = (int)$line['id_produk'];
            $qtyPo    = (int)$line['jml_pesan_karton'];
            $hargaPo  = (float)$line['harga_beli_karton'];
            $qtyGr    = $grMap[$pid] ?? 0;

            $nilaiGrBerdasarkanHargaPo += round($qtyGr * $hargaPo, 2);

            if ($qtyPo !== $qtyGr) {
                $selisihNotes[] = "Produk #{$pid}: Qty PO ({$qtyPo} ktn) != Qty Fisik GRN ({$qtyGr} ktn)";
            }
        }

        $nilaiPo = round((float)$po['total_nilai'], 2);
        if (abs($nilaiTagihan - $nilaiPo) > 0.01) {
            $selisihNotes[] = "Nilai Tagihan (Rp " . number_format($nilaiTagihan, 0, ',', '.') . ") != Nilai PO (Rp " . number_format($nilaiPo, 0, ',', '.') . ")";
        }
        if (abs($nilaiTagihan - $nilaiGrBerdasarkanHargaPo) > 0.01) {
            $selisihNotes[] = "Nilai Tagihan != Nilai Fisik GRN (Rp " . number_format($nilaiGrBerdasarkanHargaPo, 0, ',', '.') . ")";
        }

        $isMatch    = empty($selisihNotes);
        $status     = $isMatch ? 'TERPOSTING' : 'DITAHAN_SELISIH';
        $catatan    = $isMatch ? '3-Way Matching COCOK (PO = GRN = Faktur)' : implode('; ', $selisihNotes);
        $tempoHari  = max(1, (int)$po['tempo_hari']);
        $jatuhTempo = date('Y-m-d', strtotime("+{$tempoHari} days"));

        $this->db->beginTransaction();
        try {
            $stmtIns = $this->db->prepare("
                INSERT INTO faktur_pembelian
                    (id_po, id_penerimaan, no_faktur_pemasok, nilai_tagihan, ppn_masukan, status_cocok, catatan_selisih, tgl_faktur, jatuh_tempo, diverifikasi_oleh)
                VALUES
                    (:po, :gr, :nofak, :nilai, :ppn, :status, :catatan, CURDATE(), :tempo, :uid)
            ");
            $stmtIns->execute([
                ':po'      => $poId,
                ':gr'      => $grId,
                ':nofak'   => $noFakturPemasok,
                ':nilai'   => $nilaiTagihan,
                ':ppn'     => $ppnMasukan,
                ':status'  => $status,
                ':catatan' => $catatan,
                ':tempo'   => $jatuhTempo,
                ':uid'     => $financeUserId,
            ]);
            $fakturId = (int)$this->db->lastInsertId();

            if ($isMatch) {
                $totalUtang = round($nilaiTagihan + $ppnMasukan, 2);
                $lines = [
                    [
                        'kode_akun'  => '1201',
                        'debit'      => $nilaiTagihan,
                        'kredit'     => 0.0,
                        'keterangan' => "Persediaan dari Faktur {$noFakturPemasok}",
                    ],
                    [
                        'kode_akun'  => '2101',
                        'debit'      => 0.0,
                        'kredit'     => $totalUtang,
                        'keterangan' => "Utang Usaha (AP) {$noFakturPemasok}",
                    ],
                ];
                if ($ppnMasukan > 0) {
                    $lines[] = [
                        'kode_akun'  => '1301',
                        'debit'      => $ppnMasukan,
                        'kredit'     => 0.0,
                        'keterangan' => "PPN Masukan {$noFakturPemasok}",
                    ];
                }
                $this->journalService->postBalanced((int)$po['id_cabang_tujuan'], 'FAKTUR_PEMBELIAN', $fakturId, $lines);
            }

            $this->auditService->log($financeUserId, (int)$po['id_cabang_tujuan'], 'VERIFIKASI_3WAY_MATCH', 'faktur_pembelian', $fakturId, [
                'no_faktur' => $noFakturPemasok,
                'status'    => $status,
                'catatan'   => $catatan,
            ]);

            $this->db->commit();
            if ($isMatch) {
                $this->mirrorSuppInvoiceToWebErpCore(
                    $fakturId,
                    (int)$po['id_pemasok'],
                    $noFakturPemasok,
                    $jatuhTempo,
                    $nilaiTagihan,
                    $ppnMasukan,
                    (string)$po['no_po']
                );
            }
            return ['id' => $fakturId, 'status' => $status, 'catatan' => $catatan];
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function payPurchaseInvoice(int $fakturId, int $financeUserId): void
    {
        $stmt = $this->db->prepare("
            SELECT fp.*, po.id_cabang_tujuan
            FROM faktur_pembelian fp
            JOIN pesanan_pembelian po ON po.id = fp.id_po
            WHERE fp.id = :id
        ");
        $stmt->execute([':id' => $fakturId]);
        $faktur = $stmt->fetch();
        if (!$faktur) {
            throw new \RuntimeException('Faktur pembelian tidak ditemukan.');
        }
        if ($faktur['status_cocok'] !== 'TERPOSTING') {
            throw new \RuntimeException('Faktur tidak dapat dibayar karena statusnya ' . $faktur['status_cocok'] . ' (wajib TERPOSTING / lolos 3-Way Matching).');
        }

        $totalBayar = round((float)$faktur['nilai_tagihan'] + (float)$faktur['ppn_masukan'], 2);

        $this->db->beginTransaction();
        try {
            $this->db->prepare("UPDATE faktur_pembelian SET status_cocok = 'LUNAS', tgl_bayar = NOW() WHERE id = :id")
                ->execute([':id' => $fakturId]);

            $this->journalService->postBalanced((int)$faktur['id_cabang_tujuan'], 'PEMBAYARAN_UTANG', $fakturId, [
                [
                    'kode_akun'  => '2101',
                    'debit'      => $totalBayar,
                    'kredit'     => 0.0,
                    'keterangan' => "Pelunasan Utang Usaha {$faktur['no_faktur_pemasok']}",
                ],
                [
                    'kode_akun'  => '1102',
                    'debit'      => 0.0,
                    'kredit'     => $totalBayar,
                    'keterangan' => "Pembayaran Bank ke Pemasok {$faktur['no_faktur_pemasok']}",
                ],
            ]);

            $this->auditService->log($financeUserId, (int)$faktur['id_cabang_tujuan'], 'BAYAR_UTANG_AP', 'faktur_pembelian', $fakturId, [
                'no_faktur' => $faktur['no_faktur_pemasok'],
                'total'     => $totalBayar,
            ]);

            $this->db->commit();
            $this->mirrorSuppPaymentToWebErpCore($fakturId);
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Mirror Purchase Order ke tabel SCM webERP Core (purchorders & purchorderdetails).
     */
    private function mirrorPoToWebErpCore(int $supplierId, string $noPo, string $status, array $validItems): void
    {
        if (!$this->dbCore instanceof PDO) {
            return;
        }
        try {
            $stmtSup = $this->db->prepare("SELECT kode, tempo_hari FROM pemasok WHERE id = :id");
            $stmtSup->execute([':id' => $supplierId]);
            $sup = $stmtSup->fetch();
            if (!$sup) {
                return;
            }

            $coreStatus = ($status === 'MENUNGGU_PERSETUJUAN') ? 'Pending' : 'Authorised';
            $stmtPo = $this->dbCore->prepare("
                INSERT INTO purchorders
                    (supplierno, comments, orddate, rate, allowprint, initiator, intostocklocation, deladd1, realorderno, deliverydate, status, stat_comment, paymentterms)
                VALUES
                    (:sup, :comments, NOW(), 1, 1, 'admin', 'DCBKS', 'Gudang Pusat DC Bekasi', :realno, DATE_ADD(CURDATE(), INTERVAL 3 DAY), :status, :stat, :terms)
            ");
            $stmtPo->execute([
                ':sup'      => $sup['kode'],
                ':comments' => "PO O!Save {$noPo}",
                ':realno'   => mb_substr($noPo, 0, 16),
                ':status'   => $coreStatus,
                ':stat'     => "Dibuat dari modul Procurement O!Save ({$status})",
                ':terms'    => (string)$sup['tempo_hari'],
            ]);
            $coreOrderNo = (int)$this->dbCore->lastInsertId();

            $stmtProd = $this->db->prepare("SELECT sku, nama_produk, hpp_rata_rata FROM produk WHERE id = :id");
            $stmtDet  = $this->dbCore->prepare("
                INSERT INTO purchorderdetails
                    (orderno, itemcode, deliverydate, itemdescription, glcode, unitprice, actprice, stdcostunit, quantityord, suppliersunit, conversionfactor)
                VALUES
                    (:ord, :sku, DATE_ADD(CURDATE(), INTERVAL 3 DAY), :desc, '1460', :price, :price2, :std, :qty, 'KARTON', 1)
            ");
            foreach ($validItems as $vi) {
                $stmtProd->execute([':id' => $vi['id_produk']]);
                $prod = $stmtProd->fetch();
                if (!$prod) {
                    continue;
                }
                $stmtDet->execute([
                    ':ord'    => $coreOrderNo,
                    ':sku'    => $prod['sku'],
                    ':desc'   => mb_substr($prod['nama_produk'], 0, 100),
                    ':price'  => $vi['harga_beli_karton'],
                    ':price2' => $vi['harga_beli_karton'],
                    ':std'    => $prod['hpp_rata_rata'],
                    ':qty'    => $vi['jml_pesan_karton'],
                ]);
            }
        } catch (\Throwable $e) {
            error_log('[ThreeWayMatchService->osave_core.purchorders] ' . $e->getMessage());
        }
    }

    private function mirrorPoStatusToWebErpCore(int $poId, string $coreStatus, array $receivedItems = []): void
    {
        if (!$this->dbCore instanceof PDO) {
            return;
        }
        try {
            $stmt = $this->db->prepare("SELECT no_po FROM pesanan_pembelian WHERE id = :id");
            $stmt->execute([':id' => $poId]);
            $noPo = (string)$stmt->fetchColumn();
            if ($noPo === '') {
                return;
            }
            $realNo = mb_substr($noPo, 0, 16);
            $this->dbCore->prepare("UPDATE purchorders SET status = :st WHERE realorderno = :no")
                ->execute([':st' => $coreStatus, ':no' => $realNo]);

            if (!empty($receivedItems)) {
                $stmtOrd = $this->dbCore->prepare("SELECT orderno FROM purchorders WHERE realorderno = :no ORDER BY orderno DESC LIMIT 1");
                $stmtOrd->execute([':no' => $realNo]);
                $coreOrderNo = (int)$stmtOrd->fetchColumn();
                if ($coreOrderNo > 0) {
                    $stmtSku = $this->db->prepare("SELECT sku FROM produk WHERE id = :id");
                    $stmtUpd = $this->dbCore->prepare("
                        UPDATE purchorderdetails
                        SET quantityrecd = quantityrecd + :qty, completed = 1
                        WHERE orderno = :ord AND itemcode = :sku
                    ");
                    foreach ($receivedItems as $it) {
                        $pid = (int)($it['id_produk'] ?? 0);
                        $qty = (int)($it['jml_aktual_karton'] ?? 0);
                        if ($pid > 0 && $qty > 0) {
                            $stmtSku->execute([':id' => $pid]);
                            $sku = (string)$stmtSku->fetchColumn();
                            if ($sku !== '') {
                                $stmtUpd->execute([':qty' => $qty, ':ord' => $coreOrderNo, ':sku' => $sku]);
                            }
                        }
                    }
                }
            }
        } catch (\Throwable $e) {
            error_log('[ThreeWayMatchService->osave_core.purchorders.status] ' . $e->getMessage());
        }
    }

    /**
     * Mirror Faktur Pembelian (AP) yang lolos 3-Way Matching ke osave_core.supptrans (type 20).
     */
    private function mirrorSuppInvoiceToWebErpCore(
        int $fakturId,
        int $supplierId,
        string $noFakturPemasok,
        string $jatuhTempo,
        float $nilaiTagihan,
        float $ppnMasukan,
        string $noPo
    ): void {
        if (!$this->dbCore instanceof PDO) {
            return;
        }
        try {
            $stmtSup = $this->db->prepare("SELECT kode FROM pemasok WHERE id = :id");
            $stmtSup->execute([':id' => $supplierId]);
            $supKode = (string)$stmtSup->fetchColumn();
            if ($supKode === '') {
                return;
            }
            $stmt = $this->dbCore->prepare("
                INSERT INTO supptrans
                    (transno, type, supplierno, suppreference, trandate, duedate, inputdate, settled, rate, ovamount, ovgst, transtext, hold)
                VALUES
                    (:transno, 20, :sup, :ref, CURDATE(), :due, NOW(), 0, 1, :amt, :gst, :txt, 0)
            ");
            $stmt->execute([
                ':transno' => $fakturId,
                ':sup'     => $supKode,
                ':ref'     => mb_substr($noFakturPemasok, 0, 20),
                ':due'     => $jatuhTempo,
                ':amt'     => $nilaiTagihan,
                ':gst'     => $ppnMasukan,
                ':txt'     => "3-Way Match OK ({$noPo})",
            ]);
        } catch (\Throwable $e) {
            error_log('[ThreeWayMatchService->osave_core.supptrans] ' . $e->getMessage());
        }
    }

    private function mirrorSuppPaymentToWebErpCore(int $fakturId): void
    {
        if (!$this->dbCore instanceof PDO) {
            return;
        }
        try {
            $this->dbCore->prepare("
                UPDATE supptrans
                SET settled = 1, alloc = (ovamount + ovgst)
                WHERE type = 20 AND transno = :fid
            ")->execute([':fid' => $fakturId]);
        } catch (\Throwable $e) {
            error_log('[ThreeWayMatchService->osave_core.supptrans.pay] ' . $e->getMessage());
        }
    }
}
