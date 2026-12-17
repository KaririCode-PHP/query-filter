<?php

declare(strict_types=1);

namespace KaririCode\QueryFilter\Tests\Integration;

use KaririCode\QueryFilter\Core\Compiler\ArrayFilter;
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
}
