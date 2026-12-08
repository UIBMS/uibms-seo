# SEO-06 — Indexing, canonical, archive and multilingual integrity

## Implementation
- Native canonical ownership for singular pages, including multipage content; validated custom canonical on first page only.
- Self-referencing posts-listing, category/tag/taxonomy, author, date and public CPT archive page-two URLs, based on native permalink APIs and rewrite settings. No raw request query parameters; preserve native identifying query parameters. Explicit `uibms_seo_listing_canonical_enabled` opt-out for known existing listing canonical owners.
- Complete public archive metadata where facts are available (author public biography, CPT registered description, native titles and taxonomy descriptions); no fabricated description. Do not copy first-page graph/social metadata to later pages.
- Shared `uibms_seo_indexable` opt-out integrates authoritative known indexing restrictions into HTML robots, native sitemap and optional discovery eligibility. Preserve noindex/nofollow and remove contradictory positive directives; suppress schema on known noindex or visible X-Robots-Tag. Sitemap-only exclusions remain separate from page indexing. Never probe arbitrary URLs, buffer HTML, or infer server/CDN restrictions beyond PHP's knowledge. Known redirects and non-self canonicals remain excluded from discovery.
- Polylang active locale and filtered native WordPress locale (including WPML), actual-language OG and schema fields; translation owner retains all hreflang output. No translation creation, invented alternates or extra admin controls.

## Validation
- Existing release workflow across PHP 8.1/8.3/8.4, WP 6.4/latest, classic/block themes and Chromium.
- Exact self-canonical/clean query tests on posts, taxonomy, author, date and CPT archive pagination; core singular pagination; pretty, plain, no-trailing-slash and index permalink fixture cases.
- Restrictive provider, inherited robots and PHP X-Robots-Tag; native sitemap exclusions; no weakening of privacy or native metadata ownership.
- Simulated translation owner with English/French URLs, locale and reciprocal alternates; test that UIBMS does not duplicate hreflang. This is not a real Polylang or WPML integration test.

## Remaining
- Real multilingual plugin fixtures (Polylang and licensed WPML where available), plain-permalink HTTP responses and subdirectory/multisite, unusual third-party renderer and metadata owners, and broader release acceptance still require final validation.
- No universal detection of theme-generated duplicate tags, web-server/CDN X-Robots-Tag or arbitrary third-party restrictions without integration; use explicit owner hooks and final on-site checks. Do not claim production certification.
- Next SEO-07: refine automatic metadata/media and schema. SEO-08: factual local-business identity in existing settings; no analytics or Google Business Profile integration. SEO-09: final release checks and performance regression investigation.
