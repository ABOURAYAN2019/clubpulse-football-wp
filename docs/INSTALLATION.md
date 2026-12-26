# Installation & Automation Guide

## Requirements
- WordPress **6.2** or higher (tested up to **6.8.13**)
- PHP **7.4** or higher (tested on 7.4, 8.1, 8.3)
- MySQL 5.7+ or MariaDB 10.3+

## Method 1: Upload ZIP in WordPress Admin (Recommended)
1. Download `clubpulse-football.zip` from the [GitHub Releases page](https://github.com/ABOURAYAN2019/clubpulse-football-wp/releases/latest).
2. Go to **Plugins > Add New > Upload Plugin**.
3. Upload `clubpulse-football.zip` and click **Install Now** → **Activate**.
4. ClubPulse automatically creates 3 MySQL tables (`*_clubpulse_standings`, `*_clubpulse_matches`, `*_clubpulse_meta`), generates a private Cron token, schedules daily WP-Cron sync, and runs an initial fetch.

## Method 2: Build from Source
- Windows (PowerShell):
  ```powershell
  .\scripts\build-zip.ps1
  ```
- Linux / macOS:
  ```bash
  bash scripts/build-zip.sh
  ```
Both scripts output Linux-safe POSIX ZIP archives inside `dist/`.

## Reliable Daily Automation via cPanel Cron (Optional)
WordPress `WP-Cron` runs only when visitors load your site. For guaranteed updates even on low-traffic sites or with LiteSpeed/Cloudflare caching:
1. Go to **ClubPulse > Update Mode & Sync**.
2. Copy the generated `curl` command containing your private secret token.
3. In **cPanel > Cron Jobs**, add a daily schedule (e.g., `0 5 * * *`) and paste the command.
4. You can rotate the token anytime using **Regenerate Token**.

## Troubleshooting Outbound Server Blocks
Some shared hosting firewalls block PHP requests to external APIs. If **Sync Now (Server)** shows a network error:
- Switch to the **Update Mode & Sync** tab and click **Fetch via Browser & Save to MySQL**.
- Your browser fetches the data directly and stores it inside WordPress MySQL so visitors still enjoy instant, zero-latency widgets.
