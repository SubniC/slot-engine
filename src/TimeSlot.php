<?php

declare(strict_types=1);

namespace SlotEngine;

use SlotEngine\Enums\TimeSlotIntersectionType;
use SlotEngine\Interfaces\ITimeWindow;
use SlotEngine\Traits\ManipulableTimeWindow;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use InvalidArgumentException;
use JsonSerializable;
use Ramsey\Uuid\Uuid;

//TODO: Podemos crear una clase timepoint que herede de eesta y permita crear timeslots con duración 0

/**
 * Clase base que representa una ventana de tiempo de duración > 0 con inicio y fin.
 *
 * @SuppressWarnings(PHPMD.ElseExpression)
 */
final class TimeSlot implements ITimeWindow, JsonSerializable
{
    protected CarbonImmutable $start;

    protected CarbonImmutable $end;

    protected int $duration;

    protected string $id;

    protected string $hash;

    protected mixed $payload;

    protected array $tags;

    protected static array $overlapTypeTruthTable = [
        '11-1-1' => TimeSlotIntersectionType::START,
        '-1-111' => TimeSlotIntersectionType::END,
        '010-1' => TimeSlotIntersectionType::CONTAINS,
        '0-101' => TimeSlotIntersectionType::END,
        '-111-1' => TimeSlotIntersectionType::CONTAINS,
        '1-1-11' => TimeSlotIntersectionType::CONTAINED,
        '-1010' => TimeSlotIntersectionType::CONTAINS,
        '10-10' => TimeSlotIntersectionType::START,
        '0000' => TimeSlotIntersectionType::FULL,
    ];

    /**
     *  Statically initializes the time window with the specified start and duration.
     */
    public static function make(CarbonInterface $start, int $duration, array $tags = [], mixed $payload = null): TimeSlot
    {
        return new TimeSlot($start->toImmutable(), $duration, $tags, $payload);
    }

    /**
     * Initializes the time window with the specified start and duration.
     *
     * @param  CarbonImmutable  $start  The start time of the window.
     * @param  int  $duration  Duration in seconds; must be > 0.
     * @param  array  $tags  Array of string tags fot the timeslot
     * @param  mixed|null  $payload  Payload to add to the timeslot, may be anything. Will be lost on merge.
     */
    public function __construct(CarbonInterface $start, int $duration, array $tags = [], mixed $payload = null)
    {
        if ($duration <= 0) {
            throw new InvalidArgumentException('the time window duration must be grater than 0');
        }
        $this->start = $start->startOfSecond()->toImmutable();
        $this->end = $this->start->addSeconds($duration);
        $this->duration = $duration;
        $this->id = Uuid::uuid4()->toString();
        $this->payload = $payload;
        $this->tags = $this->mergeAndValidateTags($tags);
        $this->hash = hash(
            'sha256',
            $this->start->toIso8601String().$this->duration.implode('', $this->tags)
        );
    }

    /**
     * Get a unique identifier for the time window.
     *
     * @return string The unique identifier.
     */
    public function getId(): string
    {
        return $this->id;
    }

    /**
     * Returns the start time of the window.
     *
     * @return CarbonImmutable The start time.
     */
    public function getStart(): CarbonImmutable
    {
        return $this->start;
    }

    /**
     * Returns the end time of the window.
     *
     * @return CarbonImmutable The end time.
     */
    public function getEnd(): CarbonImmutable
    {
        return $this->end;
    }

    /**
     * Returns the duration of the window in seconds.
     *
     * @return int The duration of the window in seconds.
     */
    public function getDuration(): int
    {
        return $this->duration;
    }

    /**
     * Get a hash code for the time window.
     *
     * @return string The hash code.
     */
    public function getHash(): string
    {
        return $this->hash;
    }

    /**
     * Comprueba si el objeto TimeSlot actual es igual a otro objeto.
     *
     * @param  mixed  $other  El objeto a comparar.
     * @return bool True si los objetos son iguales, false en caso contrario.
     */
    public function equals(ITimeWindow $other): bool
    {
        return $this->hash === $other->getHash();
    }

    /**
     * Compara el inicio del objeto TimeSlot actual con otro objeto.
     *
     * @param  mixed  $other  El objeto a comparar.
     * @return int Un número negativo si el inicio del objeto actual es anterior al inicio del otro objeto,
     *             un número positivo si es posterior, o 0 si son iguales.
     */
    public function compareStart(ITimeWindow $other): int
    {
        return $this->start <=> $other->getStart();
    }

