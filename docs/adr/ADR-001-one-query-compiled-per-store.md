# ADR-001 — One Query, Compiled per Store

**Status:** Accepted
**Date:** 2026-12-16

## Context

A REST API that lists a collection lets the client narrow, order and page
it: `GET /orders?filter[status]=paid&sort=-created_at&page[size]=20`. The
same collection may live in a SQL table, in MongoDB, in an Elasticsearch
index, or in memory, and an application often reads one collection from
two of them: a table for the page, an index for the search box. Libraries
for this tie the request to one store, usually an ORM's query builder, so
each store gets its own parser and its own idea of what `ne` means.

## Decision

- The request is read once, into a `Query`: an optional filter tree of
  `Condition` and `Group` nodes (`and`, `or`), a list of `Sort`, and a
  `Page`. The tree holds the fields of the policy and values already of the
  field's type (ADR-002); it holds no SQL, no MongoDB operator and no
  search clause.
- Compilers turn a `Query` into what one store reads: `SqlCompiler` into a
  predicate and parameters for kariricode/database, `MongoCompiler` into a
  filter document, `ElasticsearchCompiler` into a `_search` body for
  Elasticsearch and OpenSearch, `ArrayFilter` into the rows it keeps. A
  compiler only writes; the application runs the result, so the package
  opens no connection.
- The package does not reach the store to learn its schema: the policy
  says where each field is stored (`target`) and what type it holds.
- Scope of 1.0.0: filtering on typed scalar fields, sorting and offset
  paging. Full-text search, joins and relations, aggregations, sparse
  fieldsets and cursor paging stay out (README, Limits).

## Consequences

- One policy and one parser serve every store, and a new store is one new
  compiler over the same tree.
- A query can be checked, logged or cached as a value before it reaches a
  store.
- An application can run one request on two stores and get the same rows
  (ADR-003).
- The application still writes the rest of its statement: the table and
  its columns, its tenant scope, its joins.

## Alternatives Considered

- **Build the store's query while parsing.** Rejected: every store would
  need its own parser, and the checks of the policy would be repeated in
  each.
- **Adapt an ORM's criteria API.** Rejected: it ties the package to one
  ORM, and MongoDB and the search engines would sit outside it.
- **Run the query in the package.** Rejected: the application owns its
  connections, its scopes and its transactions.

## References

- JSON:API 1.1, "Fetching Data": https://jsonapi.org/format/1.1/#fetching
- SPEC-001 §1 and §2.
