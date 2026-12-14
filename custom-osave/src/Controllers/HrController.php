<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Middleware\AuthMiddleware;
use App\Middleware\BranchScopeMiddleware;
use App\Middleware\RbacMiddleware;
use App\Services\AuditLogService;
use App\Services\JournalBridgeService;
use PDO;

/**
 * Modul 7: HR & Operasional Toko Ringan
 * - Absensi Check-In / Check-Out staf toko per cabang
 * - Rekap shift kasir & posting Beban Gaji Operasional ke Jurnal Umum + osave_core.gltrans
 */
class HrController
{
    public function __construct(
        private PDO $db,
        private JournalBridgeService $journalService,
        private AuditLogService $auditService,
        private array $config
    ) {}

    public function index(): void
    {
        AuthMiddleware::requireLogin($this->config['base_url']);

        $user         = AuthMiddleware::user();
        $branchFilter = BranchScopeMiddleware::resolveBranchFilter();

        // Cek status absensi user aktif hari ini
        $stmtMy = $this->db->prepare("SELECT * FROM absensi_staf WHERE id_pengguna = :uid AND tanggal = CURDATE() LIMIT 1");
        $stmtMy->execute([':uid' => $user['id']]);
        $myAttendance = $stmtMy->fetch() ?: null;

        // Daftar absensi (dibatasi cabang jika bukan SEMUA_CABANG)
        $sqlAbs = "
            SELECT a.*, u.username, u.nama_lengkap, p.nama_peran, c.kode_cabang, c.nama_cabang
            FROM absensi_staf a
            JOIN pengguna u ON u.id = a.id_pengguna
            JOIN peran p ON p.id = u.id_peran
            JOIN cabang c ON c.id = a.id_cabang
        ";
        $params = [];
        if ($branchFilter !== null) {
            $sqlAbs .= " WHERE a.id_cabang = :cabang";
            $params[':cabang'] = $branchFilter;
        }
        $sqlAbs .= " ORDER BY a.tanggal DESC, a.jam_masuk DESC LIMIT 30";
        $stmtAbs = $this->db->prepare($sqlAbs);
        $stmtAbs->execute($params);
        $attendances = $stmtAbs->fetchAll();

        // Daftar shift kasir terbaru (terikat dengan operasional toko)
        $sqlShift = "
            SELECT s.*, u.nama_lengkap AS kasir_nama, c.kode_cabang
            FROM shift_kasir s
            JOIN pengguna u ON u.id = s.id_kasir
            JOIN cabang c ON c.id = s.id_cabang
        ";
        if ($branchFilter !== null) {
            $sqlShift .= " WHERE s.id_cabang = :cabang";
        }
        $sqlShift .= " ORDER BY s.id DESC LIMIT 15";
        $stmtShift = $this->db->prepare($sqlShift);
        $stmtShift->execute($params);
        $shifts = $stmtShift->fetchAll();

        // Daftar posting beban gaji operasional
        $sqlPay = "
            SELECT g.*, c.kode_cabang, c.nama_cabang, u.nama_lengkap AS pembuat_nama
            FROM penggajian_operasional g
            JOIN cabang c ON c.id = g.id_cabang
            JOIN pengguna u ON u.id = g.dibuat_oleh
        ";
        if ($branchFilter !== null) {
            $sqlPay .= " WHERE g.id_cabang = :cabang";
        }
        $sqlPay .= " ORDER BY g.id DESC LIMIT 15";
        $stmtPay = $this->db->prepare($sqlPay);
        $stmtPay->execute($params);
        $payrolls = $stmtPay->fetchAll();

        // Daftar cabang untuk form posting gaji
        if ($branchFilter !== null) {
            $stmtCab = $this->db->prepare("SELECT * FROM cabang WHERE id = :id");
            $stmtCab->execute([':id' => $branchFilter]);
            $branches = $stmtCab->fetchAll();
        } else {
            $branches = $this->db->query("SELECT * FROM cabang WHERE aktif = 1 ORDER BY id ASC")->fetchAll();
        }

        $canPostPayroll = RbacMiddleware::hasAnyPermission([
            'verifikasi_3way', 'lihat_jurnal', 'lihat_dashboard_eksekutif', 'setujui_retur_pin'
        ]);

        $pageTitle = 'HR & Operasional Toko (Absensi & Gaji)';
        $config    = $this->config;
        require __DIR__ . '/../../views/backoffice/hr.php';
    }

