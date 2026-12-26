# ClubPulse Football — Open-Source Launch Kit

Ready-to-publish copy and checklist to grow contributors, stars, and WordPress installs for **ClubPulse Football** (`ABOURAYAN2019/clubpulse-football-wp`).

> **Quick GitHub Settings Reminder (2 min)**
> Go to **Repository > Settings > General > Social preview** and upload `docs/assets/preview-showcase.png` so LinkedIn, Reddit, X, and Discord automatically render the 3-column AR/FR/EN showcase card when sharing the link.

---

## 1. DEV.to / Hashnode Article Draft (English)

```markdown
---
title: Building a Resilient AR/FR/EN WordPress Football Plugin (MySQL Cache + Live Fallback)
published: true
tags: wordpress, opensource, php, football
cover_image: https://raw.githubusercontent.com/ABOURAYAN2019/clubpulse-football-wp/main/docs/assets/preview-showcase.png
canonical_url: https://github.com/ABOURAYAN2019/clubpulse-football-wp
---

Running a football club or sports news site on WordPress usually runs into the same three headaches:

1. **External API outages or rate limits** break sidebars right in the middle of a matchday.
2. **Arabic RTL layouts invert scores**, showing `2 - 1` next to the wrong clubs.
3. **Rigid widget CSS** clashes with modern themes and dark mode plugins.

I built **ClubPulse Football** (Apache License 2.0) to solve all three for any WordPress site — in **Arabic (RTL)**, **French (LTR)**, and **English (LTR)**.

### Key Features

- **Pick any club or competition worldwide**: 17 curated leagues (Premier League, LaLiga, Ligue 1 & 2, Serie A, Bundesliga, UEFA Champions League, Botola Pro 1 & 2, Saudi Pro League, CAF Champions League, MLS, and more) plus live global search.
- **Dual Update Mode**:
  - **Local MySQL Buffer (`db_cache`, recommended)**: Zero outbound HTTP calls on visitor page loads. Updates run via WP-Cron (`daily` / `twicedaily` / `6h` / `2h`), a token-protected cPanel Cron webhook, automatic 30-min retry on failure, and an admin **Fetch via Browser & Save** fallback for hosts with strict outbound firewalls.
  - **Direct Live (`direct_live`)**: Transient-cached live fetches (2–120 min, capped to 2 min during live games) with automatic fallback to your MySQL backup on HTTP errors.
- **BiDi-Safe Score Rendering**: Match score boxes inherit wrapper direction (`rtl` or `ltr`) in `[home_team] [home_score - away_score] [away_team]` DOM order, keeping scores pinned to the right club in Arabic while wrapping signed goal difference (`+9`, `-3`) in `<span dir="ltr">`.
- **One-Click Pages & Theme Adaptation**: Generate Match Center, Full Standings, Upcoming Fixtures, and Latest Results pages with zero duplicates. Scoped `.cp-wrap` CSS uses logical properties and auto Light/Dark styling.

### Quick Install (3 Steps)

1. Download **`clubpulse-football.zip`** from the [v1.0.0 Release](https://github.com/ABOURAYAN2019/clubpulse-football-wp/releases/latest).
2. WordPress Admin → **Plugins > Add New > Upload Plugin** → **Activate**.
3. Open **ClubPulse** → choose your Language, League/Club, and Update Mode → generate pages or drop a widget/block into any sidebar.

### Looking for Contributors!

We have `good first issue` tickets open for:
- Adding Spanish (`es`), German (`de`), or Portuguese (`pt`) translations
- Theme compatibility QA (Astra, Kadence, GeneratePress, Blocksy, Twenty Twenty-Five)
- Native Elementor widget wrappers
- A Top Scorers widget & `[clubpulse_scorers]` shortcode

Repository: https://github.com/ABOURAYAN2019/clubpulse-football-wp

If you test it on your site, drop a comment with your theme name and feedback!
```

---

## 2. Reddit (`r/Wordpress`, `r/ProWordPress`, `r/opensource`, `r/PHP`)

**Title:** `[Open Source / Apache-2.0] ClubPulse Football — Trilingual (AR RTL / FR / EN) WordPress plugin for standings, fixtures & results`

**Body:**
> I built and open-sourced **ClubPulse Football** under Apache License 2.0 to fix three common WordPress sports-site issues: external API outages breaking sidebars, broken BiDi score ordering in Arabic RTL, and widget CSS clashing with dark mode.
>
> **What it does:**
> - Works with any club or league worldwide (17 curated leagues + live search + team dropdown; `team_id=0` for full-league mode).
> - Dual update mode: **Local MySQL Buffer** (zero external HTTP requests on visitor loads + WP-Cron / cPanel webhook + browser-fetch fallback) OR **Direct Live** with transient caching and MySQL fallback.
> - 4 classic widgets, 4 Gutenberg blocks (`ServerSideRender`), 4 shortcodes, 1-click page generator, and Auto Light/Dark CSS.
>
> **Screenshot:** attach `docs/assets/preview-showcase.png`
> **Repo & Release ZIP:** https://github.com/ABOURAYAN2019/clubpulse-football-wp
>
> Would love feedback on theme compatibility (Astra, Kadence, GeneratePress, Blocksy, Elementor, Jannah) and contributors for the open `good first issue` tickets!

