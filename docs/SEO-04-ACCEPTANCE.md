# SEO-04 — Release candidate acceptance

This is the first major validation milestone. CI runs only for pushes to the dedicated seo-04-release branch or manual dispatch; ordinary development pushes remain unvalidated. All execution uses disposable data and mocked IndexNow traffic. No live credentials are consumed.

## Executable checks in the candidate

- PHP 8.1/8.3/8.4 syntax, helper tests, JS syntax.
- Real WordPress 6.4 and latest on MySQL, with block and classic themes.
- Server-rendered HTML title, canonical, description, robots, social tags, JSON-LD; public and protected contexts, 404/search, posts page, pagination, taxonomies, native sitemap XML and image namespace.
- Dynamic public CPT and taxonomy discovery, explicit exclusions, redirect and non-self canonical handling, privacy and optional discovery defaults.
- Non-destructive literal Rank Math import, source preservation, existing-value preservation, repeated imports, unsupported/global reporting and restrictive robots.
- Mocked IndexNow queue deduplication, cron-only transport, key/robots preflight, accepted payload and opt-out cleanup.
- No plugin frontend assets or custom tables; deactivation/reactivation preservation.
- Chromium native settings page, confirmation-gated scan, classic editor fallback and Gutenberg document panel editing.
- ZIP packaging and SHA-256 after CI jobs pass.

## Remaining release gate coverage

Successful jobs provide evidence only for cases exercised. Before claiming complete SEO-001/002/003 certification, reconcile all prior acceptance fixtures, including real multilingual integrations, unknown third-party/theme ownership conflicts, full schema catalogue validation, large sitemap and import scaling, IndexNow retries/races/deletion behavior, unusual robots rules and subdirectory/multisite, X-Robots-Tag and external restrictions, full accessibility/keyboard/contrast review and public demo parity. The current workflow is a substantial executable baseline, not a proof of universal crawler compliance. No external indexing or rich-result guarantees.

## Deployment checklist (not yet executed)

Confirm live SEO plugin ownership and existing robots/sitemap/redirects. Back up existing data. Verify credentials and scoped deployment permissions without exposing secrets. Stage only a validated candidate, with output paused if a competitor is present; scan existing metadata without mutating live source data. Review unsupported global settings, schemas and redirects before any takeover. Verify rendered output before changing public ownership. No live IndexNow notifications unless separately enabled by the owner.
