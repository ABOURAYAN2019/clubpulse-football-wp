<?php
/**
 * Plugin Name:       ClubPulse Football — Standings, Fixtures & Results
 * Plugin URI:        https://github.com/ABOURAYAN2019/clubpulse-football-wp
 * Description:       Open-source trilingual (AR/FR/EN) football plugin to pick any club or competition, choose MySQL sync or live mode, and generate responsive widgets, blocks, shortcodes, and full pages for any WordPress theme.
 * Version:           1.0.0
 * Requires at least: 6.2
 * Tested up to:      6.8.13
 * Requires PHP:      7.4
 * Author:            ClubPulse Contributors
 * Author URI:        https://github.com/ABOURAYAN2019/clubpulse-football-wp
 * License:           Apache-2.0
 * License URI:       https://www.apache.org/licenses/LICENSE-2.0
 * Text Domain:       clubpulse-football
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'CLUBPULSE_VERSION', '1.0.0' );
define( 'CLUBPULSE_PATH', plugin_dir_path( __FILE__ ) );
define( 'CLUBPULSE_URL', plugin_dir_url( __FILE__ ) );
define( 'CLUBPULSE_OPTION_KEY', 'clubpulse_settings' );
define( 'CLUBPULSE_PAGES_OPTION', 'clubpulse_generated_pages' );

/**
 * Generates a secret token for external cPanel/system Cron calls.
 *
 * @return string
 */
function clubpulse_generate_token() {
	if ( function_exists( 'wp_generate_password' ) ) {
		return wp_generate_password( 28, false, false );
	}
	try {
		return bin2hex( random_bytes( 16 ) );
	} catch ( Exception $e ) {
		return substr( md5( uniqid( 'cp', true ) ), 0, 28 );
	}
}

/**
 * Returns default plugin settings.
 *
 * @return array<string, mixed>
 */
function clubpulse_default_settings() {
	return array(
		'language'         => 'auto',
		'data_source_mode' => 'db_cache',
		'competition_id'   => 7,
		'competition_name' => 'Premier League',
		'team_id'          => 0,
		'team_name'        => '',
		'cache_minutes'    => 15,
		'sync_schedule'    => 'daily',
		'timezone'         => 'auto',
		'theme_mode'       => 'auto',
		'accent_color'     => '#0E7C42',
		'dark_surface'     => '#0B1F15',
		'cron_token'       => '',
	);
}

/**
 * Returns merged plugin settings and ensures a cron token exists.
 *
 * @return array<string, mixed>
 */
function clubpulse_get_settings() {
	$saved    = get_option( CLUBPULSE_OPTION_KEY, array() );
	$defaults = clubpulse_default_settings();
	if ( ! is_array( $saved ) ) {
		$saved = array();
	}
	$merged = wp_parse_args( $saved, $defaults );
	if ( empty( $merged['cron_token'] ) ) {
		$merged['cron_token'] = clubpulse_generate_token();
		update_option( CLUBPULSE_OPTION_KEY, $merged );
	}
	return $merged;
}

/**
 * Resolves effective IANA timezone string.
 *
 * @param string|null $override Optional override.
 * @return string
 */
function clubpulse_resolve_timezone( $override = null ) {
	$tz = $override;
	if ( null === $tz || '' === $tz || 'auto' === $tz ) {
		$settings = clubpulse_get_settings();
		$tz       = (string) ( $settings['timezone'] ?? 'auto' );
	}
	if ( '' === $tz || 'auto' === $tz ) {
		$wp_tz = function_exists( 'wp_timezone_string' ) ? (string) wp_timezone_string() : 'UTC';
		if ( preg_match( '/^[+-]\d/', $wp_tz ) ) {
			return 'UTC';
		}
		$tz = $wp_tz ? $wp_tz : 'UTC';
	}
	try {
		new DateTimeZone( $tz );
		return $tz;
	} catch ( Exception $e ) {
		return 'UTC';
	}
}

