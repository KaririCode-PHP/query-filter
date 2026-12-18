# ADR-008 — Cursor pagination as a bounded seek

**Status:** Proposed
**Date:** 2026-12-18

## Context

SPEC-001 currently excludes cursor paging. Page and Limits already define offset paging. QueryFilter compiles queries but does not execute them.

## Decision

Preserve Page and existing public signatures. Introduce an opt-in seek model with a bounded page size and a lexicographic boundary in the effective sort order. The application must declare a unique, immutable tie-breaker; uniqueness cannot be inferred from a field name. Reject unsupported field types and nullable seek keys until equivalent semantics are demonstrated across stores.

The HTTP adapter owns opaque cursor encoding, authentication, expiration and binding to the effective filter, sort, resource and authorization scope. QueryFilter receives validated typed boundaries, not untrusted tokens. No secrets enter the AST.

Compilers must parameterize boundary values and refuse unsupported strategies rather than silently fall back to offset. SQL and MongoDB use lexicographic predicates; Elasticsearch and OpenSearch use equivalent lexicographic filters; native search_after is deferred; ArrayFilter is the reference implementation. Backward traversal reverses the effective order and restores presentation order after retrieval. Fetching one extra row determines continuation without a count.

## Consequences

No snapshot consistency is promised under concurrent writes. Stable ordering does not prevent omissions when sort keys change. Existing offset limits remain unchanged. Cursor size limits apply before decoding.

### Acceptance gates

- Existing offset regression suite remains green.
- Cross-store fixtures cover duplicate primary sort values, mixed directions, forward and backward traversal, empty results and boundary equality.
- Reject missing tie-breakers, invalid boundary arity/types, unsupported null semantics and oversized pages.
- HTTP integration rejects tampered, expired and cross-scope tokens.
- Update SPEC-001, exception registry, API inventory and documentation before acceptance.
- Run the pinned DevKit standard assurance profile and integration matrix; record actual results before merge.

## Alternatives Considered

Offset-only pagination is compatible but expensive for deep windows. Store-specific opaque tokens alone prevent a portable query model. A new persistence abstraction would duplicate existing compiler responsibilities.

## References

- SPEC-001 §4.1.
- KaririCode Specification 4.8.1.
