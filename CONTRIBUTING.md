# Contributing

## Gates

```bash
composer install     # from composer.lock: kariricode/exception, and the stores' clients for the suites
kcode init           # install the toolchain pinned in devkit.php into .kcode/
composer check       # cs-check, phpstan (max), psalm (1), complexity, perf-audit, the suites, mutation
composer security    # audit of the runtime and the toolchain, secret scan, the fail-closed suite
kcode test --group=fail-closed   # only the tests that send hostile input and expect a refusal
composer sbom        # CycloneDX 1.5 SBOM
kcode assure --profile=fast   # while working: style, analysis, complexity, loop audit
```

[KaririCode Devkit](https://github.com/KaririCode-PHP/devkit) (`kcode`) installs the tools and runs this repository's configs. Install, on PHP 8.4, the release that [ci.yml](.github/workflows/ci.yml) pins by version and SHA-256. The instruction lane needs Valgrind (`composer perf-cachegrind`). Mutation testing needs pcov or Xdebug. `kcode assure --plan` prints the controls `devkit.php` selects for `kcode assure`.

## The stores

The unit and conformance suites need no service. The integration suite runs on SQLite in memory always, and on each server an environment variable names; without it, that store's suite is skipped:

| Variable | Store | Example |
|---|---|---|
| `QUERY_FILTER_PGSQL_URL` | PostgreSQL | `pgsql://kc:kc@127.0.0.1:5432/kc_test` |
| `QUERY_FILTER_MYSQL_URL` | MySQL or MariaDB | `mysql://kc:kc@127.0.0.1:3306/kc_test` |
| `QUERY_FILTER_MONGODB_HOSTS` | MongoDB (`QUERY_FILTER_MONGODB_REPLICA_SET` for a replica set) | `127.0.0.1:27017` |
| `QUERY_FILTER_ELASTICSEARCH_URL` | Elasticsearch | `http://127.0.0.1:9200` |
| `QUERY_FILTER_OPENSEARCH_URL` | OpenSearch | `http://127.0.0.1:9201` |

The suites create their own table, collection or index (`qf_orders`, `qf_numbers`, `kc_query_filter_it`, `kc-query-filter-it-…`) and drop it at the end; point them only at throwaway servers. CI starts all six, as `.github/workflows/ci.yml` shows.

## Code rules (KaririCode Specification 4.11.0)

- **Files.** `declare(strict_types=1)`, one type per file, PSR-4, PER Coding Style.
- **Type docblocks.** Each states the domain role, its preconditions, thread-safety and side effects, a usage example and references (§17), and one tier of §32.3. The conformance suite checks the markers.
- **Prohibited.** Zero-argument getters, setters, `toArray()`/`fromArray()`, magic methods, static state, inheritance other than an exception's family base, error suppression with `@`, patterns anchored with `$`.
- **Immutability.** Every class is final and readonly, but the exceptions.
- **One meaning.** A change to what an operator means changes every compiler and `ArrayFilter` together, with a scenario in `tests/Support/Orders.php` that every store must answer (ADR-003).
- **Exceptions.** Each code has its own final class on the kariricode/exception base of its family: its private constructor fixes the `QueryFilterCode` case, and each named constructor states one rule and takes no text from its caller (§8.4; ADR-005, ADR-006). The family names who must act (E-076). A message never repeats anything from the request, a field or an operator included: those are typed data. A new code takes the next free number of its range, with its class.
- **Complexity.** Cyclomatic ≤ 10, cognitive ≤ 15, nesting ≤ 3, parameters ≤ 4 (§13). `tools/complexity-baseline.json` lists accepted breaches with their reasons; it may only shrink.
- **Tests.** Every bug fix ships with a test that fails without it.

## Decisions and releases

- **ADRs** go in `docs/adr/` with Status, Date, and the sections Context, Decision, Consequences, Alternatives Considered and References, in that order.
- **Commits** follow Conventional Commits.
- **Releases** follow Semantic Versioning. Tags should be signed (`git tag -s`).
