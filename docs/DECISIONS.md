# Fundamental decisions

Record owner-approved decisions here before implementation. Unapproved details remain open. Routine documentation changes do not trigger CI under the approved milestone policy.

## Decision 01 — SEO panel placement

**Status:** Approved by owner, 2026-12-08 (Option A).

- Place the SEO panel inside the existing WordPress block editor Page/Post document settings sidebar, not the block settings.
- Use a native collapsible document settings panel; no separate toolbar icon or dedicated SEO sidebar.
- Proposed compatibility fallback for the Classic Editor: a conventional WordPress meta box below the content editor. This fallback was part of the recommendation accompanying Option A; its exact layout remains open.
- Field selection, visual appearance, ordering, defaults, preview and advanced controls will be decided separately before implementation.

## Decision 02 — Visual appearance and design principles

**Status:** Approved by owner, 2026-12-08 (Option A).

- Use native WordPress editor components, typography, spacing, colors and accessibility behavior.
- No separate branded design system, decorative cards, colored SEO scores, promotional banners or unnecessary icons.
- Minimize custom admin CSS; no frontend CSS or JavaScript introduced by this design.
- Exact field selection, layout order, defaults, previews and advanced controls remain separate decisions.

## Decision 03 — SEO fields and their ordering

**Status:** Approved by owner, 2026-12-08 (Option B).

- Show only SEO title and meta description, in that order, in the primary SEO panel.
- Place canonical URL, indexing, follow-link and other supported robots directives under a collapsed Advanced section; preserve native WordPress privacy and indexing intent.
- Default titles, descriptions, canonicals and robots controls to automatic/inherited behavior; exact resolution rules are subject to Decision 04.
- Social metadata, structured data and search previews are subject to separate decisions. No SEO scores or focus-keyword scoring.

## Decision 04 — Automatic metadata and inheritance

**Status:** Approved by owner, 2026-12-08 (Option C).

- Automatically generate sensible metadata after activation where UIBMS SEO owns the output; no compulsory configuration. Support global title/description templates and individual overrides, with a reset to automatic/inherited behavior.
- SEO title: page title and website name by default; respect the applicable global template and avoid duplicate site names.
- Meta description: manual excerpt first, then meaningful page content; omit if meaningful content is unavailable. Do not invent text or expose protected content.
- Canonical URL: native WordPress canonical where available, with validated override.
- Social title and description: inherit resolved SEO metadata by default; social image: featured image, then configured global fallback. Detailed social controls remain a separate decision.
- Indexing: inherit WordPress visibility and privacy settings; no override may make private or otherwise protected content public.
- Language: inherit WordPress site or content language as applicable.
- No AI generation or mandatory external APIs. Exact template syntax and context-specific fallbacks remain implementation details to be specified later.

## Decision 05 — Search engine preview and character-count guidance

**Status:** Approved by owner, 2026-12-08 (revised Option C).

- Provide a live, search-engine-neutral preview in a collapsible section, collapsed by default, using resolved metadata including automatic/inherited values. No external requests. Explain that actual search results can differ.
- Always show character counts with accessible color and explanatory text. Suggested editorial ranges: title 30–60 characters; description 70–160 characters.
- Neutral gray for short values (title 1–29, description 1–69); green for suggested range; amber for longer values (title 61+, description 161+) with a possible-truncation explanation. Red only for an actual missing resolved title; an absent description is neutral, not a failure.
- Counts are advisory, not ranking signals or fixed search-engine limits. Never block saving, forcibly truncate metadata, penalize concise descriptive text, or calculate an overall SEO score.
- Preserve native WordPress visual components and accessibility. Rendered text width estimation may be considered later, particularly for multilingual sites; not required for initial implementation.

## Decision 06 — Social media metadata

**Status:** Approved by owner, 2026-12-08 (Option C).

- Automatically generate Open Graph and Twitter Card metadata for applicable public content.
- Use one shared social configuration across supported platforms; no platform-specific settings panels.
- Inherit the resolved SEO title and description unless the user supplies individual social overrides.
- Social image resolution: explicit per-content social image, then WordPress featured image, then configured global fallback. Omit image metadata if no suitable accessible image exists.
- Use native WordPress Media Library selection; recommend 1200 × 630 pixels as guidance, not a mandatory size.
- Put social controls in a collapsed Social sharing section within the native SEO panel. Allow returning overrides to inherited values.
- No social account connections, SDKs, tracking scripts or external requests. Preserve single metadata ownership and privacy rules.

## Decision 07 — Structured data configuration

**Status:** Approved by owner, 2026-12-08 (revised Option C+).

