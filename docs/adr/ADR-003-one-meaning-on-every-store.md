# ADR-003 — One Meaning on Every Store

**Status:** Accepted
**Date:** 2026-12-16

## Context

The same words mean different things to each store. SQL's `status <> 'x'`
leaves out NULL, MongoDB's `{status: {$ne: 'x'}}` matches documents without
the field. MongoDB sorts a missing value first, PostgreSQL sorts NULL last,
Elasticsearch puts missing values last in both directions. `LIKE` treats
`%` and `_` as wildcards, a MongoDB `$regex` treats the whole text as a
pattern, a `wildcard` query treats `*` and `?`. MongoDB and Elasticsearch
keep dates to the millisecond, SQL to the microsecond. A filter that means
one thing on the table and another on the index returns different rows to
the same request.

## Decision

Every compiler gives each operator the same meaning, and the integration
suite checks it on each store:

| Rule | SQL | MongoDB | Elasticsearch, OpenSearch | ArrayFilter |
|---|---|---|---|---|
| `eq`, `in` compare a value of the field's type | `=`, `IN` | `$eq`, `$in` | `term`, `terms` | strict compare |
| `ne`, `nin` never match an absent or null field | `<>`, `NOT IN` | `$nin` with `null` added | `exists` and `must_not` | skip null |
| `gt`, `gte`, `lt`, `lte` never match an absent or null field | `>` … | `$gt` … | `range` | skip null |
| `contains`, `starts_with`, `ends_with` ignore letter case and take the text literally | `LOWER(col) LIKE` with `%`, `_`, `!` escaped | `$regex` of the quoted text, option `i` | `wildcard`, `prefix` with `case_insensitive`, `*`, `?`, `\` escaped | `mb_strtolower`, with `σ` for `ς` and `i` for `İ` |
| `exists` is the only test for absent or null | `IS [NOT] NULL` | `$ne: null`, `$eq: null` | `exists` | `!== null` |
| A sort puts absent and null first ascending, last descending | native; `NULLS FIRST`, `NULLS LAST` on PostgreSQL | native | `missing: _first`, `_last` | null smallest |
| Texts compare and sort byte by byte | with a binary collation | native | `keyword` | `strcmp` |
| Dates are moments in UTC, to the millisecond | `Y-m-d H:i:s[.v]`, with `+00:00` on PostgreSQL | `UTCDateTime` | RFC 3339 `.v` | milliseconds |

- `ArrayFilter` states the rules in PHP and is the reference: the
  integration suite runs 48 scenarios on SQLite, PostgreSQL, MariaDB,
  MongoDB, Elasticsearch and OpenSearch, and each must return the ids
  `ArrayFilter` returns, in its order.
- Where a store's own setting decides, the package states the setting
  instead of hiding the difference: binary collations for texts on MySQL
  and PostgreSQL, `keyword` fields on the search engines (SPEC-001 §6).

## Consequences

- One request gives the same rows on the table, the document store, the
  index and in memory, and a move between stores keeps the API's
  behaviour.
- Some meanings cost the store an index: `LOWER(col) LIKE '%…%'` and an
  unanchored or case-insensitive `$regex` scan, and `contains` is a leading
  wildcard. A policy gives text matches only to fields that can afford them
  (ADR-002, SECURITY.md).
- Case folding beyond ASCII is the store's: measured, MongoDB 9.0 and
  Elasticsearch 9.6 fold Unicode letters, SQLite without ICU and
  OpenSearch 3.10 fold only A–Z (SPEC-001 §6).

## Alternatives Considered

- **Each store's own meaning.** Rejected: a client could not tell which
  rows a filter returns without knowing where the collection lives.
- **Case-sensitive text matches.** Rejected: search boxes expect case not
  to matter, and every store can ignore ASCII case.
- **A regex operator.** Rejected: patterns from clients are a denial of
  service (ReDoS) and mean different things in PCRE, Lucene and SQL.

## References

- ISO/IEC 9075, `LIKE … ESCAPE`.
- MongoDB manual, "Comparison Query Operators", "$regex":
  https://www.mongodb.com/docs/manual/reference/operator/query/
- Elasticsearch, "Term-level queries" and "Sort search results":
  https://www.elastic.co/docs/reference/query-languages/query-dsl/term-level-queries
- SPEC-001 §3, §5 and §6.
