=== ClubPulse Football — Standings, Fixtures & Results ===
Contributors: abourayan2019
Tags: football, soccer, standings, fixtures, results, rtl, multilingual, widgets, gutenberg
Requires at least: 6.2
Tested up to: 6.8.13
Requires PHP: 7.4
Stable tag: 1.0.0
License: Apache-2.0
License URI: https://www.apache.org/licenses/LICENSE-2.0

Open-source trilingual (Arabic RTL / French / English) WordPress plugin to pick any football club or competition, choose MySQL sync or live mode, and generate responsive widgets, blocks, shortcodes, and full pages.

== Description ==
ClubPulse Football turns any WordPress website into a fast, resilient football hub — whether you run a club supporters site, a sports news portal, or a multi-league magazine.

**Key Features:**
* Trilingual UI & Data: Arabic (RTL), French (LTR), and English (LTR) with verified localized feeds.
* Global Club & Competition Picker: 17 curated leagues (Premier League, LaLiga, Ligue 1, Serie A, Bundesliga, Champions League, Botola Pro 1 & 2, Saudi Pro League, CAF Champions League, MLS, and more) plus live global search for any team or competition.
* Dual Update Mode:
  1. Local MySQL Buffer (Recommended) — Zero external HTTP requests on visitor loads, automatic WP-Cron / cPanel Cron sync, 30-min auto-retry on outage, and Browser-Fetch fallback.
  2. Direct Live 365Scores — Transient-cached live mode (2–120 min, 2 min during live matches) with automatic MySQL backup fallback.
* One-Click Page Generator: Create Match Center, Full Standings, Upcoming Fixtures, and Latest Results pages with zero duplicates.
* Theme-Agnostic Auto Light/Dark Design: Adapts cleanly to Astra, GeneratePress, Kadence, Jannah, OceanWP, Elementor, and default block themes.
* BiDi-Safe Scores & Vector Outcome Icons: Accurate home/away score alignment in both RTL Arabic and LTR French/English layouts.

== Installation ==
1. Download `clubpulse-football.zip` from GitHub Releases.
2. In WordPress Admin go to **Plugins > Add New > Upload Plugin**, select `clubpulse-football.zip`, and activate it.
3. Open **ClubPulse** in the admin menu to choose your language, club/competition, update mode, and generate pages.

== Shortcodes ==
* `[clubpulse_hub default_tab="standings" standings_limit="8" matches_limit="5" team_only="1"]`
* `[clubpulse_standings mode="full" limit="0" show_summary="1" show_legend="1"]`
* `[clubpulse_fixtures team_only="1" limit="5"]`
* `[clubpulse_results team_only="1" limit="5"]`

== Changelog ==
= 1.0.0 =
* Initial open-source release under Apache License 2.0.
