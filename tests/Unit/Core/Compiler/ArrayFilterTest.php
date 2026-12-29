<?php

declare(strict_types=1);

namespace KaririCode\QueryFilter\Tests\Unit\Core\Compiler;

use DateTimeImmutable;
use KaririCode\QueryFilter\Core\Ast\Node;
use KaririCode\QueryFilter\Core\Compiler\ArrayFilter;
use KaririCode\QueryFilter\Core\Policy\Field;
use KaririCode\QueryFilter\Core\Policy\FilterPolicy;
use KaririCode\QueryFilter\Enum\FieldType;
use KaririCode\QueryFilter\Exception\UnsupportedQueryException;
use KaririCode\QueryFilter\Query;
use KaririCode\QueryFilter\QueryParser;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(ArrayFilter::class)]
final class ArrayFilterTest extends TestCase
{
    /** @return iterable<string, array{array<string, mixed>, list<int>}> */
    public static function filters(): iterable
    {
        yield 'eq compares types: an integer is not its text' => [['filter' => ['items' => '3']], [1]];
        yield 'a number equals an integer of the same value' => [['filter' => ['total' => '10']], [2]];
        yield 'a nested target' => [['filter' => ['city' => 'Crato']], [2]];
        yield 'ne skips absent and null' => [['filter' => ['city' => ['ne' => 'Crato']]], [1]];
        yield 'gt skips a text where a number is wanted' => [['filter' => ['total' => ['gt' => '0']]], [1, 2]];
        yield 'lt skips absent values' => [['filter' => ['items' => ['lt' => '100']]], [1, 2]];
        yield 'lte' => [['filter' => ['items' => ['lte' => '2']]], [2]];
        yield 'gte' => [['filter' => ['items' => ['gte' => '3']]], [1]];
        yield 'a text match on a number never matches' => [['filter' => ['label' => ['contains' => '1']]], []];
        yield 'a text match lowers beyond ASCII' => [['filter' => ['label' => ['contains' => 'ÁGUA']]], [1]];
        yield 'a date from its RFC 3339 text' => [['filter' => ['at' => ['gte' => '2026-05-01T09:00:00.001Z']]], [1, 3]];
        yield 'a date to the millisecond' => [['filter' => ['at' => '2026-05-01T09:00:00.001Z']], [3]];
        yield 'a text that is no date is present but never compares' => [['filter' => ['at' => ['exists' => 'true'], 'or' => [['at' => ['lt' => '2100-01-01']], ['items' => '2']]]], [1, 2, 3]];
        yield 'a boolean compares only with a boolean' => [['filter' => ['flag' => 'true']], [1]];
        yield 'exists false finds absent and null' => [['filter' => ['flag' => ['exists' => 'false']]], [3, 4]];
        yield 'or' => [['filter' => ['or' => [['items' => '3'], ['city' => 'Crato']]]], [1, 2]];
        yield 'and keeps a row only when every member matches' => [['filter' => ['and' => [['items' => ['in' => '2,3']], ['flag' => 'true']]]], [1]];
        yield 'in' => [['filter' => ['items' => ['in' => '2,9']]], [2]];
        yield 'nin skips absent values, not values of another type' => [['filter' => ['items' => ['nin' => '2']]], [1, 3]];
        yield 'starts_with' => [['filter' => ['label' => ['starts_with' => 'águ']]], [1]];
        yield 'starts_with is not contains' => [['filter' => ['label' => ['starts_with' => 'gua']]], []];
        yield 'ends_with' => [['filter' => ['label' => ['ends_with' => 'UA']]], [1]];
        yield 'ends_with is not contains' => [['filter' => ['label' => ['ends_with' => 'gu']]], []];
        yield 'a millisecond before the next second' => [['filter' => ['at' => ['lt' => '2026-05-01T09:00:00.002Z']]], [3]];
    }

    /**
     * @param array<string, mixed> $parameters
     * @param list<int>            $expected
     */
    #[Test]
    #[DataProvider('filters')]
    public function rowsAreKeptAsEveryCompilerKeepsThem(array $parameters, array $expected): void
    {
        self::assertSame($expected, self::ids((new ArrayFilter())->apply(self::parse($parameters), self::rows())));
    }

