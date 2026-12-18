<?php

declare(strict_types=1);

namespace KaririCode\QueryFilter\Tests\Integration;

use Closure;
use KaririCode\QueryFilter\Core\Ast\KeysetPage;
use KaririCode\QueryFilter\Core\Ast\SeekBoundary;
use KaririCode\QueryFilter\Core\Ast\Sort;
use KaririCode\QueryFilter\Core\Compiler\ArrayFilter;
use KaririCode\QueryFilter\Core\Pagination\SeekQuery;
use KaririCode\QueryFilter\Core\Pagination\SeekResult;
use KaririCode\QueryFilter\Enum\SeekDirection;
use KaririCode\QueryFilter\Query;
use KaririCode\QueryFilter\QueryParser;
use KaririCode\QueryFilter\Tests\Support\Orders;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * Every scenario of Orders, run by one store and by ArrayFilter: the store
 * must return the ids the scenario states, in order, and ArrayFilter the
 * same ones, so the meaning of each operator is one across the compilers.
 * The seeks of ADR-008 walk the same rows page by page, both ways.
 */
abstract class BackendTestCase extends TestCase
{
    /**
     * The ids the store returns for the query, in the order it returns them.
     *
     * @return list<mixed>
     */
    abstract protected function idsFor(Query $query): array;

    /**
     * @param array<string, mixed> $parameters
     * @param list<int>|null       $expected
     */
    #[Test]
    #[DataProvider('scenarios')]
    public function theStoreAnswersAsTheReferenceDoes(array $parameters, ?array $expected): void
    {
        $query = (new QueryParser(Orders::policy()))->parse($parameters);
        $reference = array_map(static fn(array $row): mixed => $row['id'] ?? null, (new ArrayFilter())->apply($query, Orders::rows()));

        self::assertSame($expected, $reference, 'ArrayFilter');
        self::assertSame($expected, $this->idsFor($query));
    }

    /** @return array<string, array{array<string, mixed>, list<int>|null}> */
    public static function scenarios(): array
    {
        return Orders::cases();
    }

    /**
     * A keyset walk, page by page, run by the store and by ArrayFilter:
     * forward from the start and backward from the end, each walk returns
     * every row of the scenario once, in the order of its sorts.
     *
     * @param array<string, mixed> $parameters
     * @param list<int>            $expected
     */
    #[Test]
    #[DataProvider('seeks')]
    public function theStoreSeeksAsTheReferenceDoes(array $parameters, int $size, array $expected): void
    {
        $query = (new QueryParser(Orders::policy()))->parse($parameters);
        $reference = static fn(Query $page): array => array_map(static fn(array $row): mixed => $row['id'] ?? null, (new ArrayFilter())->apply($page, Orders::rows()));

        foreach ([SeekDirection::Forward, SeekDirection::Backward] as $direction) {
            self::assertSame($expected, self::walk($query, $size, $direction, $reference), 'ArrayFilter, ' . $direction->name);
            self::assertSame($expected, self::walk($query, $size, $direction, $this->idsFor(...)), $direction->name);
        }
    }

    /**
     * Duplicate primary keys, mixed directions, a filter beside the seek
     * and no rows; a page of two or three ends inside a run of equal
     * primary keys, so the boundary is often equal to the next row.
     *
     * @return array<string, array{array<string, mixed>, int, list<int>}>
     */
    public static function seeks(): array
    {
        return [
            'duplicate items, ascending, two a page' => [['sort' => 'items,id'], 2, [5, 2, 8, 11, 4, 6, 1, 9, 12, 7, 3, 10]],
            'items descending then id ascending, three a page' => [['sort' => '-items,id'], 3, [10, 3, 7, 1, 9, 12, 4, 6, 2, 8, 11, 5]],
            'a filter beside the seek' => [['filter' => ['status' => 'paid'], 'sort' => 'items,-id'], 2, [4, 12, 9, 1, 7]],
            'no rows' => [['filter' => ['status' => 'archived'], 'sort' => 'id'], 2, []],
        ];
    }

    /**
     * The ids of every page of a walk, in presentation order.
     *
     * @param Closure(Query): list<mixed> $ids the ids the store returns for a query
     *
     * @return list<mixed>
     */
    private static function walk(Query $query, int $size, SeekDirection $direction, Closure $ids): array
    {
        $walked = [];
        $page = new KeysetPage($size, direction: $direction);

        for ($pages = 0; $pages <= count(Orders::rows()); ++$pages) {
            $rows = array_map(static fn(mixed $id): array => ['id' => $id], $ids((new SeekQuery())->build($query, $page, 'id', Orders::policy()->limits)));
            $result = new SeekResult($page, $rows);
            $found = array_column($result->rows, 'id');
            $walked = $direction === SeekDirection::Forward ? [...$walked, ...$found] : [...$found, ...$walked];

            if (!$result->hasMore) {
                return $walked;
            }

            $edge = $direction === SeekDirection::Forward ? $found[count($found) - 1] : $found[0];
            $page = new KeysetPage($size, new SeekBoundary(self::keys($query, $edge)), $direction);
        }

        self::fail('the walk did not end');
    }

    /**
     * The sort keys of the row of Orders with the id, in the order of the sorts.
     *
     * @return list<int>
     */
    private static function keys(Query $query, mixed $id): array
    {
        $row = array_find(Orders::rows(), static fn(array $row): bool => ($row['id'] ?? null) === $id) ?? self::fail('no order has the id');

        return array_map(static function (Sort $sort) use ($row): int {
            $key = $row[$sort->field->name] ?? null;

            return is_int($key) ? $key : self::fail($sort->field->name . ' is not an integer');
        }, $query->sorts);
    }
}
