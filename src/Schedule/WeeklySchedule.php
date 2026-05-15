<?php

declare(strict_types=1);

namespace SlotEngine\Schedule;

use Carbon\CarbonImmutable;
use InvalidArgumentException;
use SlotEngine\MergedSlotBag;
use SlotEngine\TimeRanges\TimeRanges;
use SlotEngine\TimeSlot;

/**
 * Immutable value object describing a recurring weekly opening pattern.
 *
 * A schedule maps ISO weekdays (1=Monday … 7=Sunday) to one or more
 * `HH:MM[:SS]` time ranges. Overlapping or touching ranges within the
 * same day are tolerated: the SlotBag produced on materialization will
 * fuse them automatically (it is a `MergedSlotBag`).
 *
 * Domain-agnostic: the schedule has no knowledge of appointments,
 * resources or owners. Consumers build their own bag of "occupied" time
 * and combine it with this opening bag through `SlotProcessor`.
 */
final class WeeklySchedule
{
    private const SECONDS_IN_DAY = 86400;

    /**
     * @var array<int, array<int, array{start: int, end: int}>>
     *      ISO day → list of ranges as {start, end} seconds-from-midnight.
     *      Ranges are kept in insertion order; the consumer's bag will fuse
     *      overlaps at materialization time.
     */
    private array $ranges;

    /**
     * @param  array<int, array<int, array{start: int, end: int}>>  $ranges
     */
    private function __construct(array $ranges)
    {
        $this->ranges = $ranges;
    }

    public static function empty(): self
    {
        return new self([]);
    }

    /**
     * Adds a `[HH:MM(:SS), HH:MM(:SS)]` opening range on the given ISO weekday.
     * Returns a new instance — the receiver is not mutated.
     *
     * @param  int  $isoDayOfWeek  1 (Monday) … 7 (Sunday).
     * @param  string  $startHHMM  Start time as `HH:MM` or `HH:MM:SS`.
     * @param  string  $endHHMM    End time as `HH:MM` or `HH:MM:SS`. Must be greater than start.
     *
     * @throws InvalidArgumentException On invalid day, malformed time or inverted range.
     */
    public function withRange(int $isoDayOfWeek, string $startHHMM, string $endHHMM): self
    {
        if ($isoDayOfWeek < 1 || $isoDayOfWeek > 7) {
            throw new InvalidArgumentException(
                "isoDayOfWeek must be between 1 and 7, got {$isoDayOfWeek}."
            );
        }

        $startSeconds = self::parseTimeToSeconds($startHHMM);
        $endSeconds = self::parseTimeToSeconds($endHHMM);

        if ($endSeconds <= $startSeconds) {
            throw new InvalidArgumentException(
                "Range end ({$endHHMM}) must be strictly greater than start ({$startHHMM})."
            );
        }

        $copy = $this->ranges;
        $copy[$isoDayOfWeek][] = ['start' => $startSeconds, 'end' => $endSeconds];

        return new self($copy);
    }

    /**
     * Builds a schedule from a plain array of ranges by ISO day.
     *
     * Example:
     * ```php
     * WeeklySchedule::fromArray([
     *     1 => [['09:00', '14:00'], ['16:00', '21:00']],
     *     2 => [['09:00', '21:00']],
     * ]);
     * ```
     *
     * @param  array<int, array<int, array{0: string, 1: string}>>  $rangesByDay
     */
    public static function fromArray(array $rangesByDay): self
    {
        $schedule = self::empty();
        foreach ($rangesByDay as $day => $ranges) {
            if (! is_int($day)) {
                throw new InvalidArgumentException('Day keys must be integers (ISO weekday 1..7).');
            }
            foreach ($ranges as $range) {
                if (! is_array($range) || count($range) < 2) {
                    throw new InvalidArgumentException('Each range must be [start, end].');
                }
                $schedule = $schedule->withRange($day, (string) $range[0], (string) $range[1]);
            }
        }

        return $schedule;
    }

