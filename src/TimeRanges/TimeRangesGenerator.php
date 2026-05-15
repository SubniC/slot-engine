<?php

declare(strict_types=1);

namespace SlotEngine\TimeRanges;

use Carbon\CarbonInterface;

/**
 * Serializes Carbon ranges into TimeRanges DSL strings.
 *
 * Inverse-ish of {@see TimeRangesParser} (not perfectly reversible).
 * Laravel-free (no `collect()` helper).
 */
class TimeRangesGenerator
{
    public const MODE_DATE = 'date';

    public const MODE_DATE_TIME = 'date_time';

    public const MODE_TIME = 'time';

    public function toTimeRange(CarbonInterface $start, ?CarbonInterface $end = null, string $mode = self::MODE_DATE_TIME): string
    {
        if (is_null($end)) {
            return match ($mode) {
                self::MODE_DATE => $start->toDateString(),
                self::MODE_TIME => $start->toTimeString(),
                default => $start->toDateTimeString(),
            };
        }

        return $this->getStringForRange($start, $end, $mode);
    }

    /**
     * @param  array<int, array{0: CarbonInterface, 1: CarbonInterface}>  $ranges
     * @return string[]
     */
    public function toTimeRanges(array $ranges, string $mode = self::MODE_DATE_TIME): array
    {
        return array_map(
            fn (array $range): string => $this->toTimeRange($range[0], $range[1], $mode),
            $ranges,
        );
    }

    private function getStringForRange(CarbonInterface $start, CarbonInterface $end, string $mode): string
    {
        return match ($mode) {
            self::MODE_DATE => $start->startOfDay()->eq($end->startOfDay()) ? $start->toDateString() : "{$start->toDateString()}...{$end->toDateString()}",
            self::MODE_TIME => $start->eq($end->setDateFrom($start)) ? $start->toTimeString() : "{$start->toTimeString()}...{$end->toTimeString()}",
            default => $start->eq($end) ? $start->toDateTimeString() : "{$start->toDateTimeString()}...{$end->toDateTimeString()}",
        };
    }
}
