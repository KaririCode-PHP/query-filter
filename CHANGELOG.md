# Changelog

All notable changes to this package are documented here. The format follows
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and the package
follows [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [2.0.0] — 2026-12-17

The folders of `src/` follow the project structure of the KaririCode
Specification (§31). No behaviour changes: the moved classes keep their
names and their code, and only their namespaces change.

### Changed

- **Breaking:** only the roles of §31 stay at the top of `src/`
  (`Contract`, `ValueObject`, `Core`, `Configuration`, `Exception`,
  `Event`, `Integration`, `Provider`, plus `Enum` and `Attribute`); the
  folders of the domain move under `Core/`. Update the imports:

  | 1.x | 2.0 |
  |---|---|
  | `KaririCode\QueryFilter\Ast\` | `KaririCode\QueryFilter\Core\Ast\` |
  | `KaririCode\QueryFilter\Compiler\` | `KaririCode\QueryFilter\Core\Compiler\` |
  | `KaririCode\QueryFilter\Parser\` | `KaririCode\QueryFilter\Core\Parser\` |
  | `KaririCode\QueryFilter\Policy\` | `KaririCode\QueryFilter\Core\Policy\` |

- The tests mirror the new folders.
- The tests run against kariricode/database ^5.0, which moved its
  folders the same way.
- The tests run against kariricode/nosql ^5.0, which moved its folders
  the same way.
- The lock moves to kariricode/contract 2.16.1, kariricode/database
  5.0.0, kariricode/exception 2.1.12, kariricode/nosql 5.0.0 and
  kariricode/service-client 5.0.0.

### Added

- `tests/Conformance/ProjectStructureTest.php` keeps the folders of
  `src/` and `tests/` to §31, and `NamedArgumentsTest.php` keeps the calls
  to §30, on every run.

## [1.0.1] — 2026-12-16

### Fixed

- Every method call, static call and `new` with three or more arguments
  names them, as Specification 4.6.0 §30 asks: 15 calls in the parser, the
  policy, the tree and `ArrayFilter`. No behaviour changes.
- `SpecConformanceTest` checks the rule over `src/`, with the PHP parser
  the toolchain installs.

## [1.0.0] — 2026-12-16

First release, rebuilt for KaririCode Specification 4.6.0 from the 2025
design.

### Added

- `Policy\FilterPolicy`, `Policy\Field` and `Policy\Limits`: the fields a
  client may filter and sort by, with their types, operators and targets,
  and the bounds of a query.
- `QueryParser`: `filter`, `sort` and `page` read against a policy into a
  `Query`, every value read strictly as its field's type, dates as RFC 3339
  moments in UTC to the millisecond.
- The query tree: `Ast\Condition`, `Ast\Group`, `Ast\Sort`, `Ast\Page`,
  with `Enum\Operator`, `Enum\FieldType`, `Enum\Logical` and
  `Enum\Direction`.
- `Compiler\SqlCompiler` for the `QueryBuilder` and platforms of
  kariricode/database (SQLite, MySQL and MariaDB, PostgreSQL),
  `Compiler\MongoCompiler`, `Compiler\ElasticsearchCompiler` for
  Elasticsearch and OpenSearch, and `Compiler\ArrayFilter` for rows in
  memory, with one meaning for every operator, checked on six stores.
- `Exception\QueryFilterCode` and two exceptions on the family bases of
  kariricode/exception, block 4300–4399 under the prefix QF.

[2.0.0]: https://github.com/KaririCode-PHP/query-filter/compare/v1.0.1...v2.0.0
[1.0.1]: https://github.com/KaririCode-PHP/query-filter/releases/tag/v1.0.1
[1.0.0]: https://github.com/KaririCode-PHP/query-filter/releases/tag/v1.0.0
