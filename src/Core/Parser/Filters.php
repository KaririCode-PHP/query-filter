<?php

declare(strict_types=1);

namespace KaririCode\QueryFilter\Core\Parser;

use KaririCode\QueryFilter\Core\Ast\Condition;
use KaririCode\QueryFilter\Core\Ast\Group;
use KaririCode\QueryFilter\Core\Ast\Node;
use KaririCode\QueryFilter\Core\Policy\Field;
use KaririCode\QueryFilter\Core\Policy\FilterPolicy;
use KaririCode\QueryFilter\Enum\Logical;
use KaririCode\QueryFilter\Enum\Operator;
use KaririCode\QueryFilter\Exception\InvalidQueryException;

// ── Parser: Filters ──────────────────────────────────────────────────
// Turns the `filter` parameter into the filter tree.
// ─────────────────────────────────────────────────────────────────────

/**
 * Reads `filter` as an object whose keys are fields of the policy or the
 * groups `and` and `or`. A field takes a value (`filter[status]=paid`, the
 * same as `eq`) or an object of operators (`filter[total][gte]=100`);
 * several entries join with `and`. A group takes a list of filters of the
 * same form (`filter[or][0][status]=paid&filter[or][1][status]=refunded`).
 * The tree is checked against the limits as it is built: no deeper than
 * the policy allows, and the conditions counted.
 *
 * Preconditions: none.
 *
 * Thread-safety: immutable.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     (new Filters($policy))->read(['total' => ['gte' => '100'], 'or' => [['status' => 'paid'], ['status' => 'refunded']]]);
 *
 * References: ADR-002; JSON:API 1.1, "Filtering"; SPEC-001 §3.
 *
 * @internal
 */
final readonly class Filters
{
    private Values $values;

    public function __construct(private FilterPolicy $policy)
    {
        $this->values = new Values($policy->limits);
    }

    /**
     * @throws InvalidQueryException for a filter out of the policy
     */
    public function read(mixed $filter): ?Node
    {
        $node = $this->object($filter, 0);

        return $node === null || self::count($node) <= $this->policy->limits->maxConditions ? $node : throw InvalidQueryException::tooManyConditions($this->policy->limits->maxConditions);
    }

    /** A filter object: its entries joined with `and`; null when it is empty. */
    private function object(mixed $filter, int $depth): ?Node
    {
        if (!is_array($filter)) {
            throw InvalidQueryException::invalidInput('filter', 'must be an object of fields and groups');
        }

        if ($filter !== [] && array_is_list($filter)) {
            throw InvalidQueryException::invalidInput('filter', 'must be an object of fields and groups');
        }

        $nodes = [];

        foreach (array_keys($filter) as $key) {
            array_push($nodes, ...$this->entry(key: (string) $key, value: $filter[$key], depth: $depth));
        }

        return match (count($nodes)) {
            0 => null,
            1 => $nodes[0],
            default => new Group(Logical::And, $nodes),
        };
    }

    /** @return list<Node> */
    private function entry(string $key, mixed $value, int $depth): array
    {
        $logical = Logical::tryFrom($key);

        return $logical === null ? $this->conditions($this->policy->field($key), $value) : [$this->group(logical: $logical, members: $value, depth: $depth + 1)];
    }

    private function group(Logical $logical, mixed $members, int $depth): Node
    {
        if ($depth > $this->policy->limits->maxDepth) {
            throw InvalidQueryException::tooDeep($this->policy->limits->maxDepth);
        }

        if (!is_array($members) || $members === [] || array_filter(array_keys($members), is_string(...)) !== []) {
            throw InvalidQueryException::invalidInput('filter', "must give \"{$logical->value}\" a list of filters");
        }

        $children = array_values(array_filter(array_map(fn(mixed $member): ?Node => $this->object($member, $depth), $members)));

        return $children === [] ? throw InvalidQueryException::invalidInput('filter', "must give \"{$logical->value}\" filters that are not empty") : new Group($logical, $children);
    }

    /** @return list<Condition> */
    private function conditions(Field $field, mixed $value): array
    {
        if (!is_array($value)) {
            return [new Condition(field: $field, operator: Operator::Eq, value: $this->values->read(field: $field, operator: Operator::Eq, raw: $value))];
        }

        if ($value === [] || array_is_list($value)) {
            throw InvalidQueryException::invalidInput('filter', "must give \"{$field->name}\" a value or an object of operators");
        }

        $conditions = [];

        foreach (array_keys($value) as $name) {
            $operator = Operator::tryFrom((string) $name) ?? throw InvalidQueryException::operatorNotAllowed($field->name, (string) $name);
            $conditions[] = new Condition(field: $field, operator: $operator, value: $this->values->read(field: $field, operator: $operator, raw: $value[$name]));
        }

        return $conditions;
    }

    private static function count(Node $node): int
    {
        return $node instanceof Group ? array_sum(array_map(self::count(...), $node->children)) : 1;
    }
}
