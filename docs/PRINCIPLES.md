# Permanent principles

- Maximum crawler compatibility, minimum software complexity.
- Use native WordPress APIs and storage; no custom tables.
- Zero plugin frontend JS/CSS, no telemetry, ads, scores or paid dependencies.
- No remote calls during frontend rendering.
- One native Settings → SEO page, no top-level SEO menu, and one native document settings SEO panel; Classic Editor compatibility fallback. See [DECISIONS.md](DECISIONS.md) for approved UI, defaults, and feature scope.
- Preserve site privacy, existing indexing intent, metadata and redirects.
- Never claim guaranteed indexing, rankings or AI citations.
- No crawler-specific content cloaking.
- Do not silently override another SEO plugin or deactivate it.
- Security: capability checks, nonces, sanitization and context-specific escaping.
- Use optional IndexNow only for eligible public URLs; distinguish search from training crawler controls. llms.txt is optional and experimental.
- Secrets are restricted to trusted deployment jobs; never expose or commit them.
- Routine development batches do not require CI runs or successful CI checks before merge. CI is manually triggered at major milestones, starting with the first feature-complete release candidate (target v0.1.0), or earlier if explicitly requested.
- Retain SEO-001, SEO-002 and SEO-003 as mandatory production release gates. Development builds are not certified releases. Do not change existing live SEO configuration without a verified migration plan and conflict checks; production rollout requires passing release validation.

## SEO-001 — Crawler Integrity (permanent release gate)

Tests must cover server-rendered titles, descriptions, canonicals, robots directives, valid sitemap XML and JSON-LD, no duplicate ownership, private/noindex/redirect exclusions, native HTTP statuses, public post types and taxonomies, multilingual interoperability, image discovery, preservation of existing redirect and indexing intent (known unsupported redirect rules must be reported and maintained separately; no comprehensive redirect importer or manager is required), and absence of frontend runtime or remote rendering requests. Test classic and block themes, static homepage and posts page, archives, pagination, search, 404, password-protected and private content. Preserve WordPress privacy settings and user-defined crawler restrictions. Validate actual rendered responses, not just helper functions. Record each applicable check and evidence; unimplemented checks remain explicitly pending and block a production-ready release. External hosting/firewall issues and search-engine decisions are outside plugin control.

## SEO-002 — Performance and Simplicity (permanent release gate)

Require zero plugin frontend JavaScript and CSS, zero custom tables, zero remote requests during frontend rendering, zero mandatory external dependencies, zero telemetry, zero top-level admin menus, and zero unnecessary scheduled tasks. Provide one native Settings → SEO page and native editor controls. Admin-only assets must be scoped to relevant screens. Optional IndexNow may use bounded asynchronous delivery only when enabled. Verify actual frontend requests and rendered asset output, database schema, admin registration, and scheduling behavior. Keep the approved feature scope; no scores, advertising, mandatory accounts or premium prompts.

## SEO-003 — Data Integrity and Compatibility (permanent release gate)

Verify preservation of data across updates and deactivation, native WordPress storage, non-destructive essential migration, safe repeated imports, unsupported-data reporting, and competing SEO plugin detection. Preserve existing source data; do not silently deactivate other plugins or take over metadata ownership. Complex structured data, redirect migration, analytics and proprietary configuration cloning are out of scope; preserve required behavior separately before switching. Test classic and block themes, Gutenberg and Classic Editor, public custom post types and taxonomies, and multilingual interoperability. Enforce capabilities, nonces, sanitization and context-specific escaping. Target WCAG 2.2 AA, with AAA wherever applicable, and test keyboard access, labels, focus, contrast and non-color status explanations. Document scope, evidence and known limitations; do not claim verified conformance without evidence.

## Release validation policy

All three standards are mandatory for production release. Routine development commits and merges do not automatically run CI; use the manual release validation workflow for major milestones or when explicitly requested. The initial proposed milestone is the feature-complete v0.1.0 release candidate. Expand the bootstrap-only test suite to cover the approved acceptance requirements before certification. Record untested or failed cases as pending and do not label them passed.

## Product boundary — automatic SEO engine

Essential technical SEO works immediately when the plugin owns output. Prefer existing native content and verified integration data; do not invent facts. New functionality must have a documented discovery, indexing, visibility, presentation or interoperability purpose. No SEO analytics dashboard, Search Console/Bing data synchronization, keyword tracking, meta keywords, crawler audit engine or content rewriting. Existing native settings only for facts that cannot be inferred. Translation systems own hreflang and language routing; do not create competing annotations. Use explicit integration hooks for authoritative indexing restrictions or existing canonical owners, never buffer the entire frontend or probe URLs on every page.
