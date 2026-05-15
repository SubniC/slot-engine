<?php

namespace SlotEngine\Algorithms;

use SlotEngine\Enums\AlignmentOption;
use SlotEngine\Interfaces\SchedulingAlgorithmInterface;
use SlotEngine\TimeSlot;
use Carbon\CarbonImmutable;

class BestFitAlgorithm implements SchedulingAlgorithmInterface
{
    public function getNextSlots(array $slots, TimeSlot $window, int $durationSeconds, int $amount = 1, ?array $extra_arguments = null): array
    {
        $bestSlots = [];
        $alignment = $extra_arguments['alignment'];

        if ($amount <= 0) {
            return $bestSlots;
        }

        $potentialSlots = $this->generatePotentialSlots($slots, $window, $durationSeconds, $alignment);

        while (count($bestSlots) < $amount && ! empty($potentialSlots)) {
            $bestSlot = $this->getBestSlot($slots, $potentialSlots);

            if (is_null($bestSlot)) {
                break; // No more available slots
            }

            $bestSlots[] = $bestSlot;
            $nextStart = $bestSlot->getEnd();

            // Generate new potential slots starting from the end of the best slot
            $potentialSlots = $this->generatePotentialSlots($slots, $window, $durationSeconds, $alignment, $nextStart);
        }

        return $bestSlots;
    }

    private function generatePotentialSlots(array $slots, TimeSlot $window, int $duration, AlignmentOption $alignment, ?CarbonImmutable $startFrom = null): array
    {
        $potentialSlots = [];
        $start = $startFrom ?? $window->getStart();
        $end = $window->getEnd();

        while ($start <= $end) {
            $potentialSlot = new TimeSlot($start, $duration);

            if ($this->isSlotValid($slots, $potentialSlot, $window, $alignment)) {
                $potentialSlots[] = $potentialSlot;
            }

            // Increment start by duration instead of 1 second
            $start = $start->modify("+{$duration} seconds");
        }

        return $potentialSlots;
    }

    private function isSlotValid(array $slots, TimeSlot $slot, TimeSlot $window, AlignmentOption $alignment): bool
    {
        // Check if the window contains the slot first, before any other checks.
        if (! $window->contains($slot)) {
            return false;
        }

        // Check if the slot is overlapping any existing slots.
        if ($this->isSlotOverlappingExistingSlots($slots, $slot)) {
            return false;
        }

        switch ($alignment) {
            case AlignmentOption::NONE:
                return true;

            case AlignmentOption::LEFT:
                $nextSlot = new TimeSlot($slot->getEnd(), $slot->getDuration());

                return ! $window->contains($nextSlot);

            case AlignmentOption::RIGHT:
                $previousSlot = new TimeSlot($slot->getStart()->modify("-{$slot->getDuration()} seconds"), $slot->getDuration());

                return ! $window->contains($previousSlot);

            case AlignmentOption::MIDDLE:
                $previousSlot = new TimeSlot($slot->getStart()->modify("-{$slot->getDuration()} seconds"), $slot->getDuration());
                $nextSlot = new TimeSlot($slot->getEnd(), $slot->getDuration());

                return ! $window->contains($previousSlot) && ! $window->contains($nextSlot);
        }

        return false;
    }

    private function isSlotOverlappingExistingSlots(array $slots, TimeSlot $slot): bool
    {
        foreach ($slots as $existingSlot) {
            if ($existingSlot->intersects($slot)) {
                return true;
            }
        }

        return false;
    }

    private function getBestSlot(array $slots, array $potentialSlots): ?TimeSlot
    {
        $bestSlot = null;
        $bestFit = INF;

        foreach ($potentialSlots as $potentialSlot) {
            $fit = $this->calculateFit($slots, $potentialSlot);

            // If fit is less than bestFit, or fit is equal but potentialSlot starts earlier, update bestSlot and bestFit
            if ($fit < $bestFit || ($fit == $bestFit && $potentialSlot->getStart() < $bestSlot->getStart())) {
                $bestFit = $fit;
                $bestSlot = $potentialSlot;
            }
        }

        return $bestSlot;
    }

    // calculateFit doesn't need the second parameter anymore

    private function calculateFit(array $slots, TimeSlot $potentialSlot): int
    {
        $fit = 0;
        $closestDistance = INF;

        foreach ($slots as $slot) {
            if ($slot->intersects($potentialSlot)) {
                return 0; // Hay superposición, el ajuste es nulo
            }

            $distance = $slot->getDistanceToSlot($potentialSlot);
            if ($distance < $closestDistance) {
                $closestDistance = $distance;
            }
        }

        $fit = $closestDistance;

        return $fit;
    }

    public static function getName(): string
    {
        return 'bestfit';
    }

    public function getNextSlot(array $slots, TimeSlot $window, int $durationSeconds, ?array $extra_arguments = null): ?TimeSlot
    {
        $res = $this->getNextSlots($slots, $window, $durationSeconds);

        return count($res) ? $res[0] : null;
    }
}
