# ADR-007 — An Instruction Lane for Reading a Query

**Status:** Accepted (3.0.0)
**Date:** 2026-12-18

## Context

KaririCode Specification 4.8.1 §13.4 (E-078) keeps the speed of a component
on the request path with instruction lanes that Valgrind counts, in the
`opcache` and `jit` modes, against a committed baseline. Every list request
of an API that uses this package crosses it: the parser reads filter, sort
and page against the policy, and a compiler turns the query into what the
store runs. No lane measured it.

## Decision

- One lane, `query-filter-parse` (`tools/quality/lane-parse.php`): a pass
  reads 100 query strings, built before the passes, against a policy of
  five fields. Each filters by a text list, a number, a date and an "or"
  group of a text match and an integer list, sorts by two fields and pages;
  `SqlCompiler` turns the query into a PostgreSQL WHERE clause with its
  eight parameters.
- The lane runs in the `opcache` and `jit` modes with a tolerance of 1%,
  through `composer perf-cachegrind`, against
  `tools/quality/devkit-instructions.json`.
- CI does not run Valgrind: the quality record states the counts of a local
  run on the PHP build of the baseline, and `composer perf-cachegrind`
  repeats them.

## Consequences

### Positive

- A change that slows reading or compiling a query by more than 1% fails
  the lane before it ships, under the JIT as under OPcache.

### Negative

- The lane compiles to SQL only; the MongoDB and Elasticsearch compilers
  share the parser but not the compiler, and the lane does not see their
  own cost.
- The first count is high for what the query holds: about 255,000
  instructions per request under OPcache. Most of it is the parser, whose
  rules for each value and each condition run in PHP; the lane makes any
  later change to it measurable.

## Alternatives Considered

- **A lane per compiler.** Rejected for now: SQL is the store most
  applications use, and the parser is the part every compiler shares.
- **Parse only, without a compiler.** Rejected: an application always
  compiles what it parses, so the lane counts what a request pays.

## References

- KaririCode Specification 4.8.1 §13.4; erratum E-078.
- ADR-001; ADR-002; ADR-004.
