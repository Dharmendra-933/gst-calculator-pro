<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Config;
use App\Core\Logger;

/**
 * SMTP mail through the hosting account's own mail server (a cPanel email account).
 * PHPMailer (LGPL-2.1) is bundled in lib/ and also picked up from Composer when present.
 * "Configured" only means settings exist; "verified" means a test email really went out
 * (recorded by the admin test). The UI never claims more than that.
 */
final class Mailer
{
    private static string $lastError = '';

    public static function isConfigured(): bool
    {
        return (bool) Config::get('mail.enabled') && class_exists(\PHPMailer\PHPMailer\PHPMailer::class)
            && (string) Config::get('mail.host') !== '' && (string) Config::get('mail.from_email') !== '';
    }

    public static function lastError(): string
    {
        return self::$lastError;
    }

    /** @return array{status:string, at:?string, detail:string} status: not_configured | untested | ok | failed */
    public static function status(): array
    {
        if (!self::isConfigured()) {
            return ['status' => 'not_configured', 'at' => null, 'detail' => ''];
        }
        $raw = Settings::raw('mail_last_test');
        $test = $raw ? (json_decode($raw, true) ?: []) : [];
        // A test only counts for the settings that were tested.
        if (!$test || ($test['fingerprint'] ?? '') !== self::fingerprint()) {
            return ['status' => 'untested', 'at' => null, 'detail' => ''];
        }
        return ['status' => $test['ok'] ? 'ok' : 'failed', 'at' => $test['at'] ?? null, 'detail' => (string) ($test['detail'] ?? '')];
    }

    public static function recordTest(bool $ok, string $detail): void
    {
        Settings::put('mail_last_test', json_encode(['ok' => $ok, 'at' => date('Y-m-d H:i:s'), 'detail' => substr($detail, 0, 300),
            'fingerprint' => self::fingerprint()]));
    }

    public static function send(string $toEmail, string $toName, string $subject, string $textBody): bool
    {
        self::$lastError = '';
        if (!self::isConfigured()) {
            self::$lastError = 'SMTP is not configured.';
            Logger::info('Mail not sent (SMTP not configured)', ['to' => $toEmail, 'subject' => $subject]);
            return false;
        }
        try {
            $m = new \PHPMailer\PHPMailer\PHPMailer(true);
            $m->isSMTP();
            $m->Host = (string) Config::get('mail.host');
            $m->Port = (int) Config::get('mail.port', 587);
            $m->SMTPAuth = (string) Config::get('mail.username') !== '';
            $m->Username = (string) Config::get('mail.username');
            $m->Password = (string) Config::get('mail.password');
            $enc = (string) Config::get('mail.encryption', 'tls');
            $m->SMTPSecure = $enc === 'ssl' ? \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS
                : ($enc === 'none' ? '' : \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS);
            $m->SMTPAutoTLS = $enc !== 'none';
            $m->Timeout = 15;
            $m->CharSet = 'UTF-8';
            $m->setFrom((string) Config::get('mail.from_email'), (string) Config::get('mail.from_name', brand()));
            $m->addAddress($toEmail, $toName);
            $m->Subject = $subject;
            $m->Body = $textBody . "\n\n-- \n" . brand() . ' · ' . brand('product') . "\n" . (string) Config::get('app.url') . "\n";
            $m->isHTML(false);
            return $m->send();
        } catch (\Throwable $e) {
            // PHPMailer messages do not contain the password; keep them short for the admin page.
            self::$lastError = substr(preg_replace('/\s+/', ' ', $e->getMessage()) ?? '', 0, 300);
            Logger::error('Mail send failed: ' . self::$lastError, ['to' => $toEmail]);
            return false;
        }
    }

    private static function fingerprint(): string
    {
        return hash('sha256', implode('|', [Config::get('mail.host'), Config::get('mail.port'), Config::get('mail.encryption'),
            Config::get('mail.username'), Config::get('mail.from_email'), hash('sha256', (string) Config::get('mail.password'))]));
    }
}
