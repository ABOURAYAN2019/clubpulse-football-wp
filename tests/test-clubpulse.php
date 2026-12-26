<?php
/**
 * Standalone PHP test suite for ClubPulse Football (no WordPress install required).
 * Run with: php tests/test-clubpulse.php
 */

define( 'ABSPATH', __DIR__ . '/' );
define( 'MINUTE_IN_SECONDS', 60 );
define( 'HOUR_IN_SECONDS', 3600 );
define( 'ARRAY_A', 'ARRAY_A' );
define( 'CLUBPULSE_OPTION_KEY', 'clubpulse_settings' );
define( 'CLUBPULSE_PAGES_OPTION', 'clubpulse_generated_pages' );
define( 'CLUBPULSE_VERSION', '1.0.0' );

$GLOBALS['mock_locale']     = 'en_US';
$GLOBALS['mock_options']    = array(
	'clubpulse_settings' => array(
		'language'         => 'auto',
		'data_source_mode' => 'db_cache',
		'competition_id'   => 7,
		'competition_name' => 'Premier League',
		'team_id'          => 104,
		'team_name'        => 'Arsenal',
		'cache_minutes'    => 15,
		'sync_schedule'    => 'daily',
		'timezone'         => 'UTC',
		'theme_mode'       => 'auto',
		'accent_color'     => '#0E7C42',
		'dark_surface'     => '#0B1F15',
		'cron_token'       => 'testsecret999',
	),
);
$GLOBALS['mock_transients'] = array();
$GLOBALS['mock_scheduled']  = array();
$GLOBALS['mock_posts']      = array();
$GLOBALS['mock_next_pid']   = 101;
$GLOBALS['mock_http_calls'] = 0;
$GLOBALS['mock_http_mode']  = 'ok';

class MockWpdb {
	public $prefix = 'wp_';
	public $tables = array();

	public function get_charset_collate() {
		return 'DEFAULT CHARACTER SET utf8mb4';
	}

	public function prepare( $query, ...$args ) {
		foreach ( $args as $arg ) {
			$val   = is_int( $arg ) ? (string) $arg : "'" . addslashes( (string) $arg ) . "'";
			$query = preg_replace( '/%[ds]/', $val, $query, 1 );
		}
		return $query;
	}

	public function delete( $table, $where, $format = null ) {
		if ( empty( $this->tables[ $table ] ) ) {
			return 0;
		}
		$this->tables[ $table ] = array_values(
			array_filter(
				$this->tables[ $table ],
				function ( $row ) use ( $where ) {
					foreach ( $where as $k => $v ) {
						if ( ( $row[ $k ] ?? null ) != $v ) {
							return true;
						}
					}
					return false;
				}
			)
		);
		return 1;
	}

	public function insert( $table, $data ) {
		$this->tables[ $table ][] = $data;
		return 1;
	}

	public function replace( $table, $data ) {
		if ( ! isset( $this->tables[ $table ] ) ) {
			$this->tables[ $table ] = array();
		}
		if ( false !== strpos( $table, 'meta' ) ) {
			$this->tables[ $table ] = array_values(
				array_filter(
					$this->tables[ $table ],
					function ( $r ) use ( $data ) {
						return ! ( ( $r['competition_id'] ?? null ) == $data['competition_id'] && ( $r['lang'] ?? '' ) === ( $data['lang'] ?? '' ) );
					}
				)
			);
		} elseif ( false !== strpos( $table, 'matches' ) ) {
			$this->tables[ $table ] = array_values(
				array_filter(
					$this->tables[ $table ],
					function ( $r ) use ( $data ) {
						return ! (
							( $r['competition_id'] ?? null ) == $data['competition_id'] &&
							( $r['lang'] ?? '' ) === ( $data['lang'] ?? '' ) &&
							( $r['match_id'] ?? null ) == $data['match_id'] &&
							( $r['bucket'] ?? null ) == $data['bucket']
						);
					}
				)
			);
		}
		$this->tables[ $table ][] = $data;
		return 1;
	}

