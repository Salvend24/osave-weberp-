<?php
declare(strict_types=1);

namespace App\Middleware;

class AuthMiddleware
{
    public static function requireLogin(string $baseUrl): void
    {
        if (empty($_SESSION['user'])) {
            $_SESSION['flash_error'] = 'Silakan login terlebih dahulu untuk mengakses sistem.';
            header('Location: ' . $baseUrl . '/index.php?route=login');
            exit;
        }
    }

    public static function user(): ?array
    {
        return $_SESSION['user'] ?? null;
    }
}
