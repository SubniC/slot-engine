<?php

declare(strict_types=1);

namespace SlotEngine;

use SlotEngine\Interfaces\ISlotBag;
use SlotEngine\Interfaces\ITimeWindow;
use BadMethodCallException;
use Carbon\CarbonInterface;
use Exception;
use Generator;
use InvalidArgumentException;
use Ramsey\Uuid\Uuid;

/**
 * Class AbstractSlotBag
 * Represents a collection of time slots within a time window.
 *
 * @SuppressWarnings(PHPMD.ElseExpression)
 *
 * @version 1.5.0
 */
abstract class AbstractSlotBag implements ISlotBag
{
    /** @var ITimeWindow[] The collection of time slots. */
    protected array $slots;

    /** @var ITimeWindow The time window for the slot bag. */
    protected ITimeWindow $window;

    /** @var string The UUID for the slot bag. */
    private string $id;

    protected int $assignedTime = 0;

    // TODO: Estos tres metodos estaticos estoy por eliminarlos, en la operativa normal se hace con el SlotEngine o creando manualmente
    //  los objetos...
    //  Toda esta funcionalidad la ofrece tambien el SlotEngine

    /**
     * Statically create ISlotBag instances
     */
    public static function make(CarbonInterface $start, CarbonInterface $end): static
    {
        return new static(new TimeSlot($start->toImmutable(), (int) abs($end->diffInSeconds($start))));
    }

    /**
     * SlotBag constructor from array.
     *
     * @param  ITimeWindow[]  $slotList  The array of slots to create the bag.
     */
    public static function fromSlotList(array $slotList): ?static
    {
        //TODO: REVISAR

        if (! $slotList) {
            return null;
        }

        // Sort the slot list based on the start time of the slots in ascending order
        usort($slotList, static function (ITimeWindow $a, ITimeWindow $b) {
            return $a->compareStart($b);
        });

        // Get the earliest start time and latest end time from the slot list
        $earliestStart = $slotList[0]->getStart();
        $latestEnd = $slotList[count($slotList) - 1]->getEnd();

        // Create the time window for the slot bag based on the earliest start and latest end times
        $window = new TimeSlot($earliestStart, (int) abs($latestEnd->diffInSeconds($earliestStart)));

        // Create a new instance of the slot bag
        $slotBag = new static($window);

        // Add the slots from the slot list to the slot bag
        $slotBag->addMany($slotList);

        return $slotBag;
    }

    /**
     * SlotBag constructor.
     *
     * @param  TimeSlot  $window  The time window for the slot bag.
     */
    final public function __construct(ITimeWindow $window)
    {
        $this->window = $window;
        $this->slots = [];
        $this->id = Uuid::uuid4()->toString();
    }

    /**
     * Adds multiple time slots to the calendar.
     *
     * @param  TimeSlot[]  $slots  The time slots to add.
     * @return bool True if at least one of the slots was added successfully, false otherwise.
     */
    public function addMany(array $slots): bool
    {
        $anyAdded = false;
        foreach ($slots as $slot) {
            $anyAdded = $this->addOne($slot) || $anyAdded;
        }

        return $anyAdded;
    }

    /**
     * Removes multiple time slots from the calendar.
     *
     * @param  TimeSlot[]  $slots  The time slots to add.
     * @return bool True if at least one of the slots was removed successfully, false otherwise.
     */
    public function removeMany(array $slots): bool
    {
        $anyRemoved = false;
        foreach ($slots as $slot) {
            $anyRemoved = $this->removeOne($slot) || $anyRemoved;
        }

        return $anyRemoved;
    }

    /**
     * Add a single time slot to the SlotBag.
     *
     * Este metodo es un "template" y no puede ser modificado por herencia, las clases hijas deben implementar "add()"
     *
     * @param  ITimeWindow  $slot  The time slot to add.
     * @return bool true if addition was successful, false otherwise.
     */
    final public function addOne(ITimeWindow $slot): bool
    {
        if ($this->add($slot)) {
            $this->assignedTime += $slot->getDuration();

            return true;
        }

        return false;
    }