    public function clockIn(): void
    {
        AuthMiddleware::requireLogin($this->config['base_url']);

        $user     = AuthMiddleware::user();
        $branchId = BranchScopeMiddleware::activeBranchId();
        $catatan  = trim((string)($_POST['catatan'] ?? 'Hadir tepat waktu'));

        try {
            $stmt = $this->db->prepare("
                INSERT INTO absensi_staf (id_cabang, id_pengguna, tanggal, jam_masuk, status, catatan)
                VALUES (:cabang, :uid, CURDATE(), NOW(), 'HADIR', :catatan)
                ON DUPLICATE KEY UPDATE jam_masuk = COALESCE(jam_masuk, NOW()), status = 'HADIR', catatan = VALUES(catatan)
            ");
            $stmt->execute([
                ':cabang'  => $branchId,
                ':uid'     => $user['id'],
                ':catatan' => $catatan !== '' ? $catatan : 'Hadir',
            ]);
            $this->auditService->log($user['id'], $branchId, 'ABSENSI_MASUK', 'absensi_staf', null, [
                'tanggal' => date('Y-m-d'),
                'catatan' => $catatan,
            ]);
            $_SESSION['flash_success'] = 'Absensi Masuk (Check-In) berhasil dicatat pada ' . date('H:i') . ' WIB.';
        } catch (\Throwable $e) {
            $_SESSION['flash_error'] = $e->getMessage();
        }

        header('Location: ' . $this->config['base_url'] . '/index.php?route=hr');
        exit;
    }

    public function clockOut(): void
    {
        AuthMiddleware::requireLogin($this->config['base_url']);

        $user     = AuthMiddleware::user();
        $branchId = BranchScopeMiddleware::activeBranchId();

        $stmt = $this->db->prepare("
            UPDATE absensi_staf SET jam_keluar = NOW()
            WHERE id_pengguna = :uid AND tanggal = CURDATE()
        ");
        $stmt->execute([':uid' => $user['id']]);
        if ($stmt->rowCount() > 0) {
            $this->auditService->log($user['id'], $branchId, 'ABSENSI_PULANG', 'absensi_staf', null, [
                'tanggal' => date('Y-m-d'),
            ]);
            $_SESSION['flash_success'] = 'Absensi Pulang (Check-Out) berhasil dicatat pada ' . date('H:i') . ' WIB.';
        } else {
            $_SESSION['flash_error'] = 'Anda belum melakukan Check-In hari ini.';
        }

        header('Location: ' . $this->config['base_url'] . '/index.php?route=hr');
        exit;
    }

    public function postPayroll(): void
    {
        AuthMiddleware::requireLogin($this->config['base_url']);
        RbacMiddleware::requirePermission([
            'verifikasi_3way', 'lihat_jurnal', 'lihat_dashboard_eksekutif', 'setujui_retur_pin'
        ], $this->config['base_url']);

        $user        = AuthMiddleware::user();
        $reqBranchId = (int)($_POST['id_cabang'] ?? BranchScopeMiddleware::activeBranchId());
        BranchScopeMiddleware::assertBranchAccess($reqBranchId);

        $periode     = trim((string)($_POST['periode'] ?? date('Y-m')));
        $tarifHarian = max(1.0, (float)($_POST['tarif_harian'] ?? 150000));

        try {
            // Hitung jumlah kehadiran staf di cabang tersebut
            $stmtCnt = $this->db->prepare("
                SELECT COUNT(DISTINCT id_pengguna) AS jml_staf, COUNT(*) AS tot_hadir
                FROM absensi_staf
                WHERE id_cabang = :cabang AND status = 'HADIR' AND DATE_FORMAT(tanggal, '%Y-%m') = :periode
            ");
            $stmtCnt->execute([':cabang' => $reqBranchId, ':periode' => $periode]);
            $stat = $stmtCnt->fetch();

            $jmlStaf  = (int)($stat['jml_staf'] ?? 0);
            $totHadir = (int)($stat['tot_hadir'] ?? 0);
            if ($totHadir <= 0) {
                throw new \RuntimeException("Belum ada data kehadiran (HADIR) di cabang ini untuk periode {$periode}.");
            }

            $totalGaji = round($totHadir * $tarifHarian, 2);

            $this->db->beginTransaction();
            $stmtIns = $this->db->prepare("
                INSERT INTO penggajian_operasional
                    (id_cabang, periode, jumlah_staf, total_hari_hadir, tarif_harian, total_beban_gaji, dibuat_oleh, status)
                VALUES
                    (:cabang, :periode, :staf, :hadir, :tarif, :total, :uid, 'TERPOSTING')
            ");
            $stmtIns->execute([
                ':cabang'  => $reqBranchId,
                ':periode' => $periode,
                ':staf'    => $jmlStaf,
                ':hadir'   => $totHadir,
                ':tarif'   => $tarifHarian,
                ':total'   => $totalGaji,
                ':uid'     => $user['id'],
            ]);
            $payId = (int)$this->db->lastInsertId();

            // Posting Jurnal Otomatis: Debit Beban Gaji Operasional (5301), Kredit Kas Bank Pusat (1102)
            $this->journalService->postBalanced($reqBranchId, 'PENGGAJIAN', $payId, [
                [
                    'kode_akun'  => '5301',
                    'debit'      => $totalGaji,
                    'kredit'     => 0.0,
                    'keterangan' => "Beban Gaji Operasional Periode {$periode} ({$totHadir} hari hadir)",
                ],
                [
                    'kode_akun'  => '1102',
                    'debit'      => 0.0,
                    'kredit'     => $totalGaji,
                    'keterangan' => "Pembayaran Gaji Staf Toko Periode {$periode}",
                ],
            ]);

            $this->auditService->log($user['id'], $reqBranchId, 'POSTING_GAJI_OPERASIONAL', 'penggajian_operasional', $payId, [
                'periode'          => $periode,
                'total_hari_hadir' => $totHadir,
                'total_beban_gaji' => $totalGaji,
            ]);

            $this->db->commit();
            $_SESSION['flash_success'] = "Beban gaji periode {$periode} sebesar Rp " .
                number_format($totalGaji, 0, ',', '.') . " ({$totHadir} hari hadir) berhasil diposting ke Jurnal Umum & webERP Core!";
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            $_SESSION['flash_error'] = $e->getMessage();
        }

        header('Location: ' . $this->config['base_url'] . '/index.php?route=hr');
        exit;
    }
}
