# QD-V4110-COMPLIANCE: kariricode/query-filter

Quality record of the **3.2.0 candidate** against KaririCode Specification
4.11.0 (§29.4).

- **Status: BLOCKED (not admitted)** — ordinary CI and the reference-version SQL instruction lane passed;
  complete-lock measurement, coverage and independent admission remain open.
- **Measurement date:** 2026-12-29 (UTC).
- **Measured revision:** `727bd5a996573e955ea04c12fa759f4f95b9d091`.
- **Measured tree:** `1b320de404fe0fcfa06bf6cb37bda595b4cc3587`.
- **Standards:** Specification 4.11.0; ARFA 1.3 level 1; ASVS 5.0 level 2
  (`composer.json`, `extra.kariricode`).
- **Toolchain:** DevKit 1.15.0; the hosted workflow installs and verifies
  the signed, attested PHAR. The local PHAR SHA-256 is
  `27d68088e0d467b7c1f2a3349dab10608198415d88ef086192c7b56169a1bc9a`.
  The toolchain lock SHA-256 is
  `7de4b75ac8e5cb864cdf72d9548817c599ed41fbd8dac37960f59570bc4609b3`.

## Gates (§29.1)

The hosted results below belong to [CI run 52546911234](https://github.com/KaririCode-PHP/query-filter/actions/runs/52546911234)
on the exact measured revision, not to the older PR head.

| Check | Command | Budget or criterion | Measured evidence | Result |
|---|---|---|---|---|
| Static analysis | `composer phpstan` | PHPStan maximum, zero errors, no baseline | Hosted PHP 8.4 gate: no errors | PASS |
| Code style | `composer cs-check` | PER-CS3x0, zero files to fix | Hosted check passed; local check scanned 83 files | PASS |
| Complexity | `composer complexity` | §13 budgets | 150 methods within budgets, zero accepted breaches | PASS |
| Algorithmic cost | `composer perf-audit` | zero unaccepted findings | 45 files, zero findings, zero accepted by baseline | PASS |
| Instruction counts | `composer perf-cachegrind` | every lane within committed 1% tolerance | DevKit 1.15.0 on official PHP 8.4.28, Valgrind 3.24.0 and the exact locked SQL dependency subset returned exit 0 twice: 24,159,003 OPcache (−5.41%) and 19,623,908 JIT (−7.18%). The complete developer-lock reproduction remains pending. | BLOCKED |
| Tests | `composer test` | all suites pass without failure, warning, deprecation or risky test | 714 tests / 2,157 assertions on PHP 8.4.29 and on PHP 8.5.14 with lowest dependencies | PASS |
| Coverage | `kcode test --coverage` | ≥90% domain and ≥80% overall, lines and branches | Local Xdebug 3.4.5 unit-only report: overall lines 508/508 (100%), branches 782/852 (91.78%); Core lines 355/355 (100%), branches 649/696 (93.25%). All 45 source files are represented; aggregate lower-bound measurements exceed the floors. Complete exact-dependency suite measurement not yet established (see below). | BLOCKED |
| Mutation | `composer mutation` | MSI and covered-code MSI ≥80% | 1,185 generated, 1,155 killed, 24 escaped, 4 errors, 2 syntax errors; mutation coverage 100%, covered-code MSI 97.97%, strict direct kills 97.47%. Remaining outcomes are not classified as equivalent here. | PASS |
| Conformance | `composer test-conformance` | all applicable §29.2 controls pass | Included in hosted full suites; local dedicated run: 35 tests, 321 assertions | PASS |
| Type analysis | `composer psalm` | level 1, zero errors, no baseline | Hosted Psalm 6.19.1: no errors | PASS |
| Security | `composer security` and independent gate | §24 ends passed | Hosted Composer security step, dependency review and independent security job passed. SBOM and security-SBOM artifacts exist; final candidate-bound admission receipt not established here. | BLOCKED |
| Specification configuration | `kcode spec:check` | no failure, warning or incomplete control | 8/8 passed | PASS |
| Executable examples | `kcode docs:examples:run` | no failing executable example | 49 total, 47 passed, zero failed, two illustrative not run | PASS |

The committed complexity baseline is empty; `perf:audit` reports no
accepted findings. No tolerance, threshold, workflow or baseline was
changed while preparing this record.

## Instruction measurements

The existing `query-filter-parse` lane and its workload are unchanged.

| Mode | Approved baseline, PHP 8.4.28 | Diagnostic candidate, PHP 8.4.29 |
|---|---:|---:|
| OPcache | 25,539,975 | 23,270,561 |
| JIT | 21,140,783 | 19,051,496 |

The numbers across PHP builds are not a formal comparison. DevKit returned
exit 2 (incomplete). Reproduce on the approved PHP 8.4.28 baseline build;
do not substitute or recalibrate a baseline merely to pass the gate.

A same-path diagnostic on PHP 8.4.29 used the same locked SQL-lane
dependencies, unchanged workload and unchanged baseline:

| Mode | Preceding candidate `8ee5183` | Unicode correctness candidate `df297aa` | ASCII optimization `727bd5a` | Relative difference vs. preceding |
|---|---:|---:|---:|---:|
| OPcache | 23,169,599 | 23,739,651 | 23,270,552 | +0.44% |
| JIT | 18,934,922 | 19,473,634 | 19,051,496 | +0.62% |

The optimization removed the extra work for input known to be ASCII,
without changing the existing Unicode branch. The Unicode correctness and
optimized compilers produced identical output digests across 2,475
deterministic ordinary test cases (275 texts, three text operators and
three SQL platform compilers), SHA-256
`b60c52daef7a31eee31511019ef8c160e37eb9f659902afff26d3ced2471dd3f`.
The comparison is diagnostic; it does not satisfy the normative
instruction baseline or replace hosted tests. The repeated run on the same
optimized tree measured 23,270,561 OPcache instructions and the same
19,051,496 JIT instructions.

### Reference-version SQL lane follow-up

On the documentation successor `96ae29275d0f1365f6394d04ead507c5744a576f`
(tree `0e31083bf3fbab315fe92414eeb00214af0aaed0`), the declared benchmark
was repeated twice with the official PHP 8.4.28 NTS Docker CLI and OPcache
and Valgrind 3.24.0. DevKit 1.15.0 returned exit 0 in both runs, using
`kcode --no-docker perf:cachegrind`. Both runs returned identical counts:

| Mode | Committed reference | Candidate | Delta | DevKit result |
|---|---:|---:|---:|---|
| OPcache | 25,539,975 | 24,159,003 | −5.41% | PASS |
| JIT | 21,140,783 | 19,623,908 | −7.18% | PASS |

The official linux/amd64 image manifest digest was
`sha256:87a911012bbab838509cab230518a83504289868f75d39c855f38030033fa5f3`;
the verified layer digest was
`sha256:c558b4229e0d1fb50d526c6552e76810c9b42e326f0005be539149a496e6fdd7`.
PHP CLI SHA-256: `05e16bd039b3b1a2c361f61bc6f83637fe48ccd0ad8225f8b4e37bb694ed728b`.
OPcache SHA-256: `96af492fd13954ecc7a5c8bff1d7fc89a0232b9fe97ecbb54a8d8c238a2e5aa7`.
These match the reference-version runtime previously used for Parser's
absolute instruction evidence. The historical baseline does not identify
its exact build, so binary equivalence to the original baseline is not claimed.

The unchanged benchmark script SHA-256 was
`0affffaafb0e654e7096225af145311a89812a4c113af7f52bf798524596425a`;
the unchanged instruction baseline SHA-256 was
`577db77a97fdcfca5337473c3344f3671bb4ad56e8dcb3c63b18dc12ee8ce81e`.
The committed Composer lock SHA-256 was
`7708da28d308dfcbbfa002381825d301a13961671ffecdbf6fe8b7ef72571c88`.
An isolated Composer installation used exactly the lock versions and source
references for Contract, Exception, Database, PSR Event Dispatcher, Log and
Simple Cache. Installation used no ignored platform requirements. The complete
MongoDB developer dependency graph was not installed; the SQL benchmark does
not invoke it. No project manifest, lock, workload or baseline was changed.
This establishes the successful reference-version SQL-lane run, not the
complete-lock or complete-coverage disposition required for G1.

The documentation successor also passed all four jobs in
[CI run 52548469663](https://github.com/KaririCode-PHP/query-filter/actions/runs/52548469663).

## Test environments and reproduction

The hosted workflow used the locked runtime and six stores: SQLite,
PostgreSQL 16, MariaDB 10.11, MongoDB 9.0.9, Elasticsearch 9.6.0 and
OpenSearch 3.10.1. The PHP 8.5 lowest-dependency job installed Contract
2.14.1, Exception 3.0.0, Database 5.2.0, Service Client 6.0.0, NoSQL 6.1.0
and mongodb/mongodb 2.5.0, and passed the same 714 tests.

Exact hosted jobs (all four passed):

- [PHP 8.4 gates, job 162578920743](https://github.com/KaririCode-PHP/query-filter/actions/runs/52546911234/job/162578920743).
- [PHP 8.5 lowest dependencies, job 162578920688](https://github.com/KaririCode-PHP/query-filter/actions/runs/52546911234/job/162578920688).
- [Dependency review, job 162578920954](https://github.com/KaririCode-PHP/query-filter/actions/runs/52546911234/job/162578920954).
- [Independent security, job 162578920363](https://github.com/KaririCode-PHP/query-filter/actions/runs/52546911234/job/162578920363).

Hosted artifact names and IDs: `sbom` 18155697488,
`security-sbom` 18156360332. Their presence is not an admission receipt.

Local PHP 8.4.29 cannot install the complete developer lock because the
required MongoDB extension is absent; the other hosted services are not
available in this laboratory. A separate diagnostic checkout installed the
same locked versions of Contract (2.17.4), Exception (3.0.1) and Database
(5.2.0), retaining the source and test configuration of the measured
revision. Its SQL-focused developer dependency subset was used only for
the instruction lane and the unit-only coverage measurement. The unit
run reported 359 tests, 1,134 assertions and one skip. It is not a
replacement for the six-store CI, nor an approved dependency graph.

The following commands reproduce those ordinary measurements on an
environment that has the complete locked dependencies and services:

- `composer test`, `composer test-conformance`, `composer check`
- `kcode docs:examples:run`
- `kcode test --coverage --path-coverage` with Xdebug coverage mode
- `composer perf-cachegrind` on the PHP reference build

For the local unit-only branch report the command was
`kcode test --coverage --testsuite=unit --path-coverage --coverage-text -d memory_limit=512M`.
The memory setting applies to test instrumentation only, not the
application's limits.

## Admission (§29.3)

| Gate | State | Disposition |
|---|---|---|
| G1 | BLOCKED | Reference-version SQL lane passed twice; complete-lock reproduction and complete coverage dispositions remain open. |
| G2 | NOT_RUN | Executable documentation examples pass. The C1–C5 content review and document-role review require a reviewer decision. |
| G3 | NOT_RUN | Separate manual no-P0 opinion not established for this revision. |
| G4 | PASS | ARFA and ASVS versions and levels are declared and checked by conformance. |
| G5 | BLOCKED | Automated conformance and algorithmic checks pass; the complete current-rule disposition remains to be recorded. |
| G6 | BLOCKED | Ordinary hosted security and independent security jobs passed; final candidate-bound admission evidence and verdict are not asserted in this record. |

## Not automated

No manual gate has been scored from an automated result. The content
review, independent P0 review and admission disposition must identify the
reviewer, date and exact revision. Release signing and final verification
are not part of this record. The released 3.1.0 history and its quality
records remain unchanged.
