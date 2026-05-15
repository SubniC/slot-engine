<?php

declare(strict_types=1);

namespace SlotEngine;

use SlotEngine\Interfaces\ISlotBag;
use SlotEngine\Interfaces\ITimeWindow;
use Carbon\CarbonImmutable;

/**
 * Class SlotProcessor
 * Represents a static class for processing time slots and slot bags.
 *
 *
 *
 * @version 1.0.0
 */
class SlotProcessor
{
    /**
     * Generates the inverse of the provided bags.
     *
     * @param  ISlotBag[]  $bags  The slot bags to process.
     * @return ISlotBag|null The merged slot bag containing the empty windows.
     */
    public function invertSlotBags(array|ISlotBag $bags, array $addTags = [], mixed $addPayload = null, string $class = MergedSlotBag::class): ?ISlotBag
    {
        // Merge all slot bags into a single merged bag
        $mergedBag = self::mergeSlotBags($bags, $class);
        if (is_null($mergedBag)) {
            return null;
        }

        $window = $mergedBag->getWindow();
        // Create a new merged slot bag for the empty windows and add them
        $emptyMergedBag = new $class($window);

        if (count($mergedBag)) {
            // Iterate over the slots in the merged bag to find the empty windows
            $currentStart = $window->getStart();
            $currentEnd = $currentStart;

            foreach ($mergedBag as $slot) {
                if (abs($slot->getStart()->diffInSeconds($currentEnd)) > 0) {
                    // Create an empty window between the current end and the slot start
                    $emptyMergedBag->addOne(
                        TimeSlot::make(
                            $currentEnd,
                            (int) abs($slot->getStart()->diffInSeconds($currentEnd)),
                            $addTags,
                            $addPayload
                        )
                    );
                }
                $currentEnd = $slot->getEnd();
            }

            // Check if there is a remaining empty window at the end
            if (abs($window->getEnd()->diffInSeconds($currentEnd)) > 0) {
                $emptyMergedBag->addOne(
                    TimeSlot::make(
                        $currentEnd,
                        (int) abs($window->getEnd()->diffInSeconds($currentEnd)),
                        $addTags,
                        $addPayload
                    ),
                );
            }
        } else {
            // If the supplied bag is empty just return the new bag with one slot that occupies it fully.
            $emptyMergedBag->addOne(
                TimeSlot::make(
                    $window->getStart(),
                    $window->getDuration(),
                    $addTags,
                    $addPayload,
                )
            );
        }

        return $emptyMergedBag;
    }

    /**
     * Merges multiple slot bags into a single merged slot bag.
     *
     * @param  ISlotBag[]  $bags  The slot bags to merge.
     * @return MergedSlotBag|null The merged slot bag.
     */
    public function mergeSlotBags(array|ISlotBag $bags, string $class = MergedSlotBag::class): ?ISlotBag
    {
        // Find the common time window that encompasses all slot bags
        $start = CarbonImmutable::create(9999, 12, 31, 23, 59, 59);
        $end = CarbonImmutable::create(1, 1, 1, 0, 0, 0);
        $bagSlots = [];

        if (! is_array($bags)) {
            $bags = [$bags];
        }

        foreach ($bags as $bag) {
            if (is_null($bag)) {
                continue;
            }

            $window = $bag->getWindow();
            if ($window->getStart()->lt($start)) {
                $start = $window->getStart();
            }
            if ($window->getEnd()->gt($end)) {
                $end = $window->getEnd();
            }

            // Collect all the slots from the bags
            $bagSlots = array_merge($bagSlots, $bag->getSlots());
        }

        // Ninguna bolsa que no sea null... no hemos generado nada...
        if (! $bagSlots && $start->eq(CarbonImmutable::create(9999, 12, 31, 23, 59, 59)) && $end->eq(CarbonImmutable::create(1, 1, 1, 0, 0, 0))) {
            return null;
        }

        // Create a new merged slot bag with the common time window and add the slots
        $mergedBag = new $class(
            TimeSlot::make($start, (int) abs($end->diffInSeconds($start)))
        );
        $mergedBag->addMany($bagSlots);

        return $mergedBag;
    }

    /**
     * Generates a window containing all the slots on the array.
     *
     * @param  ITimeWindow[]  $slots  The slots to process.
     * @return ITimeWindow|null The slot representing the window or.
     */
    public function calculateContainerWindow(array $slots): ?ITimeWindow
    {
        if (! count($slots)) {
            return null;
        }
        $start = CarbonImmutable::create(9999, 12, 31, 23, 59, 59);
        $end = CarbonImmutable::create(1, 1, 1, 0, 0, 0);
        foreach ($slots as $slot) {
            assert(! is_null($slot), "$slot can not be null!");
            if ($slot->getStart()->lt($start)) {
                $start = $slot->getStart();
            }
            if ($slot->getEnd()->gt($end)) {
                $end = $slot->getEnd();
            }
        }

        return TimeSlot::make($start, (int) abs($end->diffInSeconds($start)));
    }
}
