<?php
declare(strict_types=1);

namespace App\Middleware;

class CsrfMiddleware
{
    public static function token(): string
    {
        if (empty($_SESSION['_csrf_token'])) {
            $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['_csrf_token'];
    }

    public static function field(): string
    {
        $tok = htmlspecialchars(self::token(), ENT_QUOTES, 'UTF-8');
        return '<input type="hidden" name="_csrf_token" value="' . $tok . '">';
    }

    public static function verifyOrFail(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            return;
        }
        $sent = $_POST['_csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        $valid = $_SESSION['_csrf_token'] ?? '';
        if ($valid === '' || !hash_equals($valid, (string)$sent)) {
            http_response_code(419);
            echo '<h3>419 - Sesi CSRF tidak valid atau kedaluwarsa.</h3><p><a href="javascript:history.back()">Kembali</a></p>';
            exit;
        }
    }
}
