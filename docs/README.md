# KaririCode\QueryFilter — Documentation

Where each decision about `kariricode/query-filter` is written down, and how to verify it. The package follows KaririCode Specification 4.12.0 and ARFA 1.3 level 1, and writes queries for kariricode/database and kariricode/nosql.

## Architecture

```text
   request: filter, sort, page
       │ QueryParser::parse()
       ▼
   ┌──────────────────────────────────────────────────────────────┐
   │ FilterPolicy: Fields (type, operators, target, sortable)     │  ADR-002
   │   Filters: objects and groups, depth and conditions counted  │
   │   Values: each value read as its field's type                │
   │   sorts and the page, within the Limits                      │
   └──────────────────────────────┬───────────────────────────────┘
                                  ▼
   Query: Condition and Group nodes, Sorts, Page                     ADR-001
       │
       ├─ SqlCompiler ──────────▶ QueryBuilder or SqlQuery (parameters)   ADR-004
       ├─ MongoCompiler ────────▶ MongoQuery: filter, sort, skip, limit
       ├─ ElasticsearchCompiler ▶ _search body, filter context
       └─ ArrayFilter ──────────▶ the rows kept, sorted and paged
   one meaning on every store, checked on six of them                 ADR-003
   errors → QueryFilterException: a final class per code, [QF_43xx]  ADR-005, ADR-006
```

## Documents

| Document | Question it answers |
|---|---|
| [ADR-001](adr/ADR-001-one-query-compiled-per-store.md) | Why a request becomes one query that each store's compiler writes for it |
| [ADR-002](adr/ADR-002-the-policy-is-an-allow-list.md) | What a policy holds, how values are read, and which limits bound a query |
| [ADR-003](adr/ADR-003-one-meaning-on-every-store.md) | What each operator means, and how every compiler and store is held to it |
| [ADR-004](adr/ADR-004-compilers-and-their-dependencies.md) | What each compiler writes, and why the runtime requires no client |
| [ADR-005](adr/ADR-005-exceptions-and-the-qf-code-block.md) | Which family each exception belongs to, and how the QF block is laid out |
| [ADR-006](adr/ADR-006-one-class-per-failure.md) | Why each code has its own final class, and which rules only the application's code breaks |
| [ADR-007](adr/ADR-007-the-parse-lane.md) | How the instructions of reading and compiling a query are kept |
| [ADR-008](adr/ADR-008-cursor-pagination.md) | How a keyset seek pages past a boundary, and what the HTTP layer owns of the cursor |
| [SPEC-001](spec/SPEC-001-query-filter.md) | Normative behaviour: the types, the request, the compilers and the known limits |
| [QD-V4120-COMPLIANCE](quality/QD-V4120-COMPLIANCE.md) | Gate results of 3.2.0 against Specification 4.12.0 |
| [QD-V480](quality/QD-V480-COMPLIANCE.md) | Specification 4.8.1 gate evidence, with its status |
| [QD-V460](quality/QD-V460-COMPLIANCE.md) | Specification 4.6.0 gate evidence, with its status |
| [SECURITY](../SECURITY.md) | How to report a vulnerability; the threat model and the ASVS map |

## ARFA 1.3 — declared level 1

| Principle | Status | Evidence |
|---|---|---|
| P1 Immutable State | met | every class but the exceptions is `final readonly`; a policy, a query and a compiler are values, as SpecConformanceTest checks |
| P2 Reactive Flow Composition | met, synchronous | the parser turns a request into a `Query` and a compiler turns it into what the store takes; the first mistake stops the flow with an exception |
| P3 Metric-Driven Adaptive Control | not used | recommended at level 1; no rule of the package follows a metric |
| P4 Protocol Independence | met | the query knows no store; each store is a compiler over the same tree, and the request syntax is plain arrays from any transport |
| P5 Continuous Observability | left to the application | the package opens no connection and emits no signal of its own; each failure has a code, and a `Query` is a value that the application can log or put in a trace |

## Layout

```text
kariricode-query-filter/
├── src/
│   ├── QueryParser.php, Query.php
│   ├── Core/
│   │   ├── Policy/       FilterPolicy, Field, Limits
│   │   ├── Ast/          Node, Condition, Group, Sort, Page, KeysetPage, SeekBoundary
│   │   ├── Pagination/   SeekQuery, SeekResult
│   │   ├── Parser/       Filters, Values (@internal)
│   │   └── Compiler/     SqlCompiler, SqlQuery, Sql/Predicates, MongoCompiler, MongoQuery, ElasticsearchCompiler, ArrayFilter
│   ├── Enum/             Operator, FieldType, Logical, Direction, SeekDirection
│   └── Exception/        QueryFilterCode, QueryFilterException, two interfaces and one final class per code
├── tests/
│   ├── Unit/             the policy, the tree, the parser, each compiler's output, the exceptions
│   ├── Integration/      the scenarios of Orders on SQLite, PostgreSQL, MariaDB, MongoDB, Elasticsearch, OpenSearch
│   ├── Conformance/      Specification rules over src/, the code block registry
│   └── Support/          the orders fixture with its scenarios, the compilers' shared query
└── docs/                 ADRs, SPEC-001, the quality record
```
