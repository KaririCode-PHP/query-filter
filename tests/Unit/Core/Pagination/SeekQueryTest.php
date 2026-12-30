<?php

declare(strict_types=1);

namespace KaririCode\QueryFilter\Tests\Unit\Core\Pagination;

use KaririCode\QueryFilter\Core\Ast\Condition;
use KaririCode\QueryFilter\Core\Ast\KeysetPage;
use KaririCode\QueryFilter\Core\Ast\Page;
use KaririCode\QueryFilter\Core\Ast\SeekBoundary;
use KaririCode\QueryFilter\Core\Ast\Sort;
use KaririCode\QueryFilter\Core\Compiler\ArrayFilter;
use KaririCode\QueryFilter\Core\Pagination\SeekQuery;
use KaririCode\QueryFilter\Core\Pagination\SeekResult;
use KaririCode\QueryFilter\Core\Policy\Field;
use KaririCode\QueryFilter\Core\Policy\Limits;
use KaririCode\QueryFilter\Enum\FieldType;
use KaririCode\QueryFilter\Enum\Operator;
use KaririCode\QueryFilter\Enum\SeekDirection;
use KaririCode\QueryFilter\Exception\OperatorNotAllowedException;
use KaririCode\QueryFilter\Exception\UnsupportedQueryException;
use KaririCode\QueryFilter\Query;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(SeekQuery::class)]
#[CoversClass(SeekResult::class)]
#[CoversClass(KeysetPage::class)]
#[CoversClass(SeekBoundary::class)]
final class SeekQueryTest extends TestCase
{
    #[Test]
    public function traversesDuplicatePrimaryKeysInBothDirections(): void
    {
        $query = new Query(sorts: [
            new Sort(new Field('rank', FieldType::Integer, sortable: true)),
            new Sort(new Field('id', FieldType::Integer, sortable: true)),
        ]);
        $rows = [['rank' => 1, 'id' => 1], ['rank' => 1, 'id' => 2], ['rank' => 1, 'id' => 3], ['rank' => 2, 'id' => 4]];
        $forward = new KeysetPage(1, new SeekBoundary([1, 2]));
        $backward = new KeysetPage(1, new SeekBoundary([2, 4]), SeekDirection::Backward);
        foreach ([$forward, $backward] as $page) {
            $compiled = (new SeekQuery())->build($query, $page, 'id', new Limits());
            $result = new SeekResult($page, (new ArrayFilter())->apply($compiled, $rows));
            self::assertSame([['rank' => 1, 'id' => 3]], $result->rows);
            self::assertTrue($result->hasMore);
        }
    }

    #[Test]
    #[Group('fail-closed')]
    public function rejectsAnEmptyBoundary(): void
    {
        $this->expectException(UnsupportedQueryException::class);
        new SeekBoundary([]);
    }

    #[Test]
    #[Group('fail-closed')]
    public function rejectsProbeOverflow(): void
    {
        $this->expectException(UnsupportedQueryException::class);
        new KeysetPage(PHP_INT_MAX);
    }

    #[Test]
    public function restoresBackwardPresentationOrder(): void
    {
        $page = new KeysetPage(2, direction: SeekDirection::Backward);
        $result = new SeekResult($page, [['id' => 3], ['id' => 2], ['id' => 1]]);
        self::assertSame([['id' => 2], ['id' => 3]], $result->rows);
        self::assertTrue($result->hasMore);
    }

    #[Test]
    #[Group('fail-closed')]
    public function rejectsInvalidSeekConfigurations(): void
    {
        $id = new Sort(new Field('id', FieldType::Integer, sortable: true));
        $rank = new Sort(new Field('rank', FieldType::Integer, sortable: true));
        $text = new Sort(new Field('name', FieldType::Text, sortable: true));
        $alias = new Sort(new Field('alias', FieldType::Integer, target: 'id', sortable: true));
        $sorts = '[QF_4372] A seek sorts on integer fields with distinct targets and ends with its unique key.';
        $limits = '[QF_4372] A seek starts at the first page, and its sorts, page size and probe row stay within the limits.';
        $cases = [
            'no sorts' => [new Query(), new KeysetPage(), 'id', new Limits(), $sorts],
            'another unique key' => [new Query(sorts: [$id]), new KeysetPage(), 'other', new Limits(), $sorts],
            'a text sort' => [new Query(sorts: [$text]), new KeysetPage(), 'name', new Limits(), $sorts],
            'one target twice' => [new Query(sorts: [$alias, $id]), new KeysetPage(), 'id', new Limits(), $sorts],
            'a later page' => [new Query(sorts: [$id], page: new Page(2)), new KeysetPage(), 'id', new Limits(), $limits],
            'more sorts than the limit' => [new Query(sorts: [$rank, $id]), new KeysetPage(), 'id', new Limits(maxSorts: 1), $limits],
            'a size above the limit' => [new Query(sorts: [$id]), new KeysetPage(101), 'id', new Limits(), $limits],
            'a probe beyond the window' => [new Query(sorts: [$id]), new KeysetPage(3), 'id', new Limits(defaultPageSize: 3, maxPageSize: 3, maxWindow: 3), $limits],
            'a boundary of another arity' => [new Query(sorts: [$id]), new KeysetPage(1, new SeekBoundary([1, 2])), 'id', new Limits(), '[QF_4372] A seek boundary holds a non-empty list of integer keys, one for each sort.'],
        ];

        foreach ($cases as $case => [$query, $page, $key, $limit, $message]) {
            try {
                (new SeekQuery())->build($query, $page, $key, $limit);
                self::fail($case);
            } catch (UnsupportedQueryException $error) {
                self::assertSame($message, $error->getMessage(), $case);
            }
        }
    }

