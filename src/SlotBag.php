<?php

declare(strict_types=1);

namespace SlotEngine;

use SlotEngine\Interfaces\ITimeWindow;

/**
 * Class SlotBag
 * Represents a collection of time slots within a time window.
 *
 * @version 1.0.0
 */
final class SlotBag extends AbstractSlotBag
{
    /**
     * Adds a time slot to the collection.
     *
     * @param  TimeSlot  $slot  The time slot to add.
     * @return bool True if the slot was added successfully, false otherwise.
     */
    protected function add(ITimeWindow $slot): bool
    {
        // Check if $slot is within $this->window, otherwise return false
        if (! $this->window->contains($slot)) {
            return false;
        }

        $index = $this->findIndex($slot);
        // Check if slot already exists and is equal
        if ($index != -1) {
            return false;
        }

        $index = $this->findInsertionIndex($slot);

        // Insert slot at the appropriate position in the array
        array_splice($this->slots, $index, 0, [$slot]);

        return true;
    }

    /**
     * Removes a time slot from the collection.
     *
     * @param  TimeSlot  $slot  The time slot to remove.
     * @return bool True if the slot was removed successfully, false otherwise.
     */
    protected function remove(ITimeWindow $slot): bool
    {
        $index = $this->findIndex($slot);

        // Check if slot already exists and is equal
        if ($index != -1) {
            array_splice($this->slots, $index, 1);

            return true;
        }

        return false;
    }
}
