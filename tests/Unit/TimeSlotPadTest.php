<?php

declare(strict_types=1);

namespace SlotEngine\Tests\Unit;

use Carbon\CarbonImmutable;
use InvalidArgumentException;
use SlotEngine\TimeSlot;
use PHPUnit\Framework\TestCase;

class TimeSlotPadTest extends TestCase
{
    private CarbonImmutable $start;

    protected function setUp(): void
    {
        $this->start = CarbonImmutable::parse('2026-05-15 10:00:00');
    }

    public function testPadZeroReturnsSameInstance(): void
    {
        $slot = new TimeSlot($this->start, 1800);
        $padded = $slot->pad(0, 0);

        $this->assertSame($slot, $padded);
    }

    public function testPadSymmetric(): void
    {
        $slot = new TimeSlot($this->start, 1800);
        $padded = $slot->pad(600, 600);

        $this->assertEquals($this->start->subSeconds(600), $padded->getStart());
        $this->assertEquals($this->start->addSeconds(1800 + 600), $padded->getEnd());
        $this->assertSame(1800 + 1200, $padded->getDuration());
    }

    public function testPadAsymmetric(): void
    {
        $slot = new TimeSlot($this->start, 1800);
        $padded = $slot->pad(0, 300);

        $this->assertEquals($this->start, $padded->getStart());
        $this->assertSame(2100, $padded->getDuration());

        $paddedLeft = $slot->pad(300, 0);
        $this->assertEquals($this->start->subSeconds(300), $paddedLeft->getStart());
        $this->assertSame(2100, $paddedLeft->getDuration());
    }

    public function testPadPreservesTagsAndPayload(): void
    {
        $slot = new TimeSlot($this->start, 1800, ['cita', 'pilates'], ['cita_id' => 42]);
        $padded = $slot->pad(60, 120);

        $this->assertEquals(['cita', 'pilates'], $padded->getTags());
        $this->assertEquals(['cita_id' => 42], $padded->getPayload());
    }

    public function testPadIsImmutable(): void
    {
        $slot = new TimeSlot($this->start, 1800);
        $original_start = $slot->getStart();
        $original_duration = $slot->getDuration();

        $slot->pad(600, 600);

        $this->assertEquals($original_start, $slot->getStart());
        $this->assertSame($original_duration, $slot->getDuration());
    }

    public function testPadIsApplicativeTwice(): void
    {
        $slot = new TimeSlot($this->start, 1800);
        $twice = $slot->pad(60, 60)->pad(60, 60);
        $once = $slot->pad(120, 120);

        $this->assertEquals($once->getStart(), $twice->getStart());
        $this->assertSame($once->getDuration(), $twice->getDuration());
    }

    public function testPadRejectsNegativeLeft(): void
    {
        $slot = new TimeSlot($this->start, 1800);

        $this->expectException(InvalidArgumentException::class);
        $slot->pad(-1, 0);
    }

    public function testPadRejectsNegativeRight(): void
    {
        $slot = new TimeSlot($this->start, 1800);

        $this->expectException(InvalidArgumentException::class);
        $slot->pad(0, -1);
    }

    public function testPadReturnsDifferentIdentity(): void
    {
        $slot = new TimeSlot($this->start, 1800);
        $padded = $slot->pad(60, 60);

        $this->assertNotSame($slot, $padded);
        $this->assertNotEquals($slot->getId(), $padded->getId());
    }
}
