<?php

declare(strict_types=1);

/*
 * Instruction lane query-filter-parse (KaririCode Specification 4.12.0
 * §13.4, ADR-007): the work the package adds to each list request it
 * reads. Devkit passes the number of passes in $argv[1] and counts the
 * instructions of one steady pass. A pass reads 100 query strings, built
 * before the passes, against a policy of five fields: each filters by a
 * text list, a number, a date and an "or" group of a text match and an
 * integer list, sorts by two fields and pages, and SqlCompiler turns the
 * query into a PostgreSQL WHERE clause with its parameters.
 */

use KaririCode\Database\Core\Platform\PostgreSqlPlatform;
use KaririCode\Database\ValueObject\PlatformVersion;
use KaririCode\QueryFilter\Core\Compiler\SqlCompiler;
use KaririCode\QueryFilter\Core\Policy\Field;
use KaririCode\QueryFilter\Core\Policy\FilterPolicy;
use KaririCode\QueryFilter\Enum\FieldType;
use KaririCode\QueryFilter\Enum\Operator;
use KaririCode\QueryFilter\QueryParser;

require __DIR__ . '/../../vendor/autoload.php';

const LANE_REQUESTS = 100;

$parser = new QueryParser(new FilterPolicy([
    new Field('status', FieldType::Text, operators: [Operator::Eq, Operator::In]),
    new Field('total', FieldType::Number, sortable: true),
    new Field('created_at', FieldType::DateTime, sortable: true),
    new Field('customer.name', FieldType::Text, operators: [Operator::Contains], target: 'customer_name'),
    new Field('id', FieldType::Integer, sortable: true),
]));
$compiler = new SqlCompiler(new PostgreSqlPlatform(new PlatformVersion('postgresql', 16)));
$requests = [];

for ($request = 0; $request < LANE_REQUESTS; ++$request) {
    $requests[] = [
        'filter' => [
            'status' => ['in' => 'paid,refunded'],
            'total' => ['gte' => (string) (100 + $request)],
            'created_at' => ['lt' => '2026-12-01T00:00:00Z'],
            'or' => [['customer.name' => ['contains' => 'ann']], ['id' => ['in' => '1,2,' . (3 + $request)]]],
        ],
        'sort' => '-created_at,id',
        'page' => ['number' => (string) (1 + $request % 5), 'size' => '50'],
    ];
}

$passes = max(1, (int) ($argv[1] ?? 1));
$parameters = 0;

for ($pass = 0; $pass < $passes; ++$pass) {
    $parameters = 0;

    foreach ($requests as $request) {
        $parameters += count($compiler->compile($parser->parse($request))->parameters);
    }
}

if ($parameters !== LANE_REQUESTS * 8) {
    fwrite(STDERR, "query-filter-parse: a lane total is off\n");
    exit(1);
}
