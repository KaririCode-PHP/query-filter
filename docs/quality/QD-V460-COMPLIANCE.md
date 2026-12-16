# QD-V460-COMPLIANCE: kariricode/query-filter

Quality record against KaririCode Specification 4.6.0 (§29.4), written from
the CI run of the pull request that became 1.0.0, on 2026-12-16: every
command below ran on PHP 8.4.28 with KaririCode Devkit 1.8.0 (`kcode.phar`,
SHA-256 `ceb1ad0875cf3ddeea85d073d5339d8b768903a0b3b40a8b9b3ce059338d025d`),
the tools locked in `devkit.lock` and the runtime locked in `composer.lock`
(kariricode/exception 2.1.7, kariricode/contract 2.16.0; for the suites
kariricode/database 4.4.1, kariricode/nosql 4.2.0, kariricode/service-client
4.2.0, mongodb/mongodb 2.6.0 with ext-mongodb 2.5.10). CI repeats the gates on
PHP 8.4 and the suites on PHP 8.5 with the lowest dependencies, against the
same six stores. The component version is the first release (1.0.0).

**Status: PASS** — every §29.1 check that applies ran and passed.

**Standards:** Specification 4.6.0; ARFA 1.3 level 1; ASVS 5.0 level 2 (`composer.json`, `extra.kariricode`).

## Gates (§29.1)

| Check | Command | Budget | Measured | Result |
|---|---|---|---|---|
| Code style | `composer cs-check` | 0 files to fix, @PER-CS3x0 | Found 0 of 57 files that can be fixed | pass |
| Static analysis | `composer phpstan` | level max, 0 errors, no baseline | no errors | pass |
| Type coverage | `composer psalm` | error level 1, 0 errors, no baseline | no errors | pass |
| Complexity | `composer complexity` | §13 budgets | 100 methods within the §13 budgets of the Specification 4.6.0; 0 accepted breaches | pass |
| Algorithmic cost | `kcode perf:audit` | 0 findings outside the baseline | 27 file(s), 0 finding(s), 0 accepted by the baseline | pass |
| Instruction counts | `kcode perf:cachegrind` | the declared benchmarks against their baseline | none declared: the README states no performance number | not applicable |
| Tests | `composer test` | every suite passes, none skipped in CI; failOn* set | 591 tests, 1478 assertions (unit, integration on six stores, conformance) | pass |
| Mutation | `composer mutation` | MSI and covered MSI ≥ 80% | 920 mutants: 903 killed, 12 escaped, 3 errors, 2 syntax errors; MSI 98.7%, covered MSI 98%, mutation code coverage 100% | pass |
| Security | `composer security` | no advisory; secret scan clean | no advisory in the runtime or the toolchain; secret-scan: 0 finding(s); self-test ok | pass |
| Specification | `kcode spec:check` | 0 failed | passed (8 passed, 0 warning(s), 0 failed, 0 incomplete) | pass |
| Examples (§17.3) | `kcode docs:examples:run` | 0 failed | 6 examples: 4 passed, 0 failed, 2 illustrative not run | pass |

PHPStan and Psalm run without a baseline, and the complexity baseline
(`tools/complexity-baseline.json`) and the `perf:audit` baseline are empty.
Mutation testing runs over the unit suite, which checks each compiler's
output whole. The escaped mutants are equivalent: the fallbacks of an
incomparable value in `ArrayFilter` (`?? -1` and `?? 1`, which any other
negative or positive number replaces), the sign of a comparison that only
`eq` reads, a factor that keeps the order of milliseconds, a check that
narrows a type PHP already narrowed, and the throw of a missing
ext-mongodb, which CI always loads.

## The six stores

The integration suite runs the 48 scenarios of `tests/Support/Orders.php`
on each store and compares the ids, in order, with `ArrayFilter`'s:

| Store | Version | How CI runs it |
|---|---|---|
| SQLite | the one in PHP's pdo_sqlite | in memory |
| PostgreSQL | 16, alpine image pinned by digest | service container, texts in `COLLATE "C"` |
| MariaDB | 10.11, image pinned by digest | service container, texts in `utf8mb4_bin` |
| MongoDB | 9.0.9, official archive, SHA-256 checked | one node on 127.0.0.1 |
| Elasticsearch | 9.6.0, official archive, SHA-512 checked | one node on 127.0.0.1, security off on this throwaway node |
| OpenSearch | 3.10.1, official archive, SHA-512 checked | one node on 127.0.0.1 |

The scenarios cover every operator on every type, the characters each
store treats as special (`%`, `_`, `*`, `?`, `!`, `\`), letter case, absent
and null values, empty texts, absent values in both sort directions, dates
with offsets and milliseconds, nested `and` and `or`, and paging.

## Lowest dependencies

`composer update --prefer-lowest` resolves kariricode/exception 2.1.7,
kariricode/contract 2.14.1, kariricode/database 4.4.0, kariricode/nosql
4.2.0, kariricode/service-client 4.2.0, mongodb/mongodb 2.5.0 and psr/log
3.0.0; the suites pass on them on PHP 8.5.13 (591 tests, 1478 assertions),
against the same six stores.

## Reproduction

CI repeats every row above on each push to `main` and on pull requests.
The run of pull request #1, at commit
`2e1b4e49a8d800e2ab8406fe60ffadf8faaf01cb`, passed every job:
[run 49933067892](https://github.com/KaririCode-PHP/query-filter/actions/runs/49933067892).
The first run of `main`, at commit `73a18a40eacc0a851f0985031f677dd11f80b0e6`
(the merge of pull request #1), is
[run 49934344432](https://github.com/KaririCode-PHP/query-filter/actions/runs/49934344432).

## Not automated

Open, not scored (E-006):

- G2: the content criteria C1–C5 of the documentation, beyond the examples
  that run.
- G3: a manual review for P0 issues.
- The coverage floors of §19.5: CI does not publish a coverage report.
- MySQL itself: CI runs MariaDB 10.11, which speaks the same dialect for
  every predicate the compiler writes.

## Open items

| Item | Owner |
|---|---|
| Signed tag for the release (§32.2) | author |