	public function get_row( $query, $output = ARRAY_A ) {
		if ( false !== strpos( $query, 'wp_clubpulse_meta' ) ) {
			preg_match( "/lang = '([^']+)'/", $query, $m );
			preg_match( '/competition_id = (\d+)/', $query, $c );
			$lang = $m[1] ?? '';
			$cid  = (int) ( $c[1] ?? 0 );
			foreach ( $this->tables['wp_clubpulse_meta'] ?? array() as $row ) {
				if ( (int) $row['competition_id'] === $cid && (string) $row['lang'] === $lang ) {
					return $row;
				}
			}
		}
		return null;
	}

	public function get_results( $query, $output = ARRAY_A ) {
		preg_match( "/lang = '([^']+)'/", $query, $lm );
		preg_match( '/competition_id = (\d+)/', $query, $cm );
		$lang = $lm[1] ?? '';
		$cid  = (int) ( $cm[1] ?? 0 );

		if ( false !== strpos( $query, 'wp_clubpulse_standings' ) ) {
			return array_values(
				array_filter(
					$this->tables['wp_clubpulse_standings'] ?? array(),
					function ( $r ) use ( $cid, $lang ) {
						return (int) $r['competition_id'] === $cid && (string) $r['lang'] === $lang;
					}
				)
			);
		}
		if ( false !== strpos( $query, 'wp_clubpulse_matches' ) ) {
			$bucket = false !== strpos( $query, "bucket = 'fixture'" ) ? 'fixture' : 'result';
			$filter_team = 0;
			if ( preg_match( '/home_id = (\d+) OR away_id = (\d+)/', $query, $tm ) ) {
				$filter_team = (int) $tm[1];
			}
			return array_values(
				array_filter(
					$this->tables['wp_clubpulse_matches'] ?? array(),
					function ( $r ) use ( $cid, $lang, $bucket, $filter_team ) {
						if ( (int) $r['competition_id'] !== $cid || (string) $r['lang'] !== $lang || (string) $r['bucket'] !== $bucket ) {
							return false;
						}
						if ( $filter_team > 0 ) {
							return (int) $r['home_id'] === $filter_team || (int) $r['away_id'] === $filter_team;
						}
						return true;
					}
				)
			);
		}
		return array();
	}

	public function get_var( $query ) {
		return count( $this->get_results( $query ) );
	}
}

$GLOBALS['wpdb'] = new MockWpdb();

function clubpulse_get_settings() { return $GLOBALS['mock_options']['clubpulse_settings']; }
function clubpulse_resolve_timezone( $o = null ) { return ( $o && 'auto' !== $o ) ? $o : 'UTC'; }
function get_locale() { return $GLOBALS['mock_locale']; }
function get_option( $k, $d = false ) { return $GLOBALS['mock_options'][ $k ] ?? $d; }
function update_option( $k, $v, $a = false ) { $GLOBALS['mock_options'][ $k ] = $v; return true; }
function delete_option( $k ) { unset( $GLOBALS['mock_options'][ $k ] ); return true; }
function get_transient( $k ) { return $GLOBALS['mock_transients'][ $k ] ?? false; }
function set_transient( $k, $v, $ttl = 0 ) { $GLOBALS['mock_transients'][ $k ] = $v; return true; }
function delete_transient( $k ) { unset( $GLOBALS['mock_transients'][ $k ] ); return true; }
function absint( $v ) { return abs( (int) $v ); }
function sanitize_text_field( $s ) { return trim( strip_tags( (string) $s ) ); }
function sanitize_key( $s ) { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $s ) ); }
function sanitize_hex_color( $c ) { return preg_match( '/^#[0-9a-fA-F]{6}$/', trim( (string) $c ) ) ? trim( (string) $c ) : ''; }
function esc_html( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES, 'UTF-8' ); }
function esc_attr( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES, 'UTF-8' ); }
function esc_url( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES, 'UTF-8' ); }
function add_query_arg( $p, $u ) { return $u . '?' . http_build_query( $p ); }
function wp_json_encode( $d ) { return json_encode( $d ); }
function wp_parse_args( $args, $defaults ) { return array_merge( $defaults, (array) $args ); }
function is_wp_error( $x ) { return $x instanceof Exception; }
function wp_remote_retrieve_response_code( $r ) { return $r['code'] ?? 0; }
function wp_remote_retrieve_body( $r ) { return $r['body'] ?? ''; }
function wp_next_scheduled( $h ) { return $GLOBALS['mock_scheduled'][ $h ] ?? false; }
function wp_schedule_single_event( $ts, $h ) { $GLOBALS['mock_scheduled'][ $h ] = $ts; return true; }
function wp_clear_scheduled_hook( $h ) { unset( $GLOBALS['mock_scheduled'][ $h ] ); }
function wp_schedule_event( $ts, $freq, $h ) { $GLOBALS['mock_scheduled'][ $h ] = $ts; }
function add_filter( ...$a ) {}
function add_action( ...$a ) {}
function register_rest_route( ...$a ) {}
function dbDelta( $sql ) {}

