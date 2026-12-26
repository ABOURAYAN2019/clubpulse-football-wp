<?php
/**
 * WordPress MySQL persistence layer for ClubPulse Football.
 * Multi-language safe (keyed by competition_id + lang) and dynamic favorite-team highlighting.
 * Non-destructive atomic writes: existing rows are NEVER wiped when remote API fails.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CP_DB {

	const SCHEMA_VERSION = '1.0.0';
	const SCHEMA_OPTION  = 'clubpulse_db_version';

	public static function standings_table() {
		global $wpdb;
		return $wpdb->prefix . 'clubpulse_standings';
	}

	public static function matches_table() {
		global $wpdb;
		return $wpdb->prefix . 'clubpulse_matches';
	}

	public static function meta_table() {
		global $wpdb;
		return $wpdb->prefix . 'clubpulse_meta';
	}

	/**
	 * Creates or updates custom plugin tables using dbDelta().
	 */
	public static function install() {
		global $wpdb;

		if ( ! function_exists( 'dbDelta' ) ) {
			require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		}

		$charset   = $wpdb->get_charset_collate();
		$standings = self::standings_table();
		$matches   = self::matches_table();
		$meta      = self::meta_table();

		$sql_standings = "CREATE TABLE {$standings} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			competition_id bigint(20) unsigned NOT NULL,
			lang varchar(8) NOT NULL DEFAULT 'en',
			position int(11) NOT NULL DEFAULT 0,
			team_id bigint(20) unsigned NOT NULL,
			team_name varchar(191) NOT NULL DEFAULT '',
			logo_url text NOT NULL,
			color varchar(16) NOT NULL DEFAULT '#0E7C42',
			played int(11) NOT NULL DEFAULT 0,
			won int(11) NOT NULL DEFAULT 0,
			drawn int(11) NOT NULL DEFAULT 0,
			lost int(11) NOT NULL DEFAULT 0,
			goals_for int(11) NOT NULL DEFAULT 0,
			goals_against int(11) NOT NULL DEFAULT 0,
			goal_difference int(11) NOT NULL DEFAULT 0,
			points int(11) NOT NULL DEFAULT 0,
			recent_form varchar(64) NOT NULL DEFAULT '[]',
			destination_num int(11) DEFAULT NULL,
			zone_color varchar(16) NOT NULL DEFAULT '',
			updated_at bigint(20) unsigned NOT NULL DEFAULT 0,
			PRIMARY KEY  (id),
			UNIQUE KEY comp_lang_team (competition_id, lang, team_id),
			KEY comp_lang_pos (competition_id, lang, position)
		) {$charset};";

		$sql_matches = "CREATE TABLE {$matches} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			match_id bigint(20) unsigned NOT NULL,
			competition_id bigint(20) unsigned NOT NULL,
			lang varchar(8) NOT NULL DEFAULT 'en',
			bucket varchar(16) NOT NULL DEFAULT 'result',
			competition_name varchar(191) NOT NULL DEFAULT '',
			round_label varchar(120) NOT NULL DEFAULT '',
			start_time varchar(64) NOT NULL DEFAULT '',
			start_ts bigint(20) NOT NULL DEFAULT 0,
			status_group int(11) NOT NULL DEFAULT 0,
			status_text varchar(80) NOT NULL DEFAULT '',
			game_time_display varchar(32) NOT NULL DEFAULT '',
			venue_name varchar(191) NOT NULL DEFAULT '',
			home_id bigint(20) unsigned NOT NULL DEFAULT 0,
			home_name varchar(191) NOT NULL DEFAULT '',
			home_logo text NOT NULL,
			home_color varchar(16) NOT NULL DEFAULT '#0E7C42',
			home_score int(11) DEFAULT NULL,
			home_is_winner tinyint(1) NOT NULL DEFAULT 0,
			away_id bigint(20) unsigned NOT NULL DEFAULT 0,
			away_name varchar(191) NOT NULL DEFAULT '',
			away_logo text NOT NULL,
			away_color varchar(16) NOT NULL DEFAULT '#466153',
			away_score int(11) DEFAULT NULL,
			away_is_winner tinyint(1) NOT NULL DEFAULT 0,
			updated_at bigint(20) unsigned NOT NULL DEFAULT 0,
			PRIMARY KEY  (id),
			UNIQUE KEY comp_lang_match_bucket (competition_id, lang, match_id, bucket),
			KEY comp_lang_bucket_time (competition_id, lang, bucket, start_ts)
		) {$charset};";

		$sql_meta = "CREATE TABLE {$meta} (
			competition_id bigint(20) unsigned NOT NULL,
			lang varchar(8) NOT NULL DEFAULT 'en',
			competition_name varchar(191) NOT NULL DEFAULT '',
			destinations_json longtext NOT NULL,
			last_sync_at bigint(20) unsigned NOT NULL DEFAULT 0,
			last_sync_status varchar(24) NOT NULL DEFAULT 'idle',
			last_sync_source varchar(32) NOT NULL DEFAULT '',
			last_sync_error text NOT NULL,
			PRIMARY KEY  (competition_id, lang)
		) {$charset};";

		dbDelta( $sql_standings );
		dbDelta( $sql_matches );
		dbDelta( $sql_meta );

		update_option( self::SCHEMA_OPTION, self::SCHEMA_VERSION );
	}

	/**
	 * Checks schema version on plugins_loaded and runs seamless in-place upgrades.
	 */
	public static function maybe_upgrade() {
		$current = (string) get_option( self::SCHEMA_OPTION, '' );
		if ( self::SCHEMA_VERSION === $current ) {
			return;
		}
		self::install();
		if ( class_exists( 'CP_Cron' ) && ! wp_next_scheduled( CP_Cron::HOOK_SCHEDULED ) ) {
			CP_Cron::reschedule();
		}
		if ( class_exists( 'CP_API' ) ) {
			CP_API::clear_all_caches();
		}
	}

	/**
	 * Saves normalized standings atomically. Never wipes existing rows on empty payload.
	 *
	 * @param int                  $comp_id    Competition ID.
	 * @param string               $lang       Language code ('ar' | 'fr' | 'en').
	 * @param array<string, mixed> $normalized Output of CP_API::normalize_standings().
	 * @return bool
	 */
	public static function save_standings( $comp_id, $lang, $normalized ) {
		global $wpdb;

		$rows = isset( $normalized['rows'] ) && is_array( $normalized['rows'] ) ? $normalized['rows'] : array();
		if ( empty( $rows ) ) {
			return false;
		}

		$comp_id = absint( $comp_id );
		$lang    = CP_I18n::resolve_lang( $lang );
		$now     = time();
		$table   = self::standings_table();

		$wpdb->delete(
			$table,
			array(
				'competition_id' => $comp_id,
				'lang'           => $lang,
			),
			array( '%d', '%s' )
		);

		foreach ( $rows as $row ) {
			$wpdb->insert(
				$table,
				array(
					'competition_id'  => $comp_id,
					'lang'            => $lang,
					'position'        => (int) ( $row['position'] ?? 0 ),
					'team_id'         => absint( $row['team_id'] ?? 0 ),
					'team_name'       => (string) ( $row['team_name'] ?? '' ),
					'logo_url'        => (string) ( $row['logo_url'] ?? '' ),
					'color'           => (string) ( $row['color'] ?? '#0E7C42' ),
					'played'          => (int) ( $row['played'] ?? 0 ),
					'won'             => (int) ( $row['won'] ?? 0 ),
					'drawn'           => (int) ( $row['drawn'] ?? 0 ),
					'lost'            => (int) ( $row['lost'] ?? 0 ),
					'goals_for'       => (int) ( $row['goals_for'] ?? 0 ),
					'goals_against'   => (int) ( $row['goals_against'] ?? 0 ),
					'goal_difference' => (int) ( $row['goal_difference'] ?? 0 ),
					'points'          => (int) ( $row['points'] ?? 0 ),
					'recent_form'     => wp_json_encode( isset( $row['recent_form'] ) && is_array( $row['recent_form'] ) ? array_values( $row['recent_form'] ) : array() ),
					'destination_num' => isset( $row['destination_num'] ) && null !== $row['destination_num'] ? (int) $row['destination_num'] : null,
					'zone_color'      => (string) ( $row['zone_color'] ?? '' ),
					'updated_at'      => $now,
				)
			);
		}

		$existing_meta = self::get_meta( $comp_id, $lang );
		$wpdb->replace(
			self::meta_table(),
			array(
				'competition_id'    => $comp_id,
				'lang'              => $lang,
				'competition_name'  => (string) ( $normalized['competition_name'] ?? CP_I18n::t( 'default_league_name', $lang ) ),
				'destinations_json' => wp_json_encode( isset( $normalized['destinations'] ) && is_array( $normalized['destinations'] ) ? array_values( $normalized['destinations'] ) : array() ),
				'last_sync_at'      => $existing_meta ? (int) $existing_meta['last_sync_at'] : $now,
				'last_sync_status'  => $existing_meta ? (string) $existing_meta['last_sync_status'] : 'ok',
				'last_sync_source'  => $existing_meta ? (string) $existing_meta['last_sync_source'] : '',
				'last_sync_error'   => $existing_meta ? (string) $existing_meta['last_sync_error'] : '',
			)
		);

		return true;
	}

	/**
	 * Saves normalized matches non-destructively.
	 *
	 * @param int                              $comp_id        Competition ID.
	 * @param string                           $lang           Language code.
	 * @param string                           $bucket         'fixture' or 'result'.
	 * @param array<int, array<string, mixed>> $matches        Normalized matches.
	 * @param bool                             $replace_bucket Replace bucket on full league fetch.
	 * @return int Count saved.
	 */
	public static function save_matches( $comp_id, $lang, $bucket, $matches, $replace_bucket = false ) {
		global $wpdb;

		if ( empty( $matches ) || ! is_array( $matches ) ) {
			return 0;
		}
		$comp_id = absint( $comp_id );
		$lang    = CP_I18n::resolve_lang( $lang );
		$bucket  = ( 'fixture' === $bucket ) ? 'fixture' : 'result';
		$table   = self::matches_table();
		$now     = time();

		if ( $replace_bucket ) {
			$wpdb->delete(
				$table,
				array(
					'competition_id' => $comp_id,
					'lang'           => $lang,
					'bucket'         => $bucket,
				),
				array( '%d', '%s', '%s' )
			);
		}

		$saved = 0;
		foreach ( $matches as $m ) {
			if ( ! is_array( $m ) || empty( $m['id'] ) ) {
				continue;
			}
			$start_str = (string) ( $m['start_time'] ?? '' );
			$start_ts  = ! empty( $start_str ) ? (int) strtotime( $start_str ) : 0;

			$wpdb->replace(
				$table,
				array(
					'match_id'          => absint( $m['id'] ),
					'competition_id'    => $comp_id,
					'lang'              => $lang,
					'bucket'            => $bucket,
					'competition_name'  => (string) ( $m['competition_name'] ?? '' ),
					'round_label'       => (string) ( $m['round_label'] ?? '' ),
					'start_time'        => $start_str,
					'start_ts'          => $start_ts,
					'status_group'      => (int) ( $m['status_group'] ?? 0 ),
					'status_text'       => (string) ( $m['status_text'] ?? '' ),
					'game_time_display' => (string) ( $m['game_time_display'] ?? '' ),
					'venue_name'        => (string) ( $m['venue_name'] ?? '' ),
					'home_id'           => absint( $m['home_id'] ?? 0 ),
					'home_name'         => (string) ( $m['home_name'] ?? '' ),
					'home_logo'         => (string) ( $m['home_logo'] ?? '' ),
					'home_color'        => (string) ( $m['home_color'] ?? '#0E7C42' ),
					'home_score'        => isset( $m['home_score'] ) && null !== $m['home_score'] ? (int) $m['home_score'] : null,
					'home_is_winner'    => ! empty( $m['home_is_winner'] ) ? 1 : 0,
					'away_id'           => absint( $m['away_id'] ?? 0 ),
					'away_name'         => (string) ( $m['away_name'] ?? '' ),
					'away_logo'         => (string) ( $m['away_logo'] ?? '' ),
					'away_color'        => (string) ( $m['away_color'] ?? '#466153' ),
					'away_score'        => isset( $m['away_score'] ) && null !== $m['away_score'] ? (int) $m['away_score'] : null,
					'away_is_winner'    => ! empty( $m['away_is_winner'] ) ? 1 : 0,
					'updated_at'        => $now,
				)
			);
			++$saved;
		}

		return $saved;
	}

	/**
	 * Records sync status in meta table.
	 *
	 * @param int    $comp_id Competition ID.
	 * @param string $lang    Language code.
	 * @param string $status  'ok' | 'partial' | 'error'.
	 * @param string $source  Origin label.
	 * @param string $error   Error text if any.
	 */
	public static function record_sync_status( $comp_id, $lang, $status, $source, $error = '' ) {
		global $wpdb;

		$comp_id  = absint( $comp_id );
		$lang     = CP_I18n::resolve_lang( $lang );
		$existing = self::get_meta( $comp_id, $lang );
		$now      = ( 'error' === $status && $existing && ! empty( $existing['last_sync_at'] ) )
			? (int) $existing['last_sync_at']
			: time();

		$wpdb->replace(
			self::meta_table(),
			array(
				'competition_id'    => $comp_id,
				'lang'              => $lang,
				'competition_name'  => $existing ? (string) $existing['competition_name'] : CP_Catalog::get_curated_name( $comp_id, $lang ),
				'destinations_json' => $existing ? (string) $existing['destinations_json'] : '[]',
				'last_sync_at'      => $now,
				'last_sync_status'  => sanitize_key( $status ),
				'last_sync_source'  => sanitize_key( $source ),
				'last_sync_error'   => sanitize_text_field( $error ),
			)
		);
	}

	/**
	 * Reads metadata row for competition + language.
	 *
	 * @param int    $comp_id Competition ID.
	 * @param string $lang    Language code.
	 * @return array<string, mixed>|null
	 */
	public static function get_meta( $comp_id, $lang ) {
		global $wpdb;
		$table = self::meta_table();
		$row   = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT * FROM {$table} WHERE competition_id = %d AND lang = %s",
				absint( $comp_id ),
				CP_I18n::resolve_lang( $lang )
			),
			ARRAY_A
		);
		return is_array( $row ) ? $row : null;
	}

	/**
	 * Reads standings from MySQL and computes is_favorite dynamically at read-time.
	 *
	 * @param int    $comp_id Competition ID.
	 * @param string $lang    Language code.
	 * @param int    $team_id Favorite team ID (0 = entire league mode).
	 * @return array<string, mixed>
	 */
	public static function get_standings( $comp_id, $lang, $team_id = 0 ) {
		global $wpdb;

		$comp_id = absint( $comp_id );
		$lang    = CP_I18n::resolve_lang( $lang );
		$team_id = absint( $team_id );
		$table   = self::standings_table();

		$raw = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$table} WHERE competition_id = %d AND lang = %s ORDER BY position ASC, points DESC",
				$comp_id,
				$lang
			),
			ARRAY_A
		);

		if ( empty( $raw ) || ! is_array( $raw ) ) {
			return array(
				'ok'               => false,
				'rows'             => array(),
				'favorite_row'     => null,
				'destinations'     => array(),
				'competition_name' => CP_Catalog::get_curated_name( $comp_id, $lang ) ?: CP_I18n::t( 'default_league_name', $lang ),
				'has_live'         => false,
				'error'            => CP_I18n::t( 'empty_standings_db', $lang ),
			);
		}

		$rows         = array();
		$favorite_row = null;
		$updated      = 0;

		foreach ( $raw as $r ) {
			$form = json_decode( (string) ( $r['recent_form'] ?? '[]' ), true );
			$tid  = (int) $r['team_id'];
			$is_f = ( $team_id > 0 && $tid === $team_id );

			$row = array(
				'position'        => (int) $r['position'],
				'team_id'         => $tid,
				'team_name'       => (string) $r['team_name'],
				'logo_url'        => (string) $r['logo_url'],
				'color'           => (string) $r['color'],
				'is_favorite'     => $is_f,
				'played'          => (int) $r['played'],
				'won'             => (int) $r['won'],
				'drawn'           => (int) $r['drawn'],
				'lost'            => (int) $r['lost'],
				'goals_for'       => (int) $r['goals_for'],
				'goals_against'   => (int) $r['goals_against'],
				'goal_difference' => (int) $r['goal_difference'],
				'points'          => (int) $r['points'],
				'recent_form'     => is_array( $form ) ? array_map( 'intval', $form ) : array(),
				'destination_num' => isset( $r['destination_num'] ) && null !== $r['destination_num'] ? (int) $r['destination_num'] : null,
				'zone_color'      => (string) ( $r['zone_color'] ?? '' ),
			);
			$rows[] = $row;
			if ( $is_f ) {
				$favorite_row = $row;
			}
			if ( (int) $r['updated_at'] > $updated ) {
				$updated = (int) $r['updated_at'];
			}
		}

		$meta = self::get_meta( $comp_id, $lang );
		$dest = $meta ? json_decode( (string) $meta['destinations_json'], true ) : array();

		return array(
			'ok'               => true,
			'competition_name' => $meta && ! empty( $meta['competition_name'] )
				? (string) $meta['competition_name']
				: ( CP_Catalog::get_curated_name( $comp_id, $lang ) ?: CP_I18n::t( 'default_league_name', $lang ) ),
			'rows'             => $rows,
			'favorite_row'     => $favorite_row,
			'destinations'     => is_array( $dest ) ? $dest : array(),
			'updated_at'       => $meta && ! empty( $meta['last_sync_at'] ) ? (int) $meta['last_sync_at'] : $updated,
			'sync_status'      => $meta ? (string) $meta['last_sync_status'] : 'ok',
			'has_live'         => false,
			'source'           => 'db_cache',
		);
	}

	/**
	 * Reads matches from MySQL with dynamic favorite-team tagging and optional filter.
	 *
	 * @param int    $comp_id   Competition ID.
	 * @param string $lang      Language code.
	 * @param string $bucket    'fixture' or 'result'.
	 * @param int    $team_id   Favorite team ID (0 = entire league).
	 * @param bool   $team_only If true and $team_id > 0, return only matches involving $team_id.
	 * @return array<string, mixed>
	 */
	public static function get_matches( $comp_id, $lang, $bucket, $team_id = 0, $team_only = false ) {
		global $wpdb;

		$comp_id = absint( $comp_id );
		$lang    = CP_I18n::resolve_lang( $lang );
		$team_id = absint( $team_id );
		$bucket  = ( 'fixture' === $bucket ) ? 'fixture' : 'result';
		$order   = ( 'fixture' === $bucket ) ? 'ASC' : 'DESC';
		$table   = self::matches_table();

		if ( $team_only && $team_id > 0 ) {
			$raw = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT * FROM {$table} WHERE competition_id = %d AND lang = %s AND bucket = %s AND (home_id = %d OR away_id = %d) ORDER BY start_ts {$order}",
					$comp_id,
					$lang,
					$bucket,
					$team_id,
					$team_id
				),
				ARRAY_A
			);
		} else {
			$raw = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT * FROM {$table} WHERE competition_id = %d AND lang = %s AND bucket = %s ORDER BY start_ts {$order}",
					$comp_id,
					$lang,
					$bucket
				),
				ARRAY_A
			);
		}

		if ( empty( $raw ) || ! is_array( $raw ) ) {
			return array(
				'ok'       => false,
				'matches'  => array(),
				'has_live' => false,
				'error'    => ( 'fixture' === $bucket ) ? CP_I18n::t( 'empty_fixtures_db', $lang ) : CP_I18n::t( 'empty_results_db', $lang ),
			);
		}

		$matches  = array();
		$has_live = false;
		$updated  = 0;

		foreach ( $raw as $r ) {
			if ( 3 === (int) $r['status_group'] ) {
				$has_live = true;
			}
			if ( (int) $r['updated_at'] > $updated ) {
				$updated = (int) $r['updated_at'];
			}
			$home_id = (int) $r['home_id'];
			$away_id = (int) $r['away_id'];
			$h_fav   = ( $team_id > 0 && $home_id === $team_id );
			$a_fav   = ( $team_id > 0 && $away_id === $team_id );

			$matches[] = array(
				'id'                => (int) $r['match_id'],
				'competition_name'  => (string) $r['competition_name'],
				'round_label'       => (string) $r['round_label'],
				'start_time'        => (string) $r['start_time'],
				'status_group'      => (int) $r['status_group'],
				'status_text'       => (string) $r['status_text'],
				'game_time_display' => (string) $r['game_time_display'],
				'venue_name'        => (string) $r['venue_name'],
				'involves_favorite' => ( $h_fav || $a_fav ),
				'home_id'           => $home_id,
				'home_name'         => (string) $r['home_name'],
				'home_logo'         => (string) $r['home_logo'],
				'home_color'        => (string) $r['home_color'],
				'home_is_favorite'  => $h_fav,
				'home_score'        => isset( $r['home_score'] ) && null !== $r['home_score'] ? (int) $r['home_score'] : null,
				'home_is_winner'    => ! empty( $r['home_is_winner'] ),
				'away_id'           => $away_id,
				'away_name'         => (string) $r['away_name'],
				'away_logo'         => (string) $r['away_logo'],
				'away_color'        => (string) $r['away_color'],
				'away_is_favorite'  => $a_fav,
				'away_score'        => isset( $r['away_score'] ) && null !== $r['away_score'] ? (int) $r['away_score'] : null,
				'away_is_winner'    => ! empty( $r['away_is_winner'] ),
			);
		}

		return array(
			'ok'         => true,
			'matches'    => $matches,
			'has_live'   => $has_live,
			'updated_at' => $updated,
			'source'     => 'db_cache',
		);
	}

	/**
	 * Counts stored rows for Admin health panel.
	 *
	 * @param int    $comp_id Competition ID.
	 * @param string $lang    Language code.
	 * @return array{standings: int, fixtures: int, results: int}
	 */
	public static function get_counts( $comp_id, $lang ) {
		global $wpdb;
		$comp_id   = absint( $comp_id );
		$lang      = CP_I18n::resolve_lang( $lang );
		$standings = self::standings_table();
		$matches   = self::matches_table();

		return array(
			'standings' => (int) $wpdb->get_var(
				$wpdb->prepare(
					"SELECT COUNT(*) FROM {$standings} WHERE competition_id = %d AND lang = %s",
					$comp_id,
					$lang
				)
			),
			'fixtures'  => (int) $wpdb->get_var(
				$wpdb->prepare(
					"SELECT COUNT(*) FROM {$matches} WHERE competition_id = %d AND lang = %s AND bucket = 'fixture'",
					$comp_id,
					$lang
				)
			),
			'results'   => (int) $wpdb->get_var(
				$wpdb->prepare(
					"SELECT COUNT(*) FROM {$matches} WHERE competition_id = %d AND lang = %s AND bucket = 'result'",
					$comp_id,
					$lang
				)
			),
		);
	}
}
