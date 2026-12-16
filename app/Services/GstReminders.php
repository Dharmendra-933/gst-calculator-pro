<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use DateTimeImmutable;

/**
 * Daily email reminders for upcoming GST due dates (standard dates from GstCalendar).
 * Recipients: active owners/accountants of each company who have not opted out and whose
 * email is confirmed. Each reminder goes out at most once (reminder_log unique key), and a
 * per-run cap keeps within the hosting account's hourly email limit.
 */
final class GstReminders
{
    /** @return array{sent:int, failed:int, skipped:string} */
    public static function run(DateTimeImmutable $today): array
    {
        if (!Settings::get('gst_reminders_enabled')) {
            return ['sent' => 0, 'failed' => 0, 'skipped' => 'disabled in admin settings'];
        }
        if (!Mailer::isConfigured()) {
            return ['sent' => 0, 'failed' => 0, 'skipped' => 'SMTP not configured'];
        }
        $days = max(1, min(15, (int) Settings::get('gst_reminder_days')));
        $cap = max(1, (int) Settings::get('mail_max_per_run'));
        $sent = 0;
        $failed = 0;

        $recipients = Database::fetchAll(
            "SELECT c.id AS company_id, c.name AS company_name, c.state_code, u.id AS user_id, u.name, u.email
               FROM company_users cu
               JOIN companies c ON c.id = cu.company_id
               JOIN users u ON u.id = cu.user_id
               JOIN roles r ON r.id = cu.role_id
              WHERE u.status = 'active' AND u.notify_gst_reminders = 1 AND u.email_verified_at IS NOT NULL
                AND r.slug IN ('owner', 'accountant')
              ORDER BY c.id, u.id"
        );
        $byState = [];
        foreach ($recipients as $r) {
            $byState[$r['state_code']] ??= array_values(array_filter(
                GstCalendar::upcoming($today, (string) $r['state_code'], 12),
                static fn (array $d) => GstCalendar::daysUntil($today, $d['date']) <= $days
            ));
            $due = $byState[$r['state_code']];
            if (!$due) {
                continue;
            }
            if ($sent + $failed >= $cap) {
                break; // the rest go out on the next cron run
            }
            $key = 'gst:' . $due[0]['date'] . ':' . md5(implode('|', array_column($due, 'form')));
            // Claim the reminder first so a parallel or repeated run cannot send it twice.
            $claimed = Database::query('INSERT IGNORE INTO reminder_log (company_id, user_id, reminder_key, channel, status) VALUES (?, ?, ?, ?, ?)',
                [$r['company_id'], $r['user_id'], $key, 'email', 'sent'])->rowCount() === 1;
            if (!$claimed) {
                continue;
            }
            $ok = Mailer::send((string) $r['email'], (string) $r['name'], 'GST due dates coming up - ' . $r['company_name'], self::body($r, $due, $today));
            if ($ok) {
                $sent++;
            } else {
                $failed++;
                Database::query("UPDATE reminder_log SET status = 'failed' WHERE company_id = ? AND user_id = ? AND reminder_key = ?",
                    [$r['company_id'], $r['user_id'], $key]);
            }
        }
        return ['sent' => $sent, 'failed' => $failed, 'skipped' => ''];
    }

    private static function body(array $r, array $due, DateTimeImmutable $today): string
    {
        $lines = [];
        foreach ($due as $d) {
            $n = GstCalendar::daysUntil($today, $d['date']);
            $lines[] = '- ' . date('D, j M Y', strtotime($d['date'])) . ' (' . ($n === 0 ? 'today' : ($n === 1 ? 'tomorrow' : "in $n days")) . '): '
                . $d['form'] . ' for ' . $d['period'] . ' (' . $d['who'] . ')';
        }
        return "Hello {$r['name']},\n\nUpcoming GST due dates for {$r['company_name']}:\n\n" . implode("\n", $lines)
            . "\n\nThese are the standard statutory dates. The government sometimes extends them, so please confirm on https://www.gst.gov.in/ before filing.\n"
            . "Only the dates that apply to your registration type (monthly, QRMP or composition) are relevant to you.\n\n"
            . "To stop these emails, turn off GST reminders on your account page.\n";
    }
}
