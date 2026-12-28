# QD-V480-COMPLIANCE: kariricode/query-filter

Quality record against KaririCode Specification 4.8.1 (§29.4), written from
measured runs: the CI run of pull request #7 at `d920179f9c55fb3d92894aae2a2a3b08caa8f276`
(2026-12-22), [run 51066304582](https://github.com/KaririCode-PHP/query-filter/actions/runs/51066304582), on PHP 8.4.29 with
KaririCode Devkit 1.9.0 (`kcode.phar`, SHA-256
`a60e91f4e53086d371afae19967cfca9de83092665de304c2cfe7f8d24176d4b`) and the
tools locked in `devkit.lock`. The component version is 3.1.0; it is released with that code, and only documentation changed after the run.

**Status: PASS** — every §29.1 check that applies ran and passed.

**Standards:** Specification 4.8.1; ARFA 1.3 level 1; ASVS 5.0 level 2 (`composer.json`, `extra.kariricode`).

## Gates (§29.1)

| Check | Command | Budget | Measured | Result |
|---|---|---|---|---|
| Code style | `composer cs-check` | 0 files to fix, @PER-CS3x0 | Found 0 of 83 files to fix | pass |
| Static analysis | `composer phpstan` | level max, 0 errors, no baseline | no errors | pass |
| Type coverage | `composer psalm` | error level 1, 0 errors, no baseline | no errors | pass |
| Complexity | `composer complexity` | §13 budgets | 147 methods within the §13 budgets of the Specification 4.8.0; 0 accepted breaches | pass |
| Algorithmic cost | `kcode perf:audit` | 0 findings outside the baseline | 45 file(s) in 80 ms, 0 finding(s), 0 accepted by the baseline | pass |
| Instruction counts | `composer perf-cachegrind` | every lane within 1% of the baseline (§13.4) | query-filter-parse 26,796,759 (opcache) and 22,095,764 (jit) instructions per steady pass, 0.00% and 0.00% of v3.0.0. Both revisions were measured on one build of PHP 8.4.28, on which v3.0.0 itself counts 4.5 to 4.9% above the committed baseline, written on another build (local run; ADR-007) | pass |
| Tests | `composer test` | every suite passes, none skipped in CI; failOn* set | 693 tests, 2116 assertions (unit, integration on six stores, conformance) | pass |
| Mutation | `composer mutation` | MSI and covered MSI ≥ 80% | covered-code MSI 98%, mutation code coverage 100%, 12 escaped (equivalent, below) | pass |
| Security | `composer security` | no advisory; secret scan clean | no advisory, secret-scan: 0 finding(s) | pass |
| Specification | `kcode spec:check` | 0 failed | passed (7 passed, 1 warning(s), 0 failed, 0 incomplete) | pass |
| Examples (§17.3) | `kcode docs:examples:run` | 0 failed | 7 examples: 5 passed, 0 failed, 2 illustrative not run. | pass |

PHPStan and Psalm run without a baseline, and the complexity baseline
(`tools/complexity-baseline.json`) and the `perf:audit` baseline are empty.
Mutation testing runs over the unit suite, which checks each compiler's
output whole. The escaped mutants are equivalent: the fallbacks of an
incomparable value in `ArrayFilter` (`?? -1` and `?? 1`, which any other
negative or positive number replaces), the sign of a comparison that only
`eq` reads, a factor that keeps the order of milliseconds, a check that
narrows a type PHP already narrowed, a placeholder in a policy's operator
check that the filter after it drops anyway, and the throw of a missing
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
kariricode/contract 2.14.1, kariricode/database 5.0.0, kariricode/nosql
6.0.0, kariricode/service-client 5.0.0, mongodb/mongodb 2.5.0 and psr/log
3.0.0; the suites pass on them on PHP 8.5.14 (693 tests, 2116 assertions),
against the same six stores.

## Reproduction

CI repeats every row above on each push to `main` and on each pull request
([run 51066304582](https://github.com/KaririCode-PHP/query-filter/actions/runs/51066304582)), except the instruction counts, which need Valgrind and the
PHP build of the baseline: `composer perf-cachegrind` repeats them locally
(ADR-007).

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

## Dependency verification on 2026-12-28

PHP 8.4.28 and DevKit 1.14.2. The project lock retains Exception 2.x.
Composer could not resolve Exception 3.0.0 with Contract 2.17.3. NoSQL 6.0.0–6.0.1 requires Exception ^2.1.4. The locked installation succeeded with mongodb/mongodb 2.6.0 and ext-mongodb 2.5.10.

### SQL compilation benchmark

PHP 8.4.28, Valgrind 3.24.0, DevKit 1.14.2, locked dependencies and the unchanged query-filter-parse workload. The 1% tolerance and instruction baseline are unchanged.

| Mode | Main e4ed618 | Direct identifier quoting | Change from baseline |
| --- | ---: | ---: | ---: |
| OPcache | 25,803,823 | 24,516,487 | -4.01% |
| Tracing JIT | 21,178,802 | 19,710,901 | -6.76% |

Run `kcode --no-docker perf:cachegrind` on each checkout. The counts measure instructions per pass, not elapsed time.

This check does not establish release admission or change the declared conformance level.