    /**
     * Adds a time slot to the collection, even if it is only partially contained in the slot window. In this case, the slot is split to fit into the window.
     *
     * @param  TimeSlot  $slot  The time slot to add.
     * @return bool True if the slot was added successfully, false otherwise.
     */
    public function addOneEvenPartially(ITimeWindow $slot): bool
    {
        if (! ($slot_fit = $slot->fitIn($this->window))) {
            return false;
        }

        return $this->addOne($slot_fit);
    }

    /**
     * Add multiple time slots to the SlotBag even if they partially overlap with existing slots.
     *
     * @param  array  $slots  The array of time slots to add.
     * @return bool true if addition was successful, false otherwise.
     */
    public function addManyEvenPartially(array $slots): bool
    {
        $anyAdded = false;
        foreach ($slots as $slot) {
            $anyAdded = $this->addOneEvenPartially($slot) || $anyAdded;
        }

        return $anyAdded;
    }

    // Este metodo es un "template" y no puede ser modificado por herencia, las clases hijas deben implementar "remove()"

    /**
     * Remove a single time slot from the SlotBag.
     *
     * @param  ITimeWindow  $slot  The time slot to remove.
     * @return bool true if removal was successful, false otherwise.
     */
    final public function removeOne(ITimeWindow $slot): bool
    {
        if ($this->remove($slot)) {
            //TODO: Revisar,e sto no es correcto en los cortes ni el los removes parciales de las merges!
            //HAcer un test que lo confirme!
            $this->assignedTime -= $slot->getDuration();

            return true;
        }

        return false;
    }

    /**
     * Method that implements the addition logic on the child classes,
     * called by the addOne teplate method
     */
    abstract protected function add(ITimeWindow $slot): bool;

    /**
     *  Method that implements the removind logic on the child classes,
     *  called by the removeOne teplate method
     *
     * @param  TimeSlot  $slot  The time slot to remove.
     * @return bool True if the slot was removed successfully, false otherwise.
     */
    abstract protected function remove(ITimeWindow $slot): bool;

    /**
     * Cut the SlotBag with a time window, removing overlapping portions.
     *
     * @param  ITimeWindow  $cutter  The time window to cut with.
     * @return bool true if cutting was successful, false otherwise.
     */
    public function cut(ITimeWindow $cutter): bool
    {
        // If the window has no intersection with the bag window, it cant be removed
        // and the space it represents is not available on the slotbag.
        if (! $this->window->intersects($cutter)) {
            return false;
        }

        // If slot is found "as is"?
        $index = $this->findIndex($cutter);
        // if so, remove it and return.
        if ($index != -1) {
            array_splice($this->slots, $index, 1);
            $this->assignedTime -= $cutter->getDuration();

            return true;
        }

        // Try to obtain the index of the first slot intersecting
        // the one we want to remove
        $index = $this->findIntersectionIndex($cutter);
        if ($index === -1) {
            // If the slot to be removed is not intersecting anything in the slotbag,
            // it does not exist so is already "removed".
            return false;
        }

        // At this point we have a slot intersecting the one we want to delete, start "cutting"
        // the slots in the bag from this one until a slot is not intersecting the cutter (slot to be removed).
        while ($index < count($this->slots)) {
            $currentSlot = $this->slots[$index];
            // Try to cut the current slot with the cutter, if the current and the slot are not intersecting
            // cutWith() will return false, if currentSlot is contained into $cutter it will return [] and
            // if slot intersect partially current slot it will return one or two slot with remaining of the
            // cutting operation.
            if (($fragments = $currentSlot->cutWith($cutter)) !== false) {
                array_splice($this->slots, $index, max(1, count($fragments)), $fragments);
                // If we have the $currentSlot have been deleted.
                if (empty($fragments)) {
                    //go back one on the current index.
                    $index--;
                }
                $this->assignedTime -= $currentSlot->getDuration();
                $this->assignedTime += array_reduce($fragments, fn (int $carry, ITimeWindow $item) => $carry + $item->getDuration(), 0);
            } else {
                // Exit the loop if no overlap with the next slot
                break;
            }
            $index++;
        }

        return true;
    }

