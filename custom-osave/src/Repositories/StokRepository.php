<?php
declare(strict_types=1);

namespace App\Repositories;

use PDO;

class StokRepository
{
    private const BRANCH_LOC_MAP = [
        1 => 'DCBKS',
        2 => 'STR01',
        3 => 'STR02',
    ];

    public function __construct(
        private PDO $db,
        private ?PDO $dbCore = null
    ) {}

    /**
     * Mirror stok terbaru (total setara pcs) ke tabel locstock milik webERP asli (osave_core)
     * agar Stock Status di webERP Core selalu sinkron real-time setiap ada jual/retur/transfer.
     */
    private function syncToWebErpLocStock(int $branchId, int $productId): void
    {
        if (!$this->dbCore instanceof PDO) {
            return;
        }
        $locCode = self::BRANCH_LOC_MAP[$branchId] ?? null;
        if (!$locCode) {
            return;
        }
        try {
            $stmt = $this->db->prepare("
                SELECT p.sku, p.stok_min_pcs,
                       (COALESCE(sc.jml_karton, 0) * COALESCE(sp.isi_per_satuan, 1) + COALESCE(sc.jml_pcs, 0)) AS total_pcs
                FROM produk p
                LEFT JOIN stok_cabang sc ON sc.id_produk = p.id AND sc.id_cabang = :cabang
                LEFT JOIN satuan_produk sp ON sp.id_produk = p.id AND sp.nama_satuan = 'KARTON'
                WHERE p.id = :produk
            ");
            $stmt->execute([':cabang' => $branchId, ':produk' => $productId]);
            $row = $stmt->fetch();
            if (!$row) {
                return;
            }
            $upd = $this->dbCore->prepare("
                INSERT INTO locstock (loccode, stockid, quantity, reorderlevel)
                VALUES (:loc, :sku, :qty, :min)
                ON DUPLICATE KEY UPDATE quantity = VALUES(quantity)
            ");
            $upd->execute([
                ':loc' => $locCode,
                ':sku' => $row['sku'],
                ':qty' => (int)$row['total_pcs'],
                ':min' => (int)$row['stok_min_pcs'],
            ]);
        } catch (\Throwable $e) {
            error_log('[StokRepository->osave_core] ' . $e->getMessage());
        }
    }

    public function getProductsWithBranchStock(int $branchId): array
    {
        $sql = "
            SELECT p.id, p.sku, p.barcode, p.nama_produk, p.kategori,
                   p.harga_edlp, p.hpp_rata_rata, p.stok_min_pcs,
                   COALESCE(sc.jml_karton, 0) AS jml_karton,
                   COALESCE(sc.jml_pcs, 0) AS jml_pcs,
                   sc.tgl_kadaluarsa,
                   COALESCE(sp.isi_per_satuan, 1) AS isi_per_karton
            FROM produk p
            LEFT JOIN stok_cabang sc ON sc.id_produk = p.id AND sc.id_cabang = :cabang
            LEFT JOIN satuan_produk sp ON sp.id_produk = p.id AND sp.nama_satuan = 'KARTON'
            WHERE p.aktif = 1
            ORDER BY p.nama_produk ASC
        ";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':cabang' => $branchId]);
        return $stmt->fetchAll();
    }

    public function getAllBranchStocks(?int $branchId = null): array
    {
        $sql = "
            SELECT sc.id, sc.id_cabang, c.kode_cabang, c.nama_cabang, c.tipe,
                   p.id AS id_produk, p.sku, p.nama_produk, p.stok_min_pcs,
                   sc.jml_karton, sc.jml_pcs, sc.tgl_kadaluarsa,
                   COALESCE(sp.isi_per_satuan, 1) AS isi_per_karton,
                   (sc.jml_karton * COALESCE(sp.isi_per_satuan, 1) + sc.jml_pcs) AS total_setara_pcs
            FROM stok_cabang sc
            JOIN cabang c ON c.id = sc.id_cabang
            JOIN produk p ON p.id = sc.id_produk
            LEFT JOIN satuan_produk sp ON sp.id_produk = p.id AND sp.nama_satuan = 'KARTON'
        ";
        $params = [];
        if ($branchId !== null) {
            $sql .= " WHERE sc.id_cabang = :cabang";
            $params[':cabang'] = $branchId;
        }
        $sql .= " ORDER BY sc.tgl_kadaluarsa ASC, c.kode_cabang ASC, p.nama_produk ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Kunci baris stok cabang (SELECT ... FOR UPDATE) untuk mencegah race condition
     * saat transaksi POS atau transfer stok berjalan bersamaan.
     */
    public function lockBranchStock(int $branchId, int $productId): ?array
    {
        $sql = "
            SELECT sc.*, p.sku, p.nama_produk, p.harga_edlp, p.hpp_rata_rata,
                   COALESCE(sp.isi_per_satuan, 1) AS isi_per_karton
            FROM stok_cabang sc
            JOIN produk p ON p.id = sc.id_produk
            LEFT JOIN satuan_produk sp ON sp.id_produk = p.id AND sp.nama_satuan = 'KARTON'
            WHERE sc.id_cabang = :cabang AND sc.id_produk = :produk
            FOR UPDATE
        ";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':cabang' => $branchId, ':produk' => $productId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function updateStock(int $branchId, int $productId, int $karton, int $pcs, ?string $expDate = null): void
    {
        if ($expDate !== null) {
            $sql = "
                INSERT INTO stok_cabang (id_cabang, id_produk, jml_karton, jml_pcs, tgl_kadaluarsa)
                VALUES (:cabang, :produk, :karton, :pcs, :exp)
                ON DUPLICATE KEY UPDATE
                    jml_karton = VALUES(jml_karton),
                    jml_pcs = VALUES(jml_pcs),
                    tgl_kadaluarsa = COALESCE(VALUES(tgl_kadaluarsa), tgl_kadaluarsa)
            ";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':cabang' => $branchId,
                ':produk' => $productId,
                ':karton' => $karton,
                ':pcs'    => $pcs,
                ':exp'    => $expDate,
            ]);
            $this->syncToWebErpLocStock($branchId, $productId);
            return;
        }

        $sql = "
            UPDATE stok_cabang
            SET jml_karton = :karton, jml_pcs = :pcs
            WHERE id_cabang = :cabang AND id_produk = :produk
        ";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':karton' => $karton,
            ':pcs'    => $pcs,
            ':cabang' => $branchId,
            ':produk' => $productId,
        ]);
        $this->syncToWebErpLocStock($branchId, $productId);
    }

