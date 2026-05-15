<?php

declare(strict_types=1);

namespace SlotEngine\TimeRanges;

use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Tokenizes and parses time-range textual rules into pairs of CarbonImmutable.
 *
 * Supported rule shapes (one per string):
 *   - Date range:        `yyyy-mm-dd...yyyy-mm-dd`
 *   - DateTime range:    `yyyy-mm-dd HH:MM:SS...yyyy-mm-dd HH:MM:SS`
 *   - Time range:        `HH:MM:SS...HH:MM:SS`            (expanded across the window of days)
 *   - Single date:       `yyyy-mm-dd`
 *   - Single date-time:  `yyyy-mm-dd HH:MM:SS`             (treated as 24h slice starting at that time)
 *   - Single time:       `HH:MM:SS`                        (1h slice expanded across the window of days)
 *
 * Laravel-free by design.
 */
class TimeRangesParser
{
    public const DATE = 'date';

    public const DATE_TIME_RANGE = 'date_time_range';

    public const TIME_RANGE = 'time_range';

    public const TIME = 'time';

    public const DATE_TIME = 'date_time';

    public const DATE_RANGE = 'date_range';

    /**
     * Parses a list of rules into a list of `[CarbonImmutable $start, CarbonImmutable $end]` pairs.
     *
     * `TIME` and `TIME_RANGE` rules are expanded once per day inside `[start, end]`.
     *
     * @param  string[]  $ranges
     * @return array<int, array{0: CarbonImmutable, 1: CarbonImmutable}>
     */
    public function parseRanges(array $ranges, CarbonInterface $start, CarbonInterface $end): array
    {
        $merged_parsed_ranges = [];
        foreach ($ranges as $range) {
            if ($tokenized_range = $this->tokenize($range)) {
                $parsedRange = $this->parse($start, $end, $tokenized_range);

                if (in_array($tokenized_range['type'], [self::TIME_RANGE, self::TIME], true)) {
                    $merged_parsed_ranges = array_merge($merged_parsed_ranges, $parsedRange);
                } else {
                    $merged_parsed_ranges[] = $parsedRange;
                }
            }
        }

        return $merged_parsed_ranges;
    }

    protected function parse(CarbonInterface $start, CarbonInterface $end, array $tokenizedRule): ?array
    {
        return match ($tokenizedRule['type']) {
            self::DATE_RANGE => $this->parseDateRange($tokenizedRule),
            self::DATE_TIME_RANGE => $this->parseDateTimeRange($tokenizedRule),
            self::TIME_RANGE => $this->parseTimeRange($tokenizedRule, $start, $end),
            self::DATE => $this->parseDate($tokenizedRule),
            self::DATE_TIME => $this->parseDateTime($tokenizedRule),
            self::TIME => $this->parseTime($tokenizedRule, $start, $end),
            default => null,
        };
    }

    protected function tokenize(string $rule): ?array
    {
        return match (true) {
            (bool) preg_match('/^(\d{4}-\d{1,2}-\d{1,2})\.\.\.(\d{4}-\d{1,2}-\d{1,2})$/i', $rule, $matches) => [
                'type' => self::DATE_RANGE,
                'start' => $matches[1],
                'end' => $matches[2],
            ],
            (bool) preg_match('/^(\d{4}-\d{1,2}-\d{1,2} \d{1,2}:\d{1,2}:\d{1,2})\.\.\.(\d{4}-\d{1,2}-\d{1,2} \d{1,2}:\d{1,2}:\d{1,2})$/i', $rule, $matches) => [
                'type' => self::DATE_TIME_RANGE,
                'start' => $matches[1],
                'end' => $matches[2],
            ],
            (bool) preg_match('/^(\d{1,2}:\d{1,2}:\d{1,2})\.\.\.(\d{1,2}:\d{1,2}:\d{1,2})$/i', $rule, $matches) => [
                'type' => self::TIME_RANGE,
                'start' => $matches[1],
                'end' => $matches[2],
            ],
            (bool) preg_match('/^(\d{4}-\d{1,2}-\d{1,2})$/i', $rule, $matches) => [
                'type' => self::DATE,
                'date' => $matches[1],
            ],
            (bool) preg_match('/^(\d{4}-\d{1,2}-\d{1,2} \d{1,2}:\d{1,2}:\d{1,2})$/i', $rule, $matches) => [
                'type' => self::DATE_TIME,
                'datetime' => $matches[1],
            ],
            (bool) preg_match('/^(\d{1,2}:\d{1,2}:\d{1,2})$/i', $rule, $matches) => [
                'type' => self::TIME,
                'time' => $matches[1],
            ],
            default => null,
        };
    }

    protected function parseTime(array $range, CarbonInterface $start, CarbonInterface $end): array
    {
        $range_time = CarbonImmutable::createFromFormat('H:i:s', $range['time']);
        $result = [];
        for ($date = $start->toMutable(); $date->lte($end); $date->addDay()) {
            $range_start = $date->copy()->setTime($range_time->hour, $range_time->minute, $range_time->second);
            $result[] = [
                $range_start->toImmutable(),
                $range_start->addHour()->toImmutable(),
            ];
        }

        return $result;
    }

    protected function parseDateTime(array $range): array
    {
        $date = Carbon::createFromFormat('Y-m-d H:i:s', $range['datetime']);

        return [
            $date->toImmutable(),
            $date->addDay()->toImmutable(),
        ];
    }

    protected function parseDate(array $range): array
    {
        $date = Carbon::createFromFormat('Y-m-d', $range['date']);

        return [
            $date->startOfDay()->toImmutable(),
            $date->endOfDay()->toImmutable(),
        ];
    }

    protected function parseTimeRange(array $range, CarbonInterface $start, CarbonInterface $end): array
    {
        $range_start_time = Carbon::createFromFormat('H:i:s', $range['start']);
        $range_end_time = Carbon::createFromFormat('H:i:s', $range['end']);

        $result = [];
        for ($date = $start->toMutable(); $date->lte($end); $date->addDay()) {
            $range_start = $date->copy()->setTime($range_start_time->hour, $range_start_time->minute, $range_start_time->second);
            $range_end = $date->copy()->setTime($range_end_time->hour, $range_end_time->minute, $range_end_time->second);
            if ($range_end->lt($range_start)) {
                $range_end->addDay();
            }

            $result[] = [
                $range_start->toImmutable(),
                $range_end->toImmutable(),
            ];
        }

        return $result;
    }

    protected function parseDateTimeRange(array $range): array
    {
        $range_start = Carbon::createFromFormat('Y-m-d H:i:s', $range['start']);
        $range_end = Carbon::createFromFormat('Y-m-d H:i:s', $range['end']);

        return [
            $range_start->toImmutable(),
            $range_end->toImmutable(),
        ];
    }

    protected function parseDateRange(array $range): array
    {
        $range_start = Carbon::createFromFormat('Y-m-d', $range['start'])->startOfDay();
        $range_end = Carbon::createFromFormat('Y-m-d', $range['end'])->endOfDay();

        return [
            $range_start->toImmutable(),
            $range_end->toImmutable(),
        ];
    }
}
