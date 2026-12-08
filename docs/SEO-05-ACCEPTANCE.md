# SEO-05 — Performance optimization and automatic metadata

## Scope and safeguards
This batch reduces runtime work while retaining all SEO-001/002/003 requirements. No new permanent performance threshold is asserted without owner review. Existing public URLs, privacy restrictions and source metadata are preserved. No new frontend assets, external services, custom tables or recurring tasks.

## Executable validation
- Confirm default frontend loads only essential PHP modules, not settings, migration, crawler or disabled optional discovery.
- Confirm native metadata registration and REST editing, migration, robots, sitemap XML, privacy and optional discovery remain functional.
- Confirm eligible native content image fallback and schema image reuse, and reject mismatched attachment class/source.
- Confirm scoped NOT EXISTS sitemap exclusions, no metadata JOIN for native exclusions, cache invalidation for direct post/term changes, valid lastmod and XML.
- Benchmark identical local fixture (disabled, rc.1, rc.2) with 10,000 generated posts, same database, theme and settings. Warm-up 2, sample 9 per public post, homepage, sitemap index and first post sitemap (disabled sitemap omitted due to different page size). Capture median server-side PHP elapsed, local HTTP total, recorded SQL time, query count, peak allocated memory, loaded PHP source bytes and file names. Benchmark header exists only in disposable CI fixture; no product telemetry.
- Record actual metrics and exact workflow. Timing is descriptive, not a hard gate due to shared runner variability. Gate structural source reduction, no optional modules on default post and no plugin-originated outbound requests.

## Pending
Benchmark larger 100,000-post datasets and production-like PHP-FPM/OPcache/persistent object cache; measure editor requests/bytes quantitatively and compare equivalent competitor configuration only when requested. Archive pagination/language and other broader automatic SEO improvements remain separate follow-up work. Complete outstanding SEO-04 multilingual, accessibility and edge-case release acceptance before stable release. Do not equate passing CI with universal search-engine inclusion.

The comparative harness stops the initial HTTP server and starts a fresh PHP process for every variant with OPcache disabled. Every measured response must identify the expected plugin version and consistent included-file set. The initial benchmark run caught stale compiled code immediately after replacing files; its mixed-version timing data is not used as final evidence.
