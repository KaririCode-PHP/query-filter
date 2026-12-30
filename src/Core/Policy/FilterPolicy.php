<?php

declare(strict_types=1);

namespace KaririCode\QueryFilter\Core\Policy;

use KaririCode\QueryFilter\Core\Ast\Sort;
use KaririCode\QueryFilter\Exception\InvalidPolicyException;
use KaririCode\QueryFilter\Exception\PolicyException;
use KaririCode\QueryFilter\Exception\UnknownFieldException;

// ── Policy: FilterPolicy ─────────────────────────────────────────────
// Everything a client may ask of one collection.
// ─────────────────────────────────────────────────────────────────────

/**
 * The allow-list of a resource: the fields a client may filter and sort
 * by, the limits of a query, and the sort used when the client gives
 * none. Nothing outside it reaches a query (ADR-002).
 *
 * Preconditions: at least one field, each name once; default sorts on
 * sortable fields of the policy, within the sort limit.
 *
 * Thread-safety: immutable.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\QueryFilter\Core\Ast\Sort;
 * use KaririCode\QueryFilter\Core\Policy\Field;
 * use KaririCode\QueryFilter\Core\Policy\FilterPolicy;
 * use KaririCode\QueryFilter\Enum\Direction;
 * use KaririCode\QueryFilter\Enum\FieldType;
 * use KaririCode\QueryFilter\QueryParser;
 *
 * $createdAt = new Field('created_at', FieldType::DateTime, sortable: true);
 * $policy = new FilterPolicy(
 *     fields: [new Field('status', FieldType::Text), $createdAt],
 *     defaultSort: [new Sort($createdAt, Direction::Desc)],
 * );
 *
 * $query = (new QueryParser($policy))->parse([]);   // the client asked for nothing
 *
 * assert($query->sorts[0]->field === $policy->field('created_at'));
 * ```
 *
 * References: ADR-002; SPEC-001 §2.
 *
 * @api
 */
final readonly class FilterPolicy
{
    /** @var array<string, Field> by name */
    public array $fields;

    /**
     * @param list<Field> $fields
     * @param list<Sort>  $defaultSort
     *
     * @throws PolicyException for no field, a name given twice, or a default sort the policy does not allow
     */
    public function __construct(
        array $fields,
        public Limits $limits = new Limits(),
        public array $defaultSort = [],
    ) {
        $byName = [];

        foreach ($fields as $field) {
            $byName = self::add($byName, $field);
        }

        if ($byName === []) {
            throw InvalidPolicyException::noFields();
        }

        $this->fields = $byName;
        self::checkDefaultSort(defaultSort: $defaultSort, fields: $byName, limits: $limits);
    }

    /**
     * The field a query names.
     *
     * @throws UnknownFieldException 4301 when the policy has no such field
     */
    public function field(string $name): Field
    {
        return $this->fields[$name] ?? throw UnknownFieldException::notInPolicy($name);
    }

    /**
     * @param array<string, Field> $byName
     *
     * @return array<string, Field>
     */
    private static function add(array $byName, mixed $field): array
    {
        if (!$field instanceof Field || isset($byName[$field->name])) {
            throw InvalidPolicyException::notAFieldList();
        }

        return [...$byName, $field->name => $field];
    }

    /**
     * @param array<array-key, mixed> $defaultSort
     * @param array<string, Field>    $fields
     */
    private static function checkDefaultSort(array $defaultSort, array $fields, Limits $limits): void
    {
        if (!array_is_list($defaultSort) || count($defaultSort) > $limits->maxSorts) {
            throw InvalidPolicyException::defaultSortTooLong();
        }

        foreach ($defaultSort as $sort) {
            if (!$sort instanceof Sort || ($fields[$sort->field->name] ?? null) !== $sort->field) {
                throw InvalidPolicyException::defaultSortNotOfPolicy();
            }
        }
    }
}
