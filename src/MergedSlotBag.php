<?php

declare(strict_types=1);

namespace SlotEngine;

use SlotEngine\Interfaces\ITimeWindow;

/**
 * Class MergedSlotBag
 * Represents a collection of merged time slots within a time window.
 *
 * @version 1.0.0
 */
final class MergedSlotBag extends AbstractSlotBag
{
    /**
     * Adds a time slot to the collection.
     *
     * @param  TimeSlot  $slot  The time slot to add.
     * @return bool True if the slot was added successfully, false otherwise.
     */
    protected function add(ITimeWindow $slot): bool
    {
        // TODO: Optimizar rendimiento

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

        $merged = $slot;
        $currentIndex = $index;

        if ($index > 0 && $merged->intersectsOrTouches($this->slots[$index - 1])) {
            // Merge with the previous slot
            $merged = $merged->merge($this->slots[$index - 1]);
            $currentIndex = $index = $index - 1;
        }

        while ($currentIndex < count($this->slots)) {
            $currentSlot = $this->slots[$currentIndex];

            if ($merged->intersectsOrTouches($currentSlot)) {
                // Merge the slots
                $merged = $merged->merge($currentSlot);
            } else {
                break; // Exit the loop if no overlap with the next slot
            }
            $currentIndex++;
        }
        //        dump(sprintf("index %d indextoinser %d slots count %d total processed: %d", $index, $currentIndex, count($this->slots), $currentIndex-$index));
        array_splice($this->slots, $index, $currentIndex - $index, [$merged]);

        return true;
    }

    /**
     * Removes a time slot from the collection.
     *
     * @param  TimeSlot  $slot  The time slot to remove.
     * @return bool True if the space represented by slot is available, false otherwise.
     */
    protected function remove(ITimeWindow $slot): bool
    {
        // NOTA en las Merged, eliminar es un alias de cortar
        if ($this->cut($slot)) {
            // hay una particularidad, cortar ya controla el tiempo asignado
            // asi que al ser este remove parte del metodo template removeSlot()
            // de la clase padre y restarse la duracion de slot en caso de que la
            // respuesta sea true, tenemos que "falsear" aquí sumándole la duracion del
            // slot que se restara a continuación.
            $this->assignedTime += $slot->getDuration();

            return true;
        }

        return false;
    }
}