---

## 3. Show HN (Hacker News)

**Title:** `Show HN: ClubPulse Football – Open-source AR/FR/EN WordPress football plugin`
**URL:** `https://github.com/ABOURAYAN2019/clubpulse-football-wp`

**First Comment:**
> Hi HN — I built ClubPulse Football after dealing with broken sports widgets whenever an external API returned 503s or reversed Arabic RTL scores.
>
> It stores multi-language standings and fixtures in custom WordPress MySQL tables keyed by `(competition_id, lang)` with non-destructive atomic writes, WP-Cron/cPanel Cron sync, 30-min auto-retry, and a browser-fetch import fallback when shared hosts block outbound API calls. You can also toggle a direct live mode with transient caching and MySQL fallback.
>
> It includes a zero-WP standalone PHP test suite (`php tests/test-clubpulse.php`) covering i18n, BiDi score ordering, HTTP 503 resilience, and dynamic favorite-team switching. Licensed Apache-2.0 — feedback and PRs welcome!

---

## 4. LinkedIn / Groupes WordPress (Français)

> J'ai publié en open source (**Apache 2.0**) **ClubPulse Football**, une extension WordPress trilingue (**Arabe RTL / Français / Anglais**) pour afficher classements, calendriers et résultats de n'importe quel club ou championnat (Ligue 1, Botola Pro 1 & 2, Premier League, LaLiga, Ligue des Champions…).
>
> **Points forts techniques :**
> - Double mode : **Buffer local MySQL** (0 appel HTTP côté visiteur + WP-Cron / cPanel Cron + import navigateur de secours) ou **Live direct** avec cache transient et fallback MySQL
> - Scores **BiDi fiables** en arabe RTL (aucune inversion domicile/extérieur) + icônes vectorielles
> - 4 widgets, 4 blocs Gutenberg, 4 shortcodes, **générateur de pages en 1 clic** et mode clair/sombre auto
>
> Je cherche des testeurs sur différents thèmes WordPress (Astra, Kadence, GeneratePress, Elementor, Jannah) et des contributeurs (traductions ES/DE/PT, Elementor, buteurs) :
> https://github.com/ABOURAYAN2019/clubpulse-football-wp
>
> #WordPress #OpenSource #PHP #Football #WebDev

---

## 5. LinkedIn / مجموعات ووردبريس (العربية)

> أطلقت إضافة ووردبريس مفتوحة المصدر (**Apache 2.0**) باسم **ClubPulse Football** بثلاث لغات: **العربية (RTL) / الفرنسية / الإنجليزية**.
>
> تتيح عرض الترتيب والبرنامج وآخر النتائج لأي نادي أو بطولة عالميا (البطولة الاحترافية 1 و2، الدوري الإنجليزي، الإسباني، الفرنسي، دوري أبطال أوروبا وإفريقيا…) مع:
> - وضع **التخزين المحلي MySQL** (صفر طلبات خارجية للزوار + تحديث تلقائي عبر WP-Cron / cPanel Cron + زر جلب عبر المتصفح) أو وضع **الاتصال المباشر Live** مع نسخة احتياطية تلقائية.
> - دقة كاملة في عرض النتائج داخل **RTL** دون انقلاب نتيجة الفريقين، مع أيقونات SVG للفوز/التعادل/الخسارة.
> - 4 ويدجت، 4 كتل Gutenberg، **مولّد صفحات بنقرة واحدة**، ودعم تلقائي للوضع الفاتح والداكن.
>
> نرحب بالمختبرين على مختلف قوالب ووردبريس والمساهمين في القضايا المفتوحة (`good first issue`):
> https://github.com/ABOURAYAN2019/clubpulse-football-wp
>
> #ووردبريس #مصدر_مفتوح #PHP #WordPress #OpenSource

---

## 6. Community Directories to Submit Next
- **WordPress.org Plugin Directory** (requires adding dual license `Apache-2.0 OR GPL-2.0-or-later` for GPLv2 compatibility): https://wordpress.org/plugins/developers/add/
- **Make WordPress Slack** (`#pluginreview`, `#polyglots`): https://make.wordpress.org/chat/
- **goodfirstissue.dev** / **up-for-grabs.net**: submit repo URL once issues are active.
