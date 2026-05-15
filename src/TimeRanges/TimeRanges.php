<?php

declare(strict_types=1);

namespace SlotEngine\TimeRanges;

use Carbon\CarbonInterface;
use Carbon\CarbonPeriod;
use InvalidArgumentException;

/**
 * Facade over {@see TimeRangesParser} and {@see TimeRangesGenerator}.
 *
 * Laravel-free by design: callers must supply explicit
 * `$windowStart` / `$windowEnd` to `parse()` (no implicit `now()` fallback).
 */
class TimeRanges
{
    private TimeRangesParser $parser;

    private TimeRangesGenerator $generator;

    public function __construct(?TimeRangesParser $parser = null, ?TimeRangesGenerator $generator = null)
    {
        $this->parser = $parser ?? new TimeRangesParser();
        $this->generator = $generator ?? new TimeRangesGenerator();
    }

    /**
     * Parses a rule or list of rules into `[CarbonImmutable $start, CarbonImmutable $end]` pairs.
     *
     * @param  string|string[]|null  $ranges
     * @return array<int, array{0: \Carbon\CarbonImmutable, 1: \Carbon\CarbonImmutable}>
     *
     * @throws InvalidArgumentException If the window is missing while needed by the rules.
     */
    public function parse(array|string|null $ranges, CarbonInterface $windowStart, CarbonInterface $windowEnd): array
    {
        if (! $ranges) {
            return [];
        } elseif (! is_array($ranges)) {
            $ranges = [$ranges];
        }

        return $this->parser->parseRanges($ranges, $windowStart, $windowEnd);
    }

    /**
     * Serializes ranges back into DSL strings.
     *
     * Accepts a CarbonPeriod, a single [start, end] pair or an array of pairs.
     *
     * @param  array<int, array{0: CarbonInterface, 1: CarbonInterface}>|array{0: CarbonInterface, 1: CarbonInterface|null}|CarbonPeriod|null  $ranges
     * @return string[]
     */
    public function generate(array|CarbonPeriod|null $ranges, string $mode = TimeRangesGenerator::MODE_DATE_TIME): array
    {
        if (! $ranges) {
            return [];
        }

        if ($ranges instanceof CarbonPeriod) {
            return [$this->generator->toTimeRange($ranges->start, $ranges->end, $mode)];
        }

        if ($this->isDateRange($ranges)) {
            return [$this->generator->toTimeRange($ranges[0], $ranges[1], $mode)];
        }

        if ($this->isDateRangesArray($ranges)) {
            return $this->generator->toTimeRanges($ranges, $mode);
        }

        return [];
    }

    private function isDateRange(mixed $value): bool
    {
        return is_array($value)
            && count($value) === 2
            && ($value[0] ?? null) instanceof CarbonInterface
            && (($value[1] ?? null) instanceof CarbonInterface || is_null($value[1] ?? null));
    }

    private function isDateRangesArray(mixed $value): bool
    {
        if (! is_array($value)) {
            return false;
        }

        foreach ($value as $dateRange) {
            if (! $this->isDateRange($dateRange)) {
                return false;
            }
        }

        return true;
    }
}
