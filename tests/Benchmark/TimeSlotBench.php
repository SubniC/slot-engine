<?php

namespace SlotEngine\Tests\Benchmark;

use SlotEngine\TimeSlot;
use Carbon\CarbonImmutable;
use Tests\BenchCase;

// RUN WITH: vendor/bin/phpbench run --filter=TimeSlotBench --report=[aggregate|default...]

class TimeSlotBench extends BenchCase
{
    private TimeSlot $slot;

    private TimeSlot $slot3;

    private TimeSlot $slot2;

    private TimeSlot $slot1;

    private TimeSlot $slot4;

    public function setUpBench(): void
    {
        parent::setUpBench();

        $now = CarbonImmutable::now();

        $this->slot = new TimeSlot($now, 3600);

        $this->slot1 = new TimeSlot($now->subMinutes(30), 3600);
        $this->slot2 = new TimeSlot($now->addMinutes(30), 1800);
        $this->slot3 = new TimeSlot($now->subMinutes(90), 3600);
        $this->slot4 = new TimeSlot($now->addMinutes(90), 3600);

    }

    /**
     * @Revs(5000)
     *
     * @Iterations(10)
     */
    public function benchContains(): void
    {
        $this->slot->contains($this->slot1);
        $this->slot->contains($this->slot2);
        $this->slot->contains($this->slot3);
        $this->slot->contains($this->slot4);
    }

    /**
     * @Revs(5000)
     *
     * @Iterations(10)
     */
    public function benchIntersects(): void
    {
        $this->slot->intersects($this->slot1);
        $this->slot->intersects($this->slot2);
        $this->slot->intersects($this->slot3);
        $this->slot->intersects($this->slot4);
    }

    /**
     * @Revs(5000)
     *
     * @Iterations(10)
     */
    public function benchGetIntersectsType(): void
    {
        $this->slot->intersectType($this->slot1);
        $this->slot->intersectType($this->slot2);
        $this->slot->intersectType($this->slot3);
        $this->slot->intersectType($this->slot4);
    }

    /**
     * @Revs(5000)
     *
     * @Iterations(10)
     */
    public function benchGetDistanceTo(): void
    {
        $this->slot->distanceTo($this->slot1);
        $this->slot->distanceTo($this->slot2);
        $this->slot->distanceTo($this->slot3);
        $this->slot->distanceTo($this->slot4);
    }

    /**
     * @Revs(5000)
     *
     * @Iterations(10)
     */
    public function benchGetIntersectDuration(): void
    {
        $this->slot->intersectDuration($this->slot1);
        $this->slot->intersectDuration($this->slot2);
        $this->slot->intersectDuration($this->slot3);
        $this->slot->intersectDuration($this->slot4);
    }

    /**
     * @Revs(5000)
     *
     * @Iterations(10)
     */
    public function benchCutWith(): void
    {
        $this->slot->cutWith($this->slot1);
        $this->slot->cutWith($this->slot2);
        $this->slot->cutWith($this->slot3);
        $this->slot->cutWith($this->slot4);
    }
}
