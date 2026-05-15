<?php

declare(strict_types=1);

namespace SlotEngine\Tests\Unit;

use Carbon\CarbonImmutable;
use InvalidArgumentException;
use SlotEngine\SlotTools;
use SlotEngine\TimeSlot;
use PHPUnit\Framework\TestCase;

class SlotToolsDiscretizeTest extends TestCase
{
    private function window(string $start, int $durationSeconds): TimeSlot
    {
        return new TimeSlot(CarbonImmutable::parse($start), $durationSeconds);
    }

    public function testStepEqualsDurationExactFit(): void
    {
        // 1h window, 30 min step, 30 min duration → 2 candidates @ start, +30min.
        $window = $this->window('2026-05-15 09:00:00', 3600);
        $candidates = SlotTools::discretize($window, 1800, 1800);

        $this->assertCount(2, $candidates);
        $this->assertEquals('2026-05-15 09:00:00', $candidates[0]->getStart()->format('Y-m-d H:i:s'));
        $this->assertEquals('2026-05-15 09:30:00', $candidates[1]->getStart()->format('Y-m-d H:i:s'));
        $this->assertSame(1800, $candidates[0]->getDuration());
        $this->assertSame(1800, $candidates[1]->getDuration());
    }

    public function testStepLessThanDurationProducesOverlappingCandidates(): void
    {
        // 09:00–10:00 window, 15 min step, 30 min duration → 3 candidates: 09:00, 09:15, 09:30.
        // 09:45+30 = 10:15 > 10:00, so not emitted.
        $window = $this->window('2026-05-15 09:00:00', 3600);
        $candidates = SlotTools::discretize($window, 900, 1800);

        $this->assertCount(3, $candidates);
        $starts = array_map(fn ($c) => $c->getStart()->format('H:i'), $candidates);
        $this->assertSame(['09:00', '09:15', '09:30'], $starts);
    }

    public function testStepGreaterThanDuration(): void
    {
        // 09:00–11:00 window, 1h step, 30 min duration → 2 candidates: 09:00, 10:00.
        $window = $this->window('2026-05-15 09:00:00', 2 * 3600);
        $candidates = SlotTools::discretize($window, 3600, 1800);

        $this->assertCount(2, $candidates);
        $this->assertEquals('2026-05-15 09:00:00', $candidates[0]->getStart()->format('Y-m-d H:i:s'));
        $this->assertEquals('2026-05-15 10:00:00', $candidates[1]->getStart()->format('Y-m-d H:i:s'));
    }

    public function testNonDivisibleWindowDiscardsTail(): void
    {
        // 70 min window, 30 min step, 30 min duration → 2 candidates: 0, +30. (+60 = 90 > 70 ⇒ no fits.)
        $window = $this->window('2026-05-15 09:00:00', 70 * 60);
        $candidates = SlotTools::discretize($window, 1800, 1800);

        $this->assertCount(2, $candidates);
        $this->assertEquals('2026-05-15 09:30:00', $candidates[1]->getStart()->format('Y-m-d H:i:s'));
    }

    public function testWindowShorterThanDurationReturnsEmpty(): void
    {
        // 20 min window, 30 min duration → no candidate fits.
        $window = $this->window('2026-05-15 09:00:00', 20 * 60);
        $this->assertSame([], SlotTools::discretize($window, 1800, 1800));
    }

    public function testEmptyWhenWindowEqualsDurationButNotAlignedTail(): void
    {
        // Exact fit: 30 min window, 30 min duration → 1 candidate.
        $window = $this->window('2026-05-15 09:00:00', 1800);
        $candidates = SlotTools::discretize($window, 1800, 1800);
        $this->assertCount(1, $candidates);
    }

    public function testForwardsTagsAndPayload(): void
    {
        $window = $this->window('2026-05-15 09:00:00', 3600);
        $candidates = SlotTools::discretize($window, 1800, 1800, ['cita'], ['key' => 'val']);

        $this->assertEquals(['cita'], $candidates[0]->getTags());
        $this->assertEquals(['key' => 'val'], $candidates[0]->getPayload());
    }

    public function testRejectsNonPositiveStep(): void
    {
        $window = $this->window('2026-05-15 09:00:00', 3600);
        $this->expectException(InvalidArgumentException::class);
        SlotTools::discretize($window, 0, 1800);
    }

    public function testRejectsNonPositiveDuration(): void
    {
        $window = $this->window('2026-05-15 09:00:00', 3600);
        $this->expectException(InvalidArgumentException::class);
        SlotTools::discretize($window, 1800, 0);
    }
}
