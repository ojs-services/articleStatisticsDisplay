# Article Statistics Display Plugin for OJS 3.4 and 3.5

[Türkçe](README_TR.md)

Display article view counts and galley download statistics on your Open Journal Systems website.

## Description

This plugin shows article statistics (abstract views and PDF/galley downloads) in a clean, modern design. Statistics can be displayed on article detail pages, issue table of contents, and the homepage.

### Features

- **Multiple Display Locations**: Show statistics on article pages, issue TOC, and homepage
- **Two Visual Styles**: Badge style (colorful cards) or Inline style (clean text)
- **Two Looks**: Colourful, or Theme-matching (transparent, thin border, the theme's text colour)
- **Three Position Options**: Under title, under abstract, or in article sidebar
- **Works with many themes**: known theme layouts first, then general rules (the article title, the "Abstract" heading, the sidebar column, the galley buttons). If a theme offers none of these, the statistics stay in the theme's own plugin area.
- **Light on the database**: the issue table of contents and the homepage read all counts with two queries
- **Readable numbers**: thousands separator of the interface language (2,373 / 2.373)
- **Accessible**: labelled for screen readers, respects "reduce motion" and forced-colours mode
- **Responsive Design**: Optimized for both desktop and mobile devices
- **Languages**: English and Turkish; in any other interface language the plugin's texts appear in English

## Requirements

- OJS 3.4.x or 3.5.x
- Usage statistics collected by OJS (Settings → Website → Statistics)

For OJS 3.3 use the 1.2.x line of this plugin.

## Installation

1. Download the latest release (`articleStatisticsDisplay-ojs3.4-3.5-<version>.tar.gz`)
2. Go to **Settings → Website → Plugins → Upload A New Plugin**
3. Upload the downloaded file
4. Enable the plugin under **Generic Plugins**
5. Click **Settings** to configure display options

To update an installed copy, use **Upgrade** in the plugin's row instead of uploading it as a new plugin.

If the package for the wrong OJS version is uploaded, the plugin list shows "Article Statistics Display: wrong package" and the plugin cannot be enabled. Delete it there and upload the package for OJS 3.3 with **Upload A New Plugin**. This also works when this package was chosen under **Upgrade** on OJS 3.3: the plugin sets its own version record back to the OJS 3.3 version, so OJS does not refuse the OJS 3.3 package as a downgrade. The settings are kept.

Journals that had the OJS 3.3 version: after the OJS upgrade the old plugin folder is gone and the plugin has no row in the list, so install this package with **Upload A New Plugin**. The settings are kept.

## Configuration

### General Settings

- **Display Locations**: Choose where to show statistics
  - Article detail page
  - Issue table of contents
  - Homepage (current issue)

- **Statistics Types**: Select which statistics to display
  - Abstract/article views
  - Galley (PDF, HTML, etc.) downloads

- **Badge Appearance**:
  - Colourful (default): blue and green badges
  - Theme-matching (plain): transparent background, thin border and the theme's text colour; fits light and dark themes

### Article Detail Page Settings

- **Display Style**:
  - Badge Style: Colorful badges with gradient backgrounds
  - Inline Style: Clean text with left border accent

- **Position**:
  - Under article title
  - Under abstract text (default for new installations; when an article has no abstract, where the abstract would be, or the theme's plugin area)
  - Article sidebar (vertical layout)

## Versions and branches

| OJS | Plugin versions | Git branch | Package name |
|---|---|---|---|
| 3.3 | 1.2.x | `ojs-3.3` | `articleStatisticsDisplay-ojs3.3-<version>.tar.gz` |
| 3.4 and 3.5 | 2.3.0.0 and later | `ojs-3.4-3.5` | `articleStatisticsDisplay-ojs3.4-3.5-<version>.tar.gz` |

The `main` branch keeps the first public release (1.2.4) so that older links keep working.

## Screenshots

### Badge Style
```
┌─────────────────────────────────────────────┐
│ [👁 Abstract Views: 338] [⬇ PDF Downloads: 173] │
└─────────────────────────────────────────────┘
```

### Inline Style
```
┃ 👁 Abstract Views: 338 | ⬇ PDF Downloads: 173
```

### List View (Issue TOC / Homepage)
```
[PDF] [👁 366] [⬇ 177]
```

## Compatibility

Tested on OJS 3.4.0.10 and 3.5.0.3 with the following themes (all three positions and the issue table of contents):
- Default Theme
- Classic Theme
- Pragma Theme
- Health Sciences Theme
- Immersion Theme

Themes that place plugin output themselves keep their own layout.

See [CHANGELOG.md](CHANGELOG.md) for version history.

## License

This plugin is licensed under the GNU General Public License v3.0.

## Author

**Kerim Sarıgül**

## Support

For bug reports and feature requests, please use the GitHub Issues page.
