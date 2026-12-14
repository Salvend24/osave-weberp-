<?php
declare(strict_types=1);

namespace App\Services;

use PDO;

class AuditLogService
{
    public function __construct(
        private PDO $db,
        private ?PDO $dbCore = null
    ) {}

    public function log(
        ?int $userId,
        ?int $branchId,
        string $action,
        ?string $tableName = null,
        ?int $entityId = null,
        array $payload = []
    ): void {
        $json = $payload ? json_encode($payload, JSON_UNESCAPED_UNICODE) : null;

        $stmt = $this->db->prepare("
            INSERT INTO log_audit (id_pengguna, id_cabang, jenis_aksi, nama_tabel, id_entitas, data_json, alamat_ip)
            VALUES (:uid, :cid, :aksi, :tbl, :eid, :json, :ip)
        ");
        $stmt->execute([
            ':uid'  => $userId,
            ':cid'  => $branchId,
            ':aksi' => $action,
            ':tbl'  => $tableName,
            ':eid'  => $entityId,
            ':json' => $json,
            ':ip'   => $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1',
        ]);

        // Mirror non-blocking ke tabel audittrail milik webERP asli (osave_core)
        if ($this->dbCore instanceof PDO) {
            try {
                $username = $_SESSION['user']['username'] ?? 'admin';
                $summary  = sprintf(
                    '[O!Save %s] tabel=%s id=%s cabang=%s %s',
                    $action,
                    $tableName ?? '-',
                    $entityId ?? '-',
                    $branchId ?? '-',
                    $json ?? ''
                );
                $stmtCore = $this->dbCore->prepare("
                    INSERT INTO audittrail (transactiondate, userid, querystring)
                    VALUES (NOW(), :uid, :qs)
                ");
                $stmtCore->execute([
                    ':uid' => substr((string)$username, 0, 20),
                    ':qs'  => $summary,
                ]);
            } catch (\Throwable $e) {
                error_log('[AuditLogService->osave_core] ' . $e->getMessage());
            }
        }
    }
}
