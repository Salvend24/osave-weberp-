<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Middleware\AuthMiddleware;
use App\Middleware\BranchScopeMiddleware;
use App\Middleware\RbacMiddleware;
use App\Repositories\TransaksiRepository;
use App\Services\AuditLogService;
use PDO;

class AuthController
{
    public function __construct(
        private PDO $db,
        private TransaksiRepository $trxRepo,
        private AuditLogService $auditService,
        private array $config
    ) {}

    public function showLogin(): void
    {
        if (!empty($_SESSION['user'])) {
            header('Location: ' . $this->config['base_url'] . '/index.php?route=dashboard');
            exit;
        }
        $config = $this->config;
        // Ambil daftar akun demo untuk memudahkan pengujian tender/presentasi
        $demoUsers = $this->db->query("
            SELECT u.username, u.nama_lengkap, p.nama_peran, p.cakupan, c.kode_cabang
            FROM pengguna u
            JOIN peran p ON p.id = u.id_peran
            JOIN cabang c ON c.id = u.id_cabang
            WHERE u.aktif = 1
            ORDER BY p.id ASC
        ")->fetchAll();
        require __DIR__ . '/../../views/auth/login.php';
    }

    public function login(): void
    {
        $username = trim((string)($_POST['username'] ?? ''));
        $password = (string)($_POST['password'] ?? '');

        $stmt = $this->db->prepare("
            SELECT u.*, p.nama_peran, p.cakupan, p.hak_akses,
                   c.kode_cabang, c.nama_cabang, c.tipe AS tipe_cabang
            FROM pengguna u
            JOIN peran p ON p.id = u.id_peran
            JOIN cabang c ON c.id = u.id_cabang
            WHERE u.username = :u AND u.aktif = 1
            LIMIT 1
        ");
        $stmt->execute([':u' => $username]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['hash_password'])) {
            $_SESSION['flash_error'] = 'Username atau kata sandi salah.';
            header('Location: ' . $this->config['base_url'] . '/index.php?route=login');
            exit;
        }

        session_regenerate_id(true);
        $perms = json_decode((string)$user['hak_akses'], true) ?: [];

        $_SESSION['user'] = [
            'id'           => (int)$user['id'],
            'username'     => $user['username'],
            'nama_lengkap' => $user['nama_lengkap'],
            'id_peran'     => (int)$user['id_peran'],
            'nama_peran'   => $user['nama_peran'],
            'cakupan'      => $user['cakupan'],
            'hak_akses'    => $perms,
            'id_cabang'    => (int)$user['id_cabang'],
            'kode_cabang'  => $user['kode_cabang'],
            'nama_cabang'  => $user['nama_cabang'],
            'tipe_cabang'  => $user['tipe_cabang'],
        ];

        $this->db->prepare("UPDATE pengguna SET login_terakhir = NOW() WHERE id = :id")
            ->execute([':id' => (int)$user['id']]);

        $this->auditService->log((int)$user['id'], (int)$user['id_cabang'], 'LOGIN_BERHASIL', 'pengguna', (int)$user['id'], [
            'username' => $user['username'],
            'peran'    => $user['nama_peran'],
        ]);

        $_SESSION['flash_success'] = "Selamat datang, {$user['nama_lengkap']} ({$user['nama_peran']}).";
        header('Location: ' . $this->config['base_url'] . '/index.php?route=dashboard');
        exit;
    }

    public function logout(): void
    {
        $user = AuthMiddleware::user();
        if ($user) {
            $this->auditService->log($user['id'], $user['id_cabang'], 'LOGOUT', 'pengguna', $user['id']);
        }
        $_SESSION = [];
        session_destroy();
        header('Location: ' . $this->config['base_url'] . '/index.php?route=login');
        exit;
    }

    public function openShift(): void
    {
        AuthMiddleware::requireLogin($this->config['base_url']);
        RbacMiddleware::requirePermission(['kelola_shift_sendiri', 'transaksi_pos'], $this->config['base_url']);

        $user     = AuthMiddleware::user();
        $branchId = BranchScopeMiddleware::activeBranchId();
        $kasAwal  = max(0.0, (float)($_POST['kas_awal'] ?? 0));

        $existing = $this->trxRepo->getOpenShift($branchId, $user['id']);
        if ($existing) {
            $_SESSION['flash_error'] = 'Anda masih memiliki shift kasir yang sedang BUKA.';
        } else {
            $shiftId = $this->trxRepo->openShift($branchId, $user['id'], $kasAwal);
            $this->auditService->log($user['id'], $branchId, 'BUKA_SHIFT_KASIR', 'shift_kasir', $shiftId, [
                'kas_awal' => $kasAwal,
            ]);
            $_SESSION['flash_success'] = 'Shift kasir dibuka dengan modal kas awal Rp ' . number_format($kasAwal, 0, ',', '.');
        }
        header('Location: ' . $this->config['base_url'] . '/index.php?route=pos');
        exit;
    }

    public function closeShift(): void
    {
        AuthMiddleware::requireLogin($this->config['base_url']);
        RbacMiddleware::requirePermission(['kelola_shift_sendiri', 'transaksi_pos'], $this->config['base_url']);

        $user      = AuthMiddleware::user();
        $branchId  = BranchScopeMiddleware::activeBranchId();
        $kasAktual = max(0.0, (float)($_POST['kas_akhir_aktual'] ?? 0));

        $shift = $this->trxRepo->getOpenShift($branchId, $user['id']);
        if (!$shift) {
            $_SESSION['flash_error'] = 'Tidak ada shift kasir yang sedang BUKA.';
        } else {
            $kasSistem = $this->trxRepo->calculateShiftSystemCash((int)$shift['id'], (float)$shift['kas_awal']);
            $this->trxRepo->closeShift((int)$shift['id'], $kasSistem, $kasAktual);
            $selisih = $kasAktual - $kasSistem;
            $this->auditService->log($user['id'], $branchId, 'TUTUP_SHIFT_EOD', 'shift_kasir', (int)$shift['id'], [
                'kas_sistem' => $kasSistem,
                'kas_aktual' => $kasAktual,
                'selisih'    => $selisih,
            ]);
            $_SESSION['flash_success'] = sprintf(
                'Shift ditutup (End of Day). Kas Sistem: Rp %s | Kas Aktual: Rp %s | Selisih: Rp %s',
                number_format($kasSistem, 0, ',', '.'),
                number_format($kasAktual, 0, ',', '.'),
                number_format($selisih, 0, ',', '.')
            );
        }
        header('Location: ' . $this->config['base_url'] . '/index.php?route=pos');
        exit;
    }
}
