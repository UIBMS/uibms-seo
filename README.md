# UIBMS SEO

**Maximum crawler compatibility. Minimum software complexity.**

A lightweight, standards-first SEO engine for WordPress. Built to make essential technical SEO automatic, accurate and unobtrusive.

[Download the plugin](https://github.com/UIBMS/uibms-seo/releases/download/v0.1.0-rc.7/uibms-seo-v0.1.0-rc.7.zip) · [Releases](https://github.com/UIBMS/uibms-seo/releases) · [Report an issue](https://github.com/UIBMS/uibms-seo/issues/new)

**Current version:** v0.1.0-rc.7 (public prerelease)  
**Requirements:** WordPress 6.4 or newer · PHP 8.1 or newer

## Why I created UIBMS SEO

I decided to create UIBMS SEO because I wanted a simpler way to manage search engine optimization in WordPress.

SEO should help search engines discover, understand and correctly interpret a website. It should not become another complicated system that website owners have to learn, configure and constantly maintain.

I wanted a plugin that uses what WordPress already knows about a website, automatically generates the technical information that search engines need, and asks the user for additional information only when it cannot be reliably determined.

I also wanted to separate technical SEO from analytics. Search performance can be measured through the tools provided by search engines themselves. There is no need to duplicate those dashboards inside an SEO engine, or to turn website optimization into a game of achieving green lights and artificial scores.

UIBMS SEO is the result of that approach: **an SEO engine, not another SEO platform.**

Its purpose is to take care of the technical foundations of search visibility so that website owners can concentrate on their content and their business.

## What it does

| Capability | Purpose |
| --- | --- |
| Automatic metadata | Generates page titles and meaningful descriptions from native WordPress content, with optional overrides. |
| Canonical URLs and indexing controls | Communicates preferred URLs and respects existing visibility, privacy and indexing restrictions. |
| XML sitemaps | Extends native WordPress sitemaps, discovers eligible public custom post types and taxonomies, and includes suitable public content images. |
| Structured data | Generates a coherent Schema.org JSON-LD graph using reliable WordPress data and explicitly supplied facts. |
| Local SEO | Describes organizations, people, physical businesses and service-area businesses using their actual public identity and relevant information. |
| Social sharing | Generates Open Graph and Twitter Card metadata using resolved titles, descriptions and available images. |
| Search and AI crawler preferences | Provides documented crawler controls while preserving existing robots.txt restrictions. |
| Media discovery | Uses suitable native content images and, where reliable metadata is available, supported native video content. |
| Website verification | Supports verification tokens for Google, Bing, Yandex and Baidu. |
| Optional discovery notifications | Supports opt-in IndexNow notifications and experimental llms.txt generation. |
| Essential migration | Scans and imports supported Rank Math metadata without deleting the original data or overwriting existing UIBMS SEO values. |

Technical metadata and sitemaps are generated automatically when UIBMS SEO owns the output. Additional settings are available when you need them.

## What makes it different

- **Automatic by default.** Essential SEO does not require a configuration wizard or constant manual adjustments.
- **Native to WordPress.** One Settings → SEO page, native editor controls, support for the block editor and a Classic Editor fallback.
- **Performance-conscious.** No plugin JavaScript or CSS on the frontend, no custom database tables and no external requests during frontend rendering.
- **Independent.** No mandatory external accounts, paid APIs, telemetry, advertising or premium prompts.
- **Accurate.** Uses existing content and explicitly supplied facts rather than inventing descriptions of businesses, reviews, ratings or prices.
- **Respectful of existing websites.** Preserves WordPress privacy settings, existing SEO data and competing metadata ownership. It never silently deactivates another SEO plugin.

## What UIBMS SEO deliberately does not do

UIBMS SEO is intentionally focused on technical SEO and crawler compatibility. It does not provide keyword scores, keyword tracking, analytics dashboards, AI content writing, meta keywords, a continuous site-audit engine or a comprehensive redirect manager.

For performance reports, search queries and indexing diagnostics, use Google Search Console or the equivalent tools provided by other search engines.

Correct technical SEO helps establish the conditions for discovery and visibility, but no plugin can guarantee indexing, search rankings, rich results or AI citations. Those decisions remain with the search engines and other services.

## Getting started

1. Download the [installable release ZIP](https://github.com/UIBMS/uibms-seo/releases/download/v0.1.0-rc.7/uibms-seo-v0.1.0-rc.7.zip), rather than GitHub's automatic source archive.
2. In WordPress, go to **Plugins → Add New Plugin → Upload Plugin**.
3. Upload the ZIP, install it and activate the plugin.
4. Open **Settings → SEO** to review global preferences and provide any relevant website or business identity details.
5. Use the SEO panel inside the page or post editor whenever you want to override an automatic value.

**Already using another SEO plugin?** Back up your website and review its existing configuration first. UIBMS SEO detects known competing SEO plugins and pauses its output to avoid conflicting metadata. Its optional Rank Math importer covers essential supported metadata only; complex schema, redirect rules and proprietary settings need separate review. Do not disable your existing SEO provider until you have verified that the required behavior is preserved.

## Development and release quality

The project follows three permanent release standards:

- **SEO-001 — Crawler integrity:** correct server-rendered metadata, valid XML and structured data, consistent indexing intent and privacy protection.
- **SEO-002 — Performance and simplicity:** no unnecessary frontend runtime, storage, external dependencies or background work.
- **SEO-003 — Data integrity and compatibility:** safe updates, non-destructive migration, WordPress interoperability, security and accessible native controls.

The current public release candidate includes the implemented SEO engine and polished native settings interface. It has passed extensive automated validation, including real WordPress integration tests, targeted browser checks and package verification. Stable v0.1.0 certification remains in progress; the prerelease is intended for evaluation and carefully backed-up testing.

See [release history](https://github.com/UIBMS/uibms-seo/releases), [project principles](docs/PRINCIPLES.md), [design decisions](docs/DECISIONS.md) and [validation handover](docs/HANDOVER.md) for the development scope, evidence and known limitations.

## Feedback

Feedback from real websites is especially valuable. If you encounter incorrect metadata, compatibility issues, unexpected resource usage or unnecessary complexity, please [open an issue](https://github.com/UIBMS/uibms-seo/issues/new).

Include your WordPress and PHP versions, relevant theme or plugin details, the steps to reproduce the issue and the expected behavior. Please do not include passwords, API keys or private website data.

The goal is not to add as many features as possible. It is to make the essential features work as reliably and efficiently as possible.

---

**Built by UIBMS.**  
Simple by design. Automatic by default.
