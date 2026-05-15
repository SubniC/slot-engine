<?php

declare(strict_types=1);

namespace SlotEngine\Interfaces;

use SlotEngine\TimeSlot;

/**
 * Interface SchedulingAlgorithmInterface
 *
 * This interface defines methods that must be implemented by scheduling algorithms.
 */
interface SchedulingAlgorithmInterface
{
    /**
     * Get the name of the scheduling algorithm.
     *
     * @return string The name of the algorithm.
     */
    public static function getName(): string;

    /**
     * Get the next available time slot based on the scheduling algorithm.
     *
     * @param  array  $slots  The list of existing time slots.
     * @param  TimeSlot  $window  The time window within which to find the slot.
     * @param  int  $durationSeconds  The desired duration of the slot in seconds.
     * @param  array|null  $extra_arguments  Additional arguments for the algorithm (optional).
     * @return ITimeWindow|null The next available time slot or null if none is found.
     */
    public function getNextSlot(array $slots, TimeSlot $window, int $durationSeconds, ?array $extra_arguments = null): ?ITimeWindow;

    /**
     * Get an array of next available time slots based on the scheduling algorithm.
     *
     * @param  array  $slots  The list of existing time slots.
     * @param  TimeSlot  $window  The time window within which to find the slots.
     * @param  int  $durationSeconds  The desired duration of each slot in seconds.
     * @param  int  $amount  The number of slots to find.
     * @param  array|null  $extra_arguments  Additional arguments for the algorithm (optional).
     * @return array An array of next available time slots.
     */
    public function getNextSlots(array $slots, TimeSlot $window, int $durationSeconds, int $amount = 1, ?array $extra_arguments = null): array;
}
