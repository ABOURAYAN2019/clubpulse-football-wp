# Shortcodes, Widgets & Gutenberg Blocks Reference

## Shortcodes

### 1. Match Center Hub (`[clubpulse_hub]`)
Tabbed widget combining Standings, Fixtures, and Results.
```text
[clubpulse_hub default_tab="standings" standings_limit="8" matches_limit="5" team_only="1" show_summary="1"]
```

### 2. League Standings (`[clubpulse_standings]`)
Full page table or compact sidebar table.
```text
[clubpulse_standings mode="full" limit="0" show_summary="1" show_legend="1"]
[clubpulse_standings mode="compact" limit="8" show_summary="1" show_legend="0"]
```

### 3. Upcoming Fixtures (`[clubpulse_fixtures]`)
```text
[clubpulse_fixtures team_only="1" limit="5"]
```

### 4. Latest Results (`[clubpulse_results]`)
```text
[clubpulse_results team_only="1" limit="5"]
```

## Common Override Attributes
Every shortcode supports per-placement overrides so you can showcase **multiple clubs or leagues on the same site**:

| Attribute | Values | Default | Description |
| --- | --- | --- | --- |
| `competition_id` | Integer (e.g. `7`, `35`, `557`, `5651`) | Global setting | Override displayed competition |
| `team_id` | Integer (`0` = full league) | Global setting | Highlight a specific club or show entire league |
| `lang` | `ar`, `fr`, `en` | Global / site locale | Force language and RTL/LTR direction |
| `theme` | `auto`, `light`, `dark` | Global setting | Force visual color scheme |
| `accent` | Hex color (e.g. `#1D4ED8`) | Global setting | Override accent color for this block |

## Gutenberg Blocks
Search **ClubPulse** in the Block Editor:
- `clubpulse/hub` — Match Center Hub
- `clubpulse/standings` — League Standings
- `clubpulse/fixtures` — Upcoming Fixtures
- `clubpulse/results` — Latest Results

## Classic Widgets
Go to **Appearance > Widgets** and drag any of these into your sidebar or footer:
- **ClubPulse: Match Center Hub**
- **ClubPulse: League Standings**
- **ClubPulse: Upcoming Fixtures**
- **ClubPulse: Latest Results**
