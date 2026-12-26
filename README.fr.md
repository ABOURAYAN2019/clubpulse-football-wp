# ClubPulse Football — Extension WordPress Open Source

[![License](https://img.shields.io/badge/License-Apache_2.0-0E7C42.svg)](LICENSE)
[![WordPress](https://img.shields.io/badge/WordPress-6.2_--_6.8%2B-21759B.svg)](https://wordpress.org/)
[![PHP](https://img.shields.io/badge/PHP-7.4_--_8.3-777BB4.svg)](https://www.php.net/)
[![CI](https://github.com/ABOURAYAN2019/clubpulse-football-wp/actions/workflows/ci.yml/badge.svg)](https://github.com/ABOURAYAN2019/clubpulse-football-wp/actions/workflows/ci.yml)
[![Release](https://img.shields.io/github/v/release/ABOURAYAN2019/clubpulse-football-wp?color=0E7C42)](https://github.com/ABOURAYAN2019/clubpulse-football-wp/releases)

**[English](README.md)** · **[Français](README.fr.md)** · **[العربية](README.ar.md)**

Transformez **n'importe quel site WordPress** en centre football rapide et fiable en **arabe (RTL)**, **français (LTR)** et **anglais (LTR)**. Choisissez votre club ou votre championnat dans la liste (ou via la recherche mondiale), sélectionnez le **mode de mise à jour** (**Buffer MySQL** ou **Live direct**) et générez vos **widgets, blocs Gutenberg, shortcodes et pages complètes** en un clic.

![Aperçu ClubPulse Football trilingue](docs/assets/preview-showcase.png)

## Fonctionnalités clés

- **Trilingue AR / FR / EN natif** : détection automatique de la langue du site ou choix manuel, mise en page **RTL/LTR** et flux localisés (`langId` 27 / 15 / 1).
- **Choix libre du club & de la compétition** : 17 ligues pré-configurées (Ligue 1, Ligue 2, Botola Pro 1 & 2, Premier League, LaLiga, Serie A, Bundesliga, Ligue des Champions UEFA/CAF, Saudi Pro League, MLS…) + **recherche mondiale en direct**.
- **Double mode de mise à jour** :
  1. **Buffer local MySQL (recommandé)** : zéro requête externe côté visiteur, synchronisation WP-Cron quotidienne / 6h / 2h, reprise auto après 30 min en cas de panne, webhook **cPanel Cron** sécurisé et import via navigateur.
  2. **Live direct 365Scores** : cache transient intelligent (2 à 120 min, 2 min en direct) avec bascule automatique sur la sauvegarde MySQL en cas d'erreur.
- **Générateur de pages en 1 clic** : crée les pages *Centre de Match*, *Classement*, *Calendrier* et *Résultats* sans doublon.
- **Compatible tout thème WordPress** : modes **Auto / Clair / Sombre** compatibles Astra, GeneratePress, Kadence, Jannah, OceanWP, Elementor et thèmes blocs.
- **Scores BiDi fiables** : aucun inversement domicile/extérieur en arabe RTL + icônes vectorielles `✓ / = / ×`.

## Installation rapide (3 étapes)

1. Téléchargez **`clubpulse-football.zip`** depuis la [dernière release GitHub](https://github.com/ABOURAYAN2019/clubpulse-football-wp/releases/latest).
2. Dans l'administration WordPress : **Extensions > Ajouter > Téléverser une extension**, importez `clubpulse-football.zip` et **Activez**.
3. Ouvrez **ClubPulse** dans le menu : choisissez la **Langue**, le **Championnat / Club**, le **Mode de mise à jour**, puis générez vos pages ou ajoutez un widget dans votre barre latérale.

## Shortcodes

```text
[clubpulse_hub default_tab="standings" standings_limit="8" matches_limit="5" team_only="1"]
[clubpulse_standings mode="full" limit="0" show_summary="1" show_legend="1"]
[clubpulse_fixtures team_only="1" limit="5"]
[clubpulse_results team_only="1" limit="5"]
```

Surcharges disponibles sur chaque shortcode : `competition_id`, `team_id` (`0` = toute la ligue), `lang` (`ar`|`fr`|`en`), `theme` (`auto`|`light`|`dark`), `accent` (`#hex`). Documentation complète : [docs/SHORTCODES.md](docs/SHORTCODES.md).

## Licence & Communauté
Projet distribué sous **[Apache License 2.0](LICENSE)** (utilisation personnelle, communautaire et commerciale autorisée).

Si **ClubPulse Football** vous est utile, pensez à mettre une **étoile (Star)** sur GitHub et à partager le dépôt !
