<?php

declare(strict_types=1);

namespace KaririCode\QueryFilter\Exception;

use KaririCode\Exception\CodeBlock;
use KaririCode\Exception\ErrorCode;
use Override;

// ── Exception: QueryFilterCode ───────────────────────────────────────
// The codes of block QF 4300–4399 in kariricode/exception's registry.
// ─────────────────────────────────────────────────────────────────────

/**
 * Every code the package throws. 4300–4339 are a query the policy
 * refuses, which a REST API answers with 400 Bad Request; 4370–4399 are
 * a policy or a compiler that is set up wrong, which is the
 * application's to fix. A code is stable: a case is never renumbered or
 * reused (registry rule 4).
 *
 * Preconditions: none.
 *
 * Thread-safety: an enum.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\QueryFilter\Exception\QueryFilterCode;
 *
 * assert(QueryFilterCode::from(4301) === QueryFilterCode::UnknownField);
 * assert(QueryFilterCode::prefix() === 'QF');
 * ```
 *
 * References: ADR-005; kariricode/exception, CODE-BLOCKS.md.
 *
 * @api
 */
enum QueryFilterCode: int implements ErrorCode
{
    case InvalidInput = 4300;
    case UnknownField = 4301;
    case OperatorNotAllowed = 4302;
    case InvalidValue = 4303;
    case TooManyConditions = 4304;
    case TooDeep = 4305;
    case ListTooLong = 4306;
    case TextTooLong = 4307;
    case InvalidSort = 4308;
    case InvalidPage = 4309;
    case InvalidPolicy = 4370;
    case ExtensionMissing = 4371;
    case UnsupportedQuery = 4372;

    #[Override]
    public static function prefix(): string
    {
        return 'QF';
    }

    #[Override]
    public static function block(): CodeBlock
    {
        return new CodeBlock(4300, 4399);
    }
}