    #[Test]
    public function aLastSigmaAndAnIWithADotAreFoundInEverySpelling(): void
    {
        $rows = [['id' => 1, 'label' => 'ΟΔΟΣ'], ['id' => 2, 'label' => 'Οδος Ερμου'], ['id' => 3, 'label' => 'ΟΔΟΣΗΜΑ'], ['id' => 4, 'label' => 'ΟΔΗΓΟΣ'], ['id' => 5, 'label' => 'İzmir'], ['id' => 6, 'label' => 'izmir']];

        foreach (['ΟΔΟΣ' => [1, 2, 3], 'οδος' => [1, 2, 3], 'İZMİR' => [5, 6], 'izmir' => [5, 6]] as $text => $expected) {
            self::assertSame($expected, self::ids((new ArrayFilter())->apply(self::parse(['filter' => ['label' => ['starts_with' => $text]]]), $rows)), $text);
        }
    }

    #[Test]
    public function absentAndNullSortFirstAscendingAndLastDescending(): void
    {
        $rows = [['id' => 1, 'items' => 2], ['id' => 2], ['id' => 3, 'items' => null], ['id' => 4, 'items' => 1], ['id' => 5, 'items' => 2]];

        self::assertSame([2, 3, 4, 1, 5], self::ids((new ArrayFilter())->apply(self::parse(['sort' => 'items']), $rows)));
        self::assertSame([1, 5, 4, 2, 3], self::ids((new ArrayFilter())->apply(self::parse(['sort' => '-items']), $rows)));
        self::assertSame([5, 1, 4, 3, 2], self::ids((new ArrayFilter())->apply(self::parse(['sort' => '-items,-id']), $rows)));
    }

    #[Test]
    public function momentsCompareToTheMillisecondAcrossASecond(): void
    {
        $rows = [['id' => 1, 'at' => '2026-05-01T10:00:00.999Z'], ['id' => 2, 'at' => '2026-05-01T10:00:01.000Z'], ['id' => 3, 'at' => new DateTimeImmutable('2026-05-01T10:00:01.0009Z')]];

        self::assertSame([2, 3], self::ids((new ArrayFilter())->apply(self::parse(['filter' => ['at' => '2026-05-01T10:00:01Z']]), $rows)));
        self::assertSame([1], self::ids((new ArrayFilter())->apply(self::parse(['filter' => ['at' => ['lt' => '2026-05-01T10:00:01Z']]]), $rows)));
        self::assertSame([3, 2, 1], self::ids((new ArrayFilter())->apply(self::parse(['sort' => '-at,-id']), $rows)));
    }

    #[Test]
    public function nullSortsBeforeAnEmptyTextAndTiesKeepTheNextKey(): void
    {
        $rows = [['id' => 1, 'label' => ''], ['id' => 2, 'label' => null], ['id' => 3, 'label' => 'a'], ['id' => 4, 'label' => 'a'], ['id' => 5, 'label' => '']];

        self::assertSame([2, 5, 1, 4, 3], self::ids((new ArrayFilter())->apply(self::parse(['sort' => 'label,-id']), $rows)));
        self::assertSame([3, 4, 1, 5, 2], self::ids((new ArrayFilter())->apply(self::parse(['sort' => '-label,id']), $rows)));
    }

    /** Rows of the application may hold another type than the field's: the sort follows PHP's order for them and never fails. */
    #[Test]
    public function aSortOverMixedTypesNeverFails(): void
    {
        $rows = [['id' => 1, 'label' => 'b'], ['id' => 2, 'label' => 10], ['id' => 3, 'at' => 'not a date'], ['id' => 4, 'at' => new DateTimeImmutable('2026-05-01T00:00:00Z')], ['id' => 5, 'label' => 2.5]];

        self::assertSame([3, 4, 5, 2, 1], self::ids((new ArrayFilter())->apply(self::parse(['sort' => 'label,id']), $rows)));
        self::assertSame([1, 2, 5, 3, 4], self::ids((new ArrayFilter())->apply(self::parse(['sort' => 'at,id']), $rows)));
    }

