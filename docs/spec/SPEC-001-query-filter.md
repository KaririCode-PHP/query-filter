# SPEC-001 — kariricode/query-filter 3.2.0

**Status:** Accepted
**Date:** 2026-12-30 (first written 2026-12-16)
**Specification:** KaririCode Specification 4.12.0, ARFA 1.3 level 1

The normative behaviour of the package. "MUST" and "MUST NOT" are used as in
RFC 2119; each rule names the test class that checks it.

## 1. Scope

The package reads the `filter`, `sort` and `page` parameters of a request
against a policy into a `Query`, and compiles the query for SQL through
kariricode/database, for MongoDB, for Elasticsearch and OpenSearch, or
applies it to rows in memory. It opens no connection, reads no schema and
runs no query (ADR-001). Full-text search, joins and relations,
aggregations and sparse fieldsets are out of scope. HTTP cursor tokens are out of scope. Experimental integer keyset traversal is described in §4.1.

## 2. Types

| Type | Tier | Role |
|---|---|---|
| `QueryParser` | `@api` | reads request parameters into a `Query` against a policy |
| `Query` | `@api` | a filter, sorts and a page |
| `Core\Policy\FilterPolicy` | `@api` | the fields, the limits and the default sort |
| `Core\Policy\Field` | `@api` | a name, a type, its operators, its target, whether it sorts |
| `Core\Policy\Limits` | `@api` | the bounds of a query |
| `Core\Ast\Node` | `@api` | a node of the filter tree |
| `Core\Ast\Condition` | `@api` | a field, an operator and its values |
| `Core\Ast\Group` | `@api` | `and` or `or` over nodes |
| `Core\Ast\Sort` | `@api` | a sortable field and a direction |
| `Core\Ast\Page` | `@api` | a number and a size |
| `Enum\Operator` | `@api` | eq, ne, gt, gte, lt, lte, in, nin, contains, starts_with, ends_with, exists |
| `Enum\FieldType` | `@api` | Text, Integer, Number, Boolean, DateTime |
| `Enum\Logical` | `@api` | and, or |
| `Core\Ast\KeysetPage` | `@experimental` | bounded seek page and probe |
| `Core\Ast\SeekBoundary` | `@experimental` | integer boundary tuple |
| `Core\Pagination\SeekQuery` | `@experimental` | portable seek transformation |
| `Core\Pagination\SeekResult` | `@experimental` | trimmed result in presentation order |
| `Enum\SeekDirection` | `@experimental` | pure traversal direction |
| `Enum\Direction` | `@api` | asc, desc |
| `Core\Compiler\SqlCompiler` | `@api` | a query applied to a kariricode/database builder, or compiled to SQL |
| `Core\Compiler\SqlQuery` | `@api` | the SQL fragments and their parameters |
| `Core\Compiler\MongoCompiler` | `@api` | a query as a MongoDB filter |
| `Core\Compiler\MongoQuery` | `@api` | the filter, sort, skip and limit |
| `Core\Compiler\ElasticsearchCompiler` | `@api` | a query as a `_search` body |
| `Core\Compiler\ArrayFilter` | `@api` | a query applied to rows in memory |
| `Exception\QueryFilterCode` | `@api` | the codes 4300–4399 |
| `Exception\QueryFilterException` | `@api` | the marker every exception implements |
| `Exception\InvalidQueryException`, `Exception\PolicyException` | `@api` | interfaces of the codes 4300–4309 and 4370–4371, the 2.x names (ADR-006) |
| thirteen final exceptions in `Exception\`, one per code | `@api` | §7 |
| `Core\Compiler\Sql\Predicates`, `Core\Parser\Filters`, `Core\Parser\Values` | `@internal` | the SQL predicates; the readers of filters and values |

2.1. Every class MUST be final, and every class but the exceptions
readonly; no `@api` signature may expose an `@internal` type
(SpecConformanceTest).

2.2. A field's name and target MUST be one to four dot-separated
identifiers of `[A-Za-z_][A-Za-z0-9_]{0,63}`; its operators MUST be a list
of operators its type takes, each once; a field without an operator MUST
sort (FieldTest).

2.3. Every limit MUST be 1 or more; the default page size MUST NOT exceed
the largest, nor the largest the window (LimitsTest).

2.4. A policy MUST hold at least one field, each name once; its default
sort MUST be a list of at most `maxSorts` sorts of its own fields
(FilterPolicyTest).

## 3. Filters

3.1. `filter` MUST be an object whose keys are fields of the policy or the
groups `and` and `or`; an empty object is no filter; its entries join with
`and` (QueryParserTest).

3.2. A field MUST take a value, which is `eq`, or an object of operators of
the field, each read as §3.4 says (QueryParserTest).

3.3. A group MUST take a list of filters of the same form; empty members
are dropped, and a group with none left is refused; groups MUST NOT nest
deeper than `maxDepth`, and a filter MUST NOT hold more than
`maxConditions` conditions (QueryParserTest, GroupTest).

3.4. A value MUST be read as its field's type and refused otherwise
(QueryParserTest, ConditionTest):

| Type | Accepted | Refused, for example |
|---|---|---|
| Text | UTF-8, up to `maxTextLength` characters | invalid UTF-8, a longer text (QF_4307) |
| Integer | `-?(0\|[1-9][0-9]*)` within PHP's int | `+7`, `007`, `7.0`, `1e3`, ` 7` |
| Number | an integer or a decimal, an exponent allowed, finite | `.5`, `5.`, `1e999`, `0x1A`, `1,5` |
| Boolean | `true`, `false`, `1`, `0` | `yes`, `on` |
| DateTime | RFC 3339: a date (midnight UTC), or a date and time with `Z` or an offset, seconds with up to three decimals | no offset, four decimals, `2026-02-29`, `24:00:00`, a leap second |

3.5. `in` and `nin` MUST take a list, comma-separated or as an array, of
one to `maxListSize` values; `exists` MUST take a boolean; a date MUST be
kept in UTC (QueryParserTest).

## 4. Sorts and pages

4.1. `sort` MUST be one to `maxSorts` names of sortable fields, separated
by commas or as a list, each with an optional `-` for descending and each
field once; without `sort` the policy's default sort applies
(QueryParserTest, QueryTest, SortTest).

4.2. `page` MUST hold only `number` and `size`, whole numbers from 1; the
size MUST NOT exceed `maxPageSize`, and the page MUST end within the first
`maxWindow` results; without them the page is the first, of
`defaultPageSize` (QueryParserTest, PageTest).

### 4.1. Experimental keyset traversal (ADR-008)

The opt-in SeekQuery adapter transforms a Query and KeysetPage into a
portable Query with offset zero and a one-row continuation probe.
The original offset API is unchanged.

- The application MUST guarantee non-null integer sort keys and declare
  a unique immutable final sort key. The adapter checks the declared name,
  not database uniqueness or nullability.
- Sort targets MUST be distinct; boundary arity MUST match the effective
  sort list. Boundary values MUST be integers.
- The adapter MUST enforce maxSorts, maxPageSize and maxWindow, including
  the extra probe row for maxWindow.
- Seek predicates MUST use authorized Condition operators: equality for
  preceding keys and strict greater/less comparison for the current key.
  The original filter MUST remain conjoined with the seek predicate.
- Backward traversal reverses every sort direction. SeekResult trims the
  extra row before restoring presentation order.
- hasMore refers only to the requested traversal direction.
- No snapshot consistency, opaque token security or native search_after
  support is claimed by this experimental adapter.

SeekQueryTest checks each rejection; BackendTestCase walks every seek
forward and backward on the six stores and compares each walk with
ArrayFilter. ADR-008 records its acceptance gates (cross-store
equivalence, offset regression, the HTTP cursor of kariricode/rest-api
and the pinned DevKit assurance profile) and their evidence.

## 5. Compilers

Each compiler MUST give every operator the meaning of ADR-003, and MUST
refuse a node that is neither a `Condition` nor a `Group` (QF_4372). The
integration suite runs the 48 scenarios of `Orders` on each store and
compares the ids with `ArrayFilter`'s (SqliteTest, PostgreSqlTest,
MySqlTest, MongoDbTest, ElasticsearchTest, OpenSearchTest).

### 5.1. SQL

5.1.1. `SqlCompiler` MUST put every value in a parameter and every
identifier through the platform's `quoteIdentifier()`, segment by segment;
groups MUST be parenthesised (SqlCompilerTest).

5.1.2. Text matches MUST compare `LOWER(column)` with the lowercase text,
whose `!`, `%` and `_` are escaped, with `ESCAPE '!'`. Databases lower two
capitals in two ways, `Σ` at the end of a word (`ς` or `σ`) and `İ` (`i` with
its dot or without): a text with such a letter MUST be compared in each
spelling, with one `LIKE` for each, joined by `OR` (SqlCompilerTest,
PostgreSqlTest).

5.1.3. A sort MUST put NULL first ascending and last descending: SQLite
and MySQL do it themselves, PostgreSQL gets `NULLS FIRST` and `NULLS LAST`
(SqlCompilerTest).

5.1.4. A date MUST travel in UTC as `Y-m-d H:i:s`, with `.v` when it has
milliseconds, and on PostgreSQL with `+00:00`, which a `timestamptz` column
reads and a `timestamp` column ignores (PostgreSqlTest); SQLite compares it
as text, so a SQLite column MUST hold the format without the offset
(SqliteTest). A float MUST travel as the shortest text that gives the same
float back, whatever php.ini says (SqlCompilerTest).

5.1.5. `apply()` MUST add the filter with `andWhere()`, the sorts with
`addOrderBy()` and the page with `setMaxResults()` and `setFirstResult()`,
and return the builder; `compile()` MUST name its parameters `qf1`, `qf2`…
with their `ParameterType` (SqlCompilerTest).

### 5.2. MongoDB

5.2.1. `MongoCompiler` MUST write values as BSON values, never as
operators; `ne` and `nin` MUST become `$nin` with `null` added; text
matches MUST become `$regex` of the text quoted with `preg_quote()`, with
the option `i`; every group MUST be an explicit `$and` or `$or`
(MongoCompilerTest).

5.2.2. A date MUST become `MongoDB\BSON\UTCDateTime`; without ext-mongodb
the compiler MUST throw QF_4371 (MongoCompilerTest).

### 5.3. Elasticsearch and OpenSearch

5.3.1. `ElasticsearchCompiler` MUST write the filter in filter context:
`term`, `terms`, `range`, `exists`, `prefix` and `wildcard` with
`case_insensitive`, the wildcard's `*`, `?` and `\` escaped; `ne` and
`nin` MUST also require the field to exist; `or` MUST be a `bool` should
with `minimum_should_match` 1; without a filter the query is `match_all`
(ElasticsearchCompilerTest).

5.3.2. A sort MUST carry `missing: _first` ascending and `_last`
descending; dates MUST travel as RFC 3339 in UTC with milliseconds
(ElasticsearchCompilerTest).

### 5.4. ArrayFilter

5.4.1. `ArrayFilter` MUST read a target with dots through nested arrays,
treat an absent key and null alike, compare numbers by value whatever
their PHP type, texts byte by byte, and moments to the millisecond, from a
`DateTimeInterface` or an RFC 3339 text (ArrayFilterTest).

5.4.2. It MUST sort stably, absent and null as the smallest value, and
page after sorting (ArrayFilterTest).

## 6. Known limits

What a store's own setting decides, stated rather than hidden:

| Limit | Where | What to do |
|---|---|---|
| `eq`, `in` and the order of texts follow the column's collation | MySQL, MariaDB, PostgreSQL | a binary collation (`utf8mb4_bin`, `COLLATE "C"`) gives the byte order of the other stores; MySQL's default `_ci` collations ignore case and accents |
| Text matches fold only A–Z | SQLite without ICU, OpenSearch 3.10, PostgreSQL in the C locale | MongoDB 9.0, Elasticsearch 9.6 and ArrayFilter fold Unicode letters, as do MySQL and PostgreSQL with a UTF-8 locale |
| A field holding an array matches when one element does | MongoDB, Elasticsearch | keep filterable fields scalar |
| Text matches and sorts need exact values | Elasticsearch, OpenSearch | map the field as `keyword`, or point its target at a keyword subfield |
| `contains` and `ends_with` cannot use a plain index | every store | give them only to fields that can afford a scan or that have a fitting index (SECURITY.md) |
| SQLite compares dates as text | SQLite | store UTC dates as `Y-m-d H:i:s`, with `.v` for milliseconds |
| A text column that keeps dates is compared as text, with the `+00:00` of the parameter | PostgreSQL | keep dates in a `timestamptz`, `timestamp` or `date` column |
| A `Number` is a PHP float, exact to 15 significant digits | every store | keep a larger exact amount in an `Integer` field, for example in cents |
| A float travels as text, which never equals a number in an expression or in a column without a declared type | SQLite | declare a numeric type for the column |
| Text matches miss a capital that `LOWER()` of the server does not know, even when the text is the same: `ẞ`, and on SQLite and in the C locale every capital beyond A–Z, such as `É` | MySQL, MariaDB with `utf8mb4_bin`, SQLite without ICU, PostgreSQL in the C locale | MySQL's `utf8mb4_0900_bin` knows more of them; `eq` finds the same text |
| A row with two words that end in sigma, one in capitals and one in small letters (`ΠΑΠΑΣ Γιωργος`), is found only by a text in the same spelling | PostgreSQL without an ICU collation, MySQL and MariaDB with a binary collation | on PostgreSQL, an ICU collation finds it in each spelling |
| `İ` and `i` match only in part: a text with `i` misses a row with `İ` | MongoDB, Elasticsearch, PostgreSQL with an ICU collation | filter on a second field that keeps the text without such letters; `ArrayFilter` matches them |
| A date travels as UTC text without an offset, which a `TIMESTAMP` column reads in the time zone of the session | MySQL, MariaDB | run the connection with its time zone in UTC, or keep UTC dates in `DATETIME` columns |
| A value that the parser accepts can be outside what the column holds | PostgreSQL | a number past the column's type (`3000000000` on an `INTEGER`) or a date before year 1 in UTC is an error of the database: answer it as the client's; a text ends at its first NUL character |
| A text with a letter that the column's character set lacks is an error of the database | MySQL, MariaDB with a column that is not `utf8mb4` | keep text in `utf8mb4` columns, or answer the error as the client's |

## 7. Errors

Codes 4300–4399, prefix QF; the layout and the families are in ADR-005,
each code's final class and its named constructors in ADR-006 and the
README (ExceptionsTest, NamedConstructorsTest, CodeBlockRegistryTest).

7.1. A message MUST NOT repeat anything the client sent, a field or an
operator included: those are typed data (`$field`, `$operator`) of the
failure (ExceptionsTest).

7.2. A query object only the application's code builds of the wrong form,
a node other than `Condition` and `Group`, a `Group` without nodes, sorts
that are not a list of `Sort` or a `Page` below one, MUST fail with
QF_4372, a Configuration failure (GroupTest, PageTest, QueryTest, the
compiler tests).

## 8. Conformance

`SpecConformanceTest` checks over `src/`: strict types and one type per
file, section markers, the tiers, that no `@api` signature exposes an
`@internal` type, final and readonly classes without hooks, no static
state, typed constants, names, no getters, setters, serializers or magic
methods, no `object` parameter, named arguments in every call of three or
more (§30), pure enums unless an outside contract reads their values
(E-003), patterns anchored with `\z`, no `@`, debug or
duck-typing calls, exceptions on their family bases built by named
constructors, the imports of each outside namespace, the five docblock
criteria, the ADR and SPEC references, the ADR sections, the runtime
dependencies and the pinned supply chain.
