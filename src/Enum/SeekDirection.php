<?php

declare(strict_types=1);

namespace KaririCode\QueryFilter\Enum;

/**
 * Traversal relative to a boundary in the effective sort order.
 *
 * Example: SeekDirection::Forward;
 *
 * References: ADR-008.
 *
 * @api
 */
enum SeekDirection
{
    case Forward;
    case Backward;
}
