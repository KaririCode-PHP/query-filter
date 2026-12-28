<?php

declare(strict_types=1);

namespace KaririCode\QueryFilter\Core\Policy;

use KaririCode\QueryFilter\Enum\FieldType;
use KaririCode\QueryFilter\Enum\Operator;
use KaririCode\QueryFilter\Exception\InvalidPolicyException;
use KaririCode\QueryFilter\Exception\PolicyException;

// ── Policy: Field ────────────────────────────────────────────────────
// One field a client may filter or sort by, and where it is stored.
// ─────────────────────────────────────────────────────────────────────

/**
 * A field of the public filter (`status`, `customer.city`) with its type,
 * the operators it takes, whether it can be sorted, and the name it has
 * where the data lives (`$target`: a column such as `o.status`, a
 * document path, an Elasticsearch field such as `status.keyword`). Only
 * the target reaches a query, and only through the compilers, which quote
 * it; the client never names storage.
 *
 * Preconditions: names of one to four dot-separated identifiers (a letter
 * or `_`, then letters, digits and `_`, up to 64 each); operators the
 * type allows, at least one unless the field only sorts.
 *
 * Thread-safety: immutable.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\QueryFilter\Core\Policy\Field;
 * use KaririCode\QueryFilter\Enum\FieldType;
 * use KaririCode\QueryFilter\Enum\Operator;
 *
 * $status = new Field(
 *     'status',
 *     FieldType::Text,
 *     operators: [Operator::Eq, Operator::In],
 *     target: 'o.status',
 *     sortable: true,
 * );
 *
 * assert($status->storedAs() === 'o.status');
 * assert($status->takes(Operator::In) && !$status->takes(Operator::Contains));
 * ```
 *
 * References: ADR-002; OWASP ASVS 5.0 V1.2.4; SPEC-001 §2.
 *
 * @api
 */
final readonly class Field
{
    public const string NAME = '/\A[A-Za-z_][A-Za-z0-9_]{0,63}(?:\.[A-Za-z_][A-Za-z0-9_]{0,63}){0,3}\z/';

    /**
     * @param list<Operator>|null $operators null for every operator of the type; [] for a field that only sorts
     * @param string|null         $target    where the field is stored; null for its name
     *
     * @throws PolicyException for a name or a target out of the rules, or an operator the type does not take
     */
    public function __construct(
        public string $name,
        public FieldType $type,
        public ?array $operators = null,
        public ?string $target = null,
        public bool $sortable = false,
    ) {
        foreach ([$name, $target ?? $name] as $named) {
            if (preg_match(self::NAME, $named) !== 1) {
                throw InvalidPolicyException::malformedName($named);
            }
        }

        self::checkOperators(name: $name, operators: $operators ?? $type->operators(), type: $type, sortable: $sortable);
    }

    /**
     * The operators the field takes: those it names, or every one of its type.
     *
     * @return list<Operator>
     */
    public function operators(): array
    {
        return $this->operators ?? $this->type->operators();
    }

    /** Where the field is stored: its target, or its name. */
    public function storedAs(): string
    {
        return $this->target ?? $this->name;
    }

    public function takes(Operator $operator): bool
    {
        return in_array(needle: $operator, haystack: $this->operators(), strict: true);
    }

    /** @param array<array-key, mixed> $operators */
    private static function checkOperators(string $name, array $operators, FieldType $type, bool $sortable): void
    {
        $taken = array_filter(array_is_list($operators) ? $operators : [null], static fn(mixed $operator): bool => $operator instanceof Operator && in_array(needle: $operator, haystack: $type->operators(), strict: true));

        if (count($taken) !== count($operators) || count(array_unique($taken, SORT_REGULAR)) !== count($taken)) {
            throw InvalidPolicyException::operatorsNotOfType($name);
        }

        if ($operators === [] && !$sortable) {
            throw InvalidPolicyException::fieldWithoutUse($name);
        }
    }
}