    public function compareEndWithStart(ITimeWindow $other): int
    {
        return $this->end <=> $other->getStart();
    }

    public function compareStartWithEnd(ITimeWindow $other): int
    {
        return $this->start <=> $other->getEnd();
    }

    /**
     * Compara el fin del objeto TimeSlot actual con otro objeto.
     *
     * @param  mixed  $other  El objeto a comparar.
     * @return int Un número negativo si el fin del objeto actual es anterior al fin del otro objeto,
     *             un número positivo si es posterior, o 0 si son iguales.
     */
    public function compareEnd(ITimeWindow $other): int
    {
        return $this->end <=> $other->getEnd();
    }

    /**
     * Compara la duración del objeto TimeSlot actual con otro objeto.
     *
     * @param  mixed  $other  El objeto a comparar.
     * @return int Un número negativo si la duración del objeto actual es menor que la duración del otro objeto,
     *             un número positivo si es mayor, o 0 si son iguales.
     */
    public function compareDuration(ITimeWindow $other): int
    {
        return $this->duration <=> $other->getDuration();
    }

    /**
     * Checks if the current TimeSlot object contains another TimeSlot.
     *
     * @param  TimeSlot  $other  The TimeSlot to check for containment.
     * @return bool True if the current TimeSlot contains the other TimeSlot, false otherwise.
     */
    public function contains(ITimeWindow $other): bool
    {
        // Compare the start timestamp of the other TimeSlot with the current start timestamp.
        // If the other start timestamp is equal or later, it is inside or after the current start.
        // Comparison is done using the compareStart() method, which returns a negative value if the
        // start is earlier, zero if they are equal, or a positive value if it is later.
        $startComparison = $this->compareStart($other);

        // Compare the end timestamp of the other TimeSlot with the current end timestamp.
        // If the other end timestamp is equal or earlier, it is inside or before the current end.
        // Comparison is done using the compareEnd() method, which returns a negative value if the
        // end is earlier, zero if they are equal, or a positive value if it is later.
        $endComparison = $this->compareEnd($other);

        // If the other start timestamp is equal or later, and the other end timestamp is equal or earlier,
        // it means the other TimeSlot is completely contained within the current one.
        // Return true in that case, otherwise return false.
        return $startComparison <= 0 && $endComparison >= 0;
    }

    /**
     * Checks if the current TimeSlot object overlaps with another TimeSlot object.
     *
     * @param  TimeSlot  $other  The TimeSlot object to compare.
     * @return bool True if the objects overlap, false otherwise.
     */
    public function intersects(ITimeWindow $other): bool
    {
        return ! ($this->compareEndWithStart($other) <= 0 || $other->compareEndWithStart($this) <= 0);
    }

    /**
     *  Determine if the current slot touches $other without intersection.
     */
    public function touches(ITimeWindow $other): bool
    {
        return $this->compareEndWithStart($other) === 0 || $other->compareEndWithStart($this) === 0;
    }

    /**
     * Determine if the current slot intersects or touches $other
     */
    public function intersectsOrTouches(ITimeWindow $other): bool
    {
        return $this->intersects($other) || $this->touches($other);
    }

    /**
     * Determines the overlap type between the current TimeSlot object and another TimeSlot object.
     *
     * @param  TimeSlot  $other  The TimeSlot object to compare.
     * @return TimeSlotIntersectionType The overlap type.
     */
    public function intersectType(ITimeWindow $other): TimeSlotIntersectionType
    {
        // This function only works with intersecting slots, if no intersection exists
        // the results are invalid thus return false.
        if (! $this->intersects($other)) {
            return TimeSlotIntersectionType::NONE;
        }

        $data = [];
        $data[] = $this->compareStart($other);
        $data[] = $this->compareEnd($other);
        $data[] = $other->compareStart($this);
        $data[] = $other->compareEnd($this);

        return self::$overlapTypeTruthTable[implode('', $data)];
    }

    /**
     * Returns the duration of overlap with another time slot.
     *
     * @param  TimeSlot  $otherSlot  The other time slot to compare.
     * @return int The duration of overlap in seconds.
     */
    public function intersectDuration(ITimeWindow $otherSlot): int
    {
        $overlapStart = max($this->start, $otherSlot->getStart());
        $overlapEnd = min($this->end, $otherSlot->getEnd());

        return max(0, $overlapEnd->getTimestamp() - $overlapStart->getTimestamp());
    }

