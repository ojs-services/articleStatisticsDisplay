# Changelog

## 1.2.7.0 — 2026-11-09 — OJS 3.3

- New setting "Badge Appearance": Colourful (default) or Theme-matching
  (plain). The plain look has a transparent background, a thin border and the
  theme's own text colour (currentColor), square corners and single-colour
  icons, so it fits light and dark themes. It applies to the article page
  (badge and inline style) and to the issue table of contents and homepage.
- Plain look: the statistics are a labelled group for screen readers, icons
  are hidden from them and the compact list view has text for them.
- With Colourful, or with no setting saved, the output is exactly the same as
  in 1.2.5.0, so installed sites do not change.

## 1.2.5.0 — 2026-11-09 — OJS 3.3

- Immersion theme support. The article page statistics now follow the selected
  position (under title, under abstract, article sidebar) instead of falling
  below the references.
- Immersion issue table of contents and homepage: the compact statistics sit
  next to the galley buttons of each article, on the same line.
- Under abstract: when an article has no abstract, the statistics go where the
  abstract would be (after the article metadata).
- Sidebar fallback no longer fails when the first sidebar item is nested inside
  another element.
- Themes that already worked keep exactly the same placement: the new lookups
  run only when the earlier ones find nothing.
- The plugin's CSS and JavaScript addresses now carry their own version stamp,
  so browsers load the new files right after an update.

## 1.2.4.0 — OJS 3.3

- Previous release.
