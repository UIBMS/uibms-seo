# Handover

## Current state
SEO-00 foundation v0.0.1 merged into main (PR #1). Bootstrap only; no frontend SEO output changes. All twelve foundational decisions are now owner-approved (2026-12-08). SEO-01 development implementation v0.0.2 merged into main (PR #2; merge commit b879cae25d713cacac3eb48aed2db4d8c77236b9). No CI, WordPress runtime/browser validation, generated ZIP artifact or demo deployment performed. Proposed minimums remain WordPress 6.4 and PHP 8.1; modern supported versions prioritized.

## Authoritative documents
- [DECISIONS.md](DECISIONS.md): all 12 approved foundational decisions, including native UI, automatic metadata, advisory character guidance, social sharing, expandable schema registry, native sitemaps and custom post type discovery, crawler controls and essential migration.
- [PRINCIPLES.md](PRINCIPLES.md): permanent standards SEO-001, SEO-002, SEO-003 and validation policy.

## Implementation roadmap (proposed sequencing within the existing batches)
- SEO-01: native Settings → SEO and document settings panel, Classic Editor fallback, native storage, competing SEO ownership safeguards, metadata inheritance and global templates, title/description with advisory counts and collapsible preview, canonical/robots controls and social metadata. Resolve template syntax and context-specific output before coding.
- SEO-02: native sitemap extension, dynamic eligible public post types and taxonomies, exclusions and image discovery, website/entity identity and searchable modular schema registry, verification. Establish first-release supported schema types and type-specific validation fixtures; do not expose unsupported choices.
- SEO-03: documented traditional and AI crawler policies, existing robots rule preservation, opt-in IndexNow, optional experimental llms.txt. Verify official crawler documentation and privacy constraints.
- SEO-04: essential Rank Math migration (no complex schema/redirect import or configuration cloning), preflight and unsupported-data reporting, redirect preservation verification, comprehensive SEO-001/002/003 integration checks, installable release and demo deployment. Other import adapters are deferred unless explicitly scoped.

## Demo
https://btcy.eu — GitHub secrets reported by owner: WP_USER_EMAIL, WP_USER_NAME, WP_USER_PASSWORD. Existence and permissions not yet independently verified. Prefer a scoped application password / deployment mechanism, never log secrets. Do not send live IndexNow notifications or modify existing SEO plugin state until migration, conflict and deployment checks are ready.

## Validation policy
Manual CI at major milestones and stable releases, not routine development batches or documentation changes. Initial proposed milestone: v0.1.0 feature-complete release candidate. Current workflow validates only the bootstrap and packages it; expand test coverage and packaging as implementation progresses. Full SEO-001/002/003 acceptance remains pending; do not certify or deploy a production replacement without evidence.

## SEO-01 implementation record (v0.0.2)
- Native Settings → SEO (General/output, Metadata templates, Social sharing), document settings panel, Classic Editor/meta box fallback, native post metadata and options. No top-level menu. No build tool or dependency beyond WordPress; admin-only scripts.
- Template syntax: {title}, {site}, {tagline}, {excerpt}; title defaults to title – site (avoid identical names), description to excerpt, otherwise a plain-text summary of up to 35 words from stored content; no shortcode execution or forced truncation of custom metadata.
- Gutenberg requires REST metadata and custom-fields support. Compatible public CPTs receive the native panel; other eligible types receive a conventional metabox without changing their registered supports.
- Single owner: known competing SEO plugins suppress output; persistent pause on activation/admin detection, explicit enable after removal. Unknown theme/plugin output requires actual integration validation; filter hooks allow extra conflict detection/opt-out.
- Core title and canonical filters preserve native pagination and use a single core robots tag. Per-post indexing controls only inherit or restrict; no force-index override of existing restrictions. Protected content, previews and private site settings are respected; attachment/search noindex while output is enabled.
- Singular published post/page/CPT and homepage/posts-page metadata and Open Graph/Twitter output; no custom archive/term metadata yet. Paginated metadata is conservative; archive/term policies, additional robots directives, sitemap exclusions, structured data and verification are pending SEO-02.
- The same PHP resolver powers an authenticated, read-only same-origin preview route with edit-post permission. Color guidance is advisory. Media selection uses native WordPress Media Library; public image fallback and no frontend scripts/styles.
- Packaging workflow now includes includes/ and assets/; manual CI retained. Helper and JS syntax checks prepared, not executed. Repository source/packaging inspection completed. Full WordPress browser, migration, privacy, crawler and compatibility tests not run. No deployment or production certification.
- Next: SEO-02 — Native Sitemaps, Structured Data and Indexing. Before production, reconcile any remaining SEO-01 integration issues and archive/term coverage, implement remaining approved requirements, and pass all three standards.
