<?php

declare(strict_types=1);

namespace SlotEngine\Interfaces;

use ArrayAccess;
use Carbon\CarbonInterface;
use Countable;
use IteratorAggregate;
use JsonSerializable;

/**
 * Interface ISlotBag
 *
 * This interface defines a contract to represent a collection of time slots.
 * It provides methods for manipulating and managing time slots within the bag.
 */
interface ISlotBag extends ArrayAccess, Countable, IteratorAggregate, JsonSerializable
{
    /**
     * Create a SlotBag instance from a list of time slots.
     *
     * @param  array  $slotList  The list of time slots.
     * @return static|null The SlotBag instance or null if unable to create.
     */
    public static function fromSlotList(array $slotList): ?static;

    /**
     * Create a new SlotBag with a specified start and end time window.
     *
     * @param  CarbonInterface  $start  The start time of the window.
     * @param  CarbonInterface  $end  The end time of the window.
     * @return static The new SlotBag instance.
     */
    public static function make(CarbonInterface $start, CarbonInterface $end): static;

    /**
     * Remove multiple time slots from the SlotBag.
     *
     * @param  array  $slots  The array of time slots to remove.
     * @return bool true if removal was successful, false otherwise.
     */
    public function removeMany(array $slots): bool;

    /**
     * Check if the current SlotBag has the same time slots as another SlotBag.
     *
     * @param  ISlotBag  $other  The other SlotBag to compare.
     * @return bool true if they have the same time slots, false otherwise.
     */
    public function hasSameSlots(ISlotBag $other): bool;

    /**
     * Check if the current SlotBag is equal to another SlotBag.
     *
     * @param  ISlotBag  $other  The other SlotBag to compare.
     * @return bool true if they are equal, false otherwise.
     */
    public function equals(ISlotBag $other): bool;

    /**
     * Calculate a hash code for the current SlotBag.
     *
     * @return string The hash code.
     */
    public function calculateHash(): string;

    /**
     * Get the total duration of the time window for the SlotBag in seconds.
     *
     * @return int The total duration in seconds.
     */
    public function getWindowTotalDuration(): int;

    /**
     * Get the assigned time within the SlotBag in seconds.
     *
     * @return int The assigned time in seconds.
     */
    public function getAssignedTime(): int;

    /**
     * Get the usage percentage of the SlotBag.
     *
     * @return int The usage percentage.
     */
    public function getUsagePercent(): int;

    /**
     * Add a single time slot to the SlotBag.
     *
     * @param  ITimeWindow  $slot  The time slot to add.
     * @return bool true if addition was successful, false otherwise.
     */
    public function addOne(ITimeWindow $slot): bool;

    /**
     * Add multiple time slots to the SlotBag.
     *
     * @param  array  $slots  The array of time slots to add.
     * @return bool true if addition was successful, false otherwise.
     */
    public function addMany(array $slots): bool;

    /**
     * Add a single time slot to the SlotBag even if it partially overlaps with existing slots.
     *
     * @param  ITimeWindow  $slot  The time slot to add.
     * @return bool true if addition was successful, false otherwise.
     */
    public function addOneEvenPartially(ITimeWindow $slot): bool;

    /**
     * Add multiple time slots to the SlotBag even if they partially overlap with existing slots.
     *
     * @param  array  $slots  The array of time slots to add.
     * @return bool true if addition was successful, false otherwise.
     */
    public function addManyEvenPartially(array $slots): bool;

    /**
     * Remove a single time slot from the SlotBag.
     *
     * @param  ITimeWindow  $slot  The time slot to remove.
     * @return bool true if removal was successful, false otherwise.
     */
    public function removeOne(ITimeWindow $slot): bool;

    /**
     * Cut the SlotBag with a time window, removing overlapping portions.
     *
     * @param  ITimeWindow  $cutter  The time window to cut with.
     * @return bool true if cutting was successful, false otherwise.
     */
    public function cut(ITimeWindow $cutter): bool;

    /**
     * Get the unique identifier for the SlotBag.
     *
     * @return string The unique identifier.
     */
    public function getId(): string;

    /**
     * Get the time window associated with the SlotBag.
     *
     * @return ITimeWindow The time window.
     */
    public function getWindow(): ITimeWindow;

    /**
     * Get the array of time slots within the SlotBag.
     *
     * @return array The array of time slots.
     */
    public function getSlots(): array;

    /**
     * Check if the SlotBag contains a specific time slot.
     *
     * @param  ITimeWindow  $slot  The time slot to check.
     * @return bool true if the SlotBag contains the time slot, false otherwise.
     */
    public function contains(ITimeWindow $slot): bool;

    /**
     * Split the SlotBag into multiple time slots with a specified duration.
     *
     * @param  int  $duration  The duration in seconds.
     * @return array|false An array of new time slots or false if no split occurs.
     */
    public function split(int $duration): array|false;

    /**
     * Check if a time slot is available within the SlotBag.
     *
     * @param  ITimeWindow  $slot  The time slot to check.
     * @return bool true if the time slot is available, false otherwise.
     */
    public function isAvailable(ITimeWindow $slot): bool;

    /**
     * Get the first time slot from the SlotBag that intersects with a specified time slot.
     *
     * @param  ITimeWindow  $slot  The time slot to check for intersection.
     * @return ITimeWindow|null The first intersecting time slot or null if none is found.
     */
    public function getFirstIntersectingWith(ITimeWindow $slot): ?ITimeWindow;
}