    /**
     * Builds a schedule from a `TIME_RANGE` DSL per ISO day.
     *
     * Each DSL value may carry one or several `HH:MM:SS...HH:MM:SS` rules separated
     * by commas — exactly the format produced by {@see TimeRanges}.
     *
     * Example:
     * ```php
     * WeeklySchedule::fromDsl([
     *     1 => '09:00:00...14:00:00,16:00:00...21:00:00',
     *     2 => '09:00:00...21:00:00',
     * ]);
     * ```
     *
     * @param  array<int, string>  $dslByDay
     */
    public static function fromDsl(array $dslByDay): self
    {
        $parser = new \SlotEngine\TimeRanges\TimeRangesParser();
        $schedule = self::empty();

        // The day window passed to the parser is just a placeholder for TIME_RANGE
        // expansion: TIME_RANGE rules are expanded for every day in [start, end].
        // We want exactly one expansion per rule, so we use a single-day window.
        $anchor = CarbonImmutable::create(2000, 1, 1, 0, 0, 0);

        foreach ($dslByDay as $day => $dsl) {
            if (! is_int($day)) {
                throw new InvalidArgumentException('Day keys must be integers (ISO weekday 1..7).');
            }
            if (! is_string($dsl) || $dsl === '') {
                continue;
            }

            $rules = array_map('trim', explode(',', $dsl));
            $parsed = $parser->parseRanges($rules, $anchor, $anchor);

            foreach ($parsed as $pair) {
                $start = $pair[0];
                $end = $pair[1];
                $schedule = $schedule->withRange(
                    $day,
                    $start->format('H:i:s'),
                    $end->format('H:i:s'),
                );
            }
        }

        return $schedule;
    }

    /**
     * Returns the opening bag for the given local date.
     *
     * The window covers the full natural day `[00:00:00, +24h)` in the
     * timezone of the provided date. If the schedule defines no range for
     * that day, the returned bag is empty (count === 0).
     */
    public function forDate(CarbonImmutable $date): MergedSlotBag
    {
        $dayStart = $date->startOfDay();
        $window = new TimeSlot($dayStart, self::SECONDS_IN_DAY);
        $bag = new MergedSlotBag($window);

        $isoDay = $dayStart->dayOfWeekIso;
        foreach ($this->ranges[$isoDay] ?? [] as $range) {
            $slot = new TimeSlot(
                $dayStart->addSeconds($range['start']),
                $range['end'] - $range['start'],
            );
            $bag->addOne($slot);
        }

        return $bag;
    }

    /**
     * Returns the opening bag for the inclusive date range `[from, to]`.
     *
     * Window spans from `from.startOfDay()` (inclusive) to `to.endOfDay()` (inclusive).
     * If `to` is earlier than `from`, throws.
     *
     * @throws InvalidArgumentException If `to` is earlier than `from`.
     */
    public function forRange(CarbonImmutable $from, CarbonImmutable $to): MergedSlotBag
    {
        if ($to < $from) {
            throw new InvalidArgumentException('`to` must not be earlier than `from`.');
        }

        $start = $from->startOfDay();
        $end = $to->endOfDay();
        // endOfDay() returns 23:59:59 — we want a 24h-aligned end for the window's duration.
        $totalDays = (int) ceil(((int) $end->getTimestamp() - (int) $start->getTimestamp() + 1) / self::SECONDS_IN_DAY);
        $windowDuration = $totalDays * self::SECONDS_IN_DAY;

        $window = new TimeSlot($start, $windowDuration);
        $bag = new MergedSlotBag($window);

        for ($day = $start; $day <= $to; $day = $day->addDay()) {
            $isoDay = $day->dayOfWeekIso;
            foreach ($this->ranges[$isoDay] ?? [] as $range) {
                $slot = new TimeSlot(
                    $day->addSeconds($range['start']),
                    $range['end'] - $range['start'],
                );
                $bag->addOne($slot);
            }
        }

        return $bag;
    }

    /**
     * Returns the raw seconds-from-midnight ranges for the requested ISO day.
     * Mostly used by inspection / debugging. Empty array when no range is defined.
     *
     * @return array<int, array{start: int, end: int}>
     */
    public function rangesForDay(int $isoDayOfWeek): array
    {
        return $this->ranges[$isoDayOfWeek] ?? [];
    }

    /**
     * Parses `HH:MM` or `HH:MM:SS` into seconds-from-midnight. Validates ranges.
     */
    private static function parseTimeToSeconds(string $time): int
    {
        if (! preg_match('/^([01]\d|2[0-3]):([0-5]\d)(?::([0-5]\d))?$/', $time, $m)) {
            throw new InvalidArgumentException("Invalid time `{$time}`. Expected HH:MM or HH:MM:SS.");
        }
        $h = (int) $m[1];
        $i = (int) $m[2];
        $s = isset($m[3]) ? (int) $m[3] : 0;

        return $h * 3600 + $i * 60 + $s;
    }
}
