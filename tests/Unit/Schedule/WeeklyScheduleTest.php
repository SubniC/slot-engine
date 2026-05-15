<?php

declare(strict_types=1);

namespace SlotEngine\Tests\Unit\Schedule;

use Carbon\CarbonImmutable;
use InvalidArgumentException;
use SlotEngine\Schedule\WeeklySchedule;
use PHPUnit\Framework\TestCase;

class WeeklyScheduleTest extends TestCase
{
    public function testEmptyScheduleHasNoRanges(): void
    {
        $sched = WeeklySchedule::empty();
        for ($d = 1; $d <= 7; $d++) {
            $this->assertSame([], $sched->rangesForDay($d));
        }
    }

    public function testWithRangeIsImmutable(): void
    {
        $a = WeeklySchedule::empty();
        $b = $a->withRange(1, '09:00', '14:00');

        $this->assertNotSame($a, $b);
        $this->assertSame([], $a->rangesForDay(1));
        $this->assertSame([['start' => 32400, 'end' => 50400]], $b->rangesForDay(1));
    }

    public function testForDateBuildsBagForOpenDay(): void
    {
        // 2026-05-18 is a Monday.
        $sched = WeeklySchedule::empty()
            ->withRange(1, '09:00', '14:00')
            ->withRange(1, '16:00', '21:00');

        $bag = $sched->forDate(CarbonImmutable::parse('2026-05-18'));

        $this->assertSame(2, $bag->count());
        $this->assertEquals('2026-05-18 09:00:00', $bag[0]->getStart()->format('Y-m-d H:i:s'));
        $this->assertEquals('2026-05-18 14:00:00', $bag[0]->getEnd()->format('Y-m-d H:i:s'));
        $this->assertEquals('2026-05-18 16:00:00', $bag[1]->getStart()->format('Y-m-d H:i:s'));
        $this->assertEquals('2026-05-18 21:00:00', $bag[1]->getEnd()->format('Y-m-d H:i:s'));
    }

    public function testForDateOnClosedDayReturnsEmptyBag(): void
    {
        // 2026-05-23 is Saturday (ISO 6).
        $sched = WeeklySchedule::empty()->withRange(1, '09:00', '14:00');
        $bag = $sched->forDate(CarbonImmutable::parse('2026-05-23'));

        $this->assertSame(0, $bag->count());
    }

    public function testForDateFusesOverlappingRanges(): void
    {
        // Overlapping ranges on Monday: 09–11 and 10–13 → fused 09–13.
        $sched = WeeklySchedule::empty()
            ->withRange(1, '09:00', '11:00')
            ->withRange(1, '10:00', '13:00');

        $bag = $sched->forDate(CarbonImmutable::parse('2026-05-18'));

        $this->assertSame(1, $bag->count());
        $this->assertEquals('2026-05-18 09:00:00', $bag[0]->getStart()->format('Y-m-d H:i:s'));
        $this->assertEquals('2026-05-18 13:00:00', $bag[0]->getEnd()->format('Y-m-d H:i:s'));
    }

    public function testForRangeAcrossMultipleDays(): void
    {
        $sched = WeeklySchedule::empty()
            ->withRange(1, '09:00', '14:00')
            ->withRange(2, '09:00', '14:00')
            ->withRange(3, '09:00', '14:00');

        // Mon 2026-05-18 → Wed 2026-05-20: 3 open days × 1 range = 3 slots.
        $from = CarbonImmutable::parse('2026-05-18');
        $to = CarbonImmutable::parse('2026-05-20');
        $bag = $sched->forRange($from, $to);

        $this->assertSame(3, $bag->count());
        $this->assertEquals('2026-05-18 09:00:00', $bag[0]->getStart()->format('Y-m-d H:i:s'));
        $this->assertEquals('2026-05-19 09:00:00', $bag[1]->getStart()->format('Y-m-d H:i:s'));
        $this->assertEquals('2026-05-20 09:00:00', $bag[2]->getStart()->format('Y-m-d H:i:s'));
    }

    public function testForRangeSkipsClosedDays(): void
    {
        $sched = WeeklySchedule::empty()->withRange(1, '09:00', '14:00');
        // Mon → Sun: only Monday open.
        $from = CarbonImmutable::parse('2026-05-18');
        $to = CarbonImmutable::parse('2026-05-24');

        $bag = $sched->forRange($from, $to);
        $this->assertSame(1, $bag->count());
    }

    public function testFromArrayBuildsEquivalentSchedule(): void
    {
        $sched = WeeklySchedule::fromArray([
            1 => [['09:00', '14:00'], ['16:00', '21:00']],
            2 => [['09:00', '21:00']],
        ]);

        $this->assertCount(2, $sched->rangesForDay(1));
        $this->assertCount(1, $sched->rangesForDay(2));
        $this->assertSame([], $sched->rangesForDay(3));
    }

    public function testIsoDayValidation(): void
    {
        $this->expectException(InvalidArgumentException::class);
        WeeklySchedule::empty()->withRange(0, '09:00', '14:00');
    }

    public function testInvertedRangeRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        WeeklySchedule::empty()->withRange(1, '14:00', '09:00');
    }

    public function testZeroLengthRangeRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        WeeklySchedule::empty()->withRange(1, '09:00', '09:00');
    }

    public function testInvalidTimeFormatRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        WeeklySchedule::empty()->withRange(1, '9-00', '14:00');
    }

    public function testSecondsPrecisionAccepted(): void
    {
        $sched = WeeklySchedule::empty()->withRange(1, '09:00:30', '09:30:45');
        $r = $sched->rangesForDay(1)[0];
        $this->assertSame(9 * 3600 + 30, $r['start']);
        $this->assertSame(9 * 3600 + 30 * 60 + 45, $r['end']);
    }

    public function testFromDslBuildsSchedule(): void
    {
        $sched = WeeklySchedule::fromDsl([
            1 => '09:00:00...14:00:00,16:00:00...21:00:00',
            2 => '09:00:00...21:00:00',
        ]);

        $this->assertCount(2, $sched->rangesForDay(1));
        $this->assertCount(1, $sched->rangesForDay(2));

        $bagMonday = $sched->forDate(CarbonImmutable::parse('2026-05-18'));
        $this->assertSame(2, $bagMonday->count());
        $this->assertEquals('2026-05-18 09:00:00', $bagMonday[0]->getStart()->format('Y-m-d H:i:s'));
        $this->assertEquals('2026-05-18 14:00:00', $bagMonday[0]->getEnd()->format('Y-m-d H:i:s'));
        $this->assertEquals('2026-05-18 16:00:00', $bagMonday[1]->getStart()->format('Y-m-d H:i:s'));
        $this->assertEquals('2026-05-18 21:00:00', $bagMonday[1]->getEnd()->format('Y-m-d H:i:s'));
    }

    public function testFromDslIgnoresEmptyStrings(): void
    {
        $sched = WeeklySchedule::fromDsl([
            1 => '09:00:00...14:00:00',
            2 => '',
        ]);
        $this->assertCount(1, $sched->rangesForDay(1));
        $this->assertCount(0, $sched->rangesForDay(2));
    }
}