    #[Test]
    public function textsSortByteByByteAndDatesAsMoments(): void
    {
        $rows = [['id' => 1, 'label' => 'b'], ['id' => 2, 'label' => 'B'], ['id' => 3, 'label' => 'a'], ['id' => 4, 'label' => 'ab']];

        self::assertSame([2, 3, 4, 1], self::ids((new ArrayFilter())->apply(self::parse(['sort' => 'label']), $rows)));

        // Texts that read as numbers still sort byte by byte, as every store sorts a text.
        $numbers = [['id' => 1, 'label' => '9'], ['id' => 2, 'label' => '10'], ['id' => 3, 'label' => '1e1']];

        self::assertSame([2, 3, 1], self::ids((new ArrayFilter())->apply(self::parse(['sort' => 'label']), $numbers)));

        $dates = [['id' => 1, 'at' => '2026-05-01T10:00:00+02:00'], ['id' => 2, 'at' => new DateTimeImmutable('2026-05-01T07:00:00.0005Z')], ['id' => 3, 'at' => '2026-05-01T07:59:59Z'], ['id' => 4, 'at' => new DateTimeImmutable('2026-05-01T07:00:00Z')]];

        // 10:00+02:00 is 08:00Z; 07:00:00.0005 is 07:00:00.000 to the millisecond, so it ties with id 4 and keeps its place.
        self::assertSame([2, 4, 3, 1], self::ids((new ArrayFilter())->apply(self::parse(['sort' => 'at']), $dates)));
    }

    #[Test]
    public function rowsArePagedAfterTheSort(): void
    {
        $rows = array_map(static fn(int $id): array => ['id' => $id], range(1, 7));

        self::assertSame([4, 3, 2], self::ids((new ArrayFilter())->apply(self::parse(['sort' => '-id', 'page' => ['number' => '2', 'size' => '3']]), $rows)));
        self::assertSame([], self::ids((new ArrayFilter())->apply(self::parse(['page' => ['number' => '4', 'size' => '3']]), $rows)));
        self::assertSame([1, 2, 3, 4, 5, 6, 7], self::ids((new ArrayFilter())->apply(new Query(), new \ArrayIterator($rows))));
    }

    #[Test]
    #[Group('fail-closed')]
    public function aNodeOfAnotherKindIsRefused(): void
    {
        $this->expectExceptionObject(UnsupportedQueryException::foreignNode());

        (new ArrayFilter())->apply(new Query(new class implements Node {}), [['id' => 1]]);
    }

    /** @return list<array<string, mixed>> */
    private static function rows(): array
    {
        return [
            ['id' => 1, 'items' => 3, 'total' => 9.5, 'label' => 'Água', 'flag' => true, 'at' => '2026-05-01T09:00:00.002Z', 'address' => ['city' => 'Fortaleza']],
            ['id' => 2, 'items' => 2, 'total' => 10, 'label' => 1, 'flag' => 'true', 'at' => 'not a date', 'address' => ['city' => 'Crato']],
            ['id' => 3, 'items' => '3', 'total' => 'cheap', 'label' => null, 'flag' => null, 'at' => new DateTimeImmutable('2026-05-01T09:00:00.0015Z'), 'address' => 'Natal'],
            ['id' => 4, 'address' => ['city' => null]],
        ];
    }

    /** @param array<array-key, mixed> $parameters */
    private static function parse(array $parameters): Query
    {
        return (new QueryParser(new FilterPolicy([
            new Field('id', FieldType::Integer, sortable: true),
            new Field('items', FieldType::Integer, sortable: true),
            new Field('total', FieldType::Number),
            new Field('label', FieldType::Text, sortable: true),
            new Field('flag', FieldType::Boolean),
            new Field('at', FieldType::DateTime, sortable: true),
            new Field('city', FieldType::Text, target: 'address.city'),
        ])))->parse($parameters);
    }

    /**
     * @param list<array<array-key, mixed>> $rows
     *
     * @return list<mixed>
     */
    private static function ids(array $rows): array
    {
        return array_map(static fn(array $row): mixed => $row['id'] ?? null, $rows);
    }
}