    #[Test]
    public function acceptsASeekAtItsLimits(): void
    {
        $query = new Query(sorts: [
            new Sort(new Field('rank', FieldType::Integer, sortable: true)),
            new Sort(new Field('id', FieldType::Integer, sortable: true)),
        ]);
        $limits = new Limits(maxSorts: 2, defaultPageSize: 2, maxPageSize: 2, maxWindow: 3);

        $compiled = (new SeekQuery())->build($query, new KeysetPage(2), 'id', $limits);

        self::assertNull($compiled->filter);
        self::assertSame(1, $compiled->page->number);
        self::assertSame(3, $compiled->page->size);
    }

    #[Test]
    #[Group('fail-closed')]
    public function rejectsAPageWithoutRows(): void
    {
        $this->expectException(UnsupportedQueryException::class);
        $this->expectExceptionMessage('[QF_4372] A seek page size is positive and leaves room for a continuation probe.');
        new KeysetPage(0);
    }

    #[Test]
    #[Group('fail-closed')]
    public function rejectsBoundaryKeysThatAreNotAListOfIntegers(): void
    {
        foreach (['keys by name' => ['id' => 5], 'a text key' => ['5'], 'a null key' => [null]] as $case => $keys) {
            try {
                // @phpstan-ignore argument.type (keys from outside the types are the point)
                new SeekBoundary($keys);
                self::fail($case);
            } catch (UnsupportedQueryException $error) {
                self::assertSame('[QF_4372] A seek boundary holds a non-empty list of integer keys, one for each sort.', $error->getMessage(), $case);
            }
        }
    }

    #[Test]
    #[Group('fail-closed')]
    public function rejectsRowsBeyondTheProbe(): void
    {
        foreach (['one row too many' => [['id' => 1], ['id' => 2], ['id' => 3]], 'rows by key' => ['first' => ['id' => 1]]] as $case => $rows) {
            try {
                // @phpstan-ignore argument.type (rows from outside the types are the point)
                new SeekResult(new KeysetPage(1), $rows);
                self::fail($case);
            } catch (UnsupportedQueryException $error) {
                self::assertSame('[QF_4372] A seek result is a list of at most the page size and one probe row.', $error->getMessage(), $case);
            }
        }
    }

    #[Test]
    #[Group('fail-closed')]
    public function refusesAnUnauthorizedComparison(): void
    {
        $query = new Query(sorts: [
            new Sort(new Field('id', FieldType::Integer, operators: [], sortable: true)),
        ]);
        $this->expectException(OperatorNotAllowedException::class);
        (new SeekQuery())->build($query, new KeysetPage(1, new SeekBoundary([1])), 'id', new Limits());
    }

    #[Test]
    public function keepsTheFilterOfTheQueryBesideTheSeek(): void
    {
        $query = new Query(
            filter: new Condition(field: new Field('active', FieldType::Boolean), operator: Operator::Eq, value: true),
            sorts: [new Sort(new Field('id', FieldType::Integer, sortable: true))],
        );
        $rows = [['id' => 1, 'active' => true], ['id' => 2, 'active' => false], ['id' => 3, 'active' => true]];
        $page = new KeysetPage(1, new SeekBoundary([1]));

        $compiled = (new SeekQuery())->build($query, $page, 'id', new Limits());

        self::assertSame([['id' => 3, 'active' => true]], (new SeekResult($page, (new ArrayFilter())->apply($compiled, $rows)))->rows);
    }

    #[Test]
    public function aDefaultPageStartsForwardFromTheBeginning(): void
    {
        $page = new KeysetPage();

        self::assertSame(20, $page->size);
        self::assertNull($page->boundary);
        self::assertSame(SeekDirection::Forward, $page->direction);
    }

    #[Test]
    public function aFullPageWithoutTheProbeRowHasNoContinuation(): void
    {
        $result = new SeekResult(new KeysetPage(2), [['id' => 1], ['id' => 2]]);

        self::assertSame([['id' => 1], ['id' => 2]], $result->rows);
        self::assertFalse($result->hasMore);
    }

    #[Test]
    public function anEmptyResultHasNoContinuation(): void
    {
        $result = new SeekResult(new KeysetPage(2), []);
        self::assertSame([], $result->rows);
        self::assertFalse($result->hasMore);
    }
}
