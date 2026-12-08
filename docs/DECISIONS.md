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

## Next decision

Decision 03 — SEO fields and their ordering (pending owner approval).
