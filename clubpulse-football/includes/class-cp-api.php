<?php
/**
 * Dual-mode Football Data API layer (MySQL Buffer vs Direct Live 365Scores).
 * Supports per-widget/shortcode competition_id, team_id, and language overrides.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CP_API {

	const API_BASE        = 'https://webws.365scores.com/web';
	const CACHE_REGISTRY  = 'clubpulse_transient_keys';

	/**
	 * Builds competitor crest URL from 365Scores image CDN.
	 *
	 * @param int $competitor_id Team ID.
	 * @param int $image_version Image version integer.
	 * @param int $size          Requested pixel size.
	 * @return string
	 */
	public static function competitor_logo_url( $competitor_id, $image_version = 1, $size = 64 ) {
		$id  = absint( $competitor_id );
		$ver = max( 1, absint( $image_version ) );
		$sz  = max( 24, absint( $size ) );
		return sprintf(
			'https://imagecache.365scores.com/image/upload/f_png,w_%1$d,h_%1$d,c_limit,q_auto:eco,dpr_2,d_Competitors:default1.png/v%2$d/Competitors/%3$d',
			$sz,
			$ver,
			$id
		);
	}

	/**
	 * Stores a transient and tracks its key so cache flushes stay clean across dynamic IDs.
	 *
	 * @param string $key   Transient key.
	 * @param mixed  $value Value.
	 * @param int    $ttl   Seconds.
	 */
	private static function remember_transient( $key, $value, $ttl ) {
		set_transient( $key, $value, $ttl );
		$registry = get_option( self::CACHE_REGISTRY, array() );
		if ( ! is_array( $registry ) ) {
			$registry = array();
		}
		if ( ! in_array( $key, $registry, true ) ) {
			if ( count( $registry ) > 200 ) {
				$registry = array_slice( $registry, -150 );
			}
			$registry[] = $key;
			update_option( self::CACHE_REGISTRY, $registry, false );
		}
	}

	/**
	 * Clears all tracked front-end transients (MySQL rows remain untouched).
	 */
	public static function clear_all_caches() {
		$registry = get_option( self::CACHE_REGISTRY, array() );
		if ( is_array( $registry ) ) {
			foreach ( $registry as $key ) {
				delete_transient( (string) $key );
			}
		}
		delete_option( self::CACHE_REGISTRY );
	}

	/**
	 * Active data source mode ('db_cache' or 'direct_live').
	 *
	 * @return string
	 */
	public static function get_data_source_mode() {
		$settings = clubpulse_get_settings();
		$mode     = (string) ( $settings['data_source_mode'] ?? 'db_cache' );
		return ( 'direct_live' === $mode ) ? 'direct_live' : 'db_cache';
	}

	/**
	 * Builds 365Scores endpoint URLs for server or browser fallback fetches.
	 * When $team_id === 0 (entire league mode), team-specific URLs are omitted.
	 *
	 * @param int|null    $comp_id Competition ID override.
	 * @param int|null    $team_id Team ID override (0 = entire league).
	 * @param string|null $lang    Language code override.
	 * @return array<string, string>
	 */
	public static function get_remote_endpoints( $comp_id = null, $team_id = null, $lang = null ) {
		$settings = clubpulse_get_settings();
		$cid      = null !== $comp_id ? absint( $comp_id ) : absint( $settings['competition_id'] );
		$tid      = null !== $team_id ? absint( $team_id ) : absint( $settings['team_id'] );
		$lang_id  = CP_I18n::api_lang_id( $lang );
		$tz       = clubpulse_resolve_timezone();

		$base = array(
			'appTypeId'    => 5,
			'langId'       => $lang_id,
			'timezoneName' => $tz,
		);

		$endpoints = array(
			'standings'    => add_query_arg( array_merge( $base, array( 'competitions' => $cid ) ), self::API_BASE . '/standings/' ),
			'fixtures_all' => add_query_arg( array_merge( $base, array( 'competitions' => $cid ) ), self::API_BASE . '/games/fixtures/' ),
			'results_all'  => add_query_arg( array_merge( $base, array( 'competitions' => $cid ) ), self::API_BASE . '/games/results/' ),
		);

		if ( $tid > 0 ) {
			$endpoints['fixtures_team'] = add_query_arg( array_merge( $base, array( 'competitors' => $tid ) ), self::API_BASE . '/games/fixtures/' );
			$endpoints['results_team']  = add_query_arg( array_merge( $base, array( 'competitors' => $tid ) ), self::API_BASE . '/games/results/' );
		}

		return $endpoints;
	}

	/**
	 * Executes wp_remote_get() and decodes JSON payload.
	 *
	 * @param string $url Endpoint URL.
	 * @return array<string, mixed>
	 */
	public static function remote_get_json( $url ) {
		$response = wp_remote_get(
			$url,
			array(
				'timeout' => 12,
				'headers' => array(
					'Accept' => 'application/json',
				),
			)
		);
		if ( is_wp_error( $response ) ) {
			return array(
				'ok'    => false,
				'error' => $response->get_error_message(),
			);
		}
		$code = (int) wp_remote_retrieve_response_code( $response );
		if ( $code < 200 || $code >= 300 ) {
			return array(
				'ok'    => false,
				'error' => 'HTTP ' . $code,
			);
		}
		$json = json_decode( (string) wp_remote_retrieve_body( $response ), true );
		if ( ! is_array( $json ) ) {
			return array(
				'ok'    => false,
				'error' => 'Invalid JSON',
			);
		}
		return array(
			'ok'   => true,
			'json' => $json,
		);
	}

	/**
	 * Front-end Standings loader respecting selected mode and optional overrides.
	 *
	 * @param int|null    $comp_id Competition ID override.
	 * @param int|null    $team_id Team ID override.
	 * @param string|null $lang    Language code override.
	 * @return array<string, mixed>
	 */
	public static function get_standings( $comp_id = null, $team_id = null, $lang = null ) {
		$settings = clubpulse_get_settings();
		$cid      = null !== $comp_id ? absint( $comp_id ) : absint( $settings['competition_id'] );
		$tid      = null !== $team_id ? absint( $team_id ) : absint( $settings['team_id'] );
		$lcode    = CP_I18n::resolve_lang( $lang );
		$mode     = self::get_data_source_mode();

		if ( 'direct_live' === $mode ) {
			$live_key    = "cp_live_s_{$cid}_{$lcode}_{$tid}";
			$live_cached = get_transient( $live_key );
			if ( is_array( $live_cached ) && ! empty( $live_cached['ok'] ) ) {
				return $live_cached;
			}
			$remote = self::fetch_remote_standings( $cid, $tid, $lcode );
			if ( ! empty( $remote['ok'] ) && ! empty( $remote['data']['rows'] ) ) {
				$payload               = $remote['data'];
				$payload['ok']         = true;
				$payload['updated_at'] = time();
				$payload['source']     = 'direct_live';
				CP_DB::save_standings( $cid, $lcode, $remote['data'] );
				CP_DB::record_sync_status( $cid, $lcode, 'ok', 'direct_live', '' );
				$ttl_mins = max( 2, min( 120, absint( $settings['cache_minutes'] ) ) );
				self::remember_transient( $live_key, $payload, $ttl_mins * MINUTE_IN_SECONDS );
				return $payload;
			}
			$fallback = CP_DB::get_standings( $cid, $lcode, $tid );
			if ( ! empty( $fallback['ok'] ) ) {
				$fallback['is_stale'] = true;
				self::remember_transient( $live_key, $fallback, 180 );
			}
			return $fallback;
		}

		$cache_key = "cp_db_s_{$cid}_{$lcode}_{$tid}";
		$cached    = get_transient( $cache_key );
		if ( is_array( $cached ) && ! empty( $cached['ok'] ) ) {
			return $cached;
		}
		$data = CP_DB::get_standings( $cid, $lcode, $tid );
		if ( ! empty( $data['ok'] ) ) {
			self::remember_transient( $cache_key, $data, 10 * MINUTE_IN_SECONDS );
		}
		return $data;
	}

	/**
	 * Front-end Fixtures loader.
	 *
	 * @param bool        $team_only Filter to favorite team matches only.
	 * @param int|null    $comp_id   Competition ID override.
	 * @param int|null    $team_id   Team ID override.
	 * @param string|null $lang      Language override.
	 * @return array<string, mixed>
	 */
	public static function get_fixtures( $team_only = false, $comp_id = null, $team_id = null, $lang = null ) {
		return self::get_games_by_mode( 'fixture', $team_only, $comp_id, $team_id, $lang );
	}

	/**
	 * Front-end Results loader.
	 *
	 * @param bool        $team_only Filter to favorite team matches only.
	 * @param int|null    $comp_id   Competition ID override.
	 * @param int|null    $team_id   Team ID override.
	 * @param string|null $lang      Language override.
	 * @return array<string, mixed>
	 */
	public static function get_results( $team_only = false, $comp_id = null, $team_id = null, $lang = null ) {
		return self::get_games_by_mode( 'result', $team_only, $comp_id, $team_id, $lang );
	}

	/**
	 * Dual-mode games loader for fixtures & results.
	 *
	 * @param string      $bucket    'fixture' or 'result'.
	 * @param bool        $team_only Filter to favorite team.
	 * @param int|null    $comp_id   Competition ID override.
	 * @param int|null    $team_id   Team ID override.
	 * @param string|null $lang      Language override.
	 * @return array<string, mixed>
	 */
	private static function get_games_by_mode( $bucket, $team_only, $comp_id = null, $team_id = null, $lang = null ) {
		$settings    = clubpulse_get_settings();
		$cid         = null !== $comp_id ? absint( $comp_id ) : absint( $settings['competition_id'] );
		$tid         = null !== $team_id ? absint( $team_id ) : absint( $settings['team_id'] );
		$lcode       = CP_I18n::resolve_lang( $lang );
		$effective_t = ( $team_only && $tid > 0 );
		$flag        = $effective_t ? '1' : '0';
		$mode        = self::get_data_source_mode();
		$remote_type = ( 'fixture' === $bucket ) ? 'fixtures' : 'results';

		if ( 'direct_live' === $mode ) {
			$live_key    = "cp_live_{$bucket}_{$cid}_{$lcode}_{$tid}_{$flag}";
			$live_cached = get_transient( $live_key );
			if ( is_array( $live_cached ) && ! empty( $live_cached['ok'] ) ) {
				return $live_cached;
			}
			$remote = self::fetch_remote_games( $remote_type, $effective_t, $cid, $tid, $lcode );
			if ( ! empty( $remote['ok'] ) && isset( $remote['data']['matches'] ) ) {
				$payload               = $remote['data'];
				$payload['ok']         = true;
				$payload['updated_at'] = time();
				$payload['source']     = 'direct_live';
				if ( ! empty( $payload['matches'] ) ) {
					CP_DB::save_matches( $cid, $lcode, $bucket, $payload['matches'], ! $effective_t );
					CP_DB::record_sync_status( $cid, $lcode, 'ok', 'direct_live', '' );
				}
				$ttl_mins = max( 2, min( 120, absint( $settings['cache_minutes'] ) ) );
				$ttl      = ! empty( $payload['has_live'] ) ? 120 : ( $ttl_mins * MINUTE_IN_SECONDS );
				self::remember_transient( $live_key, $payload, $ttl );
				return $payload;
			}
			$fallback = CP_DB::get_matches( $cid, $lcode, $bucket, $tid, $effective_t );
			if ( ! empty( $fallback['ok'] ) ) {
				$fallback['is_stale'] = true;
				self::remember_transient( $live_key, $fallback, 180 );
			}
			return $fallback;
		}

		$cache_key = "cp_db_{$bucket}_{$cid}_{$lcode}_{$tid}_{$flag}";
		$cached    = get_transient( $cache_key );
		if ( is_array( $cached ) && ! empty( $cached['ok'] ) ) {
			return $cached;
		}
		$data = CP_DB::get_matches( $cid, $lcode, $bucket, $tid, $effective_t );
		if ( ! empty( $data['ok'] ) ) {
			$ttl = ! empty( $data['has_live'] ) ? 120 : ( 10 * MINUTE_IN_SECONDS );
			self::remember_transient( $cache_key, $data, $ttl );
		}
		return $data;
	}

	/**
	 * Fetches standings from 365Scores.
	 *
	 * @param int|null    $comp_id Competition ID.
	 * @param int|null    $team_id Team ID.
	 * @param string|null $lang    Language code.
	 * @return array<string, mixed>
	 */
	public static function fetch_remote_standings( $comp_id = null, $team_id = null, $lang = null ) {
		$settings  = clubpulse_get_settings();
		$cid       = null !== $comp_id ? absint( $comp_id ) : absint( $settings['competition_id'] );
		$tid       = null !== $team_id ? absint( $team_id ) : absint( $settings['team_id'] );
		$lcode     = CP_I18n::resolve_lang( $lang );
		$endpoints = self::get_remote_endpoints( $cid, $tid, $lcode );
		$res       = self::remote_get_json( $endpoints['standings'] );
		if ( empty( $res['ok'] ) ) {
			return $res;
		}
		return array(
			'ok'   => true,
			'data' => self::normalize_standings( $res['json'], $tid, $lcode, $cid ),
		);
	}

	/**
	 * Fetches fixtures or results from 365Scores.
	 *
	 * @param string      $type      'fixtures' or 'results'.
	 * @param bool        $team_only Team-specific feed.
	 * @param int|null    $comp_id   Competition ID.
	 * @param int|null    $team_id   Team ID.
	 * @param string|null $lang      Language code.
	 * @return array<string, mixed>
	 */
	public static function fetch_remote_games( $type, $team_only = false, $comp_id = null, $team_id = null, $lang = null ) {
		$settings  = clubpulse_get_settings();
		$cid       = null !== $comp_id ? absint( $comp_id ) : absint( $settings['competition_id'] );
		$tid       = null !== $team_id ? absint( $team_id ) : absint( $settings['team_id'] );
		$lcode     = CP_I18n::resolve_lang( $lang );
		$endpoints = self::get_remote_endpoints( $cid, $tid, $lcode );
		$key       = ( 'fixtures' === $type ? 'fixtures_' : 'results_' ) . ( ( $team_only && $tid > 0 ) ? 'team' : 'all' );
		if ( empty( $endpoints[ $key ] ) ) {
			return array(
				'ok'    => false,
				'error' => 'Missing endpoint',
			);
		}
		$res = self::remote_get_json( $endpoints[ $key ] );
		if ( empty( $res['ok'] ) ) {
			return $res;
		}
		return array(
			'ok'   => true,
			'data' => self::normalize_games( $res['json'], $tid, $lcode ),
		);
	}

	/**
	 * Normalizes 365Scores standings payload.
	 *
	 * @param array<string, mixed> $json    Raw API JSON.
	 * @param int                  $team_id Favorite team ID (0 = none).
	 * @param string|null          $lang    Language code.
	 * @param int                  $comp_id Competition ID for fallback label.
	 * @return array<string, mixed>
	 */
	public static function normalize_standings( $json, $team_id = 0, $lang = null, $comp_id = 0 ) {
		$lcode     = CP_I18n::resolve_lang( $lang );
		$comp_name = CP_Catalog::get_curated_name( $comp_id, $lcode ) ?: CP_I18n::t( 'default_league_name', $lcode );
		if ( ! empty( $json['competitions'][0]['name'] ) ) {
			$comp_name = sanitize_text_field( (string) $json['competitions'][0]['name'] );
		}

		$rows         = array();
		$destinations = array();
		$favorite_row = null;
		$tid          = absint( $team_id );

		if ( ! empty( $json['standings'][0] ) && is_array( $json['standings'][0] ) ) {
			$first    = $json['standings'][0];
			$raw_dest = array();
			if ( ! empty( $first['destinationGroups'] ) && is_array( $first['destinationGroups'] ) ) {
				$raw_dest = $first['destinationGroups'];
			} elseif ( ! empty( $first['destinations'] ) && is_array( $first['destinations'] ) ) {
				$raw_dest = $first['destinations'];
			}
			foreach ( $raw_dest as $d ) {
				if ( ! is_array( $d ) || empty( $d['name'] ) ) {
					continue;
				}
				$num                  = isset( $d['num'] ) ? (int) $d['num'] : 0;
				$destinations[ $num ] = array(
					'num'   => $num,
					'name'  => sanitize_text_field( (string) $d['name'] ),
					'color' => sanitize_hex_color( (string) ( $d['color'] ?? '#0E7C42' ) ) ?: '#0E7C42',
				);
			}

			$raw_rows = isset( $first['rows'] ) && is_array( $first['rows'] ) ? $first['rows'] : array();
			foreach ( $raw_rows as $r ) {
				if ( ! is_array( $r ) ) {
					continue;
				}
				$comp = isset( $r['competitor'] ) && is_array( $r['competitor'] ) ? $r['competitor'] : array();
				$rid  = isset( $comp['id'] ) ? (int) $comp['id'] : 0;
				$ver  = isset( $comp['imageVersion'] ) ? max( 1, (int) $comp['imageVersion'] ) : 1;
				$gf   = isset( $r['for'] ) ? (int) $r['for'] : 0;
				$ga   = isset( $r['against'] ) ? (int) $r['against'] : 0;
				$gd   = isset( $r['ratio'] ) ? (int) round( (float) $r['ratio'] ) : ( $gf - $ga );

				$form = array();
				if ( isset( $r['recentForm'] ) && is_array( $r['recentForm'] ) ) {
					foreach ( array_slice( $r['recentForm'], 0, 5 ) as $f_code ) {
						$form[] = (int) $f_code;
					}
				}

				$dest_num   = isset( $r['destinationNum'] ) ? (int) $r['destinationNum'] : null;
				$zone_color = ( null !== $dest_num && isset( $destinations[ $dest_num ] ) ) ? $destinations[ $dest_num ]['color'] : '';
				$is_fav     = ( $tid > 0 && $rid === $tid );

				$row = array(
					'position'        => isset( $r['position'] ) ? (int) $r['position'] : 0,
					'team_id'         => $rid,
					'team_name'       => sanitize_text_field( (string) ( $comp['name'] ?? '' ) ),
					'logo_url'        => self::competitor_logo_url( $rid, $ver, 64 ),
					'color'           => sanitize_hex_color( (string) ( $comp['color'] ?? '#0E7C42' ) ) ?: '#0E7C42',
					'is_favorite'     => $is_fav,
					'played'          => isset( $r['gamePlayed'] ) ? (int) $r['gamePlayed'] : 0,
					'won'             => isset( $r['gamesWon'] ) ? (int) $r['gamesWon'] : 0,
					'drawn'           => isset( $r['gamesEven'] ) ? (int) $r['gamesEven'] : 0,
					'lost'            => isset( $r['gamesLost'] ) ? (int) $r['gamesLost'] : 0,
					'goals_for'       => $gf,
					'goals_against'   => $ga,
					'goal_difference' => $gd,
					'points'          => isset( $r['points'] ) ? (int) round( (float) $r['points'] ) : 0,
					'recent_form'     => $form,
					'destination_num' => $dest_num,
					'zone_color'      => $zone_color,
				);
				$rows[] = $row;
				if ( $is_fav ) {
					$favorite_row = $row;
				}
			}
		}

		return array(
			'competition_name' => $comp_name,
			'rows'             => $rows,
			'favorite_row'     => $favorite_row,
			'destinations'     => array_values( $destinations ),
			'has_live'         => false,
		);
	}

	/**
	 * Normalizes 365Scores fixtures/results JSON payload.
	 *
	 * @param array<string, mixed> $json    Raw API JSON.
	 * @param int                  $team_id Favorite team ID (0 = none).
	 * @param string|null          $lang    Language code.
	 * @return array<string, mixed>
	 */
	public static function normalize_games( $json, $team_id = 0, $lang = null ) {
		$lcode    = CP_I18n::resolve_lang( $lang );
		$tid      = absint( $team_id );
		$matches  = array();
		$has_live = false;
		$raw      = isset( $json['games'] ) && is_array( $json['games'] ) ? $json['games'] : array();

		foreach ( $raw as $g ) {
			if ( ! is_array( $g ) || empty( $g['id'] ) ) {
				continue;
			}
			$home = isset( $g['homeCompetitor'] ) && is_array( $g['homeCompetitor'] ) ? $g['homeCompetitor'] : array();
			$away = isset( $g['awayCompetitor'] ) && is_array( $g['awayCompetitor'] ) ? $g['awayCompetitor'] : array();

			$home_id    = isset( $home['id'] ) ? (int) $home['id'] : 0;
			$away_id    = isset( $away['id'] ) ? (int) $away['id'] : 0;
			$home_ver   = isset( $home['imageVersion'] ) ? max( 1, (int) $home['imageVersion'] ) : 1;
			$away_ver   = isset( $away['imageVersion'] ) ? max( 1, (int) $away['imageVersion'] ) : 1;
			$home_score = ( isset( $home['score'] ) && is_numeric( $home['score'] ) && (int) $home['score'] >= 0 ) ? (int) $home['score'] : null;
			$away_score = ( isset( $away['score'] ) && is_numeric( $away['score'] ) && (int) $away['score'] >= 0 ) ? (int) $away['score'] : null;

			$status_group = isset( $g['statusGroup'] ) ? (int) $g['statusGroup'] : 0;
			if ( 3 === $status_group ) {
				$has_live = true;
			}

			$round_num  = isset( $g['roundNum'] ) ? (int) $g['roundNum'] : 0;
			$round_name = sanitize_text_field( (string) ( $g['roundName'] ?? CP_I18n::t( 'round', $lcode ) ) );
			$round_lbl  = $round_num > 0 ? trim( $round_name . ' ' . $round_num ) : sanitize_text_field( (string) ( $g['competitionDisplayName'] ?? '' ) );

			$venue_name = '';
			if ( ! empty( $g['venue']['name'] ) ) {
				$venue_name = sanitize_text_field( (string) $g['venue']['name'] );
			}

			$h_fav = ( $tid > 0 && $home_id === $tid );
			$a_fav = ( $tid > 0 && $away_id === $tid );

			$matches[] = array(
				'id'                => (int) $g['id'],
				'competition_name'  => sanitize_text_field( (string) ( $g['competitionDisplayName'] ?? CP_I18n::t( 'default_league_name', $lcode ) ) ),
				'round_label'       => $round_lbl,
				'start_time'        => isset( $g['startTime'] ) ? (string) $g['startTime'] : '',
				'status_group'      => $status_group,
				'status_text'       => sanitize_text_field( (string) ( $g['statusText'] ?? '' ) ),
				'game_time_display' => sanitize_text_field( (string) ( $g['gameTimeDisplay'] ?? '' ) ),
				'venue_name'        => $venue_name,
				'involves_favorite' => ( $h_fav || $a_fav ),
				'home_id'           => $home_id,
				'home_name'         => sanitize_text_field( (string) ( $home['name'] ?? '' ) ),
				'home_logo'         => self::competitor_logo_url( $home_id, $home_ver, 64 ),
				'home_color'        => sanitize_hex_color( (string) ( $home['color'] ?? '#0E7C42' ) ) ?: '#0E7C42',
				'home_is_favorite'  => $h_fav,
				'home_score'        => $home_score,
				'home_is_winner'    => ! empty( $home['isWinner'] ),
				'away_id'           => $away_id,
				'away_name'         => sanitize_text_field( (string) ( $away['name'] ?? '' ) ),
				'away_logo'         => self::competitor_logo_url( $away_id, $away_ver, 64 ),
				'away_color'        => sanitize_hex_color( (string) ( $away['color'] ?? '#466153' ) ) ?: '#466153',
				'away_is_favorite'  => $a_fav,
				'away_score'        => $away_score,
				'away_is_winner'    => ! empty( $away['isWinner'] ),
			);
		}

		return array(
			'matches'  => $matches,
			'has_live' => $has_live,
		);
	}
}
