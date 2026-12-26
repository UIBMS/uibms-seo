=== UIBMS SEO ===
Contributors: uibms
Tags: seo, sitemap, schema, metadata, robots
Requires at least: 6.4
Tested up to: 7.2
Requires PHP: 8.1
Stable tag: 0.1.0-rc.10
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Lightweight, standards-first SEO engine for WordPress. Automatic metadata, sitemaps, structured data and crawler controls without bloat.

== Description ==

Maximum crawler compatibility. Minimum software complexity.

UIBMS SEO is a lightweight, standards-first SEO engine for WordPress built to make essential technical SEO automatic, accurate and unobtrusive.

* Automatic metadata (titles and descriptions) from native WordPress content, with optional overrides.
* Canonical URLs and restrictive indexing controls that respect existing privacy settings.
* Native WordPress XML sitemaps extended with eligible custom post types, taxonomies and content images.
* Schema.org JSON-LD structured data using reliable WordPress data and explicitly supplied facts.
* Local business and service-area business identity.
* Open Graph and Twitter Card social sharing metadata.
* Search and AI crawler preferences with preservation of existing robots.txt restrictions.
* Optional IndexNow notifications and experimental llms.txt generation.
* Non-destructive Rank Math essential metadata importer.

No frontend JavaScript or CSS, no custom database tables, and no external requests during frontend rendering.

== Installation ==

1. Upload the plugin ZIP in **Plugins → Add New Plugin → Upload Plugin**.
2. Activate the plugin.
3. Open **Settings → SEO** to review global preferences and optional identity details.

== Frequently Asked Questions ==

= Does this plugin send data externally? =

No, unless you explicitly opt in to IndexNow notifications. Frontend rendering never performs external requests.

= What happens if another SEO plugin is active? =

UIBMS SEO detects known competing SEO plugins and pauses its output to avoid conflicting metadata.

== Changelog ==

= 0.1.0-rc.10 =
* Moved translators comment and phpcs:ignore annotations onto the exact lines inspected by WordPress Plugin Check and updated Tested up to header to 7.2.

= 0.1.0-rc.9 =
* Resolved WordPress Plugin Check errors and warnings (license headers, readme.txt, i18n translator comments, ordered placeholders, static translatable strings, input sanitization and documented PHPCS ignores).

= 0.1.0-rc.8 =
* Applied WordPress Coding Standards formatting across plugin PHP files.

= 0.1.0-rc.7 =
* Responsive native settings polish across all Settings → SEO sections.
