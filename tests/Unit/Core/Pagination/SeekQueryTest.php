<?php

declare(strict_types=1);

namespace KaririCode\QueryFilter\Tests\Unit\Core\Pagination;

use KaririCode\QueryFilter\Core\Ast\KeysetPage;
use KaririCode\QueryFilter\Core\Ast\SeekBoundary;
use KaririCode\QueryFilter\Core\Ast\Sort;
use KaririCode\QueryFilter\Core\Compiler\ArrayFilter;
use KaririCode\QueryFilter\Core\Pagination\SeekQuery;
use KaririCode\QueryFilter\Core\Pagination\SeekResult;
use KaririCode\QueryFilter\Core\Policy\Field;
use KaririCode\QueryFilter\Core\Policy\Limits;
use KaririCode\QueryFilter\Enum\FieldType;
use KaririCode\QueryFilter\Enum\SeekDirection;
use KaririCode\QueryFilter\Exception\UnsupportedQueryException;
use KaririCode\QueryFilter\Query;
use PHPUnit\Framework\Attributes\CoversClass;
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
    public function rejectsAnEmptyBoundary(): void
    {
        $this->expectException(UnsupportedQueryException::class);
        new SeekBoundary([]);
    }

    #[Test]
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
    public function rejectsInvalidSeekConfigurations(): void
    {
        $id = new Sort(new Field('id', FieldType::Integer, sortable: true));
        $text = new Sort(new Field('name', FieldType::Text, sortable: true));
        $alias = new Sort(new Field('alias', FieldType::Integer, target: 'id', sortable: true));
        $cases = [
            [new Query(), new KeysetPage(), 'id'],
            [new Query(sorts: [$id]), new KeysetPage(), 'other'],
            [new Query(sorts: [$id]), new KeysetPage(101), 'id'],
            [new Query(sorts: [$id]), new KeysetPage(1, new SeekBoundary([1, 2])), 'id'],
            [new Query(sorts: [$text]), new KeysetPage(), 'name'],
            [new Query(sorts: [$alias, $id]), new KeysetPage(), 'id'],
        ];

        foreach ($cases as [$query, $page, $key]) {
            try {
                (new SeekQuery())->build($query, $page, $key, new Limits());
                self::fail('Invalid seek configuration was accepted.');
            } catch (UnsupportedQueryException $error) {
                self::assertStringContainsString('QF_4372', $error->getMessage());
            }
        }
    }

    #[Test]
    public function refusesAnUnauthorizedComparison(): void
    {
        $query = new Query(sorts: [
            new Sort(new Field('id', FieldType::Integer, operators: [], sortable: true)),
        ]);
        $this->expectException(\KaririCode\QueryFilter\Exception\OperatorNotAllowedException::class);
        (new SeekQuery())->build($query, new KeysetPage(1, new SeekBoundary([1])), 'id', new Limits());
    }

    #[Test]
    public function anEmptyResultHasNoContinuation(): void
    {
        $result = new SeekResult(new KeysetPage(2), []);
        self::assertSame([], $result->rows);
        self::assertFalse($result->hasMore);
    }
}
