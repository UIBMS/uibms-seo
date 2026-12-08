# Permanent principles

- Maximum crawler compatibility, minimum software complexity.
- Use native WordPress APIs and storage; no custom tables.
- Zero plugin frontend JS/CSS, no telemetry, ads, scores or paid dependencies.
- No remote calls during frontend rendering.
- One settings page and one editor panel; native controls.
- Preserve site privacy, existing indexing intent, metadata and redirects.
- Never claim guaranteed indexing, rankings or AI citations.
- No crawler-specific content cloaking.
- Do not silently override another SEO plugin or deactivate it.
- Security: capability checks, nonces, sanitization and context-specific escaping.
- Use optional IndexNow only for eligible public URLs; distinguish search from training crawler controls. llms.txt is optional and experimental.
- Secrets are restricted to trusted deployment jobs; never expose or commit them.
- Routine development batches do not require CI runs or successful CI checks before merge. CI is manually triggered at major milestones, starting with the first feature-complete release candidate (target v0.1.0), or earlier if explicitly requested.
- Retain SEO-001 as a mandatory production release gate. Development builds are not certified releases. Do not change existing live SEO configuration without a verified migration plan and conflict checks; production rollout requires passing release validation.

## SEO-001 — Crawler Integrity (permanent release gate)

Tests must cover server-rendered titles, descriptions, canonicals, robots directives, valid sitemap XML and JSON-LD, no duplicate ownership, private/noindex/redirect exclusions, native HTTP statuses, public post types and taxonomies, multilingual interoperability, image discovery, preservation of existing redirect and indexing intent, and absence of frontend runtime or remote rendering requests. Test classic and block themes, static homepage and posts page, archives, pagination, search, 404, password-protected and private content. Preserve WordPress privacy settings and user-defined crawler restrictions. Validate actual rendered responses, not just helper functions. Record each applicable check and evidence; unimplemented checks remain explicitly pending and block a production-ready release. External hosting/firewall issues and search-engine decisions are outside plugin control.
