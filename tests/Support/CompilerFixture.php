<?php

declare(strict_types=1);

namespace KaririCode\QueryFilter\Tests\Support;

use KaririCode\QueryFilter\Core\Policy\Field;
use KaririCode\QueryFilter\Core\Policy\FilterPolicy;
use KaririCode\QueryFilter\Enum\FieldType;
use KaririCode\QueryFilter\Query;
use KaririCode\QueryFilter\QueryParser;

/**
 * The policy and the query the compiler tests share: every operator, a
 * nested `or`, a target with a dot, a sort in each direction and a later
 * page, so each compiler's output is checked whole.
 */
final class CompilerFixture
{
    public static function policy(): FilterPolicy
    {
        return new FilterPolicy([
            new Field('id', FieldType::Integer, sortable: true),
            new Field('status', FieldType::Text),
            new Field('total', FieldType::Number, sortable: true),
            new Field('paid', FieldType::Boolean),
            new Field('created_at', FieldType::DateTime, sortable: true),
            new Field('name', FieldType::Text, target: 'c.full_name', sortable: true),
        ]);
    }

    public static function query(): Query
    {
        return self::parse([
            'filter' => [
                'status' => ['in' => 'paid,open', 'ne' => 'x'],
                'total' => ['gte' => '10.5'],
                'or' => [['name' => ['contains' => '50%_off!']], ['paid' => 'true'], ['name' => ['starts_with' => 'Ab']], ['name' => ['ends_with' => 'z']]],
                'created_at' => ['lt' => '2026-05-01T10:00:00.250Z', 'gt' => '2026-01-01'],
                'id' => ['exists' => 'true', 'nin' => '1,2'],
            ],
            'sort' => '-total,name',
            'page' => ['number' => '2', 'size' => '10'],
        ]);
    }

    /** @param array<array-key, mixed> $parameters */
    public static function parse(array $parameters): Query
    {
        return (new QueryParser(self::policy()))->parse($parameters);
    }
}