- Generate accurate Schema.org JSON-LD server-side automatically with optional per-content overrides. Keep the Structured data section collapsed by default in the native SEO panel.
- Maintain an extensive, searchable, categorized, expandable schema registry, rather than a fixed handful of types. Offer Automatic and None alongside supported explicit classifications.
- Candidate catalogue: general pages (WebPage, AboutPage, ContactPage, CollectionPage, ProfilePage, FAQPage, SearchResultsPage); editorial (Article, BlogPosting, NewsArticle, TechArticle, ScholarlyArticle, Report); business (Organization, LocalBusiness, Corporation, ProfessionalService, Restaurant, Hotel, Store); commerce (Product, Service, Offer); people (Person, EmployeeRole, PerformingGroup); entertainment (Event, MusicEvent, MusicGroup, MusicAlbum, MusicRecording, Movie); education (Course, HowTo, LearningResource); food (Recipe, Menu); technology (SoftwareApplication, WebApplication, MobileApplication); media (VideoObject, ImageObject, AudioObject, PodcastEpisode); publications (Book, Review, CreativeWork); other (JobPosting, Place, TouristAttraction, Dataset).
- The catalogue is a proposed development target, not a promise of complete support in v0.1.0. Expose a type only when its mapping, context, relevant properties, input controls and validation are implemented. Verify type names, inheritance and applicability against the Schema.org vocabulary.
- Distinguish page classification from the entities described on the page, linking truthful site identity, page and applicable entities through stable IDs in one coherent graph. Support WebSite, site identity and applicable breadcrumbs as foundational nodes; do not invent hierarchy or breadcrumb content.
- Dynamically expose only relevant properties for the selected type, inherit reliable WordPress data where possible, and validate context and values before emitting structured data. Never invent prices, reviews, ratings, authors, events or other facts. No arbitrary custom JSON-LD builder.
- Avoid duplicate/conflicting structured data, especially from WooCommerce and other specialized providers. Respect privacy and protected content. No remote rendering requests.
- Distinguish Schema.org validity from search-engine-specific rich-result eligibility. No promise of rich results, rankings or AI citations.
- Exact initial supported catalogue and type-specific validation fixtures will be established before implementation.

## Decision 08 — Global administration settings

**Status:** Approved by owner, 2026-12-08 (Option A).

- Place the sole global SEO administration page under native WordPress Settings → SEO. Do not register a top-level SEO administration menu, separate dashboard or additional SEO submenu pages.
- Use native WordPress settings controls, appearance, accessibility and save behavior; organize one page into collapsible sections.
- Proposed sections: General (website identity), Metadata (automatic templates), Social sharing (global fallback), Structured data (defaults and entity identity), Sitemaps (post types, taxonomies and exclusions), Search & AI visibility (crawler preferences and IndexNow), Verification (search engine verification), and Migration (existing SEO metadata import).
- Exact section controls and defaults remain subject to the applicable subsequent decisions. No promotional content, premium reminders, unnecessary notifications or extra administration navigation.

## Decision 09 — Sitemaps and indexing controls

**Status:** Approved by owner, 2026-12-08 (Option A, with automatic custom post type detection explicitly required).

- Extend native WordPress XML sitemaps rather than creating an independent sitemap engine. Preserve automatic updates and pagination, with configurable exclusions and image discovery.
- Dynamically discover registered public, publicly viewable custom post types and applicable public taxonomies through WordPress APIs after registration. Show their human-readable labels in settings; support types registered by themes and plugins without hardcoded integrations. Apply appropriate eligibility checks and honor explicit exclusions, privacy and third-party ownership.
- Default newly discovered eligible public types and taxonomies to inherited/native sitemap and indexing behavior, with configurable per-type settings. Never expose internal, private or non-viewable types; handle removed types without stale sitemap entries.
- Published public posts/pages and relevant public categories/tags are indexable by default, subject to existing site settings and explicit exclusions. Author archives inherit appropriate site configuration; internal search results are noindex; attachment pages are noindex or preserve existing redirects.
- Exclude private, draft, password-protected, deleted, explicitly non-indexable and known redirected URLs from sitemaps. Preserve WordPress privacy and distinguish sitemap inclusion from robots indexing directives.
- Include suitable public content images without indexing attachment pages independently. Keep multilingual interoperability and preserve existing sitemap URL accessibility during migration.
- Avoid scheduled sitemap rebuilding and unnecessary database storage. Validate image sitemap extensions against actual XML output, and do not claim native WordPress alone supplies them.
- Exact default rules for newly registered types, archive handling and image extensions must be tested against real WordPress registrations and compatibility cases before release.

## Decision 10 — Traditional and AI crawler management

**Status:** Approved by owner, 2026-12-08 (Option C).

