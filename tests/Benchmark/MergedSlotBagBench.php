<?php

namespace SlotEngine\Tests\Benchmark;

use SlotEngine\MergedSlotBag;
use SlotEngine\SlotProcessor;
use SlotEngine\SlotTools;
use Carbon\CarbonInterface;
use Tests\BenchCase;

// RUN WITH: vendor/bin/phpbench run --filter=MergedSlotBagBench --report=[aggregate|default...]

class MergedSlotBagBench extends BenchCase
{
    private MergedSlotBag $slotbag;

    private SlotTools $slt;

    private CarbonInterface $start;

    private CarbonInterface $end;

    public function setUpBench(): void
    {
        parent::setUpBench();
        $this->slt = (new SlotTools());
        $this->start = now();
        $this->end = $this->start->copy()->addYears();
        $fillPercent = 75;
        $this->slotbag = (new SlotProcessor())->mergeSlotBags($this->slt->generateRandomSlotBag($this->start, $this->end, $fillPercent));
    }

    /**
     * @Revs(1000)
     *
     * @Iterations(5)
     */
    public function benchGetFirstIntersectingWith(): void
    {
        $ts = $this->slt->generateRandomTimeSlot($this->start, $this->end);
        $this->slotbag->getFirstIntersectingWith($ts);
    }

    /**
     * @Revs(1000)
     *
     * @Iterations(5)
     */
    public function benchIsAvailable(): void
    {
        $ts = $this->slt->generateRandomTimeSlot($this->start, $this->end);
        $this->slotbag->isAvailable($ts);
    }

    /**
     * @Revs(1000)
     *
     * @Iterations(5)
     */
    public function benchCut(): void
    {
        $ts = $this->slt->generateRandomTimeSlot($this->start, $this->end);
        $this->slotbag->cut($ts);
    }

    /**
     * @Revs(1000)
     *
     * @Iterations(5)
     */
    public function benchContains(): void
    {
        $ts = $this->slt->generateRandomTimeSlot($this->start, $this->end);
        $this->slotbag->contains($ts);
    }

    /**
     * @Revs(1000)
     *
     * @Iterations(5)
     */
    public function benchAdd(): void
    {
        $ts = $this->slt->generateRandomTimeSlot($this->start, $this->end);
        $this->slotbag->addOne($ts);
    }

    /**
     * @Revs(1000)
     *
     * @Iterations(5)
     */
    public function benchAddPartially(): void
    {
        $ts = $this->slt->generateRandomTimeSlot($this->start, $this->end);
        $this->slotbag->addOneEvenPartially($ts);
    }

    /**
     * @Revs(10)
     *
     * @Iterations(5)
     */
    public function benchSplit(): void
    {
        $this->slotbag->split(3600 * 24 * 30);
    }
}
