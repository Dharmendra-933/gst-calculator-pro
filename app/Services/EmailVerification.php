<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Config;
use App\Core\Database;

/**
 * Email address verification for self-registered accounts.
 * Enforced only when the admin setting is on AND SMTP works; otherwise new users could
 * never receive the link and would be locked out.
 */
final class EmailVerification
{
    public const TTL = 86400; // 24 hours

    public static function isEnforced(): bool
    {
        return (bool) Settings::get('registration_require_verification') && Mailer::isConfigured();
    }

    /** Create a fresh token and email the link. Returns true when the email was sent. */
    public static function send(array $user): bool
    {
        $token = bin2hex(random_bytes(32));
        Database::transaction(static function () use ($user, $token): void {
            Database::query('UPDATE email_verifications SET used_at = NOW() WHERE user_id = ? AND used_at IS NULL', [$user['id']]);
            Database::insert('email_verifications', [
                'user_id' => (int) $user['id'],
                'token_hash' => hash('sha256', $token),
                'expires_at' => date('Y-m-d H:i:s', time() + self::TTL),
            ]);
        });
        $link = rtrim((string) Config::get('app.url'), '/') . '/verify-email/' . $token;
        return Mailer::send((string) $user['email'], (string) $user['name'], 'Confirm your email - ' . brand(),
            "Hello {$user['name']},\n\nPlease confirm your email address for your " . brand() . " account:\n$link\n\n"
            . "The link is valid for 24 hours. If you did not create this account, ignore this email.\n");
    }

    /** Returns the user id when the token is valid (and marks the address verified), else null. */
    public static function verify(string $token): ?int
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
            return null;
        }
        $row = Database::fetch('SELECT id, user_id FROM email_verifications WHERE token_hash = ? AND used_at IS NULL AND expires_at > NOW()',
            [hash('sha256', $token)]);
        if ($row === null) {
            return null;
        }
        Database::transaction(static function () use ($row): void {
            Database::query('UPDATE email_verifications SET used_at = NOW() WHERE id = ?', [$row['id']]);
            Database::query('UPDATE users SET email_verified_at = COALESCE(email_verified_at, NOW()) WHERE id = ?', [$row['user_id']]);
        });
        return (int) $row['user_id'];
    }
}
