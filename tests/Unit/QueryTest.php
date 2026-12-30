<?php

declare(strict_types=1);

namespace KaririCode\QueryFilter\Tests\Unit;

use KaririCode\QueryFilter\Core\Ast\Page;
use KaririCode\QueryFilter\Core\Ast\Sort;
use KaririCode\QueryFilter\Core\Policy\Field;
use KaririCode\QueryFilter\Enum\Direction;
use KaririCode\QueryFilter\Enum\FieldType;
use KaririCode\QueryFilter\Exception\InvalidSortException;
use KaririCode\QueryFilter\Exception\QueryFilterCode;
use KaririCode\QueryFilter\Exception\UnsupportedQueryException;
use KaririCode\QueryFilter\Query;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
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
    #[Group('fail-closed')]
    public function aFieldIsSortedOnceAndSortsAreAListOfSort(): void
    {
        $total = new Sort(new Field('total', FieldType::Number, sortable: true));
        $id = new Sort(new Field('id', FieldType::Integer, sortable: true));

        try {
            new Query(sorts: [$id, $total, new Sort(new Field('total', FieldType::Number, sortable: true), Direction::Desc)]);
            self::fail('a field sorted twice');
        } catch (InvalidSortException $error) {
            self::assertSame(QueryFilterCode::InvalidSort, $error->errorCode);
            self::assertSame('[QF_4308] The sort names the field "total" twice.', $error->getMessage());
            self::assertSame('total', $error->field);
        }

        foreach (['a sort that is a text' => [$total, 'id'], 'sorts by key' => ['first' => $total]] as $case => $sorts) {
            try {
                // @phpstan-ignore argument.type (sorts from outside the types are the point)
                new Query(sorts: $sorts);
                self::fail($case);
            } catch (UnsupportedQueryException $error) {
                self::assertSame(QueryFilterCode::UnsupportedQuery, $error->errorCode);
                self::assertSame('[QF_4372] The sorts of a query are a list of Sort.', $error->getMessage(), $case);
            }
        }
    }
}