    /**
     * Returns the distance between this time slot and another time slot.
     *
     * @param  TimeSlot  $otherSlot  The other time slot to compare.
     * @return int The distance in seconds.
     */
    public function distanceTo(ITimeWindow $otherSlot): int
    {
        if ($this->compareEndWithStart($otherSlot) === -1) {
            $distance = $otherSlot->getStart()->getTimestamp() - $this->end->getTimestamp();
        } elseif ($otherSlot->compareEndWithStart($this) === -1) {
            $distance = $this->start->getTimestamp() - $otherSlot->getEnd()->getTimestamp();
        } else {
            $distance = 0;
        }

        return $distance;
    }

    /**
     * Resizes the TimeSlot by specifying new start and end dates.
     *
     * @return TimeSlot The resized TimeSlot.
     */
    public function resize(ITimeWindow $window): TimeSlot
    {
        return new self(
            $window->getStart(),
            $window->getDuration(),
            $this->getTags(),
            $this->getPayload(),
        );
    }

    /**
     * Resizes the start time of the TimeSlot to a new value.
     *
     * @param  CarbonImmutable  $newStart  The new start time.
     * @return TimeSlot A new TimeSlot instance with the updated start time.
     *
     * @throws InvalidArgumentException If $newStart is greater than or equal to the current end time.
     */
    public function resizeStart(CarbonImmutable $newStart): TimeSlot
    {
        if ($newStart >= $this->end) {
            throw new InvalidArgumentException('The new start time must be earlier than the current end time.');
        }

        return new self(
            $newStart,
            $this->end->getTimestamp() - $newStart->getTimestamp(),
            $this->getTags(),
            $this->getPayload(),
        );
    }

    /**
     * Resizes the end time of the TimeSlot to a new value.
     *
     * @param  CarbonImmutable  $newEnd  The new end time.
     * @return TimeSlot A new TimeSlot instance with the updated end time.
     *
     * @throws InvalidArgumentException If $newEnd is earlier than or equal to the current start time.
     */
    public function resizeEnd(CarbonImmutable $newEnd): TimeSlot
    {
        if ($newEnd <= $this->start) {
            throw new InvalidArgumentException('The new end time must be later than the current start time.');
        }

        return new self(
            $this->start,
            $newEnd->getTimestamp() - $this->start->getTimestamp(),
            $this->getTags(),
            $this->getPayload(),
        );
    }

    /**
     * Returns a new TimeSlot expanded by `$leftSeconds` on its left edge
     * and `$rightSeconds` on its right edge. Tags and payload are preserved.
     * Negative paddings are rejected; both zero returns the same immutable instance.
     *
     * @param  int  $leftSeconds   Seconds to extend the slot on the left (start moves back).
     * @param  int  $rightSeconds  Seconds to extend the slot on the right (end moves forward).
     * @return TimeSlot The padded TimeSlot.
     *
     * @throws InvalidArgumentException If either padding is negative.
     */
    public function pad(int $leftSeconds, int $rightSeconds): TimeSlot
    {
        if ($leftSeconds < 0 || $rightSeconds < 0) {
            throw new InvalidArgumentException('Padding must be non-negative.');
        }
        if ($leftSeconds === 0 && $rightSeconds === 0) {
            return $this;
        }

        return new self(
            $this->start->subSeconds($leftSeconds),
            $this->duration + $leftSeconds + $rightSeconds,
            $this->tags,
            $this->payload,
        );
    }

    /**
     * Creates a copy of the current TimeSlot object.
     *
     * @return TimeSlot The copy of the current TimeSlot object.
     */
    public function copy(): TimeSlot
    {
        return new self(
            $this->start->copy(),
            $this->duration,
            $this->getTags(),
            $this->getPayload(),
        );
    }

    /**
     * Merges the current TimeSlot object with another TimeSlot object.
     *
     * @param  TimeSlot  $other  The TimeSlot object to merge.
     * @return TimeSlot|false|ManipulableTimeWindow The merged TimeSlot object, or false if there is no overlap.
     */
    public function merge(ITimeWindow $other): self|false
    {
        if (! $this->intersectsOrTouches($other)) {
            return false;
        }

        $start = min($this->start, $other->getStart());
        $end = max($this->end, $other->getEnd());
        $duration = $end->getTimestamp() - $start->getTimestamp();
        $tags = array_merge($this->tags, $other->getTags());

        //TODO: No mergeamos las payload en esta operación, ¿es correcto?
        return new self(
            $start,
            $duration,
            $tags,
        );
    }