function wp_insert_post( $data, $wp_error = false ) {
	$pid = $GLOBALS['mock_next_pid']++;
	$GLOBALS['mock_posts'][ $pid ] = array_merge( $data, array( 'ID' => $pid ) );
	return $pid;
}
function get_post_status( $pid ) {
	return $GLOBALS['mock_posts'][ $pid ]['post_status'] ?? false;
}
function get_permalink( $pid ) {
	$slug = $GLOBALS['mock_posts'][ $pid ]['post_name'] ?? 'page';
	return 'https://example.org/' . $slug . '/';
}
function get_edit_post_link( $pid, $ctx = '' ) {
	return 'https://example.org/wp-admin/post.php?post=' . $pid . '&action=edit';
}

function wp_remote_get( $url, $args = array() ) {
	++$GLOBALS['mock_http_calls'];
	if ( 'fail503' === $GLOBALS['mock_http_mode'] ) {
		return array( 'code' => 503, 'body' => 'Service Unavailable' );
	}
	if ( false !== strpos( $url, '/search/' ) ) {
		return array(
			'code' => 200,
			'body' => json_encode(
				array(
					'competitions' => array(
						array( 'id' => 5651, 'name' => 'Botola 2', 'countryName' => 'Morocco' ),
					),
					'competitors'  => array(
						array( 'id' => 8207, 'name' => 'Olympique Khouribga', 'mainCompetitionId' => 5651, 'imageVersion' => 3 ),
					),
				)
			),
		);
	}
	if ( false !== strpos( $url, '/standings/' ) ) {
		$is_ar = false !== strpos( $url, 'langId=27' );
		$is_fr = false !== strpos( $url, 'langId=15' );
		$t1    = $is_ar ? 'أرسنال' : 'Arsenal';
		$t2    = $is_ar ? 'ليفربول' : 'Liverpool';
		$cn    = $is_ar ? 'الدوري الإنجليزي الممتاز' : ( $is_fr ? 'Premier League FR' : 'Premier League' );
		return array(
			'code' => 200,
			'body' => json_encode(
				array(
					'competitions' => array( array( 'name' => $cn ) ),
					'standings'    => array(
						array(
							'destinationGroups' => array(
								array( 'num' => 1, 'name' => $is_ar ? 'دوري الأبطال' : 'Champions League', 'color' => '#0E7C42' ),
							),
							'rows'              => array(
								array( 'position' => 1, 'gamePlayed' => 20, 'gamesWon' => 14, 'gamesEven' => 4, 'gamesLost' => 2, 'for' => 42, 'against' => 18, 'ratio' => 24, 'points' => 46, 'recentForm' => array( 1, 1, 2, 1, 0 ), 'destinationNum' => 1, 'competitor' => array( 'id' => 104, 'name' => $t1, 'imageVersion' => 2 ) ),
								array( 'position' => 2, 'gamePlayed' => 20, 'gamesWon' => 13, 'gamesEven' => 4, 'gamesLost' => 3, 'for' => 39, 'against' => 21, 'ratio' => 18, 'points' => 43, 'recentForm' => array( 1, 0, 1, 1, 2 ), 'destinationNum' => 1, 'competitor' => array( 'id' => 108, 'name' => $t2, 'imageVersion' => 2 ) ),
							),
						),
					),
				)
			),
		);
	}
	$is_ar = false !== strpos( $url, 'langId=27' );
	$is_fr = false !== strpos( $url, 'langId=15' );
	return array(
		'code' => 200,
		'body' => json_encode(
			array(
				'games' => array(
					array(
						'id'                     => 777001,
						'competitionDisplayName' => $is_ar ? 'الدوري الإنجليزي' : 'Premier League',
						'roundNum'               => 20,
						'roundName'              => $is_ar ? 'الجولة' : ( $is_fr ? 'Journée' : 'Round' ),
						'startTime'              => '2026-12-26T15:00:00+00:00',
						'statusGroup'            => 4,
						'statusText'             => $is_ar ? 'انتهت' : ( $is_fr ? 'Terminé' : 'Ended' ),
						'homeCompetitor'         => array( 'id' => 104, 'name' => $is_ar ? 'أرسنال' : 'Arsenal', 'score' => 3, 'isWinner' => true ),
						'awayCompetitor'         => array( 'id' => 108, 'name' => $is_ar ? 'ليفربول' : 'Liverpool', 'score' => 1, 'isWinner' => false ),
					),
				),
			)
		),
	);
}

