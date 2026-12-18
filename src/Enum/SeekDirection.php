<?php

declare(strict_types=1);

namespace KaririCode\QueryFilter\Enum;

/**
 * Traversal relative to a boundary in the effective sort order.
 *
 * References: ADR-008.
 *
 * @api
 */
enum SeekDirection: string
{
    case Forward = 'forward';
    case Backward = 'backward';
}
