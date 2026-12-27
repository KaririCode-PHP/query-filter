# KaririCode QueryFilter

[![CI](https://github.com/KaririCode-PHP/query-filter/actions/workflows/ci.yml/badge.svg)](https://github.com/KaririCode-PHP/query-filter/actions/workflows/ci.yml)
[![Packagist](https://img.shields.io/packagist/v/kariricode/query-filter)](https://packagist.org/packages/kariricode/query-filter)
[![PHP](https://img.shields.io/badge/PHP-%5E8.4-777BB4)](composer.json)
[![License](https://img.shields.io/badge/license-MIT-green)](LICENSE)
[![ARFA](https://img.shields.io/badge/ARFA-1.3%20level%201-blue)](#conformance)
[![ASVS](https://img.shields.io/badge/ASVS-5.0%20level%202-blue)](SECURITY.md)
[![Spec](https://img.shields.io/badge/Spec-4.8.1-blue)](https://github.com/KaririCode-PHP/specification/releases/tag/v4.8.1)

Filtering, sorting and paging for REST APIs: an allow-list policy reads `filter`, `sort` and `page`, and compiles them to SQL, MongoDB and Elasticsearch with one meaning.

A collection endpoint lets the client narrow, order and page what it gets:
`GET /orders?filter[status][in]=paid,refunded&filter[total][gte]=100&sort=-total&page[size]=20`.
This package reads those parameters against a policy that names every
field a client may use, with its type, its operators and the limits of a
query, and refuses everything else with a coded error. The result compiles
to parameterised SQL for kariricode/database, to a MongoDB filter, to an
Elasticsearch or OpenSearch body, or applies to rows in memory, and each
operator means the same on every one of them.

## Contents

- [Overview](#overview)
- [Requirements](#requirements)
- [Installation](#installation)
- [Usage](#usage)
- [The request](#the-request)
- [Policies and limits](#policies-and-limits)
- [Compilers](#compilers)
- [One meaning](#one-meaning)
- [Keyset pages](#keyset-pages)
- [Limits](#limits)
- [Architecture](#architecture)
- [Ecosystem](#ecosystem)
- [Errors](#errors)
- [Conformance](#conformance)
- [Compatibility](#compatibility)
- [Upgrading](#upgrading)
- [Development](#development)
- [Documentation](#documentation)
- [Security](#security)
- [Contributing](#contributing)
- [Changelog](#changelog)
- [License](#license)

## Overview

- **An allow-list policy.** A `FilterPolicy` names each field a client may
  filter or sort by, with its type, the operators it takes and where it is
  stored, and `Limits` bound the conditions, the nesting, the lists, the
  texts, the sorts and the pages. A name the policy does not hold is a
  coded 400, never ignored
  ([ADR-002](docs/adr/ADR-002-the-policy-is-an-allow-list.md)).
- **Strict values.** A query string holds only text: `QueryParser` reads
  each value as its field's type (integer, number, boolean, RFC 3339 date
  to the millisecond) and refuses one that does not read, instead of
  leaving a store to coerce it
  ([ADR-002](docs/adr/ADR-002-the-policy-is-an-allow-list.md)).
- **One query, four compilers.** The request becomes a `Query`, a tree of
  conditions with sorts and a page, which `SqlCompiler`, `MongoCompiler`,
  `ElasticsearchCompiler` and `ArrayFilter` compile for their store
  ([ADR-001](docs/adr/ADR-001-one-query-compiled-per-store.md)).
- **One meaning on every store.** `ne` never matches null, text matches
  ignore case, texts compare byte by byte, absent values sort first, dates
  compare to the millisecond, wherever the query runs. CI runs 48 scenarios
  on SQLite, PostgreSQL, MariaDB, MongoDB, Elasticsearch and OpenSearch
  ([ADR-003](docs/adr/ADR-003-one-meaning-on-every-store.md)).
- **No injection by construction.** SQL values are parameters and
  identifiers come from the policy, quoted by the platform; `LIKE`
  wildcards, regular expressions and search wildcards are escaped; a value
  never becomes a MongoDB operator ([SECURITY.md](SECURITY.md)).
- **No dependency you do not use.** The runtime needs kariricode/exception
  alone; kariricode/database, ext-mongodb and kariricode/nosql are
  suggestions for the compilers that write for them
  ([ADR-004](docs/adr/ADR-004-compilers-and-their-dependencies.md)).
- **One code per mistake.** Every exception carries a code of the QF block,
  4300–4399, on a family base of kariricode/exception
  ([ADR-005](docs/adr/ADR-005-exceptions-and-the-qf-code-block.md)).

## Requirements

PHP ^8.4 with ext-mbstring, and `kariricode/exception` ^2.1.7 (the family
bases and the QF block of codes, which 2.1.7 registers). For the compilers:
`kariricode/database` ^5.0 for `SqlCompiler`; ext-mongodb for dates in
`MongoCompiler`; `kariricode/nosql` ^5.0 to run MongoDB filters and search
bodies, or any client of those stores.

## Installation

```bash
composer require kariricode/query-filter
```

## Usage

A policy for an orders endpoint, a request read against it, and the
result applied to rows in memory. The same `Query` compiles for SQL,
MongoDB or Elasticsearch ([Compilers](#compilers)).

```php
use KaririCode\QueryFilter\Core\Compiler\ArrayFilter;
use KaririCode\QueryFilter\Core\Policy\Field;
use KaririCode\QueryFilter\Core\Policy\FilterPolicy;
use KaririCode\QueryFilter\Enum\FieldType;
use KaririCode\QueryFilter\Enum\Operator;
use KaririCode\QueryFilter\QueryParser;

$policy = new FilterPolicy([
    new Field('id', FieldType::Integer, sortable: true),
    new Field('status', FieldType::Text, operators: [Operator::Eq, Operator::In]),
    new Field('total', FieldType::Number, sortable: true),
    new Field('customer', FieldType::Text, operators: [Operator::Contains]),
    new Field('created_at', FieldType::DateTime, sortable: true),
]);

// $_GET of /orders?filter[status][in]=paid,refunded&filter[total][gte]=100&sort=-total&page[size]=2
$query = (new QueryParser($policy))->parse([
    'filter' => ['status' => ['in' => 'paid,refunded'], 'total' => ['gte' => '100']],
    'sort' => '-total',
    'page' => ['size' => '2'],
]);

$orders = [
    ['id' => 1, 'status' => 'paid', 'total' => 120.5, 'customer' => 'Ana Souza', 'created_at' => '2026-01-05T10:00:00Z'],
    ['id' => 2, 'status' => 'open', 'total' => 15.0, 'customer' => 'Bia Lima', 'created_at' => '2026-01-06T12:30:00Z'],
    ['id' => 3, 'status' => 'refunded', 'total' => 300.0, 'customer' => 'Caio Melo', 'created_at' => '2026-02-01T08:15:00Z'],
    ['id' => 4, 'status' => 'paid', 'total' => 99.99, 'customer' => 'Dora Lins', 'created_at' => '2026-02-14T23:59:59Z'],
];

foreach ((new ArrayFilter())->apply($query, $orders) as $order) {
    echo $order['id'], ' ', $order['total'], "\n";   // 3 300, then 1 120.5
}
```

## The request

Three parameters, in the bracket form PHP and most clients parse into
arrays (`$_GET`, `$request->getQueryParams()`), after JSON:API's `filter`,
`sort` and `page` families:

| Parameter | Form | Meaning |
|---|---|---|
| `filter[f]=v` | a value | `f` equals `v` |
| `filter[f][op]=v` | an operator | `f op v`; several operators on one field join with `and` |
| `filter[or][0][f]=v&filter[or][1][g]=w` | a group | `or` (or `and`) over a list of filters of the same form |
| `sort=-total,id` | field names | `-` for descending; up to `maxSorts` |
| `page[number]=2&page[size]=20` | whole numbers | the page, of `defaultPageSize` when not given |

Entries of `filter` join with `and`; groups nest up to `maxDepth`.

| Operator | Takes | Types |
|---|---|---|
| `eq`, `ne` | a value | all |
| `gt`, `gte`, `lt`, `lte` | a value | Integer, Number, DateTime |
| `in`, `nin` | a list, comma-separated or as an array | all but Boolean |
| `contains`, `starts_with`, `ends_with` | a text, matched ignoring case | Text |
| `exists` | `true` or `false` | all |

| Type | A value reads as | Refused, for example |
|---|---|---|
| `Text` | UTF-8, up to `maxTextLength` characters | invalid UTF-8 |
| `Integer` | `-?(0\|[1-9][0-9]*)`, within PHP's int | `+7`, `007`, `7.0`, `1e3` |
| `Number` | an integer or a decimal, an exponent allowed | `.5`, `5.`, `1e999`, `0x1A` |
| `Boolean` | `true`, `false`, `1`, `0` | `yes` |
| `DateTime` | RFC 3339: `2026-05-01`, or `2026-05-01T10:00:00.250-03:00`; kept in UTC | no offset, more than three decimals |

## Policies and limits

```php
use KaririCode\QueryFilter\Core\Ast\Sort;
use KaririCode\QueryFilter\Core\Policy\Field;
use KaririCode\QueryFilter\Core\Policy\FilterPolicy;
use KaririCode\QueryFilter\Core\Policy\Limits;
use KaririCode\QueryFilter\Enum\Direction;
use KaririCode\QueryFilter\Enum\FieldType;
use KaririCode\QueryFilter\Enum\Operator;

$createdAt = new Field('created_at', FieldType::DateTime, sortable: true);
$policy = new FilterPolicy(
    fields: [
        $createdAt,
        new Field('status', FieldType::Text, operators: [Operator::Eq, Operator::In, Operator::Nin]),
        new Field('customer', FieldType::Text, target: 'c.name', operators: [Operator::StartsWith]),
        new Field('rank', FieldType::Integer, operators: [], sortable: true),
    ],
    limits: new Limits(maxConditions: 10, maxPageSize: 50),
    defaultSort: [new Sort($createdAt, Direction::Desc)],
);

echo count($policy->fields), ' fields, pages of up to ', $policy->limits->maxPageSize, "\n";   // 4 fields, pages of up to 50
```

A field is filterable with the operators it names, or with every operator
of its type; `target` says where it is stored (a column, `table.column`, a
document path), so a public name need not match the schema; a field with
no operator only sorts. `Limits` defaults to 20 conditions, groups 2
levels deep, lists of 100 values, texts of 256 characters, 3 sort keys,
pages of 20 and at most 100, within the first 10,000 results.

## Compilers

### SQL, through kariricode/database

`apply()` adds the query to a `QueryBuilder`: the filter with `andWhere()`,
every value as a named parameter, every column quoted by the connection's
platform. `compile()` returns the fragments and their parameters for SQL
of the application's own.

```php
use KaririCode\Database\Core\Connection\ConnectionFactory;
use KaririCode\Database\ValueObject\ConnectionParams;
use KaririCode\QueryFilter\Core\Compiler\SqlCompiler;
use KaririCode\QueryFilter\Core\Policy\Field;
use KaririCode\QueryFilter\Core\Policy\FilterPolicy;
use KaririCode\QueryFilter\Enum\FieldType;
use KaririCode\QueryFilter\QueryParser;

$connection = (new ConnectionFactory())->createConnection(new ConnectionParams(driver: 'pdo_sqlite', database: ':memory:'));
$connection->executeStatement('CREATE TABLE orders (id INTEGER PRIMARY KEY, status TEXT, total REAL)');
$connection->executeStatement("INSERT INTO orders VALUES (1, 'paid', 120.5), (2, 'open', 15.0), (3, 'refunded', 300.0)");

$policy = new FilterPolicy([new Field('status', FieldType::Text), new Field('total', FieldType::Number, sortable: true)]);
$query = (new QueryParser($policy))->parse(['filter' => ['status' => ['ne' => 'open']], 'sort' => '-total']);

$builder = $connection->createQueryBuilder()->select('id')->from('orders');
(new SqlCompiler($connection->platform))->apply($query, $builder);

echo $builder->sql(), "\n";   // SELECT id FROM orders WHERE "status" <> :dcValue1 ORDER BY "total" DESC LIMIT 20
foreach ($builder->executeQuery()->fetchAllAssociative() as $row) {
    echo $row['id'], "\n";   // 3, then 1
}
```

The filter joins the builder's own predicates with `AND`; add a tenant or
ownership scope with `where()` or `andWhere()`, never `orWhere()`, so the
client's filter can only narrow it.

### MongoDB

```php
// illustrative — needs a MongoDB server and ext-mongodb
use KaririCode\NoSql\Core\Document\MongoDocumentClient;
use KaririCode\NoSql\ValueObject\FindOptions;
use KaririCode\QueryFilter\Core\Compiler\MongoCompiler;

$mongo = (new MongoCompiler())->compile($query);
$orders = $client->find('orders', $mongo->filter, new FindOptions(sort: $mongo->sort, limit: $mongo->limit, skip: $mongo->skip));
```

`$client` is a kariricode/nosql `MongoDocumentClient`; the filter is a
plain array, so any MongoDB client runs it.

### Elasticsearch and OpenSearch

```php
// illustrative — needs an Elasticsearch or OpenSearch server
use KaririCode\QueryFilter\Core\Compiler\ElasticsearchCompiler;

$result = $search->search('orders', (new ElasticsearchCompiler())->compile($query));
```

`$search` is a kariricode/nosql `RestSearchClient`. The body runs in filter
context, so hits are not scored; text fields must be `keyword` fields, or
point their `target` at a keyword subfield (`status.keyword`).

### In memory

`ArrayFilter::apply()` filters, sorts and pages a list of arrays, as in
[Usage](#usage). It serves small collections and is the reference the
integration suite checks every other compiler against.

## One meaning

| Rule | SQL | MongoDB | Elasticsearch, OpenSearch |
|---|---|---|---|
| `ne` and `nin` never match an absent or null field | `<>`, `NOT IN` | `$nin` with `null` added | `exists` and `must_not` |
| Comparisons never match an absent or null field | `>` … | `$gt` … | `range` |
| Text matches ignore case and take the text literally | `LOWER(col) LIKE … ESCAPE '!'` | `$regex` of the quoted text, `i` | `prefix`, `wildcard`, `case_insensitive` |
| `exists` is the only test for absent or null | `IS [NOT] NULL` | `$ne`/`$eq` null | `exists` |
| Absent and null sort first ascending, last descending | native; `NULLS FIRST`/`LAST` on PostgreSQL | native | `missing` |
| Texts compare byte by byte | binary collation | native | `keyword` |
| Dates are moments in UTC, to the millisecond | `Y-m-d H:i:s[.v]` | `UTCDateTime` | RFC 3339 |

What a store's own setting decides is stated in
[SPEC-001 §6](docs/spec/SPEC-001-query-filter.md#6-known-limits): the
collation of MySQL and PostgreSQL columns, case folding beyond ASCII,
fields that hold arrays, keyword mappings.

## Keyset pages

An opt-in seek, experimental ([SPEC-001 §4.1](docs/spec/SPEC-001-query-filter.md),
[ADR-008](docs/adr/ADR-008-cursor-pagination.md)). `SeekQuery` turns a query
sorted on integer fields, the last of them unique, into a query of the
same AST: the rows past a boundary, the filter of the request beside
them, the sorts reversed for a backward page, and one row more than the
page, the probe that tells whether another page follows. `SeekResult`
drops the probe and restores the order of the sorts. Every compiler runs
what `SeekQuery` returns, and the integration suite walks each seek
forward and backward on the six stores against `ArrayFilter`.

```php
use KaririCode\QueryFilter\Core\Ast\KeysetPage;
use KaririCode\QueryFilter\Core\Ast\SeekBoundary;
use KaririCode\QueryFilter\Core\Compiler\ArrayFilter;
use KaririCode\QueryFilter\Core\Pagination\SeekQuery;
use KaririCode\QueryFilter\Core\Pagination\SeekResult;
use KaririCode\QueryFilter\Core\Policy\Field;
use KaririCode\QueryFilter\Core\Policy\FilterPolicy;
use KaririCode\QueryFilter\Enum\FieldType;
use KaririCode\QueryFilter\QueryParser;

$policy = new FilterPolicy([
    new Field('id', FieldType::Integer, sortable: true),
    new Field('items', FieldType::Integer, sortable: true),
]);
$query = (new QueryParser($policy))->parse(['sort' => 'items,id']);
$orders = [['id' => 1, 'items' => 3], ['id' => 2, 'items' => 1], ['id' => 3, 'items' => 1], ['id' => 4, 'items' => 2]];

// The page after order 2, whose keys (items 1, id 2) the client's cursor held.
$page = new KeysetPage(2, new SeekBoundary([1, 2]));
$rows = (new ArrayFilter())->apply((new SeekQuery())->build($query, $page, uniqueKey: 'id', limits: $policy->limits), $orders);
$result = new SeekResult($page, $rows);

echo implode(',', array_column($result->rows, 'id')), $result->hasMore ? ' and more' : '', "\n";   // 3,4 and more
```

The application guarantees that the sort keys are never null and that the
last one is unique and immutable; `SeekQuery` checks the declared name,
not the database. The cursor itself is not read here: the HTTP layer
signs it, bounds its life and binds it to the resource, the filter, the
sort and the scope of the caller, and hands over the keys. No snapshot is
promised under concurrent writes.

## Limits

- Filters on typed scalar fields: no full-text search with relevance, no
  joins or relations, no aggregations
  ([ADR-001](docs/adr/ADR-001-one-query-compiled-per-store.md)).
- Offset paging within a window
  ([ADR-002](docs/adr/ADR-002-the-policy-is-an-allow-list.md)), and an
  opt-in keyset seek on integer sorts ([Keyset pages](#keyset-pages)); the
  cursor a client holds belongs to the HTTP layer
  ([ADR-008](docs/adr/ADR-008-cursor-pagination.md)).
- No regular expressions, no case-sensitive text matches and no
  comparison with null: `exists` tests for absent values
  ([ADR-003](docs/adr/ADR-003-one-meaning-on-every-store.md)).
- The package compiles; the application runs the query, through its own
  connection and scope
  ([ADR-004](docs/adr/ADR-004-compilers-and-their-dependencies.md)).

## Architecture

| Path | Files | Role |
|---|---|---|
| `src` | 2 | `QueryParser`, `Query` |
| `src/Core/Policy` | 3 | `FilterPolicy`, `Field`, `Limits` |
| `src/Core/Ast` | 7 | `Node`, `Condition`, `Group`, `Sort`, `Page`, `KeysetPage`, `SeekBoundary` |
| `src/Core/Pagination` | 2 | `SeekQuery`, `SeekResult` |
| `src/Enum` | 5 | `Operator`, `FieldType`, `Logical`, `Direction`, `SeekDirection` |
| `src/Core/Parser` | 2 | the readers of filters and values (`@internal`) |
| `src/Core/Compiler` | 7 | `SqlCompiler` with `SqlQuery` and `Sql\Predicates`, `MongoCompiler` with `MongoQuery`, `ElasticsearchCompiler`, `ArrayFilter` |
| `src/Exception` | 17 | `QueryFilterCode`, the marker `QueryFilterException`, the interfaces `InvalidQueryException` and `PolicyException`, and thirteen final exceptions, one per code |
| `tests` | 28 | Unit, Integration (six stores), Conformance, Support |

Details: [docs/README.md](docs/README.md). Quality gates and measured
results: [QD-V480](docs/quality/QD-V480-COMPLIANCE.md). Working on the
package: [CONTRIBUTING.md](CONTRIBUTING.md). Security policy:
[SECURITY.md](SECURITY.md).

## Ecosystem

```text
request ── $_GET ─▶ QueryParser(FilterPolicy) ─▶ Query
                                                  ├─ SqlCompiler          ─▶ kariricode/database QueryBuilder ─▶ SQLite · MySQL · PostgreSQL
                                                  ├─ MongoCompiler        ─▶ kariricode/nosql MongoDocumentClient ─▶ MongoDB
                                                  ├─ ElasticsearchCompiler ─▶ kariricode/nosql RestSearchClient ─▶ Elasticsearch · OpenSearch
                                                  └─ ArrayFilter          ─▶ rows in memory
kariricode/exception ^2.1.7   family bases · QF 4300–4399
```

The package builds on kariricode/exception and writes for
kariricode/database and kariricode/nosql without requiring them. A router
that hands it the query parameters, a serializer that renders the page,
and an OpenAPI document that lists the filters sit around it.

## Errors

Codes come from block 4300–4399, which CODE-BLOCKS.md of
`kariricode/exception` registers for kariricode/query-filter under the
prefix QF. Each code has its own final class, built only by its named
constructors ([ADR-006](docs/adr/ADR-006-one-class-per-failure.md)), on
the kariricode/exception base of its family. `$e->errorCode` is the
`QueryFilterCode` case and `getCode()` its integer; messages start with
`[QF_43xx]` and state the rule. A field or an operator the client sent is
typed data (`$field`, `$operator`) and never part of a message, so nothing
the client made up reaches a log or a response through one (Specification
E-047). The names in messages are the policy's, and the limits its
numbers. Every class implements `QueryFilterException`; the interfaces
`InvalidQueryException` (4300–4309) and `PolicyException` (4370, 4371)
keep the names of the 2.x classes, so a `catch` of them keeps working. An
API answers `InvalidQueryException` with 400, and `PolicyException` and
`UnsupportedQueryException` with 500.

| Code | `QueryFilterCode` case | Exception | Interface | Family | Named constructors |
|---|---|---|---|---|---|
| QF-4300 | `InvalidInput` | `MalformedFilterException` | `InvalidQueryException` | Validation | `notAnObject()`, `groupNotAList()`, `emptyGroup()`, `fieldWithoutValue()` |
| QF-4301 | `UnknownField` | `UnknownFieldException` | `InvalidQueryException` | Validation | `notInPolicy()` |
| QF-4302 | `OperatorNotAllowed` | `OperatorNotAllowedException` | `InvalidQueryException` | Validation | `forField()` |
| QF-4303 | `InvalidValue` | `InvalidValueException` | `InvalidQueryException` | Validation | `notOfType()` |
| QF-4304 | `TooManyConditions` | `TooManyConditionsException` | `InvalidQueryException` | Validation | `aboveLimit()` |
| QF-4305 | `TooDeep` | `FilterTooDeepException` | `InvalidQueryException` | Validation | `aboveLimit()` |
| QF-4306 | `ListTooLong` | `ListTooLongException` | `InvalidQueryException` | Validation | `aboveLimit()` |
| QF-4307 | `TextTooLong` | `TextTooLongException` | `InvalidQueryException` | Validation | `aboveLimit()` |
| QF-4308 | `InvalidSort` | `InvalidSortException` | `InvalidQueryException` | Validation | `malformed()`, `aboveLimit()`, `unknownField()`, `notSortable()`, `fieldTwice()` |
| QF-4309 | `InvalidPage` | `InvalidPageException` | `InvalidQueryException` | Validation | `unknownMember()`, `numberNotCount()`, `sizeNotCount()`, `sizeAboveLimit()`, `beyondWindow()` |
| QF-4370 | `InvalidPolicy` | `InvalidPolicyException` | `PolicyException` | Configuration | `noFields()`, `notAFieldList()`, `malformedName()`, `operatorsNotOfType()`, `fieldWithoutUse()`, `defaultSortTooLong()`, `defaultSortNotOfPolicy()`, `limitBelowOne()`, `limitsOutOfOrder()` |
| QF-4371 | `ExtensionMissing` | `ExtensionMissingException` | `PolicyException` | Configuration | `mongodbForDates()` |
| QF-4372 | `UnsupportedQuery` | `UnsupportedQueryException` | — | Configuration | `foreignNode()`, `groupWithoutNodes()`, `sortsNotAList()`, `pageOutOfRange()`, `invalidSeekBoundary()`, `invalidSeekSize()`, `invalidSeekSorts()`, `seekBeyondLimits()`, `invalidSeekRows()` |

```php
use KaririCode\QueryFilter\Core\Policy\Field;
use KaririCode\QueryFilter\Core\Policy\FilterPolicy;
use KaririCode\QueryFilter\Enum\FieldType;
use KaririCode\QueryFilter\Exception\InvalidQueryException;
use KaririCode\QueryFilter\Exception\QueryFilterCode;
use KaririCode\QueryFilter\QueryParser;

$parser = new QueryParser(new FilterPolicy([new Field('total', FieldType::Number)]));

try {
    $parser->parse(['filter' => ['password_hash' => ['starts_with' => 'a']]]);
} catch (InvalidQueryException $e) {
    var_dump($e->errorCode === QueryFilterCode::UnknownField);   // bool(true)
    echo $e->getMessage(), "\n";   // [QF_4301] The filter names a field it does not take.
}
```

## Conformance

This revision declares KaririCode Specification 4.8.1, ARFA 1.3 level 1 and
ASVS 5.0 level 2 (`composer.json`, `extra.kariricode`). Its quality record,
measured on the CI run of the revision, is
[QD-V480-COMPLIANCE](docs/quality/QD-V480-COMPLIANCE.md).

| Standard | Declared in `composer.json` |
|---|---|
| KaririCode Specification | 4.8.1 |
| ARFA | 1.3, level 1 |
| OWASP ASVS | 5.0, level 2 |
| Error codes | QF 4300–4399 |

The ASVS 5.0 requirements the package touches, with the tests behind them:
[SECURITY.md](SECURITY.md#asvs-50-requirement-map).

## Compatibility

The 37 `@api` types are covered: within 3.x, a release does not remove or
rename a type, a public method, a public property, a constant or an enum
case, and does not change a signature in a way that breaks a caller
(KaririCode Specification 4.8 §32.3). The promise also covers the request
syntax, the codes of `QueryFilterCode`, the values of the backed enums and
the meaning of each operator on each store. Message texts, the SQL text
and the shape of the MongoDB and Elasticsearch documents beyond their
meaning are not part of it; `Core\Compiler\Sql\Predicates`, `Core\Parser\Filters`
and `Core\Parser\Values` are `@internal`. The five types of the keyset seek
(`KeysetPage`, `SeekBoundary`, `SeekQuery`, `SeekResult` and
`SeekDirection`) are `@experimental`: a minor release may change them, and
the CHANGELOG then says how to upgrade.

## Upgrading

### From 2.x

3.0.0 gives each failure its own final class (ADR-006). The codes keep
their values, and 4372 is new.

| 2.x | 3.0 |
|---|---|
| `InvalidQueryException::invalidInput()` | `MalformedFilterException::notAnObject()`, `groupNotAList($group)`, `emptyGroup($group)`, `fieldWithoutValue($field)`; for a compiler given another node or a `Group` without nodes, `UnsupportedQueryException::foreignNode()`, `groupWithoutNodes($group)` |
| `InvalidQueryException::unknownField()`, `operatorNotAllowed()`, `invalidValue()` | `UnknownFieldException::notInPolicy()`, `OperatorNotAllowedException::forField()`, `InvalidValueException::notOfType($field, $type, $operator)` |
| `InvalidQueryException::tooManyConditions()`, `tooDeep()`, `listTooLong()`, `textTooLong()` | `TooManyConditionsException::aboveLimit()`, `FilterTooDeepException::aboveLimit()`, `ListTooLongException::aboveLimit()`, `TextTooLongException::aboveLimit()` |
| `InvalidQueryException::invalidSort()` | `InvalidSortException::malformed()`, `aboveLimit()`, `unknownField()`, `notSortable()`, `fieldTwice()`; for sorts that are not a list of `Sort`, `UnsupportedQueryException::sortsNotAList()` |
| `InvalidQueryException::invalidPage()` | `InvalidPageException::unknownMember()`, `numberNotCount()`, `sizeNotCount()`, `sizeAboveLimit()`, `beyondWindow()`; for a `Page` below one, `UnsupportedQueryException::pageOutOfRange()` |
| `PolicyException::invalidPolicy()` | `InvalidPolicyException::noFields()`, `notAFieldList()`, `malformedName()`, `operatorsNotOfType()`, `fieldWithoutUse()`, `defaultSortTooLong()`, `defaultSortNotOfPolicy()`, `limitBelowOne()`, `limitsOutOfOrder()` |
| `PolicyException::extensionMissing()` | `ExtensionMissingException::mongodbForDates()` |
| `Condition::expected()` | removed: `InvalidValueException` states what a value must be |

- `InvalidQueryException` and `PolicyException` are interfaces now: a
  `catch` of them keeps working.
- A compiler given a node other than `Condition` and `Group`, a `Group`
  without nodes, a `Query` whose sorts are not a list of `Sort` and a
  `Page` below one throw `UnsupportedQueryException` (4372, Configuration)
  instead of an `InvalidQueryException`: only the application's code builds
  them, and a `catch` of `InvalidQueryException` or `Validation` no longer
  takes them.
- Messages no longer repeat a field or an operator the client sent; read
  `$field` and `$operator`.

## Development

The tools come from [KaririCode Devkit](https://github.com/KaririCode-PHP/devkit)
(`kcode`): `devkit.php` pins them, `devkit.lock` locks what they install,
and they run the configs committed at the root; `require-dev` holds only
the stores' clients the suites run against. Install kcode 1.14.0 once, on
PHP 8.4, then:

```bash
composer install    # the runtime and the stores' clients, from composer.lock
kcode init          # the toolchain pinned in devkit.php, into .kcode/
composer check      # every gate CI runs, in order
composer security   # validate, audit of both locks, secret scan
composer sbom       # CycloneDX 1.5 to sbom.cdx.json
composer perf-cachegrind   # the query-filter-parse lane against its baseline (Valgrind; ADR-007)
```

| Composer script | Runs | Checks |
|---|---|---|
| `cs-check`, `cs-fix` | `kcode cs:fix --check`, `kcode cs:fix` | PER Coding Style 3.0 |
| `phpstan` | `kcode run phpstan analyse` | PHPStan at level max, no baseline |
| `psalm` | `kcode run psalm` | Psalm at error level 1, no baseline |
| `complexity` | `kcode complexity` | the budgets of Spec §13 |
| `perf-audit` | `kcode perf:audit` | the loops of Spec §13.3 |
| `perf-cachegrind` | `kcode perf:cachegrind` | the instructions of the `query-filter-parse` lane, within 1% of its baseline (§13.4) |
| `test`, `test-unit`, `test-integration`, `test-conformance` | `kcode test` | every suite, or one |
| `mutation` | `kcode run infection` | MSI and covered MSI of at least 80%, over the unit suite |
| `check` | the scripts above, in CI order | every gate |
| `security` | `composer audit` of both locks, `kcode secret:scan` | advisories and secrets |
| `sbom` | `kcode sbom` | a CycloneDX 1.5 SBOM |
| `assure` | `kcode assure` | the gates of `check` and the dependency audit, as one decision |

The integration suite runs on SQLite in memory always, and on each server
an environment variable names: `QUERY_FILTER_PGSQL_URL`,
`QUERY_FILTER_MYSQL_URL` (a DSN such as `pgsql://kc:kc@127.0.0.1:5432/kc_test`),
`QUERY_FILTER_MONGODB_HOSTS` (`127.0.0.1:27017`, with
`QUERY_FILTER_MONGODB_REPLICA_SET` for a replica set),
`QUERY_FILTER_ELASTICSEARCH_URL` and `QUERY_FILTER_OPENSEARCH_URL`; without
a variable, that store's suite is skipped. CI sets all of them.
`kcode spec:check` checks `composer.json` and the root configs against the
Specification, `kcode docs:examples:run` runs the PHP examples of this
README, and `kcode docs:verify`, `docs:lint` and `docs:references` check the
documentation, its links and their anchors.

## Documentation

- [SPEC-001: kariricode/query-filter 3.0.0](docs/spec/SPEC-001-query-filter.md)
- [Architecture decision records](docs/adr) (7)
- [QD-V480-COMPLIANCE: kariricode/query-filter](docs/quality/QD-V480-COMPLIANCE.md)
- [QD-V460-COMPLIANCE: kariricode/query-filter](docs/quality/QD-V460-COMPLIANCE.md)
- [KaririCode\QueryFilter — Documentation](docs/README.md)

## Security

The client chooses every name and value of a query, so the policy is the
whole of what it may ask: fields, operators and limits it does not grant
are refused (ASVS 5.0 V2.2.1, V8.2.3). Values reach SQL only as parameters
and MongoDB only as values; patterns are escaped for `LIKE`, `$regex` and
search wildcards (V1.2.4); the limits bound the cost of a query (V2.4.1).
See [SECURITY.md](SECURITY.md) for the threat model.

Report a vulnerability privately, as [SECURITY.md](SECURITY.md) describes;
please do not open a public issue.

## Contributing

See [CONTRIBUTING.md](CONTRIBUTING.md) for the setup and the code rules.
Questions and bug reports go to
[GitHub issues](https://github.com/KaririCode-PHP/query-filter/issues); pull
requests must pass `composer check`.

## Changelog

See [CHANGELOG.md](CHANGELOG.md).

## License

[MIT](https://github.com/KaririCode-PHP/devkit/blob/main/LICENSE) © Walmir Silva / KaririCode Framework
