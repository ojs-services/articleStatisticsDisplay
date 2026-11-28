# Changelog

## 2.3.1.0 — 2026-11-28 — OJS 3.4 and 3.5

- English fallback: in an interface language the plugin has no translation
  for (or for a text missing from a translation), the plugin's own texts are
  shown in English instead of "##key##". OJS's own texts are not touched.
- Wrong package protection: installed on OJS 3.3, this package loads a
  placeholder that cannot be enabled, is shown as off and says which package
  to upload. If it came in through "Upgrade", OJS 3.3 had recorded version
  2.x and would refuse the OJS 3.3 package as a downgrade; the placeholder
  sets the plugin's version record back to the OJS 3.3 version (1.0.0.0 if
  the site never had one), so "Delete, then Upload A New Plugin" works. Only
  this plugin's own rows are changed.
- version.xml declares the supported OJS versions (3.4.0.x and 3.5.0.x).

## 2.3.0.0 — 2026-11-09 — OJS 3.4 and 3.5

- First released version for OJS 3.4 and 3.5 (2.0.0.0 was not released).
  The line starts at 2.3.0.0, above third-party 2.2.x builds that use the
  same plugin name, so those sites can upgrade.
- Everything in 2.0.0.0, the port of 1.2.6.0. The items below are new here
  and the same as in 1.2.8.0 for OJS 3.3.
- New setting "Badge Appearance": Colourful (default) or Theme-matching
  (plain). The plain look has a transparent background, a thin border in the
  theme's own text colour (currentColor), square corners and single-colour
  inline SVG icons, so it fits light and dark themes. It applies to the
  article page (badge and inline style) and to the issue table of contents
  and homepage. With Colourful, or with no setting saved, the output does not
  change.
- New installations show the statistics under the abstract by default.
  Installed sites keep their saved position; an upgrade writes no settings.
- README: which OJS line lives in which branch.

## 2.0.0.0 — 2026-11-09 — OJS 3.4 and 3.5

- First release for OJS 3.4 and 3.5 (one package for both). Same features,
  settings and placement rules as 1.2.6.0 for OJS 3.3.
- Statistics come from the OJS 3.4+ usage statistics (abstract views per
  article; downloads per galley, read from the galley's own file, so each label
  always shows its own count, whatever the galley order). The issue table of
  contents uses one query for all abstract views and one for all downloads.
- Settings are kept per journal as before; journals moving from OJS 3.3 can use
  "Upload a New Plugin" after the OJS upgrade.
- The unused galley link template was removed.

## 1.2.6.0 — 2026-11-09 — OJS 3.3

- Placement works in more themes. Every lookup now runs in three layers: the
  earlier selectors first (themes that already worked keep their placement),
  then known theme structures, then generic rules (the page title, the heading
  that reads like the core "Abstract" label, an aside column, galley links
  recognised by their address). When nothing fits, the statistics stay in the
  theme's plugin area.
  - Pragma: under title, under abstract and sidebar work; in the issue table of
    contents the statistics sit next to the galley buttons.
  - Health Sciences: under abstract and sidebar work.
  - Bootstrap3: under abstract is placed explicitly; Gopher: under title and
    sidebar.
  - Our own themes keep exactly the earlier behaviour.
- Fewer database queries: the issue table of contents and the homepage look up
  all abstract views with one query and all galley downloads with one query,
  instead of one query per article and per galley. Counts are unchanged.
- Numbers use the thousands separator of the interface language (2,373 in
  English, 2.373 in Turkish).
- Accessibility: the statistics are a labelled group, icons are hidden from
  screen readers, the compact list view has text for screen readers, hover
  motion respects "reduce motion", borders stay visible in forced-colours mode.
- All texts in the generated HTML are escaped.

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
