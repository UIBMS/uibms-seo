# Handover

## Current state
SEO-00 foundation v0.0.1 merged into main (PR #1). Bootstrap only; no frontend SEO output changes. All twelve foundational decisions are now owner-approved (2026-12-08). No SEO-01 implementation or demo deployment yet. Proposed minimums remain WordPress 6.4 and PHP 8.1; modern supported versions prioritized.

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

## Next action
SEO-01 — Essential Metadata and Native Editor Interface. Follow all approved decisions and record any remaining implementation choices, scope, commit/PR, package, validation and deployment evidence. The planning milestone is complete; functional development has not yet started beyond SEO-00.
