# ADR-008 — Cursor pagination as a bounded seek

**Status:** Accepted
**Date:** 2026-12-18

## Context

SPEC-001 currently excludes cursor paging. Page and Limits already define offset paging. QueryFilter compiles queries but does not execute them.

## Decision

Preserve Page and existing public signatures. Introduce an opt-in seek model with a bounded page size and a lexicographic boundary in the effective sort order. The application must declare a unique, immutable tie-breaker; uniqueness cannot be inferred from a field name. Reject unsupported field types and nullable seek keys until equivalent semantics are demonstrated across stores.

The HTTP adapter owns opaque cursor encoding, authentication, expiration and binding to the effective filter, sort, resource and authorization scope. QueryFilter receives validated typed boundaries, not untrusted tokens. No secrets enter the AST.

Compilers must parameterize boundary values and refuse unsupported strategies rather than silently fall back to offset. SQL and MongoDB use lexicographic predicates; Elasticsearch and OpenSearch use equivalent lexicographic filters; native search_after is deferred; ArrayFilter is the reference implementation. Backward traversal reverses the effective order and restores presentation order after retrieval. Fetching one extra row determines continuation without a count.

## Consequences

No snapshot consistency is promised under concurrent writes. Stable ordering does not prevent omissions when sort keys change. Existing offset limits remain unchanged. Cursor size limits apply before decoding.

The five types of the seek carry `@experimental` (Specification §32.3): 3.x may still change them in a minor release.

### Acceptance gates

- Existing offset regression suite remains green.
- Cross-store fixtures cover duplicate primary sort values, mixed directions, forward and backward traversal, empty results and boundary equality.
- Reject missing tie-breakers, invalid boundary arity/types, unsupported null semantics and oversized pages.
- HTTP integration rejects tampered, expired and cross-scope tokens.
- Update SPEC-001, exception registry, API inventory and documentation before acceptance.
- Run the pinned DevKit standard assurance profile and integration matrix; record actual results before merge.

### Acceptance record

Measured on 2026-12-18 with PHP 8.4.28, kcode 1.9.0 and the toolchain of `devkit.lock`; CI repeats every gate at the head of the pull request.

- Offset regression: the unit, integration and conformance suites pass unchanged.
- Cross-store: `BackendTestCase::theStoreSeeksAsTheReferenceDoes` walks duplicate primary keys, items descending then id ascending, a filter beside the seek and no rows, forward and backward, against ArrayFilter on SQLite, PostgreSQL, MariaDB, MongoDB, Elasticsearch and OpenSearch; pages of two and three end inside runs of equal primary keys.
- Rejections: `SeekQueryTest` covers a missing tie-breaker, boundary arity, text and null keys, the limits including the probe row, and a page beyond the first.
- HTTP: kariricode/rest-api ADR-013 and `RequestCursorTest` (KaririCode-PHP/rest-api#5): tampered, expired and cross-scope cursors answer 400, REST_4509, through `RestProblemMiddleware`.
- Documentation: SPEC-001 §2 and §4.1, the exception registry and "Keyset pages" in the README, the CHANGELOG.
- DevKit: `kcode assure --profile=standard` passed (style, static analysis, tests, mutation with every seek mutant killed, complexity, performance, dependencies, secrets; the optional security scan needs a declared source); `kcode spec:check` passed, warning that kcode 1.9.0 checks against Specification 4.8.0.

## Alternatives Considered

Offset-only pagination is compatible but expensive for deep windows. Store-specific opaque tokens alone prevent a portable query model. A new persistence abstraction would duplicate existing compiler responsibilities.

## References

- SPEC-001 §4.1.
- KaririCode Specification 4.8.1.
