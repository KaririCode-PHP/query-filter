<?php

declare(strict_types=1);

namespace KaririCode\QueryFilter\Tests\Integration;

use DateTimeImmutable;
use KaririCode\NoSql\Core\Document\MongoDocumentClient;
use KaririCode\NoSql\Core\Driver\Document\MongoDbConnection;
use KaririCode\NoSql\ValueObject\DocumentConnectionParams;
use KaririCode\NoSql\ValueObject\FindOptions;
use KaririCode\QueryFilter\Core\Compiler\MongoCompiler;
use KaririCode\QueryFilter\Query;
use KaririCode\QueryFilter\Tests\Support\Orders;
use MongoDB\BSON\UTCDateTime;
use PHPUnit\Framework\Attributes\CoversClass;

/**
 * The scenarios on MongoDB, through kariricode/nosql's MongoDocumentClient,
 * on the server named by QUERY_FILTER_MONGODB_HOSTS (`127.0.0.1:27017`;
 * QUERY_FILTER_MONGODB_REPLICA_SET for a replica set), in the database
 * `kc_query_filter_it`, which the suite drops and fills. Without the
 * variable, the suite is skipped. Absent values are left out of the
 * documents, dates are BSON dates.
 */
#[CoversClass(MongoCompiler::class)]
final class MongoDbTest extends BackendTestCase
{
    private static ?MongoDocumentClient $client = null;

    #[\Override]
    protected function setUp(): void
    {
        if (self::hosts() === '') {
            self::markTestSkipped('QUERY_FILTER_MONGODB_HOSTS names no MongoDB server.');
        }
    }

    /** @return list<mixed> */
    #[\Override]
    protected function idsFor(Query $query): array
    {
        $compiled = (new MongoCompiler())->compile($query);
        $documents = self::client()->find('orders', $compiled->filter, new FindOptions(sort: $compiled->sort, limit: $compiled->limit, skip: $compiled->skip));

        return array_map(static fn(array $document): mixed => $document['id'] ?? null, iterator_to_array($documents, false));
    }

    private static function client(): MongoDocumentClient
    {
        if (self::$client !== null) {
            return self::$client;
        }

        $replicaSet = getenv('QUERY_FILTER_MONGODB_REPLICA_SET');
        $client = new MongoDocumentClient(new MongoDbConnection(new DocumentConnectionParams(
            database: 'kc_query_filter_it',
            hosts: explode(',', self::hosts()),
            replicaSet: is_string($replicaSet) && $replicaSet !== '' ? $replicaSet : null,
        )));
        $client->dropCollection('orders');
        $client->insertMany('orders', array_map(static fn(array $row): array => array_map(static fn(mixed $value): mixed => $value instanceof DateTimeImmutable ? new UTCDateTime($value) : $value, $row), Orders::rows()));

        return self::$client = $client;
    }

    private static function hosts(): string
    {
        $hosts = getenv('QUERY_FILTER_MONGODB_HOSTS');

        return is_string($hosts) ? $hosts : '';
    }
}
