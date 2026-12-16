# QD-V460-COMPLIANCE: kariricode/query-filter

Quality record against KaririCode Specification 4.6.0 (§29.4), written from
measured runs of the branch that becomes 1.0.0. CI repeats the gates on
PHP 8.4 and the suites on PHP 8.5 with the lowest dependencies, against
six stores. The component version is the first release (1.0.0).

**Status: PENDING** — the record is completed from the CI run of the
merged revision.

**Standards:** Specification 4.6.0; ARFA 1.3 level 1; ASVS 5.0 level 2 (`composer.json`, `extra.kariricode`).

## Gates (§29.1)

| Check | Command | Budget | Measured | Result |
|---|---|---|---|---|
| Code style | `composer cs-check` | 0 files to fix, @PER-CS3x0 | pending | pending |
| Static analysis | `composer phpstan` | level max, 0 errors, no baseline | pending | pending |
| Type coverage | `composer psalm` | error level 1, 0 errors, no baseline | pending | pending |
| Complexity | `composer complexity` | §13 budgets | pending | pending |
| Algorithmic cost | `kcode perf:audit` | 0 findings outside the baseline | pending | pending |
| Tests | `composer test` | every suite passes; failOn* set | pending | pending |
| Mutation | `composer mutation` | MSI and covered MSI ≥ 80% | pending | pending |
| Security | `composer security` | no advisory; secret scan clean | pending | pending |
| Specification | `kcode spec:check` | 0 failed | pending | pending |
| Examples (§17.3) | `kcode docs:examples:run` | 0 failed | pending | pending |

## Not automated

Open, not scored (E-006):

- G2: the content criteria C1–C5 of the documentation, beyond the examples
  that run.
- G3: a manual review for P0 issues.
- The coverage floors of §19.5: CI does not publish a coverage report.

## Open items

| Item | Owner |
|---|---|
| Signed tag for the release (§32.2) | author |
