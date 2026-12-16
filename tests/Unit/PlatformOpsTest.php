<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Controllers\RegisterController;
use App\Services\Backup;
use App\Services\CronRunner;
use App\Services\Settings;
use App\Services\SystemHealth;
use App\Services\Tools\Input;
use App\Core\ValidationException;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

/** Phase 1 (v0.4.0): sign-up time trap, backup file names, cron scheduling, settings, size helpers. */
final class PlatformOpsTest extends TestCase
{
    /** Replace the settings cache in memory only, so these tests never touch the database. */
    private static function fakeSettings(array $values): void
    {
        $p = new \ReflectionProperty(Settings::class, 'cache');
        $p->setAccessible(true);
        $p->setValue(null, $values);
    }

    public function testFormTokenAgeAndForgery(): void
    {
        $t = 1_800_000_000;
        $token = RegisterController::formToken($t);
        $this->assertSame(5, RegisterController::formAge($token, $t + 5));
        $this->assertSame(0, RegisterController::formAge($token, $t));
        // Tampered timestamp or signature, and junk input, are rejected.
        $this->assertNull(RegisterController::formAge(($t - 100) . substr($token, 10), $t));
        $this->assertNull(RegisterController::formAge($t . '.' . str_repeat('0', 64), $t));
        $this->assertNull(RegisterController::formAge('', $t));
        $this->assertNull(RegisterController::formAge('abc.def', $t));
    }

    public function testBackupPathOnlyAcceptsGeneratedNames(): void
    {
        $this->assertNotNull(Backup::path('db-20261207-020001-scheduled-a1b2c3d4.sql.gz'));
        $this->assertNotNull(Backup::path('db-20261207-020001-pre_update-a1b2c3d4.sql.gz'));
        foreach (['../config/config.php', 'db-20261207-020001-manual-a1b2c3d4.sql.gz/../../x', 'db-20261207-020001-other-a1b2c3d4.sql.gz',
            'db-2026127-020001-manual-a1b2c3d4.sql.gz', 'db-20261207-020001-manual-A1B2C3D4.sql.gz', 'db-20261207-020001-manual-a1b2c3d4.sql'] as $bad) {
            $this->assertNull(Backup::path($bad), $bad);
        }
    }

    public function testCronSchedule(): void
    {
        $at = static fn (string $s) => new DateTimeImmutable($s);
        try {
            self::fakeSettings([]);
            $this->assertTrue(CronRunner::isDue('queue', $at('2026-12-07 00:05')));
            $this->assertTrue(CronRunner::isDue('maintenance', $at('2026-12-07 00:05')));
            $this->assertFalse(CronRunner::isDue('backup', $at('2026-12-07 01:55')));   // before 02:00
            $this->assertTrue(CronRunner::isDue('backup', $at('2026-12-07 02:00')));
            $this->assertFalse(CronRunner::isDue('gst_reminders', $at('2026-12-07 08:59')));
            $this->assertTrue(CronRunner::isDue('gst_reminders', $at('2026-12-07 09:00')));
            $this->assertFalse(CronRunner::isDue('unknown', $at('2026-12-07 09:00')));

            self::fakeSettings(['task_last:backup' => '2026-12-07 02:05:00', 'task_last:maintenance' => '2026-12-07 02:05:00']);
            $this->assertFalse(CronRunner::isDue('backup', $at('2026-12-07 23:00')));    // once per day
            $this->assertTrue(CronRunner::isDue('backup', $at('2026-12-08 02:10')));
            $this->assertFalse(CronRunner::isDue('maintenance', $at('2026-12-07 02:30'))); // hourly
            $this->assertTrue(CronRunner::isDue('maintenance', $at('2026-12-07 03:00')));

            self::fakeSettings(['backup_daily_enabled' => '0', 'gst_reminders_enabled' => '0']);
            $this->assertFalse(CronRunner::isDue('backup', $at('2026-12-07 05:00')));
            $this->assertFalse(CronRunner::isDue('gst_reminders', $at('2026-12-07 10:00')));
        } finally {
            Settings::flush();
        }
    }

    public function testSettingsDefaultsAndTypes(): void
    {
        try {
            self::fakeSettings([]);
            $this->assertTrue(Settings::get('registration_require_verification'));
            $this->assertSame(3, Settings::get('gst_reminder_days'));
            $this->assertSame(7, Settings::get('backup_keep'));
            $this->assertSame(40, Settings::get('mail_max_per_run'));
            self::fakeSettings(['backup_keep' => '14', 'gst_reminders_enabled' => '0']);
            $this->assertSame(14, Settings::get('backup_keep'));
            $this->assertFalse(Settings::get('gst_reminders_enabled'));
        } finally {
            Settings::flush();
        }
        $this->expectException(\InvalidArgumentException::class);
        Settings::get('no_such_setting');
    }

    public function testSizeHelpers(): void
    {
        $this->assertSame(134217728, SystemHealth::bytes('128M'));
        $this->assertSame(2147483648, SystemHealth::bytes('2G'));
        $this->assertSame(-1, SystemHealth::bytes('-1'));
        $this->assertSame('512 B', SystemHealth::size(512));
        $this->assertSame('1.5 MB', SystemHealth::size(1572864));
    }

    public function testNumberFieldsHaveADefaultUpperBound(): void
    {
        $fields = [['name' => 'x', 'label' => 'Amount', 'type' => 'money', 'default' => '0']];
        $this->assertSame('1000000000000', Input::clean($fields, ['x' => '10,00,00,00,00,000'])['x']);
        try {
            Input::clean($fields, ['x' => '1000000000001']);
            throw new RuntimeException('Expected a validation error');
        } catch (ValidationException $e) {
            $this->assertTrue(str_contains(implode(' ', $e->getErrors()), 'cannot be more than'));
        }
    }
}
