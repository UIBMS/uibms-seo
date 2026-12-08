# SEO-09 — Final release validation

**Status: development candidate 0.1.0-rc.6. Stable release not yet certified.**

Base: validated rc.5, PR #9. All three permanent gates remain mandatory. No production deployment or indexing notifications. Tests are disposable and any IndexNow traffic is intercepted.

## Gate matrix

| Requirement | Evidence path | Status at implementation |
|---|---|---|
| SEO-001: rendered title/description/canonical/robots, archives, pagination, search, 404, privacy, sitemap/image XML | Existing HTTP fixtures across WP 6.4/latest, classic/block themes | rc.5 passed; rc.6 rerun required |
| Every selectable page/article/entity schema, unique node IDs, resolved graph references, negative event dates, injection-safe JSON-LD | tests/http-fixtures.py | new CI pending |
| Real multilingual | tests/fixture-polylang.php, compat-http.py, pinned Polylang 3.8.5 | new CI pending; licensed WPML not available |
| Real subdirectory multisite and MariaDB 10.11 | tests/compat-setup.sh, fixture-multisite.php, compat-http.py | new CI pending |
| Known SEO conflict ownership and unknown provider/theme integration opt-outs | prior fixtures, additional release testing | partial; unknown arbitrary output cannot be universally detected |
| SEO-002: no frontend assets/remote render calls/custom tables/schedules or top-level menu | existing fixture, benchmark, browser and business checks | rc.5 passed; rc.6 rerun required |
| 10K comparative uncached timing and source footprint | tests/benchmark.py | rc.5 passed; rc.6 rerun required |
| 100K post sitemap index and sampled first/middle/last pages; 500 unique native images; bounded XML | tests/fixture-scale.php, scale-http.py | new CI pending |
| Production-like PHP-FPM, persistent object cache and full large sitemap enumeration | not yet exercised; CLI OPcache sample only | pending |
| SEO-003: actual native form saves, no-source-loss migration, repeated import, scope/authorization and noindex protections | previous fixtures plus fixture-security.php, browser.cjs | rc.5 baseline passed; expanded CI pending |
| 1,200 source records, 40-object bounded steps, repeat import and exact source/override preservation | tests/fixture-scale.php | new CI pending |
| IndexNow capped retries/Retry-After/permanent errors, deleted and downgraded URLs, snapshot/key races, opt-out | tests/fixture-indexnow.php | expanded CI pending; simulated interleavings not proof of all real concurrent-worker schedules |
| WCAG 2.2 AA scope | Chromium keyboard and scoped axe checks on native settings, Classic and Gutenberg | expanded CI pending; manual review and complete conformance still pending |
| Package ZIP/SHA-256 and previous-version upgrade/data preservation | package workflow; previous fixtures | new actual rc.5 → rc.6 → rc.5 → rc.6 ZIP install fixture pending |
| Live demo parity, actual ownership and existing redirects | deployment checklist | pending; no authorized safe takeover yet |

## Hardening
- Request-local metadata cache keys include site and native context; explicit switched site query rendering is suppressed because the original global query cannot be assumed to represent the switched site.
- IndexNow queue policy is refreshed under mutex and worker acknowledgement is tied to its key generation, including after an opt-out or key rotation. Retry lock acquisition remains bounded; no promise of exactly-once external delivery or cancelling a request already sent.
- Contradictory overnight opening hours with following-day closed/overlapping intervals are omitted, not guessed.

## Certification rule
Do not promote stable v0.1.0 until all applicable release gates are satisfied and the evidence and exceptions are explicitly recorded. Green jobs prove only the actual cases executed. Licensed WPML, unknown third-party/theme owners, hosting-layer headers, deployment parity, real search-engine indexing and full accessibility are not implied by fixture passes. Do not silently deploy or assume live credentials/ownership.
