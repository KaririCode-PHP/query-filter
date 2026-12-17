<?php

declare(strict_types=1);

namespace KaririCode\QueryFilter\Tests\Unit;

use KaririCode\QueryFilter\Core\Ast\Page;
use KaririCode\QueryFilter\Core\Ast\Sort;
use KaririCode\QueryFilter\Core\Policy\Field;
use KaririCode\QueryFilter\Enum\Direction;
use KaririCode\QueryFilter\Enum\FieldType;
use KaririCode\QueryFilter\Exception\InvalidQueryException;
use KaririCode\QueryFilter\Exception\QueryFilterCode;
use KaririCode\QueryFilter\Query;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(Query::class)]
final class QueryTest extends TestCase
{
    #[Test]
    public function aQueryWithoutFilterOrSortIsTheFirstPage(): void
    {
        $query = new Query();

        self::assertNull($query->filter);
        self::assertSame([], $query->sorts);
        self::assertSame([1, 20], [$query->page->number, $query->page->size]);
    }

    #[Test]
    public function aQueryKeepsItsSortsInOrder(): void
    {
        $total = new Sort(new Field('total', FieldType::Number, sortable: true), Direction::Desc);
        $id = new Sort(new Field('id', FieldType::Integer, sortable: true));

        self::assertSame([$total, $id], (new Query(sorts: [$total, $id], page: new Page(2, 5)))->sorts);
    }

    #[Test]
    public function aFieldIsSortedOnceAndSortsAreAListOfSort(): void
    {
        $total = new Sort(new Field('total', FieldType::Number, sortable: true));
        $cases = [
            'names each field once' => [$total, new Sort(new Field('total', FieldType::Number, sortable: true), Direction::Desc)],
            'must be a list of sorts' => [$total, 'id'],
        ];

        foreach ($cases as $rule => $sorts) {
            try {
                // @phpstan-ignore argument.type (sorts from outside the types are the point)
                new Query(sorts: $sorts);
                self::fail($rule);
            } catch (InvalidQueryException $error) {
                self::assertSame(QueryFilterCode::InvalidSort, $error->errorCode);
                self::assertSame("[QF_4308] The sort {$rule}.", $error->getMessage());
            }
        }

        try {
            // @phpstan-ignore argument.type
            new Query(sorts: ['first' => $total]);
            self::fail('a list');
        } catch (InvalidQueryException $error) {
            self::assertSame('[QF_4308] The sort must be a list of sorts.', $error->getMessage());
        }
    }
}
