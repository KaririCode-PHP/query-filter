# ADR-002 — The Policy Is an Allow-List

**Status:** Accepted
**Date:** 2026-12-16

## Context

Filters, sorts and pages come from the query string, which the client
controls entirely. A filter on a field the client should not see is an
oracle: `filter[password_hash][starts_with]=a` reveals a hash one character
at a time. A sort on an unindexed column, a list of ten thousand values or
a page far down the result set is an expensive query on demand. And a query
string holds only text, so a store left to coerce `"10"` compares texts in
one place and numbers in another.

## Decision

- A `FilterPolicy` is the whole of what a client may ask: a list of
  `Field`, `Limits` and a default sort. A name the policy does not hold is
  refused, never ignored.
- A `Field` has a name (one to four dot-separated identifiers), a
  `FieldType` (`Text`, `Integer`, `Number`, `Boolean`, `DateTime`), the
  operators it takes (all of its type's, or fewer), the target it is stored
  at (a column, `table.column` or a document path), and whether it sorts.
  A field with no operator must sort.
- `Limits` bounds every dimension: conditions (20), depth of nested groups
  (2), values in a list (100), characters in a text (256), sort keys (3),
  the default and largest page size (20 and 100), and the window of results
  a page must end within (10,000, Elasticsearch's default
  `index.max_result_window`).
- `QueryParser` reads three parameters: `filter`, an object of fields and
  groups; `sort`, field names with a `-` for descending; `page`, with only
  `number` and `size`. Each value is read as its field's type, strictly:
  integers and numbers as decimal text without signs of `+`, leading zeros,
  spaces or hexadecimal; booleans as `true`, `false`, `1`, `0`; dates as
  RFC 3339 with an offset, to the millisecond, kept in UTC. Anything else
  is a 400 with a code (ADR-005).
- The parser checks the limits while it builds the tree, so a refused
  query costs no more than its own size.

## Consequences

- A field becomes filterable when the application names it, with the
  operators it can afford; everything else stays unreachable.
- The store receives values of the field's type, so no compiler relies on
  a coercion of its store.
- Messages repeat a name the client sent only when it is a plain name, so
  input never reaches a log through an exception (ADR-005).

## Alternatives Considered

- **Every column filterable unless excluded.** Rejected: a deny-list fails
  open when a column is added.
- **Pass values through as text.** Rejected: SQL, MongoDB and
  Elasticsearch each coerce text differently, which breaks ADR-003.
- **A query language in one parameter** (RSQL, OData `$filter`).
  Rejected for 1.0.0: it needs a grammar and an escaping scheme of its own;
  the bracket form is what PHP and most clients already parse.

## References

- OWASP ASVS 5.0, V2.2.1 (positive validation), V2.4.1 (anti-automation),
  V8.2.3 (field-level access):
  https://github.com/OWASP/ASVS/tree/v5.0.0
- JSON:API 1.1, "Sorting", "Pagination" and "Filtering":
  https://jsonapi.org/format/1.1/#fetching-sorting
- RFC 3339, "Date and Time on the Internet: Timestamps":
  https://www.rfc-editor.org/rfc/rfc3339
- SPEC-001 §2, §3 and §4.
