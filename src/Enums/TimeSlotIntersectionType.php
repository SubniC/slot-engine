<?php

declare(strict_types=1);

namespace SlotEngine\Enums;

/**
 * Enum representing the overlap type.
 */
enum TimeSlotIntersectionType
{
    case NONE;
    case START;
    case END;
    case CONTAINS;
    case FULL;
    case CONTAINED;
}
