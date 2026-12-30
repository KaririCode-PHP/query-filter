# Security Policy

## Policy boundaries

This policy covers official KaririCode releases and this repository's
published material. An upstream flaw is in scope even if first found in a
downstream application. Use synthetic data in reports; do not send credentials,
customer data, or production dumps.

Application teams review their integrations and operate their own deployments.
This policy does not offer incident response for third-party systems, a fixed
service level, or any additional warranty. It does not change the applicable
license, separate written agreements, or rights and obligations under
applicable law. This policy is not permission to test any system.

## Supported versions

| Version | Supported |
|---|---|
| 3.x | yes |
| < 3.0 | no |

## Reporting a vulnerability

Report it privately through GitHub's
[security advisories](https://github.com/KaririCode-PHP/query-filter/security/advisories/new),
or by e-mail to [security@kariricode.org](mailto:security@kariricode.org). Please do not open a public
issue.

## Risk-based remediation targets

For supported releases, a confirmed vulnerability in this package, in a runtime
dependency or in the tools that build a release is corrected within these
calendar days, counted from the day its severity is confirmed (ASVS 5.0 V15.1.1):

| Priority | Remediation target |
|---|---|
| Critical or actively exploited | Immediate triage; within 7 days |
| High | Within 30 days |
| Medium | Within 90 days |
| Low | Within 180 days |

They are targets, not guarantees. Specification §24.6 applies as well: a report is
acknowledged within 7 days and triaged within 14, in private, and disclosure is
coordinated. A stricter deadline of another policy comes first. An exception
records its reason, the mitigation, an owner and an expiry date.

## Threat model

The client writes every name and value of `filter`, `sort` and `page`. The
package turns them into a query only through the policy, and writes each
store's language so that nothing the client sends becomes code. It defends
these things:

| Threat | Defence | Residual risk | ASVS 5.0 |
|---|---|---|---|
| SQL injection through a value | every value is a parameter, bound with its type (ADR-004) | SQL that the application adds itself | V1.2.4 |
| SQL injection through a name | names come from the policy, which accepts only identifiers; the platform quotes each segment of the target (QF_4370) | a target that names the wrong column: the policy is written by the application | V1.2.4 |
| `LIKE` wildcards in a text match: `%` returns everything | `%`, `_` and the escape character are escaped, with `ESCAPE '!'` | a short text still matches many rows: the page size bounds the answer | V1.2.4 |
| MongoDB operator injection: `filter[status][$ne]=x`, `{"$where": …}` | an operator is one of twelve names, a value is always a value; `$` names are refused (QF_4302) | a filter that the application merges by hand: join it with `$and`, as below | V1.2.4 |
| Regular expression injection and ReDoS | there is no regex operator; text matches quote the text with `preg_quote()` for MongoDB and escape `*`, `?` and `\` for search wildcards | the cost of the scan itself, below | V1.2.9 |
| A filter on a field the client must not see: `filter[password_hash][starts_with]=a` | only the fields of the policy can be named; anything else is a 400 (QF_4301) | everyone who may filter can probe the values of a field in the policy: leave it out, or give each kind of consumer its own policy | V8.2.3 |
| A query that costs too much: thousands of conditions, deep nesting, huge lists, long texts, deep pages | `Limits` bound each dimension, and a query beyond one is refused before it reaches a store (QF_4304–QF_4309) | the conditions are counted after they are read, so the application bounds the size of a request body, and how often a client asks | V15.2.2, V2.4.1 |
| A value a store coerces: `"10"` compared as text on one store and as a number on another | each value is read as its field's type, strictly, or refused (QF_4303) | a policy whose type is not that of the column | V2.2.1 |
| A filter that returns more on one store than another, such as `ne` matching documents without the field | one meaning for every operator on every store, checked on six stores (ADR-003) | the differences that SPEC-001 §6 lists | no requirement names it |
| Input in logs through an exception | messages name only the fields of the policy; a field, an operator or a value the client sent is never part of one (E-047) | the typed data of an exception holds what the client sent: encode it before you log it | V16.4.1 |

Out of scope, by design:

- Who may see which rows: the application adds its tenant or ownership
  scope to the statement. With kariricode/database, add it with `where()`
  or `andWhere()`, never `orWhere()`: `apply()` joins the client's filter
  with `AND`, and a scope joined with `OR` would let the filter widen it. A
  scope that holds an `OR` goes in parentheses: the builder adds them itself
  only since kariricode/database 5.2. With MongoDB, join the two with `$and`
  (`['$and' => [$scope, $mongo->filter]]`, or the scope alone when the filter
  is empty); merging the arrays lets a filter on the same path replace the
  scope. With Elasticsearch, put the scope beside the query in a `bool` filter.
- How often a client may ask: a rate limiter in front of the endpoint
  (ASVS 5.0 V2.4.1).
- The cost of a text match on a store: `contains` and `ends_with` are
  leading wildcards, and case-insensitive `LIKE` and `$regex` cannot use a
  plain index. Give them only to fields that can afford a scan, or to
  stores with a fitting index; Elasticsearch refuses wildcard queries when
  `search.allow_expensive_queries` is false.
- The schema: the policy's targets and types must match the columns and
  mappings they name (SPEC-001 §6).

## ASVS 5.0 requirement map

The declared level is 2. ASVS verifies applications, so each row names what
the package does and what stays with the application. The requirement text
is summarized here; the authoritative wording is in
[OWASP ASVS 5.0.0](https://github.com/OWASP/ASVS/tree/v5.0.0), chapters V1,
V2, V8, V15 and V16.

| Requirement | Level | What the package does | Left to the application | Evidence |
|---|---|---|---|---|
| V1.2.4 database queries use parameters or are otherwise protected from SQL and NoSQL injection | 1 | SQL values as parameters, identifiers from the policy quoted by the platform; MongoDB values never operators; patterns escaped | run what the compilers write as written | `SqlCompilerTest`, `MongoCompilerTest`, `ElasticsearchCompilerTest`, the integration suite |
| V1.2.9 special characters in regular expressions are escaped | 2 | a text match quotes every metacharacter for MongoDB and every wildcard for the search stores; no operator takes an expression | write no expression from what a client sends | `MongoCompilerTest::aConditionNamesItsFieldAndOperator`, `ElasticsearchCompilerTest::aConditionIsATermLevelQuery` |
| V2.2.1 input is validated against an allow list of values, patterns and ranges | 1 | fields, operators, types and limits are an allow list; anything else is refused | declare the policy | `QueryParserTest`, `FieldTest` |
| V2.4.1 anti-automation against excessive calls that could exhaust resources | 2 | bounds the cost of one query | limit the rate of calls | `QueryParserTest::aFilterThatCostsMoreThanTheLimitsIsRefused`, `aPageOutOfTheLimitsIsAClientError` |
| V8.2.3 field-level access is restricted to the fields a consumer may use | 2 | a client can filter and sort only by the fields the policy grants | one policy per kind of consumer when they differ | `FilterPolicyTest::aFieldThePolicyDoesNotHaveIsAClientError` |
| V15.2.2 defenses against functions that take much time or many resources | 2 | each dimension of a query has a limit, and a query past one is refused before it reaches a store | bound the size of a request body, and give text matches only to fields that can afford them | `QueryParserTest::aFilterThatCostsMoreThanTheLimitsIsRefused`, `aSortOutOfThePolicyIsAClientError`, `aPageOutOfTheLimitsIsAClientError`, `LimitsTest` |
| V16.4.1 data is encoded for the log, against log injection | 2 | no message of an exception repeats what the client sent | encode the typed data of an exception before logging it | `ExceptionsTest::aMessageNeverRepeatsWhatTheClientSent`, `QueryParserTest::aFieldThePolicyLacksIsTypedDataAndNeverInTheMessage` |

`kcode test --group=fail-closed` runs the tests that send hostile input or
a broken policy and expect a refusal.

## Supply chain

- Runtime dependencies: `kariricode/exception`, the family bases and the
  code table, which needs `kariricode/contract`; and `ext-mbstring`.
- `composer.lock` is committed. `composer security` validates the manifest,
  audits the runtime lock and the toolchain lock (`.kcode/composer.lock`)
  for advisories, scans the tree for secrets and runs the fail-closed suite.
- `composer sbom` writes a CycloneDX document; CI keeps it as a build
  artifact.
- CI installs kcode with a verified checksum, pins every action by its full
  commit SHA and every service image by digest, checks the archives of
  MongoDB, Elasticsearch and OpenSearch against their published checksums,
  and runs the dependency review on pull requests.
- Release tags are created and signed by the maintainer (Specification 4.12.0
  §32.2).
