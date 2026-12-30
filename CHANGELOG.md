# Changelog

All notable changes to this package are documented here. The format follows
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and the package
follows [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [3.2.0] — 2026-12-30

`composer update kariricode/query-filter` alone can leave 3.1.0 in place and
report no error, because this version needs `kariricode/exception` 3.0. Update
the packages together: `composer update "kariricode/*"`. If 3.1.0 is still there,
`composer why kariricode/exception` names what requires 2.x.

### Fixed

- On SQL, a filter on a number of 15 significant digits or more compared with a
  rounded value and gave the wrong rows, unless `precision` was set in php.ini or the
  connection was one of `kariricode/database` 5.2, which binds every digit itself.
  A float now travels as text with all its digits. **What to check:**
  `SqlQuery::$parameters` holds `'10.5'` instead of `10.5`, and `'5'` instead of
  `5.0`, so a test that compares them has to expect the text. Bind each parameter
  with its type in `$types`, a string for these values as before. Code that goes
  by the PHP type of the value now binds a text: on SQLite a text never equals a
  number in an expression or in a column without a declared type. A float that your
  own code computes, such as `0.1 + 0.2`, no longer equals a `DECIMAL` of 0.30:
  round it first.
- On PostgreSQL, a date filter on a `timestamptz` column was off by the offset of
  the session's time zone. The date now carries `+00:00`; a `timestamp` column
  ignores it. **What to check:** a text column that keeps dates does not ignore
  it: `eq` finds nothing there any more, and a range is wrong for a row at its
  bound. Give such a column a date type.
- On PostgreSQL, MySQL and MariaDB, and in `ArrayFilter`, `contains`, `starts_with`
  and `ends_with` find a Greek word that ends in sigma whether the text and the row
  write it in capitals (`ΟΔΟΣ`) or not (`οδος`), and a word with `İ`. For a text
  with such a letter the SQL holds two or three `LIKE` joined by `OR`, each with its
  own parameter.
- A list or a sort given as one text is split only up to its limit, so a long one
  is refused without using memory for every part.

### Changed

- **`kariricode/exception` ^3.0 is required.** 2.x is no longer accepted, because its support ends.
  Exception 3.0 changes no class, family, code or message of the exceptions of this package. Only code that
  uses `InvalidCodeBlockException`, `InvalidErrorCodeTableException` or `InvalidFailureException` of
  `kariricode/exception` may have to change: 3.0 replaces the last two by six classes, and every one is
  built by a named constructor. See its
  [upgrade guide](https://github.com/KaririCode-PHP/exception/blob/main/UPGRADE.md#upgrading-from-2x-to-30).
  `kariricode/nosql` 6.0 still requires 2.x, so an application that has it takes 6.1 in the same step:
  `composer update "kariricode/*"` updates everything together.
- The tests that expect a refusal are in the PHPUnit group `fail-closed`, and
  `composer security` runs them.
- `SqlCompiler` quotes a column without a dot in one step, with the same result.
- The package declares KaririCode Specification 4.12.0 (`extra.kariricode.spec`), and its quality
  record is [QD-V4120-COMPLIANCE](docs/quality/QD-V4120-COMPLIANCE.md).
- For the development of this package only: CI runs the gates with KaririCode DevKit 1.15.0, pinned by
  version and SHA-256, and checks the signature and the provenance of that release.

### Documentation

- The README opens with what the library is for, its use cases and its feature
  families, with a table of the compilers (Specification 4.12.0 §17.2).
  *Limits* now names what the settings of a store change, with the time zone of a
  MySQL connection and values that a column cannot hold.
- Every public type has an example that runs in its docblock.
- SECURITY.md says how to join a tenant scope to a filter on each store.

## [3.1.0] — 2026-12-22

### Added

- An opt-in keyset seek (SPEC-001 §4.1, ADR-008). `KeysetPage`,
  `SeekBoundary` and `SeekDirection` describe a page after or before a
  boundary of integer keys; `SeekQuery` turns a query into the rows past the
  boundary with one probe row, within the limits of the policy, and
  `SeekResult` drops the probe and restores the order of the sorts. Offset
  paging is unchanged. The integration suite walks each seek forward and
  backward on the six stores against `ArrayFilter`. The five types are
  `@experimental`: a minor release may change them (§32.3).
- `UnsupportedQueryException::invalidSeekBoundary()`, `invalidSeekSize()`,
  `invalidSeekSorts()`, `seekBeyondLimits()` and `invalidSeekRows()`, one
  per rule a seek can break.

## [3.0.0] — 2026-12-18

Conformance with KaririCode Specification 4.8.1: each failure has its own
final class (ADR-006), and an instruction lane keeps the work of reading
and compiling a query (ADR-007). The request syntax, the policy, the codes
and the meaning of every operator on every store are as before. The
README's "Upgrading from 2.x" maps every 2.x named constructor.

### Changed

- **Breaking:** one final class per code (§8.4, E-073, E-074; ADR-006):
  thirteen classes, such as `UnknownFieldException` (4301),
  `InvalidValueException` (4303), `InvalidSortException` (4308) and
  `InvalidPolicyException` (4370), built by thirty-five named constructors,
  one per rule, that take no text from their callers.
  `InvalidQueryException` and `PolicyException` become interfaces of their
  codes, so a `catch` of them keeps working.
- **Breaking:** a compiler given a node other than `Condition` and
  `Group`, a `Group` without nodes, a `Query` whose sorts are not a list of
  `Sort` and a `Page` below one throw the new
  `UnsupportedQueryException` (4372, Configuration; E-076): only the
  application's code builds them, so a client is never told to fix them.
- **Breaking:** messages no longer repeat a field or an operator the
  client sent, even a plain name (E-047); they are typed data (`$field`,
  `$operator`). A sort that names a field twice says which field.
- **Breaking:** `Condition::expected()` goes; `InvalidValueException`
  states what a value must be from the field's type and the operator.
- The integration suites run against kariricode/nosql ^6.0.
- Tests carry `#[Test]` and no `test` prefix (§19.8).
- Declares KaririCode Specification 4.8.1; the toolchain is kcode 1.9.0.
- The lock moves to kariricode/contract 2.17.1, kariricode/exception
  2.2.1, kariricode/database 5.1.0 and kariricode/nosql 6.0.0.

### Added

- An instruction lane (§13.4, E-078; ADR-007): `query-filter-parse` reads
  100 query strings against a policy of five fields and compiles each to
  PostgreSQL with `SqlCompiler`, in the `opcache` and `jit` modes, through
  `composer perf-cachegrind`.
- `tests/Conformance/ExceptionShapeTest.php` and `TestNamesTest.php` keep the
  exceptions to §8.4 and the test names to §19.8 on every run;
  `tests/Unit/Exception/NamedConstructorsTest.php` checks the code, the
  family, the message and the data of every named constructor.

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

[Unreleased]: https://github.com/KaririCode-PHP/query-filter/compare/v3.2.0...HEAD
[3.2.0]: https://github.com/KaririCode-PHP/query-filter/compare/v3.1.0...v3.2.0
[3.1.0]: https://github.com/KaririCode-PHP/query-filter/compare/v3.0.0...v3.1.0
[3.0.0]: https://github.com/KaririCode-PHP/query-filter/compare/v2.0.0...v3.0.0
[2.0.0]: https://github.com/KaririCode-PHP/query-filter/compare/v1.0.1...v2.0.0
[1.0.1]: https://github.com/KaririCode-PHP/query-filter/releases/tag/v1.0.1
[1.0.0]: https://github.com/KaririCode-PHP/query-filter/releases/tag/v1.0.0
