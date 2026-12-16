# ADR-004 — Compilers and Their Dependencies

**Status:** Accepted
**Date:** 2026-12-16

## Context

Each compiler writes for a store that has its own PHP library:
kariricode/database for SQL, ext-mongodb and kariricode/nosql for MongoDB,
kariricode/nosql's search client for Elasticsearch and OpenSearch. An
application uses one or two of them. A package that requires all of them
installs drivers the application never loads.

## Decision

- The runtime requires PHP 8.4, ext-mbstring and kariricode/exception
  alone.
- `SqlCompiler` writes for the `Platform` and the `QueryBuilder` of
  kariricode/database: identifiers are quoted by the platform segment by
  segment, values become parameters through `createNamedParameter()` or,
  with `compile()`, named placeholders `:qf1`, `:qf2`… with their
  `ParameterType`. Only `SqlCompiler` and its internal `Sql\Predicates`
  import kariricode/database, which is suggested, not required.
- `MongoCompiler` writes PHP arrays and, for dates,
  `MongoDB\BSON\UTCDateTime` from ext-mongodb, which it checks for and
  names in a `PolicyException` when it is missing (QF_4371). It needs no
  library: the filter runs on kariricode/nosql's `MongoDocumentClient` or
  on any MongoDB client.
- `ElasticsearchCompiler` writes a PHP array of the `_search` body, which
  runs on kariricode/nosql's `RestSearchClient` or any client.
- `ArrayFilter` needs nothing.
- The conformance suite checks where each outside namespace is imported.

## Consequences

- Installing the package installs no driver and no client.
- The SQL compiler follows the platforms of kariricode/database; a
  platform it does not know quotes as its `quoteIdentifier()` says.
- The suites install kariricode/database, kariricode/nosql and
  mongodb/mongodb as development dependencies, to run the compiled
  queries.

## Alternatives Considered

- **Require every client.** Rejected: an application with one store
  would load four.
- **One package per compiler.** Rejected for 1.0.0: the compilers share
  the meaning of ADR-003, and the suite that proves it needs all of them
  together.
- **Write SQL text with inlined, escaped values.** Rejected: parameters
  keep values out of the statement whatever they hold (OWASP ASVS 5.0
  V1.2.4).

## References

- kariricode/database, `Contract\Platform` and `Contract\QueryBuilder`:
  https://github.com/KaririCode-PHP/database
- kariricode/nosql, the Document and Search families:
  https://github.com/KaririCode-PHP/nosql
- SPEC-001 §5.
