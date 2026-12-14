<?php
declare(strict_types=1);

namespace App\Middleware;

class RbacMiddleware
{
    public static function hasPermission(string $permission): bool
    {
        $user = $_SESSION['user'] ?? null;
        if (!$user) {
            return false;
        }
        $perms = $user['hak_akses'] ?? [];
        return in_array($permission, $perms, true);
    }

    public static function hasAnyPermission(array $permissions): bool
    {
        foreach ($permissions as $perm) {
            if (self::hasPermission($perm)) {
                return true;
            }
        }
        return false;
    }

    public static function requirePermission(string|array $permissions, string $baseUrl): void
    {
        $list = is_array($permissions) ? $permissions : [$permissions];
        if (!self::hasAnyPermission($list)) {
            http_response_code(403);
            $_SESSION['flash_error'] = 'Akses ditolak (RBAC): Peran Anda tidak memiliki izin untuk fitur ini.';
            header('Location: ' . $baseUrl . '/index.php?route=dashboard');
            exit;
        }
    }
}
