# Changelog

All notable changes to **ClubPulse Football** will be documented in this file.

## [1.0.0] - 2026-12-26
### Added
- Full trilingual support (**Arabic RTL**, **French LTR**, **English LTR**) with automatic site locale detection and verified localized API feeds (`langId` 27 / 15 / 1).
- Global Club & Competition picker: 17 curated leagues + live worldwide search + competition team dropdown with client-side fallback.
- Dual update mode: **Local MySQL Buffer** (zero outbound HTTP on visitor loads, daily/6h/2h WP-Cron, 30-min auto-retry, cPanel webhook, browser-fetch fallback) and **Direct Live 365Scores** (smart transient cache with MySQL backup fallback).
- Dynamic favorite-team highlighting (`team_id = 0` supports full-league mode).
- Multi-language isolated MySQL schema (`clubpulse_standings`, `clubpulse_matches`, `clubpulse_meta`).
- BiDi-safe score rendering and crisp inline SVG win/draw/loss indicators.
- 4 Classic Widgets, 4 Gutenberg Blocks (`ServerSideRender`), 4 Shortcodes, One-Click Page Generator, and Interactive Shortcode Builder.
- Scoped Auto / Light / Dark CSS compatible with Astra, GeneratePress, Kadence, Jannah, OceanWP, Elementor, and default block themes.
- Apache License 2.0 open-source release with CI testing and automated GitHub Release ZIP packaging.
