<?php
declare(strict_types=1);

namespace App\Middleware;

/**
 * Mengunci id_cabang dari sesi server (server-side session) agar pengguna
 * dengan cakupan CABANG_SENDIRI atau KHUSUS_DC tidak dapat memanipulasi
 * parameter cabang dari browser (anti akses lintas cabang).
 */
class BranchScopeMiddleware
{
    public static function activeBranchId(): int
    {
        $user = $_SESSION['user'] ?? null;
        if (!$user) {
            throw new \RuntimeException('Sesi pengguna tidak aktif.');
        }
        return (int)$user['id_cabang'];
    }

    public static function canAccessAllBranches(): bool
    {
        $cakupan = $_SESSION['user']['cakupan'] ?? 'CABANG_SENDIRI';
        return $cakupan === 'SEMUA_CABANG';
    }

    public static function resolveBranchFilter(?int $requestedBranchId = null): ?int
    {
        if (self::canAccessAllBranches()) {
            return ($requestedBranchId && $requestedBranchId > 0) ? $requestedBranchId : null;
        }
        return self::activeBranchId();
    }

    public static function assertBranchAccess(int $targetBranchId): void
    {
        if (self::canAccessAllBranches()) {
            return;
        }
        if ($targetBranchId !== self::activeBranchId()) {
            http_response_code(403);
            throw new \RuntimeException('Pelanggaran Isolasi Cabang: Anda tidak berhak mengakses data cabang lain.');
        }
    }
}
