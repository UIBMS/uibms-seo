# Handover

## SEO-00 — Foundation (v0.0.1)
Initial installable bootstrap, permanent principles and minimal CI. No SEO output changed. Proposed minimums: WordPress 6.4 and PHP 8.1; modern supported versions prioritized. No deployment performed; foundation changes no frontend SEO output.

## Roadmap
- SEO-01: native global settings and editor metadata; single owner, safe fallback, canonical, robots, social.
- SEO-02: native sitemaps and exclusions, truthful basic schema, verification, image discovery and interoperability.
- SEO-03: documented crawler policies, optional IndexNow and experimental llms.txt.
- SEO-04: migration and redirect preservation, comprehensive SEO-001 integration checks, installable release and demo deployment.

## Demo
https://btcy.eu — GitHub secrets reported by owner: WP_USER_EMAIL, WP_USER_NAME, WP_USER_PASSWORD. Existence and permissions not yet independently verified. Prefer a scoped application password / deployment mechanism, never log secrets. Do not send live IndexNow notifications or modify existing SEO plugin state until migration and deployment checks are ready.

## Development validation policy (owner-approved, 2026-12-08)
Skip automatic CI for routine development commits and merges. Preserve the validation workflow for manual dispatch at major milestones, beginning with the first feature-complete release candidate (target v0.1.0). Do not label unvalidated builds production-ready. SEO-001 remains mandatory before production release. The current workflow checks only the foundation and must be expanded to cover SEO-001 before the release gate.

## Status
SEO-001 not yet satisfied: this is a foundation, not a production SEO replacement. Next batch SEO-01. Update this document with PR, CI, package and deployment evidence as work proceeds.
