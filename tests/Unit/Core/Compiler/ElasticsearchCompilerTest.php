<?php

declare(strict_types=1);

namespace KaririCode\QueryFilter\Tests\Unit\Core\Compiler;

use KaririCode\QueryFilter\Core\Ast\Node;
use KaririCode\QueryFilter\Core\Compiler\ElasticsearchCompiler;
use KaririCode\QueryFilter\Exception\UnsupportedQueryException;
use KaririCode\QueryFilter\Query;
use KaririCode\QueryFilter\Tests\Support\CompilerFixture;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(ElasticsearchCompiler::class)]
final class ElasticsearchCompilerTest extends TestCase
{
    #[Test]
    public function theFilterRunsInFilterContextWithItsSortAndPage(): void
    {
        $present = static fn(string $field, array $excluded): array => ['bool' => ['filter' => [['exists' => ['field' => $field]]], 'must_not' => [$excluded]]];

        self::assertSame([
            'query' => ['bool' => ['filter' => [['bool' => ['filter' => [
                ['terms' => ['status' => ['paid', 'open']]],
                $present('status', ['term' => ['status' => 'x']]),
                ['range' => ['total' => ['gte' => 10.5]]],
                ['bool' => ['should' => [
                    ['wildcard' => ['c.full_name' => ['value' => '*50%_off!*', 'case_insensitive' => true]]],
                    ['term' => ['paid' => true]],
                    ['prefix' => ['c.full_name' => ['value' => 'Ab', 'case_insensitive' => true]]],
                    ['wildcard' => ['c.full_name' => ['value' => '*z', 'case_insensitive' => true]]],
                ], 'minimum_should_match' => 1]],
                ['range' => ['created_at' => ['lt' => '2026-05-01T10:00:00.250Z']]],
                ['range' => ['created_at' => ['gt' => '2026-01-01T00:00:00.000Z']]],
                ['exists' => ['field' => 'id']],
                $present('id', ['terms' => ['id' => [1, 2]]]),
            ]]]]]],
            'sort' => [['total' => ['order' => 'desc', 'missing' => '_last']], ['c.full_name' => ['order' => 'asc', 'missing' => '_first']]],
            'from' => 10,
            'size' => 10,
        ], (new ElasticsearchCompiler())->compile(CompilerFixture::query()));
    }

    #[Test]
    public function aQueryWithoutFilterMatchesAll(): void
    {
        $body = (new ElasticsearchCompiler())->compile(new Query());

        self::assertEquals(['match_all' => (object) []], $body['query']);
        self::assertSame('{"match_all":{}}', json_encode($body['query']));
        self::assertSame([[], 0, 20], [$body['sort'], $body['from'], $body['size']]);
    }

    /** @return iterable<string, array{array<string, mixed>, array<string, mixed>}> */
    public static function conditions(): iterable
    {
        yield 'eq' => [['id' => '7'], ['term' => ['id' => 7]]];
        yield 'exists false' => [['status' => ['exists' => 'false']], ['bool' => ['must_not' => [['exists' => ['field' => 'status']]]]]];
        yield 'contains escapes the wildcards' => [['status' => ['contains' => 'a*b?c\\d']], ['wildcard' => ['status' => ['value' => '*a\\*b\\?c\\\\d*', 'case_insensitive' => true]]]];
        yield 'ends_with escapes the wildcards' => [['status' => ['ends_with' => '?']], ['wildcard' => ['status' => ['value' => '*\\?', 'case_insensitive' => true]]]];
        yield 'starts_with needs no escape' => [['status' => ['starts_with' => 'a*?']], ['prefix' => ['status' => ['value' => 'a*?', 'case_insensitive' => true]]]];
        yield 'an or' => [['or' => [['id' => '1'], ['id' => '2']]], ['bool' => ['should' => [['term' => ['id' => 1]], ['term' => ['id' => 2]]], 'minimum_should_match' => 1]]];
    }

    /**
     * @param array<string, mixed> $filter
     * @param array<string, mixed> $expected
     */
    #[Test]
    #[DataProvider('conditions')]
    public function aConditionIsATermLevelQuery(array $filter, array $expected): void
    {
        self::assertSame(['bool' => ['filter' => [$expected]]], (new ElasticsearchCompiler())->compile(CompilerFixture::parse(['filter' => $filter]))['query']);
    }

    #[Test]
    #[Group('fail-closed')]
    public function aNodeOfAnotherKindIsRefused(): void
    {
        $this->expectExceptionObject(UnsupportedQueryException::foreignNode());

        (new ElasticsearchCompiler())->compile(new Query(new class implements Node {}));
    }
}
