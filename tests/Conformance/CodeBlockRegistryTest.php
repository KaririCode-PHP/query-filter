<?php

declare(strict_types=1);

namespace KaririCode\QueryFilter\Tests\Conformance;

use KaririCode\Exception\ErrorCodeTable;
use KaririCode\QueryFilter\Exception\QueryFilterCode;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * QueryFilterCode against the ecosystem registry of record, CODE-BLOCKS.md
 * of kariricode/exception, read from the installed package (ADR-005).
 */
#[CoversNothing]
final class CodeBlockRegistryTest extends TestCase
{
    private const string REGISTRY = __DIR__ . '/../../vendor/kariricode/exception/CODE-BLOCKS.md';

    #[Test]
    public function queryFilterCodeIsAValidCodeTable(): void
    {
        $table = new ErrorCodeTable(QueryFilterCode::class);

        self::assertSame('QF', $table->prefix);
        self::assertSame([4300, 4399], [$table->block->first, $table->block->last]);
    }

    #[Test]
    public function theRegistryGivesThisPackageItsBlockAndPrefix(): void
    {
        $rows = array_values(array_filter(
            file(self::REGISTRY, FILE_IGNORE_NEW_LINES) ?: [],
            static fn(string $line): bool => str_contains($line, '| kariricode/query-filter |'),
        ));

        self::assertCount(1, $rows, 'one block for kariricode/query-filter');
        self::assertMatchesRegularExpression('/\A\| 4300–4399 \| QF \| kariricode\/query-filter \| (released|claimed) \|/u', $rows[0]);
    }

    #[Test]
    public function codesFollowTheDocumentedLayout(): void
    {
        $ranges = [
            'a query the policy refuses' => [4300, 4339],
            'a policy or a compiler set up wrong' => [4370, 4399],
        ];

        foreach (QueryFilterCode::cases() as $case) {
            $inRange = array_filter($ranges, static fn(array $range): bool => $case->value >= $range[0] && $case->value <= $range[1]);
            self::assertCount(1, $inRange, $case->name . ' sits in a documented range');
        }

        self::assertCount(13, QueryFilterCode::cases());
    }
}
