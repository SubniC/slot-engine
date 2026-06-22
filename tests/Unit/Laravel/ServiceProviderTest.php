<?php

namespace SlotEngine\Tests\Unit\Laravel;

use SlotEngine\Interfaces\ISlotBag;
use SlotEngine\Laravel\SlotEngine;
use SlotEngine\MergedSlotBag;
use SlotEngine\SlotBag;
use SlotEngine\TimeSlot;
use Carbon\Carbon;
use Tests\TestCase;

class ServiceProviderTest extends TestCase
{
    /**
     * @return void
     */
    public function testServiceContainerIntegration()
    {
        // Slot engine
        $engine = app(SlotEngine::class);
        $this->assertInstanceOf(SlotEngine::class, $engine);

        // Everything resolved from the container, 1-day slot
        $merged = app(MergedSlotBag::class);
        $this->assertInstanceOf(ISlotBag::class, $merged);
        $this->assertEquals(Carbon::now()->toDateString(), $merged->getWindow()->getStart()->toDateString());
        $this->assertEquals(24 * 3600, $merged->getWindow()->getDuration());

        $sb = app(SlotBag::class);
        $this->assertInstanceOf(SlotBag::class, $sb);
        $this->assertEquals(Carbon::now()->toDateString(), $merged->getWindow()->getStart()->toDateString());
        $this->assertEquals(24 * 3600, $merged->getWindow()->getDuration());

        $ts = app(TimeSlot::class);
        $this->assertInstanceOf(TimeSlot::class, $ts);
        $this->assertEquals(Carbon::now()->toDateString(), $ts->getStart()->toDateString());
        $this->assertEquals(24 * 3600, $ts->getDuration());

        // Slot with parameters and bags built from a slot
        $ts = app(TimeSlot::class, ['start' => now()->subDay(), 'duration' => 7200]);
        $this->assertInstanceOf(TimeSlot::class, $ts);
        $this->assertEquals(Carbon::now()->subDay()->toDateString(), $ts->getStart()->toDateString());
        $this->assertEquals(7200, $ts->getDuration());

        $merged = app(MergedSlotBag::class, ['window' => $ts]);
        $this->assertInstanceOf(MergedSlotBag::class, $merged);
        $this->assertEquals(Carbon::now()->subDay()->toDateString(), $merged->getWindow()->getStart()->toDateString());
        $this->assertEquals(7200, $merged->getWindow()->getDuration());

        $sb = app(SlotBag::class, ['window' => $ts]);
        $this->assertInstanceOf(ISlotBag::class, $sb);
        $this->assertEquals(Carbon::now()->subDay()->toDateString(), $merged->getWindow()->getStart()->toDateString());
        $this->assertEquals(7200, $merged->getWindow()->getDuration());

        // Bags with start and end
        $merged = app(MergedSlotBag::class, ['start' => now()->subDays(2), 'duration' => 14400]);
        $this->assertInstanceOf(ISlotBag::class, $merged);
        $this->assertEquals(Carbon::now()->subDays(2)->toDateString(), $merged->getWindow()->getStart()->toDateString());
        $this->assertEquals(14400, $merged->getWindow()->getDuration());

        $sb = app(SlotBag::class, ['start' => now()->subDays(2), 'duration' => 14400]);
        $this->assertInstanceOf(SlotBag::class, $sb);
        $this->assertEquals(Carbon::now()->subDays(2)->toDateString(), $merged->getWindow()->getStart()->toDateString());
        $this->assertEquals(14400, $merged->getWindow()->getDuration());

    }
}
