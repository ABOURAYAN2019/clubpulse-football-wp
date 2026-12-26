# Architecture & Database Schema

## Design Principles
1. **Resilience First**: Visitor page loads in `db_cache` mode execute **zero outbound HTTP requests**.
2. **Non-Destructive Writes**: Failed remote fetches never truncate or delete existing MySQL records.
3. **True Multi-Language Isolation**: Every row in MySQL is keyed by `(competition_id, lang)` so Arabic, French, and English caches coexist safely.
4. **Dynamic Favorite Club**: Favorite highlighting and `team_only` filtering are computed at read-time based on `team_id`, so switching clubs in the same league takes effect instantly without re-syncing.
5. **BiDi Score Integrity**: Match score boxes inherit the wrapper direction (`rtl` or `ltr`) in `[home_team] [home_score - away_score] [away_team]` DOM order, preventing inverted scores in Arabic layouts. Signed goal difference values (`+9`, `-3`) are explicitly wrapped in `dir="ltr"`.

## Database Tables

### `{$wpdb->prefix}clubpulse_standings`
- Unique key: `(competition_id, lang, team_id)`
- Stores position, team metadata, crest URL, played/won/drawn/lost, GF/GA/GD, points, recent form JSON array, qualification zone metadata, and `updated_at`.

### `{$wpdb->prefix}clubpulse_matches`
- Unique key: `(competition_id, lang, match_id, bucket)` where `bucket` is `'fixture'` or `'result'`.
- Stores round label, ISO start time, Unix `start_ts` index, status group (`3` = live, `4` = finished), venue, home/away IDs, names, crests, scores, and winner flags.

### `{$wpdb->prefix}clubpulse_meta`
- Primary key: `(competition_id, lang)`
- Tracks competition display name, zone destinations JSON, `last_sync_at`, `last_sync_status` (`ok`/`partial`/`error`), `last_sync_source`, and `last_sync_error`.

## REST API Endpoints (`clubpulse/v1`)
| Route | Method | Auth | Purpose |
| --- | --- | --- | --- |
| `/sync?token=...` | `GET`/`POST` | Secret `cron_token` (`hash_equals`) | External cPanel / Crontab sync trigger |
| `/import` | `POST` | `manage_options` | Admin browser-fetch payload importer |
| `/catalog/search?q=&lang=` | `GET` | `manage_options` | Live competition & team search |
| `/catalog/teams?competition_id=&lang=` | `GET` | `manage_options` | Populate team dropdown for chosen league |

## Data Flow Modes
- **`db_cache` (Default)**: Visitors read from MySQL + 10-minute transient (2 min if a match is live). Background WP-Cron / cPanel Cron refreshes MySQL.
- **`direct_live`**: Visitors read from transient cache (TTL `cache_minutes`, capped at 2 min during live games). On cache miss, ClubPulse fetches live, updates MySQL backup, and falls back to MySQL with a subtle `Cached` badge on remote errors.