    public function fitIn(ITimeWindow $frame): TimeSlot|false
    {
        // Calculate the intersection
        $intersectType = $frame->intersectType($this);
        // If no intersection present, return false, we cant add a slot that does not intersect the bag window
        if ($intersectType === TimeSlotIntersectionType::NONE) {
            return false;
        }

        // Ok, there is some intersection, let's see if we need to do something
        return match ($intersectType) {
            // The intersection is at the END, that means the slot overflows window at the end but not at the begging,
            // so we need to trim the end.
            TimeSlotIntersectionType::END => $this->resizeEnd($frame->getEnd()),
            // Now is the opposite, the slot is starting before the window and ending inside the window,
            // trim the begging of the slot.
            TimeSlotIntersectionType::START => $this->resizeStart($frame->getStart()),
            // Not the slot is bigger than the window and the window is contained in the slot so we need to resize
            // the slot to the size of the window.
            TimeSlotIntersectionType::CONTAINED => $this->resize($frame),
            // Any other case, like EXACT or CONTAINS are valid because the slot is contained on the window thus it can
            // be added normally.
            default => $this,
        };
    }

    /**
     * Cuts the current TimeSlot based on another TimeSlot, removing the overlapping part.
     *
     * @param  TimeSlot  $cutter  The TimeSlot to use as a cutter.
     * @return array|false An array containing the cut TimeSlot(s) or an empty array if no overlap.
     */
    public function cutWith(ITimeWindow $cutter): array|false
    {
        // Check if the TimeSlots intersect.
        if ($this->intersects($cutter)) {
            $result = [];
            // Calculate the intersection.
            $intersectStart = max($this->start, $cutter->getStart());
            $intersectEnd = min($this->end, $cutter->getEnd());

            // Check if there's a part before the intersection.
            if ($this->start < $intersectStart) {
                $result[] = new self(
                    $this->start,
                    $intersectStart->getTimestamp() - $this->start->getTimestamp(),
                    $this->getTags(),
                    $this->getPayload(),
                );
            }

            // Check if there's a part after the intersection.
            if ($this->end > $intersectEnd) {
                $result[] = new self(
                    $intersectEnd,
                    $this->end->getTimestamp() - $intersectEnd->getTimestamp(),
                    $this->getTags(),
                    $this->getPayload(),
                );
            }

            return $result;
        }

        return false;

    }

    /**
     * Return the slot associated payload
     *
     * @return mixed Any available payload or null
     */
    public function getPayload(): mixed
    {
        return $this->payload;
    }

    /**
     *  Return the slot associated tags
     */
    public function getTags(): array
    {
        return $this->tags;
    }

    /**
     * Check if the TimeSlot contains the given tag
     */
    public function hasTag(string $tag): bool
    {
        return in_array($tag, $this->tags, true);
    }

    /**
     * Specify data which should be serialized to JSON
     */
    public function jsonSerialize(): array
    {
        return [
            'id' => $this->getId(),
            'start' => $this->start->format('Y-m-d H:i:s'),
            'end' => $this->end->format('Y-m-d H:i:s'),
            'duration' => $this->duration,
        ];
    }

    /**
     * Returns a string representation of the TimeSlot object.
     *
     * @return string The string representation of the TimeSlot object.
     */
    public function __toString(): string
    {

        // Format the start time as a string in the format 'Y-m-d H:i:s'
        $start = $this->start->format('Y-m-d H:i:s');

        // Format the end time as a string in the format 'Y-m-d H:i:s'
        $end = $this->end->format('Y-m-d H:i:s');

        // Get the duration of the TimeSlot
        $duration = $this->duration;

        $hasPayload = $this->payload ? 'YES' : 'NO';

        // Create and return the string representation of the TimeSlot
        return "from $start to $end for $duration seconds payload: ".$hasPayload.' tags: ['.implode(', ', $this->tags).']';
    }

    /**
     * Merges, validates, and filters the provided tags arrays.
     *
     * - Merges multiple tags arrays into one.
     * - Ensures all elements in merged $tags are strings.
     * - Filters out duplicate values.
     *
     * @param  array  ...$tags  The arrays of tags to merge, validate, and filter.
     * @return array The validated and filtered array of tags.
     *
     * @throws InvalidArgumentException If any element in merged $tags is not a string.
     */
    private function mergeAndValidateTags(array ...$tags): array
    {
        // Merge all tags arrays into one
        $mergedTags = array_merge(...$tags);

        // Check if all elements are strings
        $allStrings = array_filter($mergedTags, 'is_string');
        if (count($allStrings) !== count($mergedTags)) {
            throw new InvalidArgumentException('All elements in merged tags must be strings.');
        }

        // Filter out duplicates
        return array_unique($mergedTags);
    }
}
