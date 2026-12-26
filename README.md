# ClubPulse Football — Open-Source WordPress Plugin

[![License](https://img.shields.io/badge/License-Apache_2.0-0E7C42.svg)](LICENSE)
[![WordPress](https://img.shields.io/badge/WordPress-6.2_--_6.8%2B-21759B.svg)](https://wordpress.org/)
[![PHP](https://img.shields.io/badge/PHP-7.4_--_8.3-777BB4.svg)](https://www.php.net/)
[![CI](https://github.com/ABOURAYAN2019/clubpulse-football-wp/actions/workflows/ci.yml/badge.svg)](https://github.com/ABOURAYAN2019/clubpulse-football-wp/actions/workflows/ci.yml)
[![Release](https://img.shields.io/github/v/release/ABOURAYAN2019/clubpulse-football-wp?color=0E7C42)](https://github.com/ABOURAYAN2019/clubpulse-football-wp/releases)

**[English](README.md)** · **[Français](README.fr.md)** · **[العربية](README.ar.md)**

Turn **any WordPress site** into a fast, resilient football hub in **Arabic (RTL)**, **French (LTR)**, and **English (LTR)**. Pick any club or league worldwide, choose between **Local MySQL Sync** or **Direct Live** updates, and generate responsive **widgets, Gutenberg blocks, shortcodes, and full pages** tailored to your theme.

![ClubPulse Football Trilingual Preview](docs/assets/preview-showcase.png)

## Why ClubPulse Football?

| Feature | Benefit |
| --- | --- |
| **AR / FR / EN Native** | Automatic locale detection or manual override with true **RTL/LTR** layout and localized API feeds (`langId` 27 / 15 / 1). |
| **Any Club or League** | 17 curated leagues (Premier League, LaLiga, Ligue 1, Serie A, Bundesliga, UCL, Botola Pro 1 & 2, Saudi Pro League, CAF CL, MLS, …) **plus live global search** and team dropdown. |
| **Dual Update Mode** | **MySQL Buffer (Recommended)** for zero outbound HTTP on visitor loads + **Direct Live** mode with smart transient caching and automatic MySQL fallback. |
| **Resilient Sync** | Non-destructive atomic writes, WP-Cron (`daily` / `twicedaily` / `6h` / `2h`), 30-min auto-retry on outage, secure **cPanel Cron webhook**, and **Browser-Fetch fallback**. |
| **One-Click Pages & Builder** | Generate **Match Center**, **Standings**, **Fixtures**, and **Results** pages in 1 click (no duplicates) or craft custom shortcodes visually. |
| **Theme-Agnostic Light/Dark** | CSS logical properties & scoped `.cp-wrap` styling adapt to **Astra, GeneratePress, Kadence, Jannah, OceanWP, Elementor, Twenty Twenty-Four/Five**. |
| **BiDi-Safe Scores** | Home/away scores never invert in Arabic RTL layouts. Crisp inline SVG win/draw/loss form indicators. |
| **Apache License 2.0** | Free for personal, community, and commercial WordPress websites. |

## Quick Install (3 Steps)

1. Download **`clubpulse-football.zip`** from the [latest GitHub Release](https://github.com/ABOURAYAN2019/clubpulse-football-wp/releases/latest).
2. In WordPress Admin, go to **Plugins > Add New > Upload Plugin**, choose `clubpulse-football.zip`, and click **Activate**.
3. Open **ClubPulse** in the admin menu → pick your **Language**, **League/Club**, and **Update Mode** → generate your pages or drop a widget into any sidebar.

> Full installation & cPanel Cron guide: [docs/INSTALLATION.md](docs/INSTALLATION.md)

## Architecture

```mermaid
flowchart LR
    API["365Scores Public Feed (AR/FR/EN)"] -->|WP-Cron / cPanel Cron / Manual / Browser Fetch| Sync["CP_Cron Sync Engine"]
    Sync -->|Non-Destructive Atomic Writes| DB["WordPress MySQL Tables"]
    DB -->|db_cache Mode: 0 HTTP| FE["Widgets / Blocks / Shortcodes / Pages"]
    API -.->|direct_live Mode + Transient Cache| FE
    DB -.->|Fallback on HTTP 503| FE
```

> Deep dive: [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md)

## Shortcodes & Gutenberg Blocks

```text
[clubpulse_hub default_tab="standings" standings_limit="8" matches_limit="5" team_only="1"]
[clubpulse_standings mode="full" limit="0" show_summary="1" show_legend="1"]
[clubpulse_fixtures team_only="1" limit="5"]
[clubpulse_results team_only="1" limit="5"]
```

Override any block per placement with `competition_id`, `team_id` (`0` = full league), `lang` (`ar`|`fr`|`en`), `theme` (`auto`|`light`|`dark`), and `accent` (`#hex`). See [docs/SHORTCODES.md](docs/SHORTCODES.md).

## Documentation
- [Installation & cPanel Cron Guide](docs/INSTALLATION.md)
- [Shortcodes, Widgets & Blocks Reference](docs/SHORTCODES.md)
- [Architecture & Database Schema](docs/ARCHITECTURE.md)
- [Changelog](CHANGELOG.md)
- [Contributing](CONTRIBUTING.md) · [Code of Conduct](CODE_OF_CONDUCT.md) · [Security Policy](SECURITY.md)

## Data Attribution
ClubPulse Football fetches publicly accessible football fixtures, results, and standings feeds and stores them locally inside your WordPress database. Always verify data usage against your site's regional terms.

## License & Community
Licensed under the **[Apache License, Version 2.0](LICENSE)**.

If **ClubPulse Football** helps your club or sports website, please consider giving the repository a **Star** on GitHub, sharing it with the WordPress community, or opening an issue with your favorite league!