    /**
     * Returns the number of time slots in the collection.
     *
     * @return int The number of time slots.
     */
    public function count(): int
    {
        return count($this->slots);
    }

    /**
     * Returns the time slots in the collection.
     *
     * @return ITimeWindow[] The time slots in the collection.
     */
    public function getSlots(): array
    {
        return $this->slots;
    }

    /**
     * Get the time window associated with the SlotBag.
     *
     * @return ITimeWindow The time window.
     */
    public function getWindow(): ITimeWindow
    {
        return $this->window;
    }

    /**
     * Checks if a time slot exists in the collection.
     *
     * @param  TimeSlot  $slot  The time slot to check.
     * @return bool True if the slot exists, false otherwise.
     */
    public function contains(ITimeWindow $slot): bool
    {
        $left = 0;
        $right = count($this->slots) - 1;

        while ($left <= $right) {
            $mid = (int) (($left + $right) / 2);
            $existingSlot = $this->slots[$mid];

            if ($existingSlot->equals($slot)) {
                return true;
            } elseif ($existingSlot->compareStart($slot) <= 0) {
                $left = $mid + 1;
            } else {
                $right = $mid - 1;
            }
        }

        return false;
    }

    /**
     * Checks if a time slot is available for booking.
     *
     * @param  TimeSlot  $slot  The time slot to check.
     * @return bool True if the slot is available, false otherwise.
     */
    public function isAvailable(ITimeWindow $slot): bool
    {
        return $this->findIntersectionIndex($slot, false) === -1;
    }

    /**
     * Get the first time slot from the SlotBag that intersects with a specified time slot.
     *
     * @param  ITimeWindow  $slot  The time slot to check for intersection.
     * @return ITimeWindow|null The first intersecting time slot or null if none is found.
     */
    public function getFirstIntersectingWith(ITimeWindow $slot): ?ITimeWindow
    {
        $intersection_index = $this->findIntersectionIndex($slot);

        return $intersection_index === -1 ? null : $this->slots[$intersection_index];
    }

    /**
     * Finds the index of a time slot in the given array using binary search.
     *
     * @param  TimeSlot  $slot  The time slot to find.
     * @return int The index of the time slot if found, -1 otherwise.
     */
    protected function findIndex(ITimeWindow $slot): int
    {
        $left = 0;
        $right = count($this->slots) - 1;

        while ($left <= $right) {
            $mid = (int) (($left + $right) / 2);
            $existingSlot = $this->slots[$mid];

            if ($existingSlot->equals($slot)) {
                return $mid;
            } elseif ($existingSlot->compareStart($slot) < 0) {
                $left = $mid + 1;
            } else {
                $right = $mid - 1;
            }
        }

        return -1;
    }

    /**
     * Finds the index to insert a TimeSlot keeping the list order.
     *
     * @param  TimeSlot  $slot  The time slot to find.
     * @return int The index of the place to insert the timeslot
     */
    protected function findInsertionIndex(ITimeWindow $slot): int
    {
        $left = 0;
        $right = count($this->slots);

        while ($left < $right) {
            $mid = (int) (($left + $right) / 2);
            $existingSlot = $this->slots[$mid];

            if ($existingSlot->compareStart($slot) < 0) {
                $left = $mid + 1;
            } else {
                $right = $mid;
            }
        }

        return $left;
    }

