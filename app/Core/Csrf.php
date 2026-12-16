<?php
declare(strict_types=1);

namespace App\Core;

/** Synchronizer-token CSRF protection (form field _csrf or header X-CSRF-Token). */
final class Csrf
{
    public static function token(): string
    {
        if (empty($_SESSION['_csrf'])) {
            $_SESSION['_csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['_csrf'];
    }

    public static function verify(Request $request): bool
    {
        $sent = $request->header('X-CSRF-Token') ?? (string) ($request->all()['_csrf'] ?? '');
        $known = $_SESSION['_csrf'] ?? '';
        return $known !== '' && is_string($sent) && hash_equals($known, $sent);
    }

    public static function field(): string
    {
        return '<input type="hidden" name="_csrf" value="' . e(self::token()) . '">';
    }
}
