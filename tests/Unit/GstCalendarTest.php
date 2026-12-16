<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Services\GstCalendar;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

final class GstCalendarTest extends TestCase
{
    public function testUpcomingInDecember(): void
    {
        $list = GstCalendar::upcoming(new DateTimeImmutable('2026-12-07'), '06', 6);
        $got = array_map(static fn ($e) => $e['date'] . ' ' . $e['form'] . ' ' . $e['period'], $list);
        $this->assertSame([
            '2026-12-11 GSTR-1 Nov 2026',
            '2026-12-13 IFF (optional) Nov 2026',
            '2026-12-20 GSTR-3B Nov 2026',
            '2026-12-25 PMT-06 tax payment Nov 2026',
            '2026-12-31 GSTR-9 / 9C (annual) FY 2025-26',
            '2027-01-11 GSTR-1 Dec 2026',
        ], $got);
    }

    public function testQuarterEndUsesStateGroup(): void
    {
        $find = static function (string $state): string {
            foreach (GstCalendar::upcoming(new DateTimeImmutable('2027-01-01'), $state, 20) as $e) {
                if ($e['form'] === 'GSTR-3B (quarterly)') {
                    return $e['date'] . ' ' . $e['period'];
                }
            }
            return '';
        };
        $this->assertSame('2027-01-22 Oct-Dec 2026', $find('27')); // Maharashtra: 22nd
        $this->assertSame('2027-01-24 Oct-Dec 2026', $find('06')); // Haryana: 24th
        $dates = array_column(GstCalendar::upcoming(new DateTimeImmutable('2027-01-01'), '06', 20), 'form', 'date');
        $this->assertSame('CMP-08', $dates['2027-01-18']);
        $this->assertSame(4, GstCalendar::daysUntil(new DateTimeImmutable('2026-12-07 15:00'), '2026-12-11'));
    }
}
