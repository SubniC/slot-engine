<?php

namespace SlotEngine\Algorithms;

use SlotEngine\Interfaces\SchedulingAlgorithmInterface;
use SlotEngine\TimeSlot;

/**
 * Class FirstFitAlgorithm
 * This class implements the first fit decreasing scheduling algorithm.
 *
 * v1.0.0
 */
class FirstFitAlgorithm implements SchedulingAlgorithmInterface
{
    /**
     * Gets the next valid time slots within the specified window and duration.
     *
     * @return \SlotEngine\TimeSlot[] The array of next valid time slots.
     */
    public function getNextSlots(array $slots, TimeSlot $window, int $durationSeconds, int $amount = 1, ?array $extra_arguments = null): array
    {
        $slotsByDuration = $this->sortSlotsByDuration($slots);

        // Generate potential slots within the window
        $potentialSlots = $this->generatePotentialSlots($window, $durationSeconds);

        // Find the valid slots
        $validSlots = [];
        foreach ($potentialSlots as $potentialSlot) {
            foreach ($slotsByDuration as $slot) {
                if ($potentialSlot->getStart() >= $slot->getEnd() && $this->isSlotValid($slots, $potentialSlot)) {
                    $validSlots[] = $potentialSlot;
                    if (count($validSlots) >= $amount) {
                        return $validSlots;
                    }
                    break;
                }
            }
        }

        return $validSlots;
    }

    /**
     * Get the next valid time slot within the specified window and duration.
     *
     *
     * @return \SlotEngine\TimeSlot|null The next valid time slot, or null if none found.
     */
    public function getNextSlot(array $slots, TimeSlot $window, int $durationSeconds, ?array $extra_arguments = null): ?TimeSlot
    {
        $res = $this->getNextSlots($slots, $window, $durationSeconds);

        return count($res) ? $res[0] : null;
    }

    /**
     * Checks if a time slot is valid (not overlapping with existing slots).
     *
     * @return bool True if the slot is valid, false otherwise.
     */
    private function isSlotValid(array $slots, TimeSlot $potentialSlot): bool
    {
        foreach ($slots as $slot) {
            if ($slot->intersects($potentialSlot)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Generates potential time slots within the specified window and duration.
     *
     * @param  \SlotEngine\TimeSlot  $window  The time window to generate slots within.
     * @param  int  $durationSeconds  The duration of the time slot in seconds.
     * @return \SlotEngine\TimeSlot[] The array of potential time slots.
     */
    private function generatePotentialSlots(TimeSlot $window, int $durationSeconds): array
    {
        $potentialSlots = [];
        $currentStart = $window->getStart();

        while ($currentStart->addSeconds($durationSeconds)->lte($window->getEnd())) {
            $potentialSlots[] = new TimeSlot($currentStart, $durationSeconds);
            $currentStart = $currentStart->copy()->addSeconds($durationSeconds);
        }

        return $potentialSlots;
    }

    /**
     * Sort the slots by duration in descending order.
     *
     * @param  array  $slots  The array of slots.
     * @return array The array of slots sorted by duration.
     */
    private function sortSlotsByDuration(array $slots): array
    {
        $slotsByDuration = $slots;
        usort($slotsByDuration, function (TimeSlot $slot1, TimeSlot $slot2) {
            return $slot2->compareDuration($slot1);
        });

        return $slotsByDuration;
    }

    public static function getName(): string
    {
        return 'firstfit';
    }
}
