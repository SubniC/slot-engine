<?php

declare(strict_types=1);

namespace SlotEngine\Interfaces;

use SlotEngine\Enums\TimeSlotIntersectionType;
use Carbon\CarbonImmutable;

//TODO: Deberiamos reducir esta interface

/**
 * Interface ITimeWindow
 *
 * This interface defines a contract to represent a time window with a start and end time.
 * It provides methods for manipulating and comparing time windows.
 */
interface ITimeWindow
{
    /**
     * Get a unique identifier for the time window.
     *
     * @return string The unique identifier.
     */
    public function getId(): string;

    /**
     * Get the start date and time of the time window.
     *
     * @return CarbonImmutable The start date and time.
     */
    public function getStart(): CarbonImmutable;

    /**
     * Get the end date and time of the time window.
     *
     * @return CarbonImmutable The end date and time.
     */
    public function getEnd(): CarbonImmutable;

    /**
     * Get the duration in seconds of the time window.
     *
     * @return int The duration in seconds.
     */
    public function getDuration(): int;

    /**
     * Create a copy of the current time window.
     *
     * @return ITimeWindow The copy of the time window.
     */
    public function copy(): ITimeWindow;

    /**
     * Compare the current time window with another time window to check if they are equal.
     *
     * @param  ITimeWindow  $other  The other time window to compare.
     * @return bool true if the time windows are equal, false otherwise.
     */
    public function equals(ITimeWindow $other): bool;

    /**
     * Compare the start date and time of the current time window with another time window.
     *
     * @param  ITimeWindow  $other  The other time window to compare.
     * @return int A negative value if the start date is earlier, 0 if they are equal, or a positive value if it is later.
     */
    public function compareStart(ITimeWindow $other): int;

    /**
     * Compare the end date and time of the current time window with another time window.
     *
     * @param  ITimeWindow  $other  The other time window to compare.
     * @return int A negative value if the end date is earlier, 0 if they are equal, or a positive value if it is later.
     */
    public function compareEnd(ITimeWindow $other): int;

    /**
     * Compare the duration of the current time window with another time window.
     *
     * @param  ITimeWindow  $other  The other time window to compare.
     * @return int A negative value if the duration is shorter, 0 if they have the same duration, or a positive value if it is longer.
     */
    public function compareDuration(ITimeWindow $other): int;

    /**
     * Check if the current time window intersects with another time window.
     *
     * @param  ITimeWindow  $other  The other time window to check.
     * @return bool true if they intersect, false otherwise.
     */
    public function intersects(ITimeWindow $other): bool;

    /**
     * Check if the current time window contains another time window.
     *
     * @param  ITimeWindow  $other  The other time window to check.
     * @return bool true if it contains the other time window, false otherwise.
     */
    public function contains(ITimeWindow $other): bool;

    /**
     * Merge the current time window with another time window.
     *
     * @param  ITimeWindow  $other  The other time window to merge.
     * @return ITimeWindow|false The merged time window or false if they cannot be merged.
     */
    public function merge(ITimeWindow $other): ITimeWindow|false;

    /**
     * Get a hash code for the time window.
     *
     * @return string The hash code.
     */
    public function getHash(): string;

    /**
     * Compare the end date of the current time window with the start date of another time window.
     *
     * @param  ITimeWindow  $other  The other time window to compare.
     * @return int A negative value if the end date is earlier than the start date, 0 if they are equal, or a positive value if it is later.
     */
    public function compareEndWithStart(ITimeWindow $other): int;

    /**
     * Compare the start date of the current time window with the end date of another time window.
     *
     * @param  ITimeWindow  $other  The other time window to compare.
     * @return int A negative value if the start date is earlier than the end date, 0 if they are equal, or a positive value if it is later.
     */
    public function compareStartWithEnd(ITimeWindow $other): int;

    /**
     * Check if the current time window touches (has common boundaries) with another time window.
     *
     * @param  ITimeWindow  $other  The other time window to check.
     * @return bool true if they touch, false otherwise.
     */
    public function touches(ITimeWindow $other): bool;

    /**
     * Check if the current time window intersects or touches another time window.
     *
     * @param  ITimeWindow  $other  The other time window to check.
     * @return bool true if they intersect or touch, false otherwise.
     */
    public function intersectsOrTouches(ITimeWindow $other): bool;

    /**
     * Get the type of intersection between the current time window and another time window.
     *
     * @param  ITimeWindow  $other  The other time window to check.
     * @return TimeSlotIntersectionType The type of intersection.
     */
    public function intersectType(ITimeWindow $other): TimeSlotIntersectionType;

    /**
     * Get the duration of intersection between the current time window and another time window.
     *
     * @param  ITimeWindow  $otherSlot  The other time window to check.
     * @return int The duration of intersection in seconds.
     */
    public function intersectDuration(ITimeWindow $otherSlot): int;

    /**
     * Calculate the distance in seconds between the current time window and another time window.
     *
     * @param  ITimeWindow  $otherSlot  The other time window to calculate the distance to.
     * @return int The distance in seconds.
     */
    public function distanceTo(ITimeWindow $otherSlot): int;

    /**
     * Resize the current time window to fit within another time window.
     *
     * @param  ITimeWindow  $frame  The time window to fit within.
     * @return ITimeWindow|false The resized time window or false if it cannot be resized to fit.
     */
    public function resize(ITimeWindow $frame): ITimeWindow|false;

    /**
     * Resize the start date and time of the current time window.
     *
     * @param  CarbonImmutable  $newStart  The new start date and time.
     * @return ITimeWindow The resized time window.
     */
    public function resizeStart(CarbonImmutable $newStart): ITimeWindow;

    /**
     * Resize the end date and time of the current time window.
     *
     * @param  CarbonImmutable  $newEnd  The new end date and time.
     * @return ITimeWindow The resized time window.
     */
    public function resizeEnd(CarbonImmutable $newEnd): self;

    /**
     * Fit the current time window within another time window, adjusting the start and end if necessary.
     *
     * @param  ITimeWindow  $frame  The time window to fit within.
     * @return ITimeWindow|false The fitted time window or false if it cannot be fitted.
     */
    public function fitIn(ITimeWindow $frame): ITimeWindow|false;

    /**
     * Cut the current time window with another time window, resulting in zero or more new time windows.
     *
     * @param  ITimeWindow  $cutter  The time window to cut with.
     * @return array|false An array of new time windows or false if no cut occurs.
     */
    public function cutWith(ITimeWindow $cutter): array|false;

    /**
     * Get the payload associated with the time window.
     *
     * @return mixed The payload data.
     */
    public function getPayload(): mixed;

    /**
     * Get the tags associated with the time window.
     *
     * @return array An array of tags.
     */
    public function getTags(): array;

    /**
     * Check if the time window has a specific tag.
     *
     * @param  string  $tag  The tag to check.
     * @return bool true if the time window has the tag, false otherwise.
     */
    public function hasTag(string $tag): bool;
}