    /**
     * Internal method to find the slots on the bag intersecting the given one.
     * If $findFirst is true it will return the first slot in the bag that intersects.
     * If $findFirst is false it will return the first intersecting slot it finds.
     *
     * @param  ITimeWindow  $slot  The target slot
     * @param  bool  $findFirst  $true find teh first in bag, else return the first found.
     * @return int Slot index on the bag or -1 if no slot intersects
     */
    protected function findIntersectionIndex(ITimeWindow $slot, bool $findFirst = true): int
    {
        $left = 0;
        $right = count($this) - 1;
        // Primera busqueda binaria para encontrar algun slot que intersecte
        while ($left <= $right) {
            $mid = (int) (($left + $right) / 2);
            $existingSlot = $this->slots[$mid];
            if ($slot->intersects($existingSlot)) {
                if ($findFirst) {
                    $rightSecondSearch = $mid;
                    $leftSecondSearch = 0;
                    // Segunda busqueda binaria regresiva para encontrar el PRIMER slot que intersecta.
                    while ($leftSecondSearch <= $rightSecondSearch) {
                        $midSecondSearch = (int) (($leftSecondSearch + $rightSecondSearch) / 2);
                        $currentSlot = $this->slots[$midSecondSearch];
                        if ($slot->intersects($currentSlot)) {
                            $mid = $midSecondSearch;
                        }
                        $rightSecondSearch = $midSecondSearch - 1;
                    }
                }

                return $mid;
            } elseif ($slot->compareStart($existingSlot) < 0) {
                $right = $mid - 1;
            } else {
                $left = $mid + 1;
            }
        }

        return -1;
    }

    /**
     * Checks if the slot bag has the same slots as another slot bag.
     *
     * @param  ISlotBag  $other  The other slot bag to compare.
     * @return bool True if the slot bags have the same slots, false otherwise.
     */
    public function hasSameSlots(ISlotBag $other): bool
    {
        // Check if the slot bags have the same number of slots
        if ($this->count() !== $other->count()) {
            return false;
        }

        // Check if the slots in both bags are the same
        foreach ($this->slots as $index => $slot) {
            if (! $slot->equals($other[$index])) {
                return false;
            }
        }

        return true;
    }

    /**
     * Checks if the slot bag is equal to another slot bag.
     *
     * @param  ISlotBag  $other  The other slot bag to compare.
     * @return bool True if the slot bags are equal, false otherwise.
     */
    public function equals(ISlotBag $other): bool
    {
        // Check if the slot bags have the same time window
        if (! $this->window->equals($other->getWindow())) {
            return false;
        }

        // Check if the slot bags have the same slots
        return $this->hasSameSlots($other);
    }

    /**
     * Returns a new SlotBag of the same concrete type and same window
     * in which every slot has been padded by `$leftSeconds` on its left edge
     * and `$rightSeconds` on its right edge.
     *
     * Slots whose padded version overflows the bag's window are clipped to fit
     * (using {@see AbstractSlotBag::addOneEvenPartially()}). On `MergedSlotBag`,
     * padded slots that overlap or touch will fuse automatically as usual.
     *
     * @param  int  $leftSeconds   Seconds of padding on the left edge of every slot.
     * @param  int  $rightSeconds  Seconds of padding on the right edge of every slot.
     * @return static A new bag with the padded (and possibly clipped/merged) slots.
     *
     * @throws InvalidArgumentException If either padding is negative.
     */
    public function pad(int $leftSeconds, int $rightSeconds): static
    {
        if ($leftSeconds < 0 || $rightSeconds < 0) {
            throw new InvalidArgumentException('Padding must be non-negative.');
        }

        $copy = new static($this->window);
        if ($leftSeconds === 0 && $rightSeconds === 0) {
            foreach ($this->slots as $slot) {
                $copy->addOne($slot);
            }

            return $copy;
        }

        foreach ($this->slots as $slot) {
            // ITimeWindow does not declare pad() — only TimeSlot implements it today.
            // Guard against future implementations that may not support padding.
            if (! method_exists($slot, 'pad')) {
                $copy->addOne($slot);

                continue;
            }
            $padded = $slot->pad($leftSeconds, $rightSeconds);
            $copy->addOneEvenPartially($padded);
        }

        return $copy;
    }