$plugin = dirname( __DIR__ ) . '/clubpulse-football/';
require_once $plugin . 'includes/class-cp-i18n.php';
require_once $plugin . 'includes/class-cp-catalog.php';
require_once $plugin . 'includes/class-cp-db.php';
require_once $plugin . 'includes/class-cp-api.php';
require_once $plugin . 'includes/class-cp-cron.php';
require_once $plugin . 'includes/class-cp-renderer.php';
require_once $plugin . 'includes/class-cp-page-generator.php';

function assert_eq( $actual, $expected, $label ) {
	if ( $actual !== $expected ) {
		fwrite( STDERR, "FAIL [$label]: expected " . json_encode( $expected ) . ' got ' . json_encode( $actual ) . "\n" );
		exit( 1 );
	}
	echo "PASS [$label]\n";
}

function assert_contains( $haystack, $needle, $label ) {
	if ( false === strpos( (string) $haystack, (string) $needle ) ) {
		fwrite( STDERR, "FAIL [$label]: needle " . json_encode( $needle ) . " not found\n" );
		exit( 1 );
	}
	echo "PASS [$label]\n";
}

// 1. i18n resolution & verified 365Scores langId map
$GLOBALS['mock_locale'] = 'ar_MA';
assert_eq( CP_I18n::resolve_lang(), 'ar', 'i18n_auto_ar_locale' );
assert_eq( CP_I18n::api_lang_id(), 27, 'i18n_ar_lang_id' );
assert_eq( CP_I18n::dir_attr(), 'rtl', 'i18n_ar_rtl' );

$GLOBALS['mock_locale'] = 'fr_FR';
assert_eq( CP_I18n::resolve_lang(), 'fr', 'i18n_auto_fr_locale' );
assert_eq( CP_I18n::api_lang_id(), 15, 'i18n_fr_lang_id' );
assert_eq( CP_I18n::dir_attr(), 'ltr', 'i18n_fr_ltr' );

$GLOBALS['mock_locale'] = 'en_GB';
assert_eq( CP_I18n::resolve_lang(), 'en', 'i18n_auto_en_locale' );
assert_eq( CP_I18n::api_lang_id(), 1, 'i18n_en_lang_id' );
assert_eq( CP_I18n::dir_attr(), 'ltr', 'i18n_en_ltr' );

