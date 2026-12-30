# QD-V4120-COMPLIANCE: kariricode/query-filter

Quality record of version 3.2.0 against KaririCode Specification 4.12.0 (§29.4).
The gates ran on 2026-12-30 on revision [`525bb0ef7`](https://github.com/KaririCode-PHP/query-filter/commit/525bb0ef7f62e06c337e85383edfd096c181ac79),
with PHP 8.4.29, the official KaririCode DevKit 1.15.0 (`kcode.phar`, SHA-256
`27d68088e0d467b7c1f2a3349dab10608198415d88ef086192c7b56169a1bc9a`) and the tools locked in `devkit.lock`.
The next commit adds these results and changes nothing else.

- **Status: PASS** (G1, G4 and G5)

**Standards:** Specification 4.12.0; ARFA 1.3 level 1; ASVS 5.0 level 2 (`composer.json`, `extra.kariricode`).

G6, the security gate of §24, is decided from the receipt of the exact commit of the release (§24.7), so its
result cannot be in this file: the GitHub release publishes the receipt and the SHA-256 of its `SHA256SUMS`.

## Gates (§29.1)

| Check | Command | Budget | Measured | Result |
|---|---|---|---|---|
| Static analysis | `composer phpstan` | level max, no error, no baseline | no error | pass |
| Code style | `composer cs-check` | no file to fix (`@PER-CS3x0`) | 0 of 83 files | pass |
| Complexity | `composer complexity` | budgets of §13, cognitive complexity included | 150 methods within the budgets, 0 accepted | pass |
| Algorithmic cost | `composer perf-audit` | no finding outside the baseline (§13.3) | 45 files, 0 findings, 0 accepted | pass |
| Instruction counts | `composer perf-cachegrind` | each lane within 1% of its baseline (§13.4) | query-filter-parse: 24,157,486 opcache (-5.41%), 19,620,623 jit (-7.19%) instructions per steady pass | pass |
| Unit tests | `composer test` | every suite passes; no failure, warning, deprecation or risky test | 714 tests, 2,157 assertions | pass |
| Coverage | `kcode test --coverage` | §19.5: 90% of the domain, 80% overall | lines: 100.00% (508 of 508), domain 100.00% (355 of 355); branches: 98.85% (771 of 780), domain 98.90% (629 of 636); counted on a copy of `src/` in which the 30 unqualified calls of functions such as `substr()` have a leading backslash, because PHP 8.4 compiles each of them to two paths and the second one, a function of that name in the namespace, does not exist (a lower bound: 1 test that Xdebug cannot follow in a useful time left out of the branch count) | pass |
| Mutation | `composer mutation` | MSI and covered-code MSI at least 80% (§19.4) | covered-code MSI 97%, 1,185 mutants, 24 not detected | pass |
| Conformance | `composer test-conformance` | the rules of §29.2 pass | 35 tests, 321 assertions, part of the suite above | pass |
| Type coverage | `composer psalm` | error level 1, no error, no baseline | no error | pass |
| Security | `composer security` | no advisory, no secret, the fail-closed suite passes (§24) | no advisory in the project and toolchain locks, 0 secrets, 141 fail-closed tests | pass |
| Specification | `kcode spec:check` | nothing failed | 7 checks passed, 1 warning | pass |
| Examples (§17.3) | `kcode docs:examples:run` | every example that is not illustrative runs | 47 run, 2 illustrative | pass |

The one warning of `kcode spec:check` says that DevKit 1.15.0 checks against Specification 4.11.0. Neither 4.11.1 nor
4.12.0 changed a check of that command.

## Reproduction

[CI run 52822714557](https://github.com/KaririCode-PHP/query-filter/actions/runs/52822714557) ran every check above except coverage and the instruction counts,
which CI does not repeat. Coverage ran on the same revision in a container without internet, beside PostgreSQL 17, MariaDB 10.11, MongoDB 9.0.9,
Elasticsearch 9.6.0 and OpenSearch 3.10.1, with PCOV for lines and Xdebug for branches, PHP 8.4.27: `kcode test --coverage`, and PHPUnit with `--path-coverage`. Xdebug 3.4.5 had one correction there, a bounds check that it lacks when a generator resumes and without which it can end the process.
The instruction counts ran in a container without network, with Valgrind 3.24.0 and PHP 8.4.28, the build of the baseline.

## Not automated

An independent reviewer decided these gates on 2026-12-30, on revision
`525bb0ef7f62e06c337e85383edfd096c181ac79`. The reviewer is an AI agent (Claude) that wrote
none of the changes, apart from the wording of the corrections it asked for. Another such agent had
reviewed the library in depth before.

| Gate | Decision | What it rests on |
|---|---|---|
| G2, the content: C1–C5 of §17.1, the README rules of §17.2, and whether each document serves its kind (§17.6) | Accepted | This review read the changelog of 3.2.0, the README, SECURITY.md, CONTRIBUTING.md, docs/README.md, SPEC-001 and every changed docblock against the code, and tried what they say about results on PostgreSQL 17, MySQL 8.4, MariaDB 11.4, SQLite, MongoDB 9.0.9, Elasticsearch 9.6.0 and OpenSearch 3.10.1. Of 49 examples 47 run and pass, among them one in the docblock of each of the 42 public types, and the other two need a MongoDB or a search server; the 96 local links and their 51 anchors resolve, and each of the 227 table rows has as many cells as its header. The documents meet C1 to C5 of §17.1 and the README rules of §17.2, and the sentences that this review had found inexact are corrected. One point stays open as a follow-up, as in 3.1.0: the promise in *Compatibility* of the README has no decision record yet, so the section links to none (§32.3). |
| G3: a manual review for P0 issues | Accepted, no P0 | Since the review of an earlier candidate the code changed in one place: a text in ASCII takes a shorter way in `Predicates::textMatch()`. In about 5.04 million comparisons on PHP 8.4 and 8.5, the SQL text, the parameters, their order and their types were the same as before that change, and a text that is not ASCII still takes the longer way. The parsers of 3.1.0 and of this version gave the same query or the same refusal in 360,000 cases, and of 96,000 hostile requests on four SQL stores 17,245 were accepted and run: none put a text of the client into the SQL or a message, and none left the scope of its tenant. This review found no P0, P1 or P2 in the code. |
| G4: the declared levels have evidence | Accepted | `composer.json` declares ARFA 1.3 level 1 and ASVS 5.0 level 2, and docs/README.md says for each principle of ARFA whether the package meets it, does not use it or leaves it to the application. Of 39 defences behind the seven requirements in the ASVS map of SECURITY.md, taken away one at a time, 37 made a test that the map names fail; the other two, the refusal of a space after a whole number and of text before a date, are in the code and have no test yet. With generated requests every limit accepts its exact value and refuses one more, and the wording and the level of the seven requirements agree with the text of ASVS 5.0.0. The suites gave 714 tests and 2,157 assertions, counted store by store, with the 141 tests of the group `fail-closed` among them, and the conformance tests caught each of 15 rules of the Specification that were broken on purpose. |

The comparisons and the runs on the servers were made at commit 66289447a; since then the code of `src/` is the same, comments aside, and 16 tests only gained their group. This review did not repeat the mutation campaign, did not look at the run of CI on GitHub, and did not try PostgreSQL 16 and MariaDB 10.11, the versions that CI uses, nor other databases that speak the protocol of PostgreSQL or MySQL. MongoDB, Elasticsearch and OpenSearch ran their suites and a few probes on letters and scopes, not the deep comparison of numbers and dates that the SQL stores had.