    //TODO: Este metodo creo que sobra, todavía si se le pasara un TS y devolviera una bolsa con window igual a ese
    // ts y los slots podria tener sentido, pero así por tiempo creo que no va a ser util nunca...
    /**
     * Splits the slot bag into multiple slot bags based on the provided duration.
     *
     * @param  int  $duration  The duration for each split slot.
     * @return array An array of split slot bags, or false if the requested duration is greater than the total duration of the slot bag.
     *
     * @throws Exception
     */
    public function split(int $duration): array
    {
        $totalDuration = $this->window->getDuration();

        // Ensure that the requested split duration is less than or equal to the total duration of the slot.
        if ($duration > $totalDuration) {
            throw new InvalidArgumentException('Requested duration is greater than total duration');
        }

        $splitSlotBags = [];
        $start = $this->window->getStart();
        $end = $this->window->getEnd();

        while ($start < $end) {
            $splitEnd = min($start->addSeconds($duration), $end);

            // Create a new TimeSlot for the split slot.
            $splitWindow = new TimeSlot($start, $duration);
            $splitBag = new static($splitWindow);

            foreach ($this->slots as $slot) {

                if (! ($fittedSlot = $slot->fitIn($splitWindow))) {
                    continue;
                }
                $splitBag->addOne($fittedSlot);
            }
            $splitSlotBags[] = $splitBag;
            // Move the start point to the end of the last split slot for the next iteration.
            $start = $splitEnd;
        }

        return $splitSlotBags;
    }

    /**
     * Calculates the hash value for the TimeSlot object.
     *
     * @return string The hash value.
     */
    public function calculateHash(): string
    {
        // Get the hash value of the TimeSlot window
        $data = [];
        $data[] = $this->window->getHash();

        // Iterate over each slot in the TimeSlot collection
        foreach ($this->slots as $slot) {
            // Concatenate the hash value of each slot to the data
            $data[] = $slot->getHash();
        }

        // Calculate the SHA-256 hash of the data and return it
        return hash('sha256', implode('', $data));
    }

    /**
     * Get the unique identifier for the SlotBag.
     *
     * @return string The unique identifier.
     */
    public function getId(): string
    {
        return $this->id;
    }

    /**
     * Get the total duration of the time window for the SlotBag in seconds.
     *
     * @return int The total duration in seconds.
     */
    public function getWindowTotalDuration(): int
    {
        return $this->window->getDuration();
    }

    /**
     * Get the assigned time within the SlotBag in seconds.
     *
     * @return int The assigned time in seconds.
     */
    public function getAssignedTime(): int
    {
        return $this->assignedTime;
    }

    /**
     * Get the usage percentage of the SlotBag.
     *
     * @return int The usage percentage.
     */
    public function getUsagePercent(): int
    {
        return (int) round(($this->assignedTime * 100) / $this->window->getDuration());
    }

    //    /**
    //     * Get the fragmentation rato of the SlotBag.
    //     * A low value means the slots are together a high value means the slots are sepparated.
    //     *
    //     * @return int The usage percentage.
    //     */
    //    public function getFragmentationRate(): int
    //    {
    //        //TODO: Implementar bien, ver poc en SlotTools::calculateFragmentationRate()
    //    }

    /**
     * Specify data which should be serialized to JSON
     *
     * @link https://php.net/manual/en/jsonserializable.jsonserialize.php
     *
     * @return mixed data which can be serialized by <b>json_encode</b>,
     *               which is a value of any type other than a resource.
     *
     * @since 5.4
     */
    public function jsonSerialize(): array
    {
        return [
            'id' => $this->id,
            'window' => $this->window,
            'slots' => $this->slots,
        ];
    }

    /**
     * Retrieve an external iterator
     */
    public function getIterator(): Generator
    {
        foreach ($this->slots as $item) {
            yield $item;
        }
    }

    /**
     * Offset to set
     *
     * @throws BadMethodCallException
     */
    public function offsetSet($offset, $value): void
    {
        throw new BadMethodCallException('Invalid action, to add a slot to the bag use the addSlot() method.');
    }

    /**
     * Whether a offset exists
     */
    public function offsetExists($offset): bool
    {
        return isset($this->slots[$offset]);
    }

    /**
     * @throws BadMethodCallException
     */
    public function offsetUnset($offset): void
    {
        throw new BadMethodCallException('Invalid action, to remove a slot from the bag use the removeSlot() method.');
    }

    /**
     * Offset to retrieve
     */
    public function offsetGet($offset): ?ITimeWindow
    {
        return $this->slots[$offset] ?? null;
    }
}
