# SEO-02 acceptance fixtures (pending release validation)

This document specifies cases to run on disposable WordPress installations before production certification. The release workflow is manual; these tests have not been executed. PHP syntax and actual XML/HTML/JSON-LD output must be verified, not inferred from code inspection.

## Native sitemap cases

| Fixture | Expected result |
|---|---|
| Public post and page, public REST CPT and public non-REST CPT | Native sitemap lists eligible types automatically; no plugin route engine |
| Public custom taxonomy attached to eligible CPT | Listed, configurable; term metadata available |
| Internal or non-viewable registered type or taxonomy | Not exposed in settings or sitemap |
| Private, draft, password-protected, deleted and attachment post | Excluded |
| Explicit noindex or sitemap exclusion | Excluded; exclusion alone does not add noindex |
| Known external redirect through integration hook or non-self canonical | Omitted from native rendered entries; pagination counts may be conservative |
| Featured image, static IMG src with query string, root-relative image, duplicate and invalid src | Valid namespaced image:loc entries, escaped and deduplicated, bounded; no remote fetching |
| Image discovery disabled or DOM unavailable | Core XML remains usable, no image elements |
| Existing third-party sitemap renderer/provider | Do not replace it; report integration limitations |
| Global site privacy / other SEO owner / sitemap disabled | Respect existing ownership and privacy; no unintended sitemap enablement |
| Old /sitemap_index.xml returning 404 and no competing owner | 301 to existing native index, no hijack of live endpoints |
| Large sitemap with pagination | Bounded post-page size when images enabled; validate index, pagination, status and XML |
| Taxonomy noindex and CPT archive | Term metadata and native indexability preserved; no page-2 to page-1 canonical |

## Structured data cases

| Type or context | Fixture and expected graph |
|---|---|
| WebPage, AboutPage, ContactPage, CollectionPage | Select actual page classification; page node references stable WebSite ID |
| Article, BlogPosting, NewsArticle, TechArticle, ScholarlyArticle, Report | Published titled article; actual headline, published/modified dates and public author display name; linked page/article IDs |
| Organization, Corporation | Explicit public name, optional URL; no inferred identity or invented ratings |
| Person | Explicit name and job title; optional public URL |
| LocalBusiness, Restaurant, Hotel, Store | Public name and real address; missing address omits entity, retains page node |
| Service | Name, real service type and area; no invented provider |
| Product | Actual product name, optional brand and SKU; no invented offers, prices or ratings; WooCommerce product entity suppressed |
| SoftwareApplication, WebApplication, MobileApplication | Actual name, optional operating system/category; no invented pricing |
| Book | Actual name, author (person) and valid ISBN; invalid checksum omitted |
| Event, MusicEvent | Actual venue, address and ISO start date; optional end date not before start; missing or invalid required properties omit entity |
| Automatic, global type default, individual override, None | Correct precedence; None suppresses content-specific graph only |
| Site identity unset / Person / Organization | WebSite only when unset; explicitly configured name and actual public logo/portrait otherwise |
| Visible breadcrumb integration | Valid supplied trail creates BreadcrumbList; no trail means no fabricated breadcrumbs |
| Malicious or malformed input, private/draft/password pages, noindex, conflicting SEO provider, paginated content | No executable JSON injection, no protected metadata, no duplicate ownership; conservative graph output |
| Native editor and classic editor | Searchable type choices, relevant fields only, values saved via native WordPress metadata, supported type mapping and validation |

## Verification

Google, Bing, Yandex and Baidu: valid token only on public homepage, escaped; malformed HTML or blank token omitted. Confirm tokens do not cause external requests. Verify actual provider acceptance separately when authorized.

## Release status

All fixtures remain pending. Passing syntax checks or a valid Schema.org graph does not guarantee rich-result eligibility, crawler indexing, rankings or AI citations.
