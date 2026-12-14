<?php
declare(strict_types=1);

namespace App\Repositories;

use PDO;

class JurnalRepository
{
    public function __construct(private PDO $db) {}

    public function insertJournalLine(array $line): void
    {
        $stmt = $this->db->prepare("
            INSERT INTO jurnal_umum (id_cabang, jenis_ref, id_ref, kode_akun, keterangan, debit, kredit)
            VALUES (:id_cabang, :jenis_ref, :id_ref, :kode_akun, :keterangan, :debit, :kredit)
        ");
        $stmt->execute([
            ':id_cabang'  => $line['id_cabang'],
            ':jenis_ref'  => $line['jenis_ref'],
            ':id_ref'     => $line['id_ref'],
            ':kode_akun'  => $line['kode_akun'],
            ':keterangan' => $line['keterangan'],
            ':debit'      => $line['debit'],
            ':kredit'     => $line['kredit'],
        ]);
    }

    public function getBranchPnlSummary(?int $branchId = null): array
    {
        if ($branchId !== null) {
            $stmt = $this->db->prepare("
                SELECT v.* FROM v_ringkasan_laba_rugi_cabang v
                JOIN cabang c ON c.kode_cabang = v.kode_cabang
                WHERE c.id = :cabang
            ");
            $stmt->execute([':cabang' => $branchId]);
            return $stmt->fetchAll();
        }
        return $this->db->query("SELECT * FROM v_ringkasan_laba_rugi_cabang")->fetchAll();
    }

    public function getRecentJournals(?int $branchId = null, int $limit = 40): array
    {
        $sql = "
            SELECT j.*, c.kode_cabang, c.nama_cabang, da.nama_akun
            FROM jurnal_umum j
            JOIN cabang c ON c.id = j.id_cabang
            JOIN daftar_akun da ON da.kode_akun = j.kode_akun
        ";
        $params = [];
        if ($branchId !== null) {
            $sql .= " WHERE j.id_cabang = :cabang";
            $params[':cabang'] = $branchId;
        }
        $sql .= " ORDER BY j.id DESC LIMIT " . (int)$limit;
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getAuditLogs(?int $branchId = null, int $limit = 50): array
    {
        $sql = "
            SELECT l.*, u.username, u.nama_lengkap, c.kode_cabang
            FROM log_audit l
            LEFT JOIN pengguna u ON u.id = l.id_pengguna
            LEFT JOIN cabang c ON c.id = l.id_cabang
        ";
        $params = [];
        if ($branchId !== null) {
            $sql .= " WHERE l.id_cabang = :cabang";
            $params[':cabang'] = $branchId;
        }
        $sql .= " ORDER BY l.id DESC LIMIT " . (int)$limit;
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
}
