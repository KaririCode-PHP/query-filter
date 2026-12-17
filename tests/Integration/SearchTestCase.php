<?php

declare(strict_types=1);

namespace KaririCode\QueryFilter\Tests\Integration;

use DateTimeImmutable;
use KaririCode\NoSql\Core\Driver\Search\HttpSearchConnection;
use KaririCode\NoSql\Core\Search\RestSearchClient;
use KaririCode\NoSql\Enum\Refresh;
use KaririCode\NoSql\ValueObject\SearchBulkAction;
use KaririCode\NoSql\ValueObject\SearchConnectionParams;
use KaririCode\NoSql\ValueObject\SearchHit;
use KaririCode\QueryFilter\Core\Compiler\ElasticsearchCompiler;
use KaririCode\QueryFilter\Query;
use KaririCode\QueryFilter\Tests\Support\Orders;

/**
 * The scenarios on a search server, through kariricode/nosql's
 * RestSearchClient, in an index of their own with keyword fields for the
 * texts, made before the first scenario and deleted after the last. The
 * subclass names the server's variable; without it, the suite is skipped.
 */
abstract class SearchTestCase extends BackendTestCase
{
    /** @var array<string, string> the index of each server's suite */
    private static array $indexes = [];

    abstract protected static function urlVariable(): string;

    #[\Override]
    protected function setUp(): void
    {
        if (static::url() === '') {
            self::markTestSkipped(static::urlVariable() . ' names no search server.');
        }
    }

    #[\Override]
    public static function tearDownAfterClass(): void
    {
        $index = self::$indexes[static::class] ?? null;

        if ($index !== null) {
            self::client()->deleteIndex($index);
            unset(self::$indexes[static::class]);
        }
    }

    /** @return list<mixed> */
    #[\Override]
    protected function idsFor(Query $query): array
    {
        $result = self::client()->search(self::index(), (new ElasticsearchCompiler())->compile($query));

        return array_map(static fn(SearchHit $hit): mixed => $hit->source['id'] ?? null, $result->hits);
    }

    protected static function url(): string
    {
        $url = getenv(static::urlVariable());

        return is_string($url) ? $url : '';
    }

    private static function client(): RestSearchClient
    {
        return new RestSearchClient(new HttpSearchConnection(new SearchConnectionParams(hosts: [static::url()])));
    }

    private static function index(): string
    {
        if (isset(self::$indexes[static::class])) {
            return self::$indexes[static::class];
        }

        $index = 'kc-query-filter-it-' . bin2hex(random_bytes(4));
        $keyword = ['type' => 'keyword'];
        $client = self::client();
        $client->createIndex($index, ['number_of_shards' => 1, 'number_of_replicas' => 0], ['properties' => [
            'id' => ['type' => 'integer'], 'status' => $keyword, 'customer' => $keyword, 'total' => ['type' => 'double'],
            'items' => ['type' => 'integer'], 'paid' => ['type' => 'boolean'], 'created_at' => ['type' => 'date'], 'note' => $keyword, 'city' => $keyword,
        ]]);
        $client->bulk(array_map(static fn(array $row): SearchBulkAction => SearchBulkAction::index($index, self::document($row), is_int($row['id'] ?? null) ? (string) $row['id'] : null), Orders::rows()), Refresh::WaitFor);

        return self::$indexes[static::class] = $index;
    }

    /**
     * A row as a JSON document: dates as RFC 3339 in UTC, to the millisecond.
     *
     * @param array<string, mixed> $row
     *
     * @return array<string, mixed>
     */
    private static function document(array $row): array
    {
        return array_map(static fn(mixed $value): mixed => $value instanceof DateTimeImmutable ? $value->format('Y-m-d\\TH:i:s.v\\Z') : $value, $row);
    }
}
