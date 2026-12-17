<?php
declare(strict_types=1);

namespace App\Repositories;

use PDO;

class TransaksiRepository
{
    public function __construct(private PDO $db) {}

    public function getOpenShift(int $branchId, int $kasirId): ?array
    {
        $stmt = $this->db->prepare("
            SELECT * FROM shift_kasir
            WHERE id_cabang = :cabang AND id_kasir = :kasir AND status = 'BUKA'
            ORDER BY id DESC LIMIT 1
        ");
        $stmt->execute([':cabang' => $branchId, ':kasir' => $kasirId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function openShift(int $branchId, int $kasirId, float $kasAwal): int
    {
        $stmt = $this->db->prepare("
            INSERT INTO shift_kasir (id_cabang, id_kasir, kas_awal, status)
            VALUES (:cabang, :kasir, :kas_awal, 'BUKA')
        ");
        $stmt->execute([':cabang' => $branchId, ':kasir' => $kasirId, ':kas_awal' => $kasAwal]);
        return (int)$this->db->lastInsertId();
    }

    public function closeShift(int $shiftId, float $kasSistem, float $kasAktual): void
    {
        $stmt = $this->db->prepare("
            UPDATE shift_kasir
            SET waktu_tutup = NOW(),
                kas_akhir_sistem = :sistem,
                kas_akhir_aktual = :aktual,
                status = 'TUTUP'
            WHERE id = :id
        ");
        $stmt->execute([':sistem' => $kasSistem, ':aktual' => $kasAktual, ':id' => $shiftId]);
    }

    public function calculateShiftSystemCash(int $shiftId, float $kasAwal): float
    {
        $stmt = $this->db->prepare("
            SELECT COALESCE(SUM(total), 0) FROM transaksi_pos
            WHERE id_shift = :shift AND metode_bayar = 'TUNAI'
        ");
        $stmt->execute([':shift' => $shiftId]);
        $penjualanTunai = (float)$stmt->fetchColumn();

        // Kurangi pengembalian uang tunai (retur tanpa struk) pada shift kasir yang sedang berjalan
        $totalRefund = 0.0;
        $stmtShift = $this->db->prepare("SELECT id_cabang, id_kasir, waktu_buka FROM shift_kasir WHERE id = :shift");
        $stmtShift->execute([':shift' => $shiftId]);
        $shiftRow = $stmtShift->fetch();
        if ($shiftRow) {
            $stmtRetur = $this->db->prepare("
                SELECT COALESCE(SUM(nilai_refund), 0) FROM retur_barang
                WHERE id_cabang = :cabang AND id_kasir = :kasir AND dibuat_pada >= :waktu_buka
            ");
            $stmtRetur->execute([
                ':cabang'     => (int)$shiftRow['id_cabang'],
                ':kasir'      => (int)$shiftRow['id_kasir'],
                ':waktu_buka' => $shiftRow['waktu_buka'],
            ]);
            $totalRefund = (float)$stmtRetur->fetchColumn();
        }

        return round($kasAwal + $penjualanTunai - $totalRefund, 2);
    }

    public function insertPosTransaction(array $data): int
    {
        $stmt = $this->db->prepare("
            INSERT INTO transaksi_pos (id_cabang, id_shift, id_kasir, no_struk, total, metode_bayar, is_faktur_b2b)
            VALUES (:id_cabang, :id_shift, :id_kasir, :no_struk, :total, :metode_bayar, :is_faktur_b2b)
        ");
        $stmt->execute([
            ':id_cabang'     => $data['id_cabang'],
            ':id_shift'      => $data['id_shift'],
            ':id_kasir'      => $data['id_kasir'],
            ':no_struk'      => $data['no_struk'],
            ':total'         => $data['total'],
            ':metode_bayar'  => $data['metode_bayar'],
            ':is_faktur_b2b' => $data['is_faktur_b2b'],
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function insertPosDetail(array $detail): void
    {
        $stmt = $this->db->prepare("
            INSERT INTO detail_transaksi_pos (id_transaksi, id_produk, jml_pcs, harga, hpp_saat_jual, subtotal)
            VALUES (:id_transaksi, :id_produk, :jml_pcs, :harga, :hpp_saat_jual, :subtotal)
        ");
        $stmt->execute($detail);
    }

    public function insertSalesInvoice(array $inv): int
    {
        $stmt = $this->db->prepare("
            INSERT INTO faktur_penjualan
                (no_faktur, id_cabang, id_transaksi, nama_pelanggan, npwp_pelanggan, subtotal, ppn_keluaran, total_akhir, status_bayar, jatuh_tempo, dibuat_oleh)
            VALUES
                (:no_faktur, :id_cabang, :id_transaksi, :nama_pelanggan, :npwp_pelanggan, :subtotal, :ppn_keluaran, :total_akhir, :status_bayar, :jatuh_tempo, :dibuat_oleh)
        ");
        $stmt->execute($inv);
        return (int)$this->db->lastInsertId();
    }

    public function getTransactionWithDetails(int $trxId): ?array
    {
        $stmt = $this->db->prepare("
            SELECT t.*, c.kode_cabang, c.nama_cabang, c.alamat AS alamat_cabang,
                   u.nama_lengkap AS kasir_nama,
                   fp.no_faktur, fp.nama_pelanggan, fp.npwp_pelanggan, fp.ppn_keluaran, fp.total_akhir
            FROM transaksi_pos t
            JOIN cabang c ON c.id = t.id_cabang
            JOIN pengguna u ON u.id = t.id_kasir
            LEFT JOIN faktur_penjualan fp ON fp.id_transaksi = t.id
            WHERE t.id = :id
        ");
        $stmt->execute([':id' => $trxId]);
        $trx = $stmt->fetch();
        if (!$trx) {
            return null;
        }
        $stmtDet = $this->db->prepare("
            SELECT d.*, p.sku, p.nama_produk
            FROM detail_transaksi_pos d
            JOIN produk p ON p.id = d.id_produk
            WHERE d.id_transaksi = :id
        ");
        $stmtDet->execute([':id' => $trxId]);
        $trx['items'] = $stmtDet->fetchAll();
        return $trx;
    }

    public function getRecentTransactions(?int $branchId, int $limit = 15): array
    {
        $sql = "
            SELECT t.*, c.kode_cabang, c.nama_cabang, u.nama_lengkap AS kasir_nama, fp.no_faktur
            FROM transaksi_pos t
            JOIN cabang c ON c.id = t.id_cabang
            JOIN pengguna u ON u.id = t.id_kasir
            LEFT JOIN faktur_penjualan fp ON fp.id_transaksi = t.id
        ";
        $params = [];
        if ($branchId !== null) {
            $sql .= " WHERE t.id_cabang = :cabang";
            $params[':cabang'] = $branchId;
        }
        $sql .= " ORDER BY t.id DESC LIMIT " . (int)$limit;
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getRecentReturns(?int $branchId, int $limit = 20): array
    {
        $sql = "
            SELECT r.*, c.kode_cabang, c.nama_cabang, p.sku, p.nama_produk,
                   u1.nama_lengkap AS kasir_nama, u2.nama_lengkap AS penyetuju_nama
            FROM retur_barang r
            JOIN cabang c ON c.id = r.id_cabang
            JOIN produk p ON p.id = r.id_produk
            JOIN pengguna u1 ON u1.id = r.id_kasir
            LEFT JOIN pengguna u2 ON u2.id = r.disetujui_oleh
        ";
        $params = [];
        if ($branchId !== null) {
            $sql .= " WHERE r.id_cabang = :cabang";
            $params[':cabang'] = $branchId;
        }
        $sql .= " ORDER BY r.id DESC LIMIT " . (int)$limit;
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
}