    public function addCartonStock(int $branchId, int $productId, int $addKarton, ?string $expDate = null): void
    {
        $sql = "
            INSERT INTO stok_cabang (id_cabang, id_produk, jml_karton, jml_pcs, tgl_kadaluarsa)
            VALUES (:cabang, :produk, :karton, 0, :exp)
            ON DUPLICATE KEY UPDATE
                jml_karton = jml_karton + VALUES(jml_karton),
                tgl_kadaluarsa = COALESCE(LEAST(COALESCE(tgl_kadaluarsa, VALUES(tgl_kadaluarsa)), COALESCE(VALUES(tgl_kadaluarsa), tgl_kadaluarsa)), tgl_kadaluarsa)
        ";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':cabang' => $branchId,
            ':produk' => $productId,
            ':karton' => $addKarton,
            ':exp'    => $expDate,
        ]);
        $this->syncToWebErpLocStock($branchId, $productId);
    }

    public function addPcsStock(int $branchId, int $productId, int $addPcs): void
    {
        $sql = "
            INSERT INTO stok_cabang (id_cabang, id_produk, jml_karton, jml_pcs)
            VALUES (:cabang, :produk, 0, :pcs)
            ON DUPLICATE KEY UPDATE jml_pcs = jml_pcs + VALUES(jml_pcs)
        ";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':cabang' => $branchId,
            ':produk' => $productId,
            ':pcs'    => $addPcs,
        ]);
        $this->syncToWebErpLocStock($branchId, $productId);
    }

    public function getReplenishmentAlerts(): array
    {
        return $this->db->query("SELECT * FROM v_peringatan_stok_minimum")->fetchAll();
    }

    public function getTransfers(?int $branchId = null): array
    {
        $sql = "
            SELECT t.*, c1.nama_cabang AS asal_nama, c2.nama_cabang AS tujuan_nama,
                   u1.nama_lengkap AS pembuat_nama, u2.nama_lengkap AS penerima_nama
            FROM transfer_stok t
            JOIN cabang c1 ON c1.id = t.dari_cabang
            JOIN cabang c2 ON c2.id = t.ke_cabang
            JOIN pengguna u1 ON u1.id = t.dibuat_oleh
            LEFT JOIN pengguna u2 ON u2.id = t.diterima_oleh
        ";
        $params = [];
        if ($branchId !== null) {
            $sql .= " WHERE t.dari_cabang = :c1 OR t.ke_cabang = :c2";
            $params[':c1'] = $branchId;
            $params[':c2'] = $branchId;
        }
        $sql .= " ORDER BY t.id DESC LIMIT 30";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        $stmtDet = $this->db->prepare("
            SELECT dt.*, p.sku, p.nama_produk
            FROM detail_transfer_stok dt
            JOIN produk p ON p.id = dt.id_produk
            WHERE dt.id_transfer = :tid
        ");
        foreach ($rows as &$r) {
            $stmtDet->execute([':tid' => $r['id']]);
            $r['items'] = $stmtDet->fetchAll();
        }
        return $rows;
    }
}
