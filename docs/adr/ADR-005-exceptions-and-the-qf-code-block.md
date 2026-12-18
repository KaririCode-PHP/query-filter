# ADR-005 — Exceptions and the QF Code Block

**Status:** Accepted
**Date:** 2026-12-16

## Context

kariricode/exception gives every package family bases, whose type says who
must act, and a registry of code blocks, CODE-BLOCKS.md, where each package
claims a block and a prefix before its first coded release (registry rule
3). This package refuses two kinds of mistakes: a request the policy does
not allow, which the client fixes, and a policy or a compiler set up wrong,
which the application fixes. Specification E-047 keeps input out of
messages that reach logs.

## Decision

- The package throws codes of block 4300–4399 under the prefix QF, which
  kariricode/exception 2.1.7 registers for it. `QueryFilterCode` is the
  code table, laid out by area:

  | Range | Area |
  |---|---|
  | 4300–4339 | a query the policy refuses: the input, a field, an operator, a value, the limits, the sort, the page |
  | 4370–4399 | a policy or a compiler set up wrong |

- Two exceptions, final, built only through named constructors, each
  implementing the marker `QueryFilterException`:

  | Exception | Family | Codes | HTTP |
  |---|---|---|---|
  | `InvalidQueryException` | Validation | 4300–4309 | 400 Bad Request |
  | `PolicyException` | Configuration | 4370–4371 | 500 Internal Server Error |

- A message names the parameter and the rule. It repeats a field or an
  operator the client sent only when it is a plain name, and never a value.

## Consequences

- An API maps the two families to 400 and 500 and returns the code, so a
  client can tell which part of its request to fix.
- Nothing the client sends beyond a plain name reaches a log through an
  exception.
- `CodeBlockRegistryTest` checks the block and the prefix against the
  registry installed with kariricode/exception, and that every code sits in
  a range of the table above.

## Alternatives Considered

- **Ignore what the policy does not allow.** Rejected: a client that
  misspells a field would get every row and believe it filtered.
- **One exception for both kinds.** Rejected: one is the client's to fix
  and the other the application's, and an API answers them differently.

## References

- kariricode/exception CODE-BLOCKS.md:
  https://github.com/KaririCode-PHP/exception/blob/main/CODE-BLOCKS.md
- OWASP ASVS 5.0, V2.2.1: https://github.com/OWASP/ASVS/tree/v5.0.0
- KaririCode Specification 4.6.0, E-047.

## Amendment (3.0.0, 2026-12-18)

ADR-006 gives each code its own final class. The two classes of this record
become interfaces of the same names, and 4372 (`UnsupportedQueryException`,
Configuration) joins the range 4370–4399 for query objects the
application's code builds of the wrong form. Messages no longer repeat a
name the client sent, even a plain one: it is typed data. The block, its
layout and the two families stay as this record decided.
