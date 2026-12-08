# UIBMS SEO v0.1.0-rc.6

First downloadable prerelease of UIBMS SEO: an automatic, lightweight, native WordPress SEO engine.

## Included
- Automatic titles, descriptions, canonical URLs, robots metadata, social previews and structured data.
- Native XML and image sitemaps, public archive and pagination handling.
- Translation-aware metadata; Polylang retains its own hreflang.
- Optional factual business identity for public premises and service-area businesses.
- Optional IndexNow and experimental llms.txt, disabled by default.
- Non-destructive essential Rank Math metadata migration.
- No frontend plugin JavaScript/CSS, custom database tables, mandatory external services, analytics dashboards or SEO scores.

## Installation
Download **uibms-seo-v0.1.0-rc.6.zip**, not GitHub's automatic Source code archives. In WordPress, choose Plugins → Add New Plugin → Upload Plugin, select the ZIP, install and activate. Requires WordPress 6.4+ and PHP 8.1+. Review Settings → SEO. Existing SEO plugin ownership is protected: review migration and output ownership before enabling UIBMS output. Back up the site before replacement or migration.

The SHA-256 file accompanies the installable ZIP.

## Validation
All eight configured CI jobs passed on the release candidate: PHP 8.1/8.3/8.4, WordPress 6.4/latest, MySQL and MariaDB fixtures, actual Polylang 3.8.5 and subdirectory multisite, native editor/settings, scoped accessibility checks, security, migration, 100,000-post sitemap sample, and ZIP upgrade/rollback.

- [Validated CI run](https://github.com/UIBMS/uibms-seo/actions/runs/48072973001)
- [Merged PR #10](https://github.com/UIBMS/uibms-seo/pull/10)

## Release status
This is a **prerelease**, not stable v0.1.0 certification. Image-heavy sitemap query efficiency, full large-sitemap enumeration, licensed WPML, full manual accessibility, production PHP-FPM/persistent object cache and live deployment/ownership checks remain outstanding. No production deployment or real IndexNow submissions have been performed. No guarantees of indexing or ranking.
