<?php
/**
 * Scheduled WP-Cron sync, auto-retry, cPanel webhook, browser import, and catalog REST routes.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CP_Cron {

	const HOOK_SCHEDULED = 'clubpulse_scheduled_sync';
	const HOOK_RETRY     = 'clubpulse_retry_sync';
	const REST_NAMESPACE = 'clubpulse/v1';

	public static function init() {
		add_filter( 'cron_schedules', array( __CLASS__, 'add_cron_intervals' ) );
		add_action( self::HOOK_SCHEDULED, array( __CLASS__, 'handle_scheduled_sync' ) );
		add_action( self::HOOK_RETRY, array( __CLASS__, 'handle_retry_sync' ) );
		add_action( 'rest_api_init', array( __CLASS__, 'register_rest_routes' ) );
	}

	/**
	 * Registers custom cron recurrences.
	 *
	 * @param array<string, array<string, mixed>> $schedules Existing schedules.
	 * @return array<string, array<string, mixed>>
	 */
	public static function add_cron_intervals( $schedules ) {
		$schedules['cp_every_6h'] = array(
			'interval' => 6 * HOUR_IN_SECONDS,
			'display'  => 'Every 6 hours (ClubPulse)',
		);
		$schedules['cp_every_2h'] = array(
			'interval' => 2 * HOUR_IN_SECONDS,
			'display'  => 'Every 2 hours (ClubPulse)',
		);
		return $schedules;
	}

	/**
	 * Schedules or reschedules the systematic sync event.
	 *
	 * @param string|null $recurrence Optional recurrence override.
	 */
	public static function reschedule( $recurrence = null ) {
		$settings = clubpulse_get_settings();
		$allowed  = array( 'daily', 'twicedaily', 'cp_every_6h', 'cp_every_2h' );
		$freq     = $recurrence ?: (string) ( $settings['sync_schedule'] ?? 'daily' );
		if ( ! in_array( $freq, $allowed, true ) ) {
			$freq = 'daily';
		}

		wp_clear_scheduled_hook( self::HOOK_SCHEDULED );
		wp_schedule_event( time() + 120, $freq, self::HOOK_SCHEDULED );
	}

	/**
	 * Clears all scheduled hooks.
	 */
	public static function unschedule_all() {
		wp_clear_scheduled_hook( self::HOOK_SCHEDULED );
		wp_clear_scheduled_hook( self::HOOK_RETRY );
	}

	public static function handle_scheduled_sync() {
		self::run_sync( 'cron' );
	}

	public static function handle_retry_sync() {
		self::run_sync( 'retry' );
	}

	/**
	 * Registers REST routes under clubpulse/v1.
	 */
	public static function register_rest_routes() {
		register_rest_route(
			self::REST_NAMESPACE,
			'/sync',
			array(
				'methods'             => array( 'GET', 'POST' ),
				'callback'            => array( __CLASS__, 'rest_trigger_sync' ),
				'permission_callback' => array( __CLASS__, 'verify_cron_token' ),
			)
		);

		register_rest_route(
			self::REST_NAMESPACE,
			'/import',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'rest_import_browser_payload' ),
				'permission_callback' => function () {
					return current_user_can( 'manage_options' );
				},
			)
		);

		register_rest_route(
			self::REST_NAMESPACE,
			'/catalog/search',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'rest_catalog_search' ),
				'permission_callback' => function () {
					return current_user_can( 'manage_options' );
				},
			)
		);

		register_rest_route(
			self::REST_NAMESPACE,
			'/catalog/teams',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'rest_catalog_teams' ),
				'permission_callback' => function () {
					return current_user_can( 'manage_options' );
				},
			)
		);
	}

	/**
	 * Verifies secret cron token with constant-time comparison.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return bool
	 */
	public static function verify_cron_token( $request ) {
		$settings = clubpulse_get_settings();
		$expected = (string) ( $settings['cron_token'] ?? '' );
		$provided = (string) $request->get_param( 'token' );
		if ( empty( $expected ) || empty( $provided ) ) {
			return false;
		}
		return hash_equals( $expected, $provided );
	}

	public static function rest_trigger_sync() {
		$report = self::run_sync( 'rest_cron' );
		$status = ( 'error' === $report['status'] ) ? 502 : 200;
		return new WP_REST_Response( $report, $status );
	}

	public static function rest_import_browser_payload( $request ) {
		$body = $request->get_json_params();
		if ( ! is_array( $body ) ) {
			return new WP_REST_Response(
				array(
					'status'  => 'error',
					'message' => 'Invalid JSON payload.',
				),
				400
			);
		}
		$report = self::import_raw_payloads( $body, 'browser' );
		$code   = ( 'error' === $report['status'] ) ? 422 : 200;
		return new WP_REST_Response( $report, $code );
	}

	public static function rest_catalog_search( $request ) {
		$q    = (string) $request->get_param( 'q' );
		$lang = (string) $request->get_param( 'lang' );
		$res  = CP_Catalog::search_remote( $q, $lang ?: null );
		$code = ! empty( $res['ok'] ) ? 200 : 502;
		return new WP_REST_Response( $res, $code );
	}

	public static function rest_catalog_teams( $request ) {
		$cid  = absint( $request->get_param( 'competition_id' ) );
		$lang = (string) $request->get_param( 'lang' );
		$res  = CP_Catalog::fetch_competition_teams( $cid, $lang ?: null );
		$code = ! empty( $res['ok'] ) ? 200 : 502;
		return new WP_REST_Response( $res, $code );
	}

	/**
	 * Runs full sync for active competition, team, and language.
	 * Non-destructive: existing MySQL data stays intact if API returns errors.
	 *
	 * @param string      $source  Origin label.
	 * @param int|null    $comp_id Optional override.
	 * @param int|null    $team_id Optional override.
	 * @param string|null $lang    Optional override.
	 * @return array<string, mixed>
	 */
	public static function run_sync( $source = 'cron', $comp_id = null, $team_id = null, $lang = null ) {
		$settings = clubpulse_get_settings();
		$cid      = null !== $comp_id ? absint( $comp_id ) : absint( $settings['competition_id'] );
		$tid      = null !== $team_id ? absint( $team_id ) : absint( $settings['team_id'] );
		$lcode    = CP_I18n::resolve_lang( $lang );

		$errors      = array();
		$saved_items = 0;
		$stand_count = 0;
		$fix_count   = 0;
		$res_count   = 0;

		// 1. Standings
		$standings_res = CP_API::fetch_remote_standings( $cid, $tid, $lcode );
		if ( ! empty( $standings_res['ok'] ) && ! empty( $standings_res['data']['rows'] ) ) {
			if ( CP_DB::save_standings( $cid, $lcode, $standings_res['data'] ) ) {
				$stand_count = count( $standings_res['data']['rows'] );
				++$saved_items;
			}
		} else {
			$errors[] = 'standings: ' . ( $standings_res['error'] ?? 'empty' );
		}

		// 2. League fixtures (replace bucket)
		$lf_res = CP_API::fetch_remote_games( 'fixtures', false, $cid, $tid, $lcode );
		if ( ! empty( $lf_res['ok'] ) ) {
			$cnt       = CP_DB::save_matches( $cid, $lcode, 'fixture', $lf_res['data']['matches'], true );
			$fix_count = $cnt;
			if ( $cnt > 0 ) {
				++$saved_items;
			}
		} else {
			$errors[] = 'fixtures_all: ' . ( $lf_res['error'] ?? 'failed' );
		}

		// 2b. Optional favorite team fixtures (upsert)
		if ( $tid > 0 ) {
			$tf_res = CP_API::fetch_remote_games( 'fixtures', true, $cid, $tid, $lcode );
			if ( ! empty( $tf_res['ok'] ) ) {
				$cnt = CP_DB::save_matches( $cid, $lcode, 'fixture', $tf_res['data']['matches'], false );
				if ( $cnt > 0 ) {
					$saved_items += ( 0 === $fix_count ? 1 : 0 );
					$fix_count    = max( $fix_count, $cnt );
				}
			} else {
				$errors[] = 'fixtures_team: ' . ( $tf_res['error'] ?? 'failed' );
			}
		}

		// 3. League results (replace bucket)
		$lr_res = CP_API::fetch_remote_games( 'results', false, $cid, $tid, $lcode );
		if ( ! empty( $lr_res['ok'] ) ) {
			$cnt       = CP_DB::save_matches( $cid, $lcode, 'result', $lr_res['data']['matches'], true );
			$res_count = $cnt;
			if ( $cnt > 0 ) {
				++$saved_items;
			}
		} else {
			$errors[] = 'results_all: ' . ( $lr_res['error'] ?? 'failed' );
		}

		// 3b. Optional favorite team results (upsert)
		if ( $tid > 0 ) {
			$tr_res = CP_API::fetch_remote_games( 'results', true, $cid, $tid, $lcode );
			if ( ! empty( $tr_res['ok'] ) ) {
				$cnt = CP_DB::save_matches( $cid, $lcode, 'result', $tr_res['data']['matches'], false );
				if ( $cnt > 0 ) {
					$saved_items += ( 0 === $res_count ? 1 : 0 );
					$res_count    = max( $res_count, $cnt );
				}
			} else {
				$errors[] = 'results_team: ' . ( $tr_res['error'] ?? 'failed' );
			}
		}

		$status = 'ok';
		if ( 0 === $saved_items && ! empty( $errors ) ) {
			$status = 'error';
		} elseif ( ! empty( $errors ) ) {
			$status = 'partial';
		}

		CP_DB::record_sync_status( $cid, $lcode, $status, $source, implode( ' | ', $errors ) );
		CP_API::clear_all_caches();

		if ( 'error' === $status && 'retry' !== $source && ! wp_next_scheduled( self::HOOK_RETRY ) ) {
			wp_schedule_single_event( time() + ( 30 * MINUTE_IN_SECONDS ), self::HOOK_RETRY );
		}

		return array(
			'status'         => $status,
			'source'         => $source,
			'competition_id' => $cid,
			'team_id'        => $tid,
			'lang'           => $lcode,
			'standings'      => $stand_count,
			'fixtures'       => $fix_count,
			'results'        => $res_count,
			'errors'         => $errors,
		);
	}

	/**
	 * Imports raw 365Scores JSON objects fetched by admin browser.
	 *
	 * @param array<string, mixed> $payload Keys: standings, fixtures_all, fixtures_team, results_all, results_team.
	 * @param string               $source  Origin label.
	 * @return array<string, mixed>
	 */
	public static function import_raw_payloads( $payload, $source = 'browser' ) {
		$settings = clubpulse_get_settings();
		$cid      = ! empty( $payload['competition_id'] ) ? absint( $payload['competition_id'] ) : absint( $settings['competition_id'] );
		$tid      = isset( $payload['team_id'] ) ? absint( $payload['team_id'] ) : absint( $settings['team_id'] );
		$lcode    = ! empty( $payload['lang'] ) ? CP_I18n::resolve_lang( (string) $payload['lang'] ) : CP_I18n::resolve_lang();

		$stand_count = 0;
		$fix_count   = 0;
		$res_count   = 0;

		if ( ! empty( $payload['standings'] ) && is_array( $payload['standings'] ) ) {
			$norm = CP_API::normalize_standings( $payload['standings'], $tid, $lcode, $cid );
			if ( CP_DB::save_standings( $cid, $lcode, $norm ) ) {
				$stand_count = count( $norm['rows'] );
			}
		}

		if ( ! empty( $payload['fixtures_all'] ) && is_array( $payload['fixtures_all'] ) ) {
			$norm       = CP_API::normalize_games( $payload['fixtures_all'], $tid, $lcode );
			$fix_count += CP_DB::save_matches( $cid, $lcode, 'fixture', $norm['matches'], true );
		}
		if ( ! empty( $payload['fixtures_team'] ) && is_array( $payload['fixtures_team'] ) ) {
			$norm       = CP_API::normalize_games( $payload['fixtures_team'], $tid, $lcode );
			$fix_count += CP_DB::save_matches( $cid, $lcode, 'fixture', $norm['matches'], false );
		}

		if ( ! empty( $payload['results_all'] ) && is_array( $payload['results_all'] ) ) {
			$norm       = CP_API::normalize_games( $payload['results_all'], $tid, $lcode );
			$res_count += CP_DB::save_matches( $cid, $lcode, 'result', $norm['matches'], true );
		}
		if ( ! empty( $payload['results_team'] ) && is_array( $payload['results_team'] ) ) {
			$norm       = CP_API::normalize_games( $payload['results_team'], $tid, $lcode );
			$res_count += CP_DB::save_matches( $cid, $lcode, 'result', $norm['matches'], false );
		}

		if ( 0 === $stand_count && 0 === $fix_count && 0 === $res_count ) {
			return array(
				'status'  => 'error',
				'message' => 'No valid data found to import.',
			);
		}

		CP_DB::record_sync_status( $cid, $lcode, 'ok', $source, '' );
		CP_API::clear_all_caches();

		return array(
			'status'    => 'ok',
			'source'    => $source,
			'lang'      => $lcode,
			'standings' => $stand_count,
			'fixtures'  => $fix_count,
			'results'   => $res_count,
			'message'   => sprintf( 'Saved: %d teams, %d fixtures, %d results.', $stand_count, $fix_count, $res_count ),
		);
	}
}
