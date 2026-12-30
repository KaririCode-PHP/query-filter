<?php

declare(strict_types=1);

namespace KaririCode\QueryFilter\Tests\Integration;

use KaririCode\Database\Core\Connection\DefaultConnection;
use KaririCode\Database\DsnParser;
use KaririCode\QueryFilter\Core\Compiler\SqlCompiler;
use KaririCode\QueryFilter\Core\Policy\Field;
use KaririCode\QueryFilter\Core\Policy\FilterPolicy;
use KaririCode\QueryFilter\Enum\FieldType;
use KaririCode\QueryFilter\QueryParser;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;

/**
 * The scenarios on PostgreSQL, named by QUERY_FILTER_PGSQL_URL
 * (`pgsql://kc:kc@127.0.0.1:5432/kc_test`); the texts in the "C"
 * collation, dates as `timestamp(3)` in UTC. Without the variable, the
 * suite is skipped.
 */
#[CoversClass(SqlCompiler::class)]
final class PostgreSqlTest extends SqlTestCase
{
    #[Test]
    public function aDateMeansTheSameMomentWhateverTheTimeZoneOfTheSession(): void
    {
        $connection = self::open();
        $connection->executeStatement("SET TIME ZONE 'America/Sao_Paulo'");
        $connection->executeStatement('CREATE TEMPORARY TABLE qf_moments (id INTEGER, zoned TIMESTAMPTZ(3), plain TIMESTAMP(3))');
        $connection->executeStatement("INSERT INTO qf_moments VALUES (1, '2026-01-01T00:00:00Z', '2026-01-01T00:00:00'), (2, '2026-01-01T03:00:00Z', '2026-01-01T03:00:00')");
        $parser = new QueryParser(new FilterPolicy([new Field('zoned', FieldType::DateTime), new Field('plain', FieldType::DateTime)]));

        foreach (['zoned', 'plain'] as $column) {
            $builder = $connection->createQueryBuilder()->select('id')->from('qf_moments');
            (new SqlCompiler($connection->platform))->apply($parser->parse(['filter' => [$column => '2026-01-01T00:00:00Z']]), $builder);

            self::assertSame([1], self::ids($builder->executeQuery()->fetchAllAssociative()), $column);
        }
    }

    #[Test]
    public function aLastSigmaAndAnIWithADotAreFoundWhateverTheCollation(): void
    {
        $connection = self::open();
        $connection->executeStatement('CREATE TEMPORARY TABLE qf_words (id INTEGER, plain TEXT, icu TEXT COLLATE "und-x-icu")');
        $connection->executeStatement("INSERT INTO qf_words SELECT id, word, word FROM (VALUES (1, 'ΟΔΟΣ'), (2, 'Οδος Ερμου'), (3, 'ΟΔΗΓΟΣ'), (4, 'İzmir'), (5, 'ΠΑΠΑΣ Γιωργος')) AS words (id, word)");
        $parser = new QueryParser(new FilterPolicy([new Field('id', FieldType::Integer, sortable: true), new Field('plain', FieldType::Text), new Field('icu', FieldType::Text)]));

        foreach (['plain', 'icu'] as $column) {
            foreach (['ΟΔΟΣ' => [1, 2], 'οδος' => [1, 2], 'İzmir' => [4], 'ΠΑΠΑΣ Γιωργος' => [5]] as $text => $expected) {
                $builder = $connection->createQueryBuilder()->select('id')->from('qf_words');
                (new SqlCompiler($connection->platform))->apply($parser->parse(['filter' => [$column => ['starts_with' => $text]], 'sort' => 'id']), $builder);

                self::assertSame($expected, self::ids($builder->executeQuery()->fetchAllAssociative()), $column . ', ' . $text);
            }
        }
    }

    #[\Override]
    protected static function open(): DefaultConnection
    {
        $url = getenv('QUERY_FILTER_PGSQL_URL');

        if (!is_string($url) || $url === '') {
            self::markTestSkipped('QUERY_FILTER_PGSQL_URL names no PostgreSQL server.');
        }

        return self::factory()->createConnection((new DsnParser())->parse($url));
    }

    #[\Override]
    protected static function table(): string
    {
        $text = 'TEXT COLLATE "C"';

        return "CREATE TABLE qf_orders (id INTEGER PRIMARY KEY, status {$text}, customer {$text}, total DOUBLE PRECISION, items INTEGER, paid BOOLEAN, created_at TIMESTAMP(3), note {$text}, city {$text})";
    }
}
