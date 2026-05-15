<?php

declare(strict_types=1);

namespace SlotEngine;

use InvalidArgumentException;

class DurationParser
{
    /**
     * Valida y parsea la duración.
     *
     * @param  int|string  $duration  La duración en segundos o cadena de duración.
     * @return int La duración en segundos.
     *
     * @throws InvalidArgumentException Si la duración es inválida.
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
     * Valida y parsea una cadena de duración y devuelve el valor en segundos.
     *
     * @param  string  $durationString  La cadena de duración.
     * @return int La duración en segundos.
     *
     * @throws InvalidArgumentException Si el formato de la cadena de duración es inválido.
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
