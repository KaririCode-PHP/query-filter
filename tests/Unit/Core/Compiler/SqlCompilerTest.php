<?php

declare(strict_types=1);

namespace KaririCode\QueryFilter\Tests\Unit\Core\Compiler;

use KaririCode\Database\Contract\Platform;
use KaririCode\Database\Core\Connection\ConnectionFactory;
use KaririCode\Database\Core\Platform\MySqlPlatform;
use KaririCode\Database\Core\Platform\PostgreSqlPlatform;
use KaririCode\Database\Core\Platform\SqlitePlatform;
use KaririCode\Database\ValueObject\ConnectionParams;
use KaririCode\Database\ValueObject\PlatformVersion;
use KaririCode\QueryFilter\Core\Ast\Node;
use KaririCode\QueryFilter\Core\Compiler\Sql\Predicates;
use KaririCode\QueryFilter\Core\Compiler\SqlCompiler;
use KaririCode\QueryFilter\Core\Compiler\SqlQuery;
use KaririCode\QueryFilter\Core\Policy\Field;
use KaririCode\QueryFilter\Core\Policy\FilterPolicy;
use KaririCode\QueryFilter\Enum\FieldType;
use KaririCode\QueryFilter\Exception\UnsupportedQueryException;
use KaririCode\QueryFilter\Query;
use KaririCode\QueryFilter\QueryParser;
use KaririCode\QueryFilter\Tests\Support\CompilerFixture;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(SqlCompiler::class)]
#[CoversClass(SqlQuery::class)]
#[CoversClass(Predicates::class)]
final class SqlCompilerTest extends TestCase
{
    private const string WHERE = '(%1$s IN (:qf1, :qf2) AND %1$s <> :qf3 AND %2$s >= :qf4 AND (LOWER(%3$s) LIKE :qf5 ESCAPE \'!\' OR %4$s = :qf6 OR LOWER(%3$s) LIKE :qf7 ESCAPE \'!\' OR LOWER(%3$s) LIKE :qf8 ESCAPE \'!\') AND %5$s < :qf9 AND %5$s > :qf10 AND %6$s IS NOT NULL AND %6$s NOT IN (:qf11, :qf12))';

    /** @return iterable<string, array{Platform, list<string>, string}> */
    public static function platforms(): iterable
    {
        yield 'SQLite' => [new SqlitePlatform(new PlatformVersion('sqlite', 3)), ['"status"', '"total"', '"c"."full_name"', '"paid"', '"created_at"', '"id"'], '"total" DESC, "c"."full_name" ASC'];
        yield 'MySQL' => [new MySqlPlatform(new PlatformVersion('mysql', 8)), ['`status`', '`total`', '`c`.`full_name`', '`paid`', '`created_at`', '`id`'], '`total` DESC, `c`.`full_name` ASC'];
        yield 'PostgreSQL' => [new PostgreSqlPlatform(new PlatformVersion('postgresql', 16)), ['"status"', '"total"', '"c"."full_name"', '"paid"', '"created_at"', '"id"'], '"total" DESC NULLS LAST, "c"."full_name" ASC NULLS FIRST'];
    }

    /** @param list<string> $columns */
    #[Test]
    #[DataProvider('platforms')]
    public function compileWritesTheWhereTheOrderAndThePage(Platform $platform, array $columns, string $orderBy): void
    {
        $sql = (new SqlCompiler($platform))->compile(CompilerFixture::query());
        $offset = $platform instanceof PostgreSqlPlatform ? '+00:00' : '';

        self::assertSame(sprintf(self::WHERE, ...$columns), $sql->where);
        self::assertSame(
            ['qf1' => 'paid', 'qf2' => 'open', 'qf3' => 'x', 'qf4' => '10.5', 'qf5' => '%50!%!_off!!%', 'qf6' => true, 'qf7' => 'ab%', 'qf8' => '%z', 'qf9' => '2026-05-01 10:00:00.250' . $offset, 'qf10' => '2026-01-01 00:00:00' . $offset, 'qf11' => 1, 'qf12' => 2],
            $sql->parameters,
        );
        self::assertSame(['qf1' => 2, 'qf2' => 2, 'qf3' => 2, 'qf4' => 2, 'qf5' => 2, 'qf6' => 5, 'qf7' => 2, 'qf8' => 2, 'qf9' => 2, 'qf10' => 2, 'qf11' => 1, 'qf12' => 1], $sql->types);
        self::assertSame($orderBy, $sql->orderBy);
        self::assertSame([10, 10], [$sql->limit, $sql->offset]);
    }