require_once CLUBPULSE_PATH . 'includes/class-cp-i18n.php';
require_once CLUBPULSE_PATH . 'includes/class-cp-catalog.php';
require_once CLUBPULSE_PATH . 'includes/class-cp-db.php';
require_once CLUBPULSE_PATH . 'includes/class-cp-api.php';
require_once CLUBPULSE_PATH . 'includes/class-cp-cron.php';
require_once CLUBPULSE_PATH . 'includes/class-cp-renderer.php';
require_once CLUBPULSE_PATH . 'includes/class-cp-widgets.php';
require_once CLUBPULSE_PATH . 'includes/class-cp-shortcodes.php';
require_once CLUBPULSE_PATH . 'includes/class-cp-blocks.php';
require_once CLUBPULSE_PATH . 'includes/class-cp-page-generator.php';
require_once CLUBPULSE_PATH . 'includes/class-cp-admin.php';

/**
 * Enqueue scoped front-end styles and vanilla JS tabs.
 */
function clubpulse_enqueue_assets() {
	$settings = clubpulse_get_settings();
	$accent   = sanitize_hex_color( (string) ( $settings['accent_color'] ?? '#0E7C42' ) ) ?: '#0E7C42';
	$dark     = sanitize_hex_color( (string) ( $settings['dark_surface'] ?? '#0B1F15' ) ) ?: '#0B1F15';

	wp_register_style(
		'clubpulse-style',
		CLUBPULSE_URL . 'assets/css/clubpulse.css',
		array(),
		CLUBPULSE_VERSION
	);
	wp_enqueue_style( 'clubpulse-style' );

	$inline_css = sprintf(
		':root{--cp-accent:%1$s;--cp-pitch-dark:%2$s;}',
		esc_html( $accent ),
		esc_html( $dark )
	);
	wp_add_inline_style( 'clubpulse-style', $inline_css );

	wp_register_script(
		'clubpulse-script',
		CLUBPULSE_URL . 'assets/js/clubpulse.js',
		array(),
		CLUBPULSE_VERSION,
		true
	);
	wp_enqueue_script( 'clubpulse-script' );
}
add_action( 'wp_enqueue_scripts', 'clubpulse_enqueue_assets' );

/**
 * Register classic WordPress widgets.
 */
function clubpulse_register_widgets() {
	register_widget( 'CP_Hub_Widget' );
	register_widget( 'CP_Standings_Widget' );
	register_widget( 'CP_Fixtures_Widget' );
	register_widget( 'CP_Results_Widget' );
}
add_action( 'widgets_init', 'clubpulse_register_widgets' );

/**
 * Register shortcodes and Gutenberg blocks.
 */
function clubpulse_init() {
	CP_Shortcodes::register();
	CP_Blocks::register();
}
add_action( 'init', 'clubpulse_init' );

add_action( 'plugins_loaded', array( 'CP_DB', 'maybe_upgrade' ) );
CP_Cron::init();

if ( is_admin() ) {
	CP_Admin::init();
}

/**
 * Add direct Settings link on Plugins screen.
 *
 * @param array<int, string> $links Action links.
 * @return array<int, string>
 */
function clubpulse_action_links( $links ) {
	$url   = admin_url( 'admin.php?page=clubpulse-settings' );
	$label = CP_I18n::t( 'settings' );
	array_unshift( $links, '<a href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a>' );
	return $links;
}
add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), 'clubpulse_action_links' );

/**
 * Activation: create MySQL tables, seed token, schedule daily cron, perform initial sync.
 */
function clubpulse_activate() {
	$settings = clubpulse_get_settings();
	update_option( CLUBPULSE_OPTION_KEY, $settings );
	CP_DB::install();
	CP_Cron::reschedule( (string) $settings['sync_schedule'] );
	CP_Cron::run_sync( 'activation' );
}
register_activation_hook( __FILE__, 'clubpulse_activate' );

/**
 * Deactivation: unschedule cron hooks and purge transients (preserves MySQL data).
 */
function clubpulse_deactivate() {
	CP_Cron::unschedule_all();
	CP_API::clear_all_caches();
}
register_deactivation_hook( __FILE__, 'clubpulse_deactivate' );
