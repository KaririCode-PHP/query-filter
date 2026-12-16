<?php

declare(strict_types=1);

namespace KaririCode\QueryFilter\Exception;

use KaririCode\Exception\ValidationException;

// ── Exception: InvalidQueryException ─────────────────────────────────
// A filter, sort or page the policy does not allow.
// ─────────────────────────────────────────────────────────────────────

/**
 * Thrown by QueryParser for input the policy refuses: an unknown field,
 * an operator the field does not take, a value that does not fit the
 * field's type, a query past a limit, a sort or a page out of the rules.
 * A REST API answers it with 400 Bad Request; the message can be shown to
 * the client. It names fields and operators only when they are plain
 * identifiers, and never repeats a value, which can hold anything.
 *
 * Preconditions: built only through the named constructors.
 *
 * Thread-safety: an exception, created per failure.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     try {
 *         $query = $parser->parse($params);
 *     } catch (InvalidQueryException $e) {
 *         return new JsonResponse(['error' => $e->getMessage()], 400);
 *     }
 *
 * References: ADR-002; ADR-005; OWASP ASVS 5.0 V2.2.1.
 *
 * @api
 */
final class InvalidQueryException extends ValidationException implements QueryFilterException
{
    private const string NAME = '/\A[A-Za-z_][A-Za-z0-9_]{0,63}(?:\.[A-Za-z_][A-Za-z0-9_]{0,63}){0,3}\z/';

    private function __construct(QueryFilterCode $code, string $message)
    {
        parent::__construct(errorCode: $code, message: $message);
    }

    public static function invalidInput(string $parameter, string $rule): self
    {
        return new self(QueryFilterCode::InvalidInput, "The {$parameter} parameter {$rule}.");
    }

    public static function unknownField(string $field): self
    {
        return new self(QueryFilterCode::UnknownField, 'The filter names ' . self::name($field) . ', which is not a field the filter takes.');
    }

    public static function operatorNotAllowed(string $field, string $operator): self
    {
        $named = preg_match('/\A[a-z_]{1,32}\z/', $operator) === 1 ? "\"{$operator}\"" : 'an operator';

        return new self(QueryFilterCode::OperatorNotAllowed, "The field \"{$field}\" does not take {$named}.");
    }

    public static function invalidValue(string $field, string $expected): self
    {
        return new self(QueryFilterCode::InvalidValue, "The value for \"{$field}\" must be {$expected}.");
    }

    public static function tooManyConditions(int $limit): self
    {
        return new self(QueryFilterCode::TooManyConditions, "The filter holds more than {$limit} conditions.");
    }

    public static function tooDeep(int $limit): self
    {
        return new self(QueryFilterCode::TooDeep, "The filter nests \"and\" and \"or\" groups more than {$limit} levels deep.");
    }

    public static function listTooLong(string $field, int $limit): self
    {
        return new self(QueryFilterCode::ListTooLong, "The list for \"{$field}\" holds more than {$limit} values.");
    }

    public static function textTooLong(string $field, int $limit): self
    {
        return new self(QueryFilterCode::TextTooLong, "The value for \"{$field}\" is longer than {$limit} characters.");
    }

    public static function invalidSort(string $rule): self
    {
        return new self(QueryFilterCode::InvalidSort, "The sort {$rule}.");
    }

    public static function invalidPage(string $rule): self
    {
        return new self(QueryFilterCode::InvalidPage, "The page {$rule}.");
    }

    /** The field as written when it is a plain name; a placeholder otherwise, so the message repeats no input. */
    private static function name(string $field): string
    {
        return preg_match(self::NAME, $field) === 1 ? "\"{$field}\"" : 'a name';
    }
}
