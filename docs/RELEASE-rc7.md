# UIBMS SEO v0.1.0-rc.7

Admin-only cosmetic update to the first validated release candidate.

- Consistent native layout across all eight SEO settings sections.
- Aligned address, contact and geographic coordinate inputs; compact weekly opening-hour controls.
- Bounded text areas, responsive checkbox groups and cleaner migration reports.
- Native WordPress controls, colors, keyboard behavior and stored values preserved.
- No changes to the SEO engine, schema, indexing logic or frontend assets.

## Installation

Download **uibms-seo-v0.1.0-rc.7.zip**, not the automatic source archive. In WordPress, choose Plugins → Add New Plugin → Upload Plugin. Install or replace the previous version and activate as needed. Back up your website before upgrading. Requires WordPress 6.4+ and PHP 8.1+.

## Validation

All three targeted CI jobs passed: runner preflight, actual WordPress settings/browser validation (102 browser assertions, 44 foundation checks), and ZIP packaging. Tested 320, 390, 782, 1024 and 1440 px, native form saves, service-area privacy, scoped accessibility, read-only migration and frontend asset isolation. The SEO runtime and existing JavaScript are unchanged from rc.6.

- [CI run](https://github.com/UIBMS/uibms-seo/actions/runs/48131313554)
- [Merged PR #11](https://github.com/UIBMS/uibms-seo/pull/11)

This is a prerelease, not stable certification. Outstanding production caching, large image-sitemap performance, licensed WPML, full manual accessibility and safe live deployment checks remain unchanged. No live website was modified.