// 2. Curated catalog & search / team normalizer
assert_eq( count( CP_Catalog::curated_competitions() ), 17, 'catalog_curated_count' );
assert_eq( CP_Catalog::get_curated_name( 5651, 'ar' ), 'البطولة الاحترافية - القسم الثاني', 'catalog_botola2_ar' );
$sr = CP_Catalog::search_remote( 'Botola', 'en' );
assert_eq( $sr['competitions'][0]['id'], 5651, 'catalog_search_comp' );
assert_eq( $sr['teams'][0]['id'], 8207, 'catalog_search_team' );
$tl = CP_Catalog::fetch_competition_teams( 7, 'en' );
assert_eq( count( $tl['teams'] ), 2, 'catalog_fetch_teams' );

// 3. DB-First sync & multi-language isolation (EN & AR coexist without collision)
$GLOBALS['mock_options']['clubpulse_settings']['language'] = 'en';
$r_en = CP_Cron::run_sync( 'cron' );
assert_eq( $r_en['status'], 'ok', 'sync_en_ok' );
assert_eq( CP_DB::get_counts( 7, 'en' )['standings'], 2, 'db_en_standings_2' );

$GLOBALS['mock_options']['clubpulse_settings']['language'] = 'ar';
$r_ar = CP_Cron::run_sync( 'cron' );
assert_eq( $r_ar['status'], 'ok', 'sync_ar_ok' );
assert_eq( CP_DB::get_counts( 7, 'ar' )['standings'], 2, 'db_ar_standings_2' );
assert_eq( CP_DB::get_counts( 7, 'en' )['standings'], 2, 'db_en_isolated_from_ar' );

// 4. Front-end DB-cache mode reads with ZERO outbound HTTP calls
CP_API::clear_all_caches();
$calls_before = $GLOBALS['mock_http_calls'];
$fe_ar        = CP_API::get_standings( 7, 104, 'ar' );
assert_eq( $GLOBALS['mock_http_calls'], $calls_before, 'frontend_zero_http_calls' );
assert_eq( $fe_ar['favorite_row']['team_name'], 'أرسنال', 'frontend_ar_favorite' );

// Dynamic favorite switch WITHOUT re-syncing!
$fe_switched = CP_API::get_standings( 7, 108, 'ar' );
assert_eq( $fe_switched['favorite_row']['team_name'], 'ليفربول', 'dynamic_favorite_switch' );

// 5. HTTP 503 outage preserves DB rows & schedules retry
$GLOBALS['mock_http_mode'] = 'fail503';
$r_err                     = CP_Cron::run_sync( 'cron' );
assert_eq( $r_err['status'], 'error', 'outage_error_status' );
assert_eq( CP_DB::get_counts( 7, 'ar' )['standings'], 2, 'outage_preserves_db' );
assert_eq( ! empty( wp_next_scheduled( CP_Cron::HOOK_RETRY ) ), true, 'outage_schedules_retry' );

// 6. Direct Live mode + transient hit + 503 MySQL fallback
$GLOBALS['mock_options']['clubpulse_settings']['data_source_mode'] = 'direct_live';
$GLOBALS['mock_http_mode']                                         = 'ok';
CP_API::clear_all_caches();
$c0        = $GLOBALS['mock_http_calls'];
$live_res  = CP_API::get_standings( 7, 104, 'en' );
assert_eq( $GLOBALS['mock_http_calls'] - $c0, 1, 'direct_live_fetch' );
assert_eq( $live_res['source'], 'direct_live', 'direct_live_source_tag' );
$c1 = $GLOBALS['mock_http_calls'];
CP_API::get_standings( 7, 104, 'en' );
assert_eq( $GLOBALS['mock_http_calls'], $c1, 'direct_live_transient_hit' );