    #[Test]
    public function aQueryWithoutFilterOrSortLeavesThemEmpty(): void
    {
        $sql = (new SqlCompiler(new SqlitePlatform(new PlatformVersion('sqlite', 3))))->compile(new Query());

        self::assertSame(['', [], [], '', 20, 0], [$sql->where, $sql->parameters, $sql->types, $sql->orderBy, $sql->limit, $sql->offset]);
    }

    #[Test]
    public function sortingQuotesReservedTargetsByStoredSegment(): void
    {
        $parser = new QueryParser(new FilterPolicy([
            new Field('item.rank', FieldType::Integer, target: 'order', sortable: true),
            new Field('label', FieldType::Text, target: 'catalog.group', sortable: true),
        ]));
        $compiler = new SqlCompiler(new MySqlPlatform(new PlatformVersion('mysql', 8)));

        self::assertSame('`order` ASC, `catalog`.`group` DESC', $compiler->compile($parser->parse(['sort' => 'item.rank,-label']))->orderBy);
    }

    #[Test]
    public function oneConditionNeedsNoParentheses(): void
    {
        $sql = (new SqlCompiler(new SqlitePlatform(new PlatformVersion('sqlite', 3))))->compile(CompilerFixture::parse(['filter' => ['id' => ['exists' => 'false']]]));

        self::assertSame('"id" IS NULL', $sql->where);
        self::assertSame([], $sql->parameters);
    }

    /** @return iterable<string, array{array<string, mixed>, string, mixed}> */
    public static function comparisons(): iterable
    {
        yield 'eq' => [['id' => '7'], '"id" = :qf1', 7];
        yield 'gt' => [['id' => ['gt' => '7']], '"id" > :qf1', 7];
        yield 'lte' => [['id' => ['lte' => '7']], '"id" <= :qf1', 7];
        yield 'a whole date' => [['created_at' => '2026-05-01T10:00:00+02:00'], '"created_at" = :qf1', '2026-05-01 08:00:00'];
        yield 'a number with all its digits' => [['total' => '1234567890123.45'], '"total" = :qf1', '1234567890123.45'];
        yield 'false' => [['paid' => 'false'], '"paid" = :qf1', false];
        yield 'a text match keeps no wildcard of the client' => [['name' => ['ends_with' => '!%_']], 'LOWER("c"."full_name") LIKE :qf1 ESCAPE \'!\'', '%!!!%!_'];
        yield 'a text match lowers beyond ASCII' => [['name' => ['starts_with' => 'ÁGUA']], 'LOWER("c"."full_name") LIKE :qf1 ESCAPE \'!\'', 'água%'];
        yield 'a sigma inside a word has one small letter' => [['name' => ['contains' => 'ΟΔΟΣΗΜΑ']], 'LOWER("c"."full_name") LIKE :qf1 ESCAPE \'!\'', '%οδοσημα%'];
    }

    /** @param array<string, mixed> $filter */
    #[Test]
    #[DataProvider('comparisons')]
    public function eachOperatorBecomesItsPredicate(array $filter, string $where, mixed $parameter): void
    {
        $sql = (new SqlCompiler(new SqlitePlatform(new PlatformVersion('sqlite', 3))))->compile(CompilerFixture::parse(['filter' => $filter]));

        self::assertSame([$where, ['qf1' => $parameter]], [$sql->where, $sql->parameters]);
    }

    /** @return iterable<string, array{string, array<string, string>}> */
    public static function lettersWithTwoSmallForms(): iterable
    {
        yield 'a last sigma in capitals' => ['50% ΟΔΟΣ', ['qf1' => '%50!% οδος%', 'qf2' => '%50!% οδοσ%']];
        yield 'a last sigma as it is written' => ['Οδος Ερμου', ['qf1' => '%οδος ερμου%', 'qf2' => '%οδοσ ερμου%']];
        yield 'one word in capitals and one not' => ['ΠΑΠΑΣ Γιωργος', ['qf1' => '%παπας γιωργος%', 'qf2' => '%παπασ γιωργος%', 'qf3' => '%παπασ γιωργοσ%']];
        yield 'an I with a dot' => ['İzmir', ['qf1' => "%i\u{307}zmir%", 'qf2' => '%izmir%']];
    }

