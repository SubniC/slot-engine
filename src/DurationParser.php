<?php

declare(strict_types=1);

namespace SlotEngine;

use InvalidArgumentException;

class DurationParser
{
    /**
     * Validates and parses the duration.
     *
     * @param  int|string  $duration  The duration in seconds or a duration string.
     * @return int The duration in seconds.
     *
     * @throws InvalidArgumentException If the duration is invalid.
     */
    public static function parseDuration(int|string $duration): int
    {
        if (is_int($duration)) {
            return $duration;
        } elseif (is_string($duration)) {
            return self::validateAndParseDurationString($duration);
        } else {
            throw new InvalidArgumentException('Invalid duration parameter. Expected integer or duration string.');
        }
    }

    /**
     * Validates and parses a duration string and returns the value in seconds.
     *
     * @param  string  $durationString  The duration string.
     * @return int The duration in seconds.
     *
     * @throws InvalidArgumentException If the duration string format is invalid.
     */
    protected static function validateAndParseDurationString(string $durationString): int
    {
        if (! preg_match('/^-?\d+[smh]$/i', $durationString)) {
            throw new InvalidArgumentException('Invalid duration string format. Expected "s", "m", or "h" suffix.');
        }

        $unit = substr($durationString, -1);
        $value = (int) substr($durationString, 0, -1);

        return match (strtolower($unit)) {
            's' => $value,
            'm' => $value * 60,
            'h' => $value * 3600,
        };
    }
}
