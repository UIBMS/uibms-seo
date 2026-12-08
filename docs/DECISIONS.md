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

## Next decision

Decision 04 — Automatic metadata and inheritance (pending owner approval).