    /** @param array<string, string> $patterns */
    #[Test]
    #[DataProvider('lettersWithTwoSmallForms')]
    public function aLetterThatDatabasesLowerInTwoWaysIsComparedInEachSpelling(string $text, array $patterns): void
    {
        $sql = (new SqlCompiler(new SqlitePlatform(new PlatformVersion('sqlite', 3))))->compile(CompilerFixture::parse(['filter' => ['name' => ['contains' => $text]]]));
        $matches = array_map(static fn(string $name): string => 'LOWER("c"."full_name") LIKE :' . $name . ' ESCAPE \'!\'', array_keys($patterns));

        self::assertSame(['(' . implode(' OR ', $matches) . ')', $patterns], [$sql->where, $sql->parameters]);
    }

    #[Test]
    public function aNumberKeepsItsShortestTextWhateverPhpIniSays(): void
    {
        $settings = ['precision' => ini_set('precision', '5'), 'serialize_precision' => ini_set('serialize_precision', '17')];

        try {
            $sql = (new SqlCompiler(new SqlitePlatform(new PlatformVersion('sqlite', 3))))->compile(CompilerFixture::parse(['filter' => ['total' => ['in' => '19.99,1234567890123.45,1e25']]]));
        } finally {
            foreach ($settings as $name => $value) {
                ini_set($name, (string) $value);
            }
        }

        self::assertSame(['qf1' => '19.99', 'qf2' => '1234567890123.45', 'qf3' => '1.0E+25'], $sql->parameters);
    }

    #[Test]
    public function aDateForPostgreSqlCarriesItsOffset(): void
    {
        $sql = (new SqlCompiler(new PostgreSqlPlatform(new PlatformVersion('postgresql', 16))))->compile(CompilerFixture::parse(['filter' => ['created_at' => ['in' => '2026-05-01T10:00:00+02:00,2026-05-01T10:00:00.250Z']]]));

        self::assertSame(['qf1' => '2026-05-01 08:00:00+00:00', 'qf2' => '2026-05-01 10:00:00.250+00:00'], $sql->parameters);
    }

    #[Test]
    public function applyAddsTheQueryToABuilderAndKeepsItsOwnPredicates(): void
    {
        $connection = (new ConnectionFactory())->createConnection(new ConnectionParams(driver: 'pdo_sqlite', database: ':memory:'));
        $builder = $connection->createQueryBuilder()->select('id')->from('orders', 'o')->where('o.tenant_id = :tenant')->setParameter('tenant', 7);
        $query = CompilerFixture::parse(['filter' => ['or' => [['status' => 'paid'], ['total' => ['lt' => '5']]]], 'sort' => '-total,id', 'page' => ['number' => '3', 'size' => '5']]);

        self::assertSame($builder, (new SqlCompiler($connection->platform))->apply($query, $builder));
        self::assertSame('SELECT id FROM orders o WHERE o.tenant_id = :tenant AND ("status" = :dcValue1 OR "total" < :dcValue2) ORDER BY "total" DESC, "id" ASC LIMIT 5 OFFSET 10', $builder->sql());
        self::assertSame(['tenant' => 7, ':dcValue1' => 'paid', ':dcValue2' => '5'], $builder->parameters());
        self::assertSame([':dcValue1' => 2, ':dcValue2' => 2], $builder->parameterTypes());
    }

    #[Test]
    public function applyWithoutFilterOrSortOnlyPages(): void
    {
        $connection = (new ConnectionFactory())->createConnection(new ConnectionParams(driver: 'pdo_sqlite', database: ':memory:'));
        $builder = $connection->createQueryBuilder()->select('id')->from('orders');

        (new SqlCompiler($connection->platform))->apply(new Query(), $builder);

        self::assertSame('SELECT id FROM orders LIMIT 20', $builder->sql());
    }

    #[Test]
    #[Group('fail-closed')]
    public function aNodeOfAnotherKindIsRefused(): void
    {
        $this->expectExceptionObject(UnsupportedQueryException::foreignNode());

        (new SqlCompiler(new SqlitePlatform(new PlatformVersion('sqlite', 3))))->compile(new Query(new class implements Node {}));
    }
}
