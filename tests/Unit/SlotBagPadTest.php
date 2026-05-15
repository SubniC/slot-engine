<?php

declare(strict_types=1);

namespace SlotEngine\Tests\Unit;

use Carbon\CarbonImmutable;
use InvalidArgumentException;
use SlotEngine\MergedSlotBag;
use SlotEngine\SlotBag;
use SlotEngine\TimeSlot;
use PHPUnit\Framework\TestCase;

class SlotBagPadTest extends TestCase
{
    private CarbonImmutable $dayStart;

    protected function setUp(): void
    {
        $this->dayStart = CarbonImmutable::parse('2026-05-15 09:00:00');
    }

    private function dayWindow(): TimeSlot
    {
        // 09:00-21:00 = 12h = 43200s.
        return new TimeSlot($this->dayStart, 12 * 3600);
    }

    public function testPadZeroIsIdentityOnContents(): void
    {
        $bag = new SlotBag($this->dayWindow());
        $bag->addOne(new TimeSlot(CarbonImmutable::parse('2026-05-15 10:00:00'), 1800));
        $bag->addOne(new TimeSlot(CarbonImmutable::parse('2026-05-15 12:00:00'), 1800));

        $padded = $bag->pad(0, 0);

        $this->assertSame(2, $padded->count());
        $this->assertEquals('2026-05-15 10:00:00', $padded[0]->getStart()->format('Y-m-d H:i:s'));
        $this->assertEquals('2026-05-15 12:00:00', $padded[1]->getStart()->format('Y-m-d H:i:s'));
    }

    public function testPadExpandsEachSlotSymmetrically(): void
    {
        $bag = new SlotBag($this->dayWindow());
        $bag->addOne(new TimeSlot(CarbonImmutable::parse('2026-05-15 10:00:00'), 1800));
        $bag->addOne(new TimeSlot(CarbonImmutable::parse('2026-05-15 12:00:00'), 1800));

        $padded = $bag->pad(600, 600);

        $this->assertSame(2, $padded->count());
        $this->assertSame(3000, $padded[0]->getDuration());
        $this->assertSame(3000, $padded[1]->getDuration());
        $this->assertEquals('2026-05-15 09:50:00', $padded[0]->getStart()->format('Y-m-d H:i:s'));
        $this->assertEquals('2026-05-15 11:50:00', $padded[1]->getStart()->format('Y-m-d H:i:s'));
    }

    public function testPadIsImmutableOnSource(): void
    {
        $bag = new SlotBag($this->dayWindow());
        $bag->addOne(new TimeSlot(CarbonImmutable::parse('2026-05-15 10:00:00'), 1800));

        $bag->pad(60, 60);

        $this->assertSame(1, $bag->count());
        $this->assertSame(1800, $bag[0]->getDuration());
        $this->assertEquals('2026-05-15 10:00:00', $bag[0]->getStart()->format('Y-m-d H:i:s'));
    }

    public function testPadClipsToWindow(): void
    {
        // Padding pushes the first slot 5 minutes before the day starts → clipped.
        $bag = new SlotBag($this->dayWindow());
        $bag->addOne(new TimeSlot(CarbonImmutable::parse('2026-05-15 09:02:00'), 1800));

        $padded = $bag->pad(600, 0);

        $this->assertSame(1, $padded->count());
        // Slot starts clipped to window.start (09:00:00).
        $this->assertEquals('2026-05-15 09:00:00', $padded[0]->getStart()->format('Y-m-d H:i:s'));
    }

    public function testPadOnMergedSlotBagFusesAdjacentSlots(): void
    {
        $bag = new MergedSlotBag($this->dayWindow());
        // Two slots 10 minutes apart: 10:00-10:30 and 10:40-11:10
        $bag->addOne(new TimeSlot(CarbonImmutable::parse('2026-05-15 10:00:00'), 1800));
        $bag->addOne(new TimeSlot(CarbonImmutable::parse('2026-05-15 10:40:00'), 1800));
        $this->assertSame(2, $bag->count());

        // Padding 5 min on each side: 09:55-10:35 and 10:35-11:15 → touch → fuse.
        $padded = $bag->pad(300, 300);

        $this->assertSame(1, $padded->count(), 'Padded slots should fuse on MergedSlotBag');
        $this->assertEquals('2026-05-15 09:55:00', $padded[0]->getStart()->format('Y-m-d H:i:s'));
        $this->assertEquals('2026-05-15 11:15:00', $padded[0]->getEnd()->format('Y-m-d H:i:s'));
    }

    public function testPadOnMergedSlotBagWithoutFusionLeavesGapsIntact(): void
    {
        $bag = new MergedSlotBag($this->dayWindow());
        $bag->addOne(new TimeSlot(CarbonImmutable::parse('2026-05-15 10:00:00'), 1800));
        $bag->addOne(new TimeSlot(CarbonImmutable::parse('2026-05-15 12:00:00'), 1800));

        // 5 min padding leaves 80 minutes between slots (10:35 → 11:55).
        $padded = $bag->pad(300, 300);

        $this->assertSame(2, $padded->count());
    }

    public function testPadRejectsNegativeValues(): void
    {
        $bag = new SlotBag($this->dayWindow());
        $this->expectException(InvalidArgumentException::class);
        $bag->pad(-1, 0);
    }

    public function testPadReturnsSameConcreteType(): void
    {
        $simple = new SlotBag($this->dayWindow());
        $simple->addOne(new TimeSlot(CarbonImmutable::parse('2026-05-15 10:00:00'), 1800));
        $this->assertInstanceOf(SlotBag::class, $simple->pad(60, 60));

        $merged = new MergedSlotBag($this->dayWindow());
        $merged->addOne(new TimeSlot(CarbonImmutable::parse('2026-05-15 10:00:00'), 1800));
        $this->assertInstanceOf(MergedSlotBag::class, $merged->pad(60, 60));
    }
}
