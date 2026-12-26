<?php
/**
 * Theme-agnostic, BiDi-safe HTML/SVG renderer for Standings, Fixtures, Results & Tabbed Hub.
 * Supports Arabic (RTL), French (LTR), and English (LTR) with Auto / Light / Dark skins.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CP_Renderer {

	/**
	 * Builds wrapper classes and optional inline CSS variable override.
	 *
	 * @param array<string, mixed> $args Render options.
	 * @param string               $extra Extra CSS class.
	 * @return array{class: string, dir: string, style: string, lang: string}
	 */
	private static function wrapper_meta( $args, $extra = '' ) {
		$settings = clubpulse_get_settings();
		$lang     = CP_I18n::resolve_lang( isset( $args['lang'] ) && '' !== $args['lang'] ? (string) $args['lang'] : null );
		$dir      = CP_I18n::dir_attr( $lang );

		$theme = strtolower( trim( (string) ( $args['theme'] ?? ( $settings['theme_mode'] ?? 'auto' ) ) ) );
		if ( ! in_array( $theme, array( 'auto', 'light', 'dark' ), true ) ) {
			$theme = 'auto';
		}

		$classes = array(
			'cp-wrap',
			'cp-dir-' . $dir,
			'cp-lang-' . $lang,
			'cp-theme-' . $theme,
		);
		if ( '' !== $extra ) {
			$classes[] = $extra;
		}

		$style = '';
		if ( ! empty( $args['accent'] ) ) {
			$hex = sanitize_hex_color( (string) $args['accent'] );
			if ( $hex ) {
				$style .= '--cp-accent:' . $hex . ';';
			}
		}

		return array(
			'class' => implode( ' ', $classes ),
			'dir'   => $dir,
			'style' => $style,
			'lang'  => $lang,
		);
	}

	/**
	 * Inline SVG outcome glyph (`1`=Win, `2`=Draw, `0`=Loss).
	 *
	 * @param int    $code  Outcome code.
	 * @param string $color Stroke color.
	 * @param int    $size  Pixel size.
	 * @return string
	 */
	private static function outcome_svg( $code, $color, $size = 12 ) {
		$sz = absint( $size );
		$c  = esc_attr( $color );
		if ( 1 === (int) $code ) {
			$inner = '<path d="M3.5 8.5L6.7 11.8L12.6 4.8" fill="none" stroke="' . $c . '" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>';
		} elseif ( 2 === (int) $code ) {
			$inner = '<line x1="4" y1="6.4" x2="12" y2="6.4" stroke="' . $c . '" stroke-width="2.2" stroke-linecap="round"/><line x1="4" y1="9.8" x2="12" y2="9.8" stroke="' . $c . '" stroke-width="2.2" stroke-linecap="round"/>';
		} else {
			$inner = '<line x1="4.4" y1="4.4" x2="11.6" y2="11.6" stroke="' . $c . '" stroke-width="2.2" stroke-linecap="round"/><line x1="11.6" y1="4.4" x2="4.4" y2="11.6" stroke="' . $c . '" stroke-width="2.2" stroke-linecap="round"/>';
		}
		return '<svg width="' . $sz . '" height="' . $sz . '" viewBox="0 0 16 16" aria-hidden="true" focusable="false">' . $inner . '</svg>';
	}

	/**
	 * Renders 5-match mini Win/Draw/Loss icon strip.
	 *
	 * @param array<int, int> $form       Outcome codes (index 0 = most recent).
	 * @param string          $lang       Language code.
	 * @param bool            $show_label Include label prefix.
	 * @param bool            $on_dark    Use dark-surface contrast colors.
	 * @return string
	 */
	public static function render_form_icons( $form, $lang, $show_label = true, $on_dark = true ) {
		if ( empty( $form ) || ! is_array( $form ) ) {
			return '';
		}
		$dir  = CP_I18n::dir_attr( $lang );
		$html = '<span class="cp-form" dir="' . esc_attr( $dir ) . '">';
		if ( $show_label ) {
			$html .= '<span class="cp-form-label">' . esc_html( CP_I18n::t( 'last_5', $lang ) ) . '</span>';
		}
		$slice = array_slice( $form, 0, 5 );
		foreach ( $slice as $idx => $raw_code ) {
			$code = (int) $raw_code;
			if ( 1 === $code ) {
				$cls   = 'is-win';
				$label = CP_I18n::t( 'win', $lang );
				$fg    = $on_dark ? '#07130D' : '#F5F8F6';
			} elseif ( 2 === $code ) {
				$cls   = 'is-draw';
				$label = CP_I18n::t( 'draw', $lang );
				$fg    = '#07130D';
			} else {
				$cls   = 'is-loss';
				$label = CP_I18n::t( 'loss', $lang );
				$fg    = '#F5F8F6';
			}
			$is_latest = ( 0 === $idx );
			$title     = $is_latest ? CP_I18n::t( 'latest_match', $lang ) . ': ' . $label : $label;
			$html     .= sprintf(
				'<span class="cp-form-item %1$s%2$s" title="%3$s" aria-label="%3$s">%4$s</span>',
				esc_attr( $cls ),
				$is_latest ? ' is-latest' : '',
				esc_attr( $title ),
				self::outcome_svg( $code, $fg, 11 )
			);
		}
		$html .= '</span>';
		return $html;
	}

	/**
	 * Computes outcome code for finished match involving the favorite club.
	 *
	 * @param array<string, mixed> $match Normalized match.
	 * @return int|null 1=Win, 2=Draw, 0=Loss, null=N/A.
	 */
	public static function get_favorite_outcome( $match ) {
		if ( empty( $match['involves_favorite'] ) || 4 !== (int) $match['status_group'] ) {
			return null;
		}
		if ( null === $match['home_score'] || null === $match['away_score'] ) {
			return null;
		}
		$hs = (int) $match['home_score'];
		$as = (int) $match['away_score'];
		if ( $hs === $as ) {
			return 2;
		}
		$won = ! empty( $match['home_is_favorite'] ) ? ( $hs > $as ) : ( $as > $hs );
		return $won ? 1 : 0;
	}

	/**
	 * Renders team crest with SVG shield fallback.
	 *
	 * @param string $logo_url Crest URL.
	 * @param string $name     Team name.
	 * @param string $color    Fallback hex color.
	 * @param int    $size     Pixel size.
	 * @return string
	 */
	public static function render_team_crest( $logo_url, $name, $color = '#0E7C42', $size = 22 ) {
		$sz = max( 16, absint( $size ) );
		if ( empty( $logo_url ) ) {
			return '<span class="cp-crest-fallback" style="width:' . $sz . 'px;height:' . $sz . 'px;color:' . esc_attr( $color ) . ';" aria-hidden="true">' .
				'<svg viewBox="0 0 24 24" width="' . $sz . '" height="' . $sz . '"><path d="M12 2L20 5v6c0 5.1-3.4 9.7-8 11-4.6-1.3-8-5.9-8-11V5l8-3z" fill="none" stroke="currentColor" stroke-width="2"/></svg>' .
				'</span>';
		}
		return sprintf(
			'<img class="cp-crest" src="%1$s" alt="%2$s" width="%3$d" height="%3$d" loading="lazy" decoding="async" />',
			esc_url( $logo_url ),
			esc_attr( $name ),
			$sz
		);
	}

	/**
	 * Formats signed goal difference safely wrapped in dir="ltr".
	 *
	 * @param int $gd Goal difference.
	 * @return string HTML snippet.
	 */
	private static function render_gd_html( $gd ) {
		$val = (int) $gd;
		$txt = $val > 0 ? '+' . $val : (string) $val;
		return '<span class="cp-num" dir="ltr">' . esc_html( $txt ) . '</span>';
	}

	/**
	 * Renders top hero banner: Favorite club summary if available, otherwise League banner.
	 *
	 * @param array<string, mixed> $standings Standings payload.
	 * @param string               $lang      Language code.
	 * @return string
	 */
	private static function render_hero( $standings, $lang ) {
		$comp_name = (string) ( $standings['competition_name'] ?? CP_I18n::t( 'default_league_name', $lang ) );
		$fav       = $standings['favorite_row'] ?? null;

		if ( is_array( $fav ) && ! empty( $fav['team_name'] ) ) {
			$gd_txt = (int) $fav['goal_difference'] > 0 ? '+' . (int) $fav['goal_difference'] : (string) (int) $fav['goal_difference'];
			$meta   = sprintf(
				'%d %s • %d %s / %d %s / %d %s',
				(int) $fav['played'],
				CP_I18n::t( 'matches_word', $lang ),
				(int) $fav['won'],
				CP_I18n::t( 'w_short', $lang ),
				(int) $fav['drawn'],
				CP_I18n::t( 'd_short', $lang ),
				(int) $fav['lost'],
				CP_I18n::t( 'l_short', $lang )
			);

			$goals_line = sprintf(
				'%s: %s %d • %s %d (<span dir="ltr">%s</span>)',
				esc_html( CP_I18n::t( 'goals_word', $lang ) ),
				esc_html( CP_I18n::t( 'goals_for_lbl', $lang ) ),
				(int) $fav['goals_for'],
				esc_html( CP_I18n::t( 'goals_against_lbl', $lang ) ),
				(int) $fav['goals_against'],
				esc_html( $gd_txt )
			);

			return sprintf(
				'<div class="cp-hero">' .
					'<div class="cp-hero-top">' .
						'%1$s' .
						'<div class="cp-hero-team">' .
							'<div class="cp-hero-comp">%2$s</div>' .
							'<div class="cp-hero-name">%3$s</div>' .
							'<div class="cp-hero-meta">%4$s</div>' .
						'</div>' .
						'<div class="cp-hero-rank">' .
							'<span class="cp-rank-pos">%5$s #%6$d</span>' .
							'<span class="cp-rank-pts">%7$d %8$s</span>' .
						'</div>' .
					'</div>' .
					'<div class="cp-hero-bottom">' .
						'<span class="cp-hero-goals">%9$s</span>' .
						'%10$s' .
					'</div>' .
				'</div>',
				self::render_team_crest( (string) $fav['logo_url'], (string) $fav['team_name'], (string) $fav['color'], 40 ),
				esc_html( $comp_name ),
				esc_html( (string) $fav['team_name'] ),
				esc_html( $meta ),
				esc_html( CP_I18n::t( 'rank_prefix', $lang ) ),
				(int) $fav['position'],
				(int) $fav['points'],
				esc_html( CP_I18n::t( 'pts_word', $lang ) ),
				$goals_line,
				self::render_form_icons( $fav['recent_form'] ?? array(), $lang, true, true )
			);
		}

		// Entire League header banner (when team_id = 0).
		$rows_count = isset( $standings['rows'] ) && is_array( $standings['rows'] ) ? count( $standings['rows'] ) : 0;
		return sprintf(
			'<div class="cp-hero cp-hero-league">' .
				'<div class="cp-hero-top">' .
					'<span class="cp-league-badge" aria-hidden="true">' .
						'<svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9H4.5a2.5 2.5 0 0 1 0-5H6"/><path d="M18 9h1.5a2.5 2.5 0 0 0 0-5H18"/><path d="M4 22h16"/><path d="M10 14.66V17c0 .55-.47.98-.97 1.21C7.85 18.75 7 20.24 7 22"/><path d="M14 14.66V17c0 .55.47.98.97 1.21C16.15 18.75 17 20.24 17 22"/><path d="M18 2H6v7a6 6 0 0 0 12 0V2Z"/></svg>' .
					'</span>' .
					'<div class="cp-hero-team">' .
						'<div class="cp-hero-comp">%1$s</div>' .
						'<div class="cp-hero-name">%2$s</div>' .
					'</div>' .
					'<div class="cp-hero-rank">' .
						'<span class="cp-rank-pts">%3$d %4$s</span>' .
					'</div>' .
				'</div>' .
			'</div>',
			esc_html( CP_I18n::t( 'league_mode_badge', $lang ) ),
			esc_html( $comp_name ),
			$rows_count,
			esc_html( CP_I18n::t( 'teams_word', $lang ) )
		);
	}

	/**
	 * Renders compact or full league standings.
	 *
	 * @param array<string, mixed> $args Display options.
	 * @return string
	 */
	public static function render_standings( $args = array() ) {
		$args = wp_parse_args(
			$args,
			array(
				'competition_id' => null,
				'team_id'        => null,
				'lang'           => null,
				'theme'          => null,
				'accent'         => '',
				'mode'           => 'compact',
				'limit'          => 8,
				'show_summary'   => true,
				'show_legend'    => false,
				'wrap'           => true,
			)
		);

		$meta  = self::wrapper_meta( $args, 'full' === $args['mode'] ? 'cp-mode-full' : 'cp-mode-compact' );
		$lang  = $meta['lang'];
		$cid   = null !== $args['competition_id'] && '' !== $args['competition_id'] ? absint( $args['competition_id'] ) : null;
		$tid   = null !== $args['team_id'] && '' !== $args['team_id'] ? absint( $args['team_id'] ) : null;
		$data  = CP_API::get_standings( $cid, $tid, $lang );

		if ( empty( $data['ok'] ) || empty( $data['rows'] ) ) {
			$inner = '<div class="cp-empty">' . esc_html( (string) ( $data['error'] ?? CP_I18n::t( 'empty_standings_db', $lang ) ) ) . '</div>';
			return $args['wrap'] ? self::wrap_html( $meta, $inner ) : $inner;
		}

		$is_full = ( 'full' === $args['mode'] );
		$rows    = $data['rows'];
		$limit   = (int) $args['limit'];

		if ( $limit > 0 && count( $rows ) > $limit ) {
			$sliced   = array_slice( $rows, 0, $limit );
			$fav_row  = $data['favorite_row'] ?? null;
			$has_fav  = false;
			if ( is_array( $fav_row ) ) {
				foreach ( $sliced as $sr ) {
					if ( ! empty( $sr['is_favorite'] ) ) {
						$has_fav = true;
						break;
					}
				}
				if ( ! $has_fav ) {
					$sliced[] = $fav_row;
				}
			}
			$rows = $sliced;
		}

		$html = '';
		if ( ! empty( $args['show_summary'] ) ) {
			$html .= self::render_hero( $data, $lang );
		}

		$html .= '<div class="cp-table-scroll">';
		$html .= '<table class="cp-table' . ( $is_full ? ' is-full' : ' is-compact' ) . '">';
		$html .= '<thead><tr>';
		$html .= '<th class="col-pos">' . esc_html( CP_I18n::t( 'col_pos', $lang ) ) . '</th>';
		$html .= '<th class="col-team">' . esc_html( CP_I18n::t( 'col_team', $lang ) ) . '</th>';
		$html .= '<th>' . esc_html( CP_I18n::t( 'col_played', $lang ) ) . '</th>';
		if ( $is_full ) {
			$html .= '<th>' . esc_html( CP_I18n::t( 'col_won', $lang ) ) . '</th>';
			$html .= '<th>' . esc_html( CP_I18n::t( 'col_drawn', $lang ) ) . '</th>';
			$html .= '<th>' . esc_html( CP_I18n::t( 'col_lost', $lang ) ) . '</th>';
			$html .= '<th>' . esc_html( CP_I18n::t( 'col_gf', $lang ) ) . '</th>';
			$html .= '<th>' . esc_html( CP_I18n::t( 'col_ga', $lang ) ) . '</th>';
		}
		$html .= '<th>' . esc_html( CP_I18n::t( 'col_gd', $lang ) ) . '</th>';
		$html .= '<th class="col-pts">' . esc_html( CP_I18n::t( 'col_pts', $lang ) ) . '</th>';
		if ( $is_full ) {
			$html .= '<th class="col-form">' . esc_html( CP_I18n::t( 'col_form', $lang ) ) . '</th>';
		}
		$html .= '</tr></thead><tbody>';

		foreach ( $rows as $r ) {
			$row_cls = ! empty( $r['is_favorite'] ) ? ' class="is-favorite"' : '';
			$zone_st = ! empty( $r['zone_color'] )
				? ' style="border-inline-start:3px solid ' . esc_attr( (string) $r['zone_color'] ) . ';"'
				: '';

			$html .= '<tr' . $row_cls . '>';
			$html .= '<td class="col-pos"' . $zone_st . '>' . (int) $r['position'] . '</td>';
			$html .= '<td class="col-team"><div class="cp-team-cell">' .
				self::render_team_crest( (string) $r['logo_url'], (string) $r['team_name'], (string) $r['color'], 20 ) .
				'<span class="cp-team-name">' . esc_html( (string) $r['team_name'] ) . '</span>' .
				'</div></td>';
			$html .= '<td class="cp-num">' . (int) $r['played'] . '</td>';
			if ( $is_full ) {
				$html .= '<td class="cp-num">' . (int) $r['won'] . '</td>';
				$html .= '<td class="cp-num">' . (int) $r['drawn'] . '</td>';
				$html .= '<td class="cp-num">' . (int) $r['lost'] . '</td>';
				$html .= '<td class="cp-num">' . (int) $r['goals_for'] . '</td>';
				$html .= '<td class="cp-num">' . (int) $r['goals_against'] . '</td>';
			}
			$html .= '<td>' . self::render_gd_html( (int) $r['goal_difference'] ) . '</td>';
			$html .= '<td class="col-pts cp-num">' . (int) $r['points'] . '</td>';
			if ( $is_full ) {
				$html .= '<td class="col-form">' . self::render_form_icons( $r['recent_form'] ?? array(), $lang, false, false ) . '</td>';
			}
			$html .= '</tr>';
		}

		$html .= '</tbody></table></div>';

		if ( ! empty( $args['show_legend'] ) && ! empty( $data['destinations'] ) ) {
			$html .= '<div class="cp-legend">';
			foreach ( $data['destinations'] as $d ) {
				$html .= sprintf(
					'<span class="cp-legend-item"><i style="background:%1$s;"></i>%2$s</span>',
					esc_attr( (string) $d['color'] ),
					esc_html( (string) $d['name'] )
				);
			}
			$html .= '</div>';
		}

		$html .= self::render_footer( $data, $lang );

		return $args['wrap'] ? self::wrap_html( $meta, $html ) : $html;
	}

	/**
	 * Renders upcoming fixtures list.
	 *
	 * @param array<string, mixed> $args Display options.
	 * @return string
	 */
	public static function render_fixtures( $args = array() ) {
		$args = wp_parse_args(
			$args,
			array(
				'competition_id' => null,
				'team_id'        => null,
				'lang'           => null,
				'theme'          => null,
				'accent'         => '',
				'team_only'      => true,
				'limit'          => 5,
				'wrap'           => true,
			)
		);

		$meta = self::wrapper_meta( $args, 'cp-fixtures' );
		$lang = $meta['lang'];
		$cid  = null !== $args['competition_id'] && '' !== $args['competition_id'] ? absint( $args['competition_id'] ) : null;
		$tid  = null !== $args['team_id'] && '' !== $args['team_id'] ? absint( $args['team_id'] ) : null;
		$data = CP_API::get_fixtures( ! empty( $args['team_only'] ), $cid, $tid, $lang );

		if ( empty( $data['ok'] ) || empty( $data['matches'] ) ) {
			$inner = '<div class="cp-empty">' . esc_html( (string) ( $data['error'] ?? CP_I18n::t( 'empty_fixtures_db', $lang ) ) ) . '</div>';
			return $args['wrap'] ? self::wrap_html( $meta, $inner ) : $inner;
		}

		$limit   = max( 1, absint( $args['limit'] ) );
		$matches = array_slice( $data['matches'], 0, $limit );
		$html    = '<div class="cp-match-list">';
		foreach ( $matches as $m ) {
			$html .= self::render_match_card( $m, false, $lang );
		}
		$html .= '</div>';
		$html .= self::render_footer( $data, $lang );

		return $args['wrap'] ? self::wrap_html( $meta, $html ) : $html;
	}

	/**
	 * Renders recent results list with BiDi-safe score ordering.
	 *
	 * @param array<string, mixed> $args Display options.
	 * @return string
	 */
	public static function render_results( $args = array() ) {
		$args = wp_parse_args(
			$args,
			array(
				'competition_id' => null,
				'team_id'        => null,
				'lang'           => null,
				'theme'          => null,
				'accent'         => '',
				'team_only'      => true,
				'limit'          => 5,
				'wrap'           => true,
			)
		);

		$meta = self::wrapper_meta( $args, 'cp-results' );
		$lang = $meta['lang'];
		$cid  = null !== $args['competition_id'] && '' !== $args['competition_id'] ? absint( $args['competition_id'] ) : null;
		$tid  = null !== $args['team_id'] && '' !== $args['team_id'] ? absint( $args['team_id'] ) : null;
		$data = CP_API::get_results( ! empty( $args['team_only'] ), $cid, $tid, $lang );

		if ( empty( $data['ok'] ) || empty( $data['matches'] ) ) {
			$inner = '<div class="cp-empty">' . esc_html( (string) ( $data['error'] ?? CP_I18n::t( 'empty_results_db', $lang ) ) ) . '</div>';
			return $args['wrap'] ? self::wrap_html( $meta, $inner ) : $inner;
		}

		$limit   = max( 1, absint( $args['limit'] ) );
		$matches = array_slice( $data['matches'], 0, $limit );
		$html    = '<div class="cp-match-list">';
		foreach ( $matches as $m ) {
			$html .= self::render_match_card( $m, true, $lang );
		}
		$html .= '</div>';
		$html .= self::render_footer( $data, $lang );

		return $args['wrap'] ? self::wrap_html( $meta, $html ) : $html;
	}

	/**
	 * Renders a single match card with guaranteed BiDi score alignment in both RTL & LTR.
	 * DOM order: [home_team] [score_box: home_score - away_score] [away_team]
	 * Because score_box inherits wrapper dir (rtl or ltr), home_score always sits next to home_team!
	 *
	 * @param array<string, mixed> $m         Normalized match.
	 * @param bool                 $is_result True for finished results card.
	 * @param string               $lang      Language code.
	 * @return string
	 */
	private static function render_match_card( $m, $is_result, $lang ) {
		$dt      = CP_I18n::format_datetime( (string) ( $m['start_time'] ?? '' ), $lang );
		$is_fav  = ! empty( $m['involves_favorite'] );
		$is_live = ( 3 === (int) $m['status_group'] );
		$outcome = $is_result ? self::get_favorite_outcome( $m ) : null;
		$dir     = CP_I18n::dir_attr( $lang );

		$card_cls = 'cp-match-card' . ( $is_fav ? ' is-favorite' : '' ) . ( $is_live ? ' is-live' : '' );

		$badge_html = '';
		if ( $is_live ) {
			$txt        = ! empty( $m['game_time_display'] ) ? (string) $m['game_time_display'] : CP_I18n::t( 'live', $lang );
			$badge_html = '<span class="cp-badge is-live"><i class="cp-dot"></i>' . esc_html( $txt ) . '</span>';
		} elseif ( null !== $outcome ) {
			if ( 1 === $outcome ) {
				$b_cls = 'is-win';
				$b_lbl = CP_I18n::t( 'win', $lang );
				$b_fg  = '#F5F8F6';
			} elseif ( 2 === $outcome ) {
				$b_cls = 'is-draw';
				$b_lbl = CP_I18n::t( 'draw', $lang );
				$b_fg  = '#07130D';
			} else {
				$b_cls = 'is-loss';
				$b_lbl = CP_I18n::t( 'loss', $lang );
				$b_fg  = '#F5F8F6';
			}
			$badge_html = '<span class="cp-badge ' . esc_attr( $b_cls ) . '">' . self::outcome_svg( $outcome, $b_fg, 10 ) . '<span>' . esc_html( $b_lbl ) . '</span></span>';
		} elseif ( ! empty( $m['status_text'] ) ) {
			$badge_html = '<span class="cp-badge is-muted">' . esc_html( (string) $m['status_text'] ) . '</span>';
		}

		if ( $is_result && null !== $m['home_score'] && null !== $m['away_score'] ) {
			$center_html = sprintf(
				'<div class="cp-score-box" dir="%3$s"><span>%1$d</span><span class="cp-score-sep">-</span><span>%2$d</span></div>',
				(int) $m['home_score'],
				(int) $m['away_score'],
				esc_attr( $dir )
			);
		} else {
			$center_html = sprintf(
				'<div class="cp-time-box"><span class="cp-kickoff" dir="ltr">%1$s</span><span class="cp-vs">%2$s</span></div>',
				esc_html( $dt['time'] ),
				esc_html( CP_I18n::t( 'vs', $lang ) )
			);
		}

		$venue_html = ! empty( $m['venue_name'] )
			? '<div class="cp-match-venue">' . esc_html( (string) $m['venue_name'] ) . '</div>'
			: '';

		$home_cls = 'cp-side is-home' . ( ! empty( $m['home_is_favorite'] ) ? ' is-fav-team' : '' );
		$away_cls = 'cp-side is-away' . ( ! empty( $m['away_is_favorite'] ) ? ' is-fav-team' : '' );

		return sprintf(
			'<article class="%1$s">' .
				'<header class="cp-match-meta">' .
					'<span class="cp-match-date">%2$s</span>' .
					'%3$s' .
				'</header>' .
				'<div class="cp-match-body">' .
					'<div class="%4$s">%5$s<span class="cp-side-name">%6$s</span></div>' .
					'%7$s' .
					'<div class="%8$s">%9$s<span class="cp-side-name">%10$s</span></div>' .
				'</div>' .
				'%11$s' .
			'</article>',
			esc_attr( $card_cls ),
			esc_html( $dt['date'] . ( ! empty( $m['round_label'] ) ? ' • ' . $m['round_label'] : '' ) ),
			$badge_html,
			esc_attr( $home_cls ),
			self::render_team_crest( (string) $m['home_logo'], (string) $m['home_name'], (string) $m['home_color'], 26 ),
			esc_html( (string) $m['home_name'] ),
			$center_html,
			esc_attr( $away_cls ),
			self::render_team_crest( (string) $m['away_logo'], (string) $m['away_name'], (string) $m['away_color'], 26 ),
			esc_html( (string) $m['away_name'] ),
			$venue_html
		);
	}

	/**
	 * Renders tabbed Hub combining Standings, Fixtures & Results.
	 *
	 * @param array<string, mixed> $args Display options.
	 * @return string
	 */
	public static function render_hub( $args = array() ) {
		static $instance_seq = 0;
		++$instance_seq;

		$args = wp_parse_args(
			$args,
			array(
				'competition_id'  => null,
				'team_id'         => null,
				'lang'            => null,
				'theme'           => null,
				'accent'          => '',
				'default_tab'     => 'standings',
				'standings_limit' => 8,
				'matches_limit'   => 5,
				'team_only'       => true,
				'show_summary'    => true,
			)
		);

		$meta   = self::wrapper_meta( $args, 'cp-hub' );
		$lang   = $meta['lang'];
		$active = in_array( $args['default_tab'], array( 'standings', 'fixtures', 'results' ), true )
			? (string) $args['default_tab']
			: 'standings';

		$common = array(
			'competition_id' => $args['competition_id'],
			'team_id'        => $args['team_id'],
			'lang'           => $lang,
			'theme'          => $args['theme'],
			'accent'         => $args['accent'],
			'wrap'           => false,
		);

		$tabs = array(
			'standings' => CP_I18n::t( 'standings', $lang ),
			'fixtures'  => CP_I18n::t( 'fixtures', $lang ),
			'results'   => CP_I18n::t( 'results', $lang ),
		);

		$uid  = 'cp-hub-' . $instance_seq;
		$html = '<div class="cp-tablist" role="tablist">';
		foreach ( $tabs as $key => $label ) {
			$is_on = ( $key === $active );
			$html .= sprintf(
				'<button type="button" role="tab" class="cp-tab%1$s" id="%2$s-tab-%3$s" aria-selected="%4$s" aria-controls="%2$s-panel-%3$s" data-cp-tab="%3$s">%5$s</button>',
				$is_on ? ' is-active' : '',
				esc_attr( $uid ),
				esc_attr( $key ),
				$is_on ? 'true' : 'false',
				esc_html( $label )
			);
		}
		$html .= '</div>';

		$panels = array(
			'standings' => self::render_standings(
				array_merge(
					$common,
					array(
						'mode'         => 'compact',
						'limit'        => (int) $args['standings_limit'],
						'show_summary' => ! empty( $args['show_summary'] ),
						'show_legend'  => false,
					)
				)
			),
			'fixtures'  => self::render_fixtures(
				array_merge(
					$common,
					array(
						'team_only' => ! empty( $args['team_only'] ),
						'limit'     => (int) $args['matches_limit'],
					)
				)
			),
			'results'   => self::render_results(
				array_merge(
					$common,
					array(
						'team_only' => ! empty( $args['team_only'] ),
						'limit'     => (int) $args['matches_limit'],
					)
				)
			),
		);

		foreach ( $panels as $key => $content ) {
			$is_on = ( $key === $active );
			$html .= sprintf(
				'<div class="cp-tabpanel%1$s" role="tabpanel" id="%2$s-panel-%3$s" aria-labelledby="%2$s-tab-%3$s" data-cp-panel="%3$s"%4$s>%5$s</div>',
				$is_on ? ' is-active' : '',
				esc_attr( $uid ),
				esc_attr( $key ),
				$is_on ? '' : ' hidden',
				$content
			);
		}

		return self::wrap_html( $meta, $html );
	}

	/**
	 * Renders small timestamp / cached badge footer.
	 *
	 * @param array<string, mixed> $data Payload array.
	 * @param string               $lang Language code.
	 * @return string
	 */
	private static function render_footer( $data, $lang ) {
		$ts = isset( $data['updated_at'] ) ? absint( $data['updated_at'] ) : 0;
		if ( ! $ts ) {
			return '';
		}
		$tz_str = clubpulse_resolve_timezone();
		try {
			$dt = new DateTimeImmutable( '@' . $ts );
			$dt = $dt->setTimezone( new DateTimeZone( $tz_str ) );
			$formatted = $dt->format( 'Y-m-d H:i' );
		} catch ( Exception $e ) {
			$formatted = gmdate( 'Y-m-d H:i', $ts );
		}
		$stale = ! empty( $data['is_stale'] )
			? ' <span class="cp-stale-pill">' . esc_html( CP_I18n::t( 'stale_badge', $lang ) ) . '</span>'
			: '';

		return '<div class="cp-footer">' .
			esc_html( CP_I18n::t( 'updated_label', $lang ) ) . ' <span dir="ltr">' . esc_html( $formatted ) . '</span>' . $stale .
			'</div>';
	}

	/**
	 * Wraps inner markup with scoped `.cp-wrap` container.
	 *
	 * @param array{class: string, dir: string, style: string, lang: string} $meta  Wrapper attributes.
	 * @param string                                                         $inner Inner HTML.
	 * @return string
	 */
	private static function wrap_html( $meta, $inner ) {
		$style_attr = '' !== $meta['style'] ? ' style="' . esc_attr( $meta['style'] ) . '"' : '';
		return '<div class="' . esc_attr( $meta['class'] ) . '" dir="' . esc_attr( $meta['dir'] ) . '" lang="' . esc_attr( $meta['lang'] ) . '"' . $style_attr . '>' . $inner . '</div>';
	}
}