CP_API::clear_all_caches();
$GLOBALS['mock_http_mode'] = 'fail503';
$fallback                  = CP_API::get_standings( 7, 104, 'en' );
assert_eq( $fallback['ok'], true, 'direct_live_503_fallback_ok' );
assert_eq( $fallback['is_stale'], true, 'direct_live_503_stale_flag' );

// 7. Browser import fallback
$GLOBALS['mock_options']['clubpulse_settings']['data_source_mode'] = 'db_cache';
$imp = CP_Cron::import_raw_payloads(
	array(
		'competition_id' => 7,
		'team_id'        => 104,
		'lang'           => 'fr',
		'standings'      => array(
			'competitions' => array( array( 'name' => 'Premier League FR' ) ),
			'standings'    => array(
				array(
					'rows' => array(
						array( 'position' => 1, 'gamePlayed' => 21, 'gamesWon' => 15, 'gamesEven' => 4, 'gamesLost' => 2, 'for' => 45, 'against' => 18, 'ratio' => 27, 'points' => 49, 'recentForm' => array( 1, 1, 1, 2, 1 ), 'competitor' => array( 'id' => 104, 'name' => 'Arsenal', 'imageVersion' => 2 ) ),
					),
				),
			),
		),
	),
	'browser'
);
assert_eq( $imp['status'], 'ok', 'browser_import_ok' );
assert_eq( CP_API::get_standings( 7, 104, 'fr' )['favorite_row']['points'], 49, 'browser_import_fr_persisted' );

// 8. RTL (AR) & LTR (EN) rendering checks (BiDi score order, dir=ltr GD, SVG form, league mode team_id=0)
$html_ar = CP_Renderer::render_results( array( 'lang' => 'ar', 'team_id' => 104, 'competition_id' => 7, 'theme' => 'light' ) );
assert_contains( $html_ar, 'dir="rtl"', 'render_ar_rtl' );
assert_contains( $html_ar, 'cp-score-box" dir="rtl"><span>3</span><span class="cp-score-sep">-</span><span>1</span>', 'render_ar_bidi_score_order' );
assert_contains( $html_ar, 'cp-theme-light', 'render_light_theme_class' );

$html_en_stand = CP_Renderer::render_standings( array( 'lang' => 'en', 'team_id' => 0, 'competition_id' => 7, 'mode' => 'full', 'theme' => 'dark' ) );
assert_contains( $html_en_stand, 'dir="ltr"', 'render_en_ltr' );
assert_contains( $html_en_stand, 'cp-hero-league', 'render_league_mode_hero' );
assert_contains( $html_en_stand, 'cp-theme-dark', 'render_dark_theme_class' );
assert_contains( $html_en_stand, '<span class="cp-num" dir="ltr">+24</span>', 'render_signed_gd_ltr' );
assert_contains( $html_en_stand, '<svg ', 'render_svg_form_icons' );

// 9. Page Generator creation & duplicate prevention across AR/FR/EN
$pg1 = CP_Page_Generator::create_page( 'hub', 'publish', 'fr' );
assert_eq( $pg1['ok'], true, 'page_gen_ok' );
assert_eq( $pg1['created'], true, 'page_gen_created' );
$pg2 = CP_Page_Generator::create_page( 'hub', 'publish', 'fr' );
assert_eq( $pg2['created'], false, 'page_gen_prevents_duplicate' );
assert_eq( $pg2['page_id'], $pg1['page_id'], 'page_gen_same_id' );

// 10. maybe_upgrade() schema check
$GLOBALS['mock_options']['clubpulse_db_version'] = '0.9.0';
$GLOBALS['mock_scheduled']                       = array();
CP_DB::maybe_upgrade();
assert_eq( get_option( CP_DB::SCHEMA_OPTION ), '1.0.0', 'maybe_upgrade_bumps_version' );
assert_eq( ! empty( wp_next_scheduled( CP_Cron::HOOK_SCHEDULED ) ), true, 'maybe_upgrade_schedules_cron' );

echo "\nALL CLUBPULSE TESTS PASSED!\n";
