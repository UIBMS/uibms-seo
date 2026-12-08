# SEO-03 — Release acceptance fixtures

Status: prepared, not executed. The owner-approved policy defers CI and full integration validation until the major release. Test using disposable WordPress installations, local HTTP fixtures and intercepted/mocked outbound requests. No live IndexNow notification is authorized during testing unless explicitly approved.

## Crawler policy

| Fixture | Expected behavior |
|---|---|
| Fresh activation/default settings | Preserve native robots.txt byte-for-byte; no opt-in transport or discovery endpoint |
| Dedicated AI search allowed, training blocked | Add only supported training/related usage tokens; no Allow override and no OAI-SearchBot or Claude-SearchBot restriction |
| Category block with individual allow | Do not add a group for the explicitly exempted token; never undo existing rules |
| Existing wildcard group with admin/private path restrictions and Sitemap | Preserve original rules and sitemap lines exactly |
| Existing matching or overlapping agent group, including longer Allow | Skip new group and report retained policy in settings |
| Final user-agent-only group, malformed group, invalid UTF-8 or near-size-limit input | Leave original output unchanged; report ambiguity/size limit |
| Physical robots.txt, disabled ownership filter, competing SEO plugin, private site | No virtual policy mutation |
| Root, subdirectory, CDN or static file served instead of WordPress | Check actual public URL separately; local preview is not a network verification |
| GET and HEAD robots.txt | Validate text format, status, content type and native sitemap behavior |
| Unknown directives, comments, other AI usage signals | Preserve them; do not claim independent control |

## IndexNow — mocked HTTP and database integration

| Fixture | Expected behavior |
|---|---|
| Disabled, no previous opt-in | No key generation, no enqueue, no remote calls or scheduled delivery |
| Enable via native Settings form | Generate stable valid site key; no bulk submission or immediate network request |
| Key path, similar path, existing route, query, POST, HEAD | Only exact virtual GET/HEAD 404 key route is handled; body exact key, HEAD empty |
| Private site, protected/draft/private post, attachment, noindex, excluded type/post, known redirect, non-self canonical | No new discovery notification |
| Same host/scheme/port and correct directory | Accept eligible permalink; reject foreign origins, credentials, fragments, dot segments, preview/access/tracking query tokens |
| Publish, edit, unchanged save, metadata change, public CPT, autosave, revision | Queue real changed eligible post URLs only, coalesce duplicates, avoid autosave/revision notifications |
| Move, trash, delete previously eligible public URL | Verify old URL is 404/410 or redirects to current eligible same-site URL before sending; skip private/draft/password downgrade |
| Restore/reassign URL or change privacy while queued | Revalidate and discard stale/ineligible events |
| Key verification fails, redirects, wrong body, blocked key, unreachable/ambiguous robots | No IndexNow POST; bounded retry/diagnostic |
| Existing wildcard or participating-engine disallow for a candidate | Conservatively skip known restricted URL; never disclose full post content |
| Successful HTTP 200 / 202 | Remove accepted items and retain bounded fingerprint history; show acceptance, not indexing |
| HTTP 400 / 403 / 422 | No retry loop; status and discarded count |
| Network error / HTTP 429 / HTTP 5xx | Bounded retries, delay, Retry-After, expiry and no unbounded task creation |
| Concurrent queue edits and dispatch, queue overflow | Short site-scoped advisory locks; retain newer queue token; enforce queue and batch limits; report drops |
| Disable, deactivation, privacy switch, competing owner | Clear pending work and refuse further sends; no lost SEO metadata |
| Normal frontend request, including manual action invocation | No IndexNow transport outside WP cron |
| Plain permalink, subdirectory and restricted hosting | Validate public key routing and key scope; fail closed if host cannot serve key |
| Multisite | Site-scoped key, queue and lock; no cross-site URLs |

## llms.txt

| Fixture | Expected behavior |
|---|---|
| Disabled, private site or paused ownership | No virtual file served |
| Enabled and existing physical/third-party route | Do not replace existing response |
| Exact public virtual URL | UTF-8 text/plain, valid Markdown heading and public links; HEAD empty |
| Stored eligible public posts/pages/CPTs | At most 100 recent links, deduplicated and escaped; no full content |
| Private, draft, protected, noindex, sitemap-excluded, known redirect, external canonical, foreign origin | Exclude |
| Known robots restriction for file or link, ambiguous root policy | Suppress file or relevant link; no remote fetching |
| Markdown metacharacters, HTML, multiline or malformed input | No HTML injection or arbitrary new headings; safe labels and destinations |

## Provider documentation reviewed

- Googlebot and robots parsing: https://developers.google.com/search/docs/crawling-indexing/googlebot and https://developers.google.com/crawling/docs/robots-txt/robots-txt-spec
- Google-Extended: https://developers.google.com/crawling/docs/google-extended
- Bing/Copilot: https://www.bing.com/webmasters/help/bing-webmaster-guidelines-30fba23a
- OpenAI: https://developers.openai.com/api/docs/bots
- Anthropic: https://privacy.claude.com/en/articles/8896518-does-anthropic-crawl-data-from-the-web-and-how-can-site-owners-block-the-crawler
- Perplexity: https://docs.perplexity.ai/docs/resources/perplexity-crawlers
- DuckDuckGo: https://duckduckgo.com/duckduckgo-help-pages/results/duckduckbot
- Yandex: https://www.yandex.com/support/webmaster/en/robot-workings/user-agent
- Brave: https://safe.search.brave.com/help/brave-search-crawler
- IndexNow: https://www.indexnow.org/documentation and https://www2.bing.com/indexnow/getstarted
- llms.txt proposal: https://llmstxt.org/
- WordPress robots hook: https://developer.wordpress.org/reference/functions/do_robots/

Provider behavior evolves. Re-check the documented registry and shared AI usage controls at the release milestone. The tests cannot establish universal compliance by external crawlers, ranking or inclusion in AI answers.