- Traditional and AI search crawlers allowed by default subject to existing restrictions and WordPress visibility settings; never silently remove or weaken existing restrictions. AI training policy inherits existing behavior by default.
- Provide category-level preferences with optional individual crawler overrides in a collapsed section. Maintain an expandable registry of documented user agents and their actual purposes. Distinguish search, training and other AI usage where providers support independent controls; do not imply independent control where infrastructure is shared.
- Extend native WordPress robots.txt output. Preserve existing rules, including relevant wildcard restrictions when adding specific user-agent groups, and prevent conflicting or unexpectedly permissive rules. Detect physical robots.txt or third-party ownership and communicate limitations rather than silently overwrite. Treat robots.txt as voluntary crawler instructions, not access control.
- Optional IndexNow disabled until explicitly enabled. Notify participating engines only for eligible public URL changes (including appropriate deletion notifications for previously public URLs); no private or protected URL disclosure, no external requests during frontend rendering, use bounded asynchronous delivery and deduplication.
- Optional llms.txt disabled by default, marked experimental, generated only from eligible public content. No claim of universal adoption or ranking improvement.
- No paid APIs, mandatory accounts or external connections; preserve privacy. Validate crawler policies and registry against official provider documentation before implementation/release.

## Decision 11 — Data storage and essential migration

**Status:** Approved by owner, 2026-12-08 (Option B — Essential migration, following discussion of alternatives).

- Retain native WordPress storage: post metadata, term metadata and global options; no custom database tables.
- Include a small, optional, admin-only, one-time essential metadata importer. Prioritize Rank Math; consider additional source adapters progressively only where mappings are documented and validated. No requirement to support every competing plugin in the first release.
- Essential scope: explicit SEO titles, descriptions, canonical URLs, supported robots/indexing directives, social titles/descriptions and image references; equivalent taxonomy metadata where supported. Import only faithfully mappable values. Do not copy incompatible template syntax or silently reinterpret indexing intent.
- Complex schema graphs, redirect rules, proprietary settings, analytics, historical scores and full configuration cloning are outside essential importer scope. Detect and report relevant unsupported data and advise preserving existing redirect behavior separately before switching. Never claim lossless full migration when unsupported features exist.
- Provide a compact Migration section under Settings → SEO. Use read-only preflight/preview, clear mapped/unsupported counts, explicit confirmation, bounded processing and an import summary. Do not automatically deactivate source plugins or delete their data.
- Preserve source data and existing UIBMS SEO values by default; repeated imports must be safe and avoid duplication. Any overwrite must be explicitly authorized. Keep data through updates and deactivation; preserve on uninstall by default, with separate confirmed removal if implemented.
- Prevent competing frontend metadata ownership; verify conflicts before takeover. Migration must not be required for fresh installations, must have zero frontend overhead or permanent dependency on the source plugin, and must not introduce custom tables or continuous background processes.
- The exact first-release adapter and field mappings, supported source versions, unsupported-data detection, and acceptance fixtures remain to be established before implementation. Full migration remains deferred, not approved by this decision.

## Decision 12 — Permanent validation requirements

**Status:** Approved by owner, 2026-12-08.

- Adopt SEO-001 (Crawler Integrity), SEO-002 (Performance and Simplicity), and SEO-003 (Data Integrity and Compatibility) as permanent release standards. See [PRINCIPLES.md](PRINCIPLES.md) for normative acceptance requirements.
- SEO-001: valid server-rendered metadata, XML sitemaps and JSON-LD; no duplicate canonical tags or conflicting ownership; correct robots policies, HTTP responses, exclusions, public custom content discovery, WordPress privacy protection, and traditional/AI crawler compatibility within documented standards.
- SEO-002: zero plugin frontend JavaScript and CSS, custom tables, remote frontend-rendering requests, mandatory external dependencies, telemetry, top-level administration menus and unnecessary scheduled tasks; one native Settings → SEO page.
- SEO-003: preserve data across updates and deactivation; non-destructive essential migration, competing SEO plugin detection, classic and block theme/editor compatibility, multilingual interoperability, WordPress security practices and WCAG 2.2 AA accessibility target, with AAA wherever applicable. Do not claim conformance before verification.
- Full CI validation is reserved for major milestones and stable public releases; routine development batches, visual changes and documentation changes do not trigger it. The initial proposed full validation milestone is the feature-complete v0.1.0 release candidate. Unvalidated development builds must not be represented as production-ready.
- Crawler integrity means technical compatibility with documented supported standards, not guaranteed indexing, rankings, rich results or AI citations. Record evidence and outstanding checks explicitly.

## Planning status

All twelve foundational decisions are approved. Implementation must follow these decisions and the permanent principles. Decisions still marked as implementation details (including exact first-release schema catalogue, migration mappings and compatibility fixtures) must be resolved transparently within the relevant batch. No functional implementation is introduced by this decision record.
