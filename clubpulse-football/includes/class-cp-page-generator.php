<?php
/**
 * One-click WordPress Page Generator for Match Center, Standings, Fixtures & Results.
 * Prevents duplicates by storing generated page IDs in clubpulse_generated_pages.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CP_Page_Generator {

	/**
	 * Returns supported page templates and shortcodes tailored to active club/language.
	 *
	 * @param string|null $lang Optional language code.
	 * @return array<string, array<string, string>>
	 */
	public static function templates( $lang = null ) {
		$code      = CP_I18n::resolve_lang( $lang );
		$settings  = clubpulse_get_settings();
		$team_id   = absint( $settings['team_id'] ?? 0 );
		$team_only = $team_id > 0 ? '1' : '0';

		return array(
			'hub'       => array(
				'slug'      => 'match-center',
				'title'     => CP_I18n::t( 'page_title_hub', $code ),
				'desc'      => CP_I18n::t( 'page_desc_hub', $code ),
				'shortcode' => sprintf( '[clubpulse_hub default_tab="standings" standings_limit="10" matches_limit="8" team_only="%s" show_summary="1"]', $team_only ),
			),
			'standings' => array(
				'slug'      => 'league-standings',
				'title'     => CP_I18n::t( 'page_title_standings', $code ),
				'desc'      => CP_I18n::t( 'page_desc_standings', $code ),
				'shortcode' => '[clubpulse_standings mode="full" limit="0" show_summary="1" show_legend="1"]',
			),
			'fixtures'  => array(
				'slug'      => 'upcoming-fixtures',
				'title'     => CP_I18n::t( 'page_title_fixtures', $code ),
				'desc'      => CP_I18n::t( 'page_desc_fixtures', $code ),
				'shortcode' => sprintf( '[clubpulse_fixtures team_only="%s" limit="10"]', $team_only ),
			),
			'results'   => array(
				'slug'      => 'latest-results',
				'title'     => CP_I18n::t( 'page_title_results', $code ),
				'desc'      => CP_I18n::t( 'page_desc_results', $code ),
				'shortcode' => sprintf( '[clubpulse_results team_only="%s" limit="10"]', $team_only ),
			),
		);
	}

	/**
	 * Reads stored generated page IDs and validates they still exist (not trashed/deleted).
	 *
	 * @return array<string, int>
	 */
	public static function get_existing_pages() {
		$stored = get_option( CLUBPULSE_PAGES_OPTION, array() );
		if ( ! is_array( $stored ) ) {
			return array();
		}
		$valid = array();
		foreach ( $stored as $key => $page_id ) {
			$pid    = absint( $page_id );
			$status = $pid > 0 ? get_post_status( $pid ) : false;
			if ( $status && 'trash' !== $status ) {
				$valid[ sanitize_key( (string) $key ) ] = $pid;
			}
		}
		return $valid;
	}

	/**
	 * Creates a WordPress page for the requested template key if one does not already exist.
	 *
	 * @param string      $key    Template key ('hub' | 'standings' | 'fixtures' | 'results').
	 * @param string      $status 'publish' or 'draft'.
	 * @param string|null $lang   Optional language code.
	 * @return array{ok: bool, created: bool, page_id: int, url: string, edit_url: string, error?: string}
	 */
	public static function create_page( $key, $status = 'publish', $lang = null ) {
		$key       = sanitize_key( (string) $key );
		$templates = self::templates( $lang );
		if ( ! isset( $templates[ $key ] ) ) {
			return array(
				'ok'       => false,
				'created'  => false,
				'page_id'  => 0,
				'url'      => '',
				'edit_url' => '',
				'error'    => 'Unknown page template.',
			);
		}

		$existing = self::get_existing_pages();
		if ( ! empty( $existing[ $key ] ) ) {
			$pid = (int) $existing[ $key ];
			return array(
				'ok'       => true,
				'created'  => false,
				'page_id'  => $pid,
				'url'      => function_exists( 'get_permalink' ) ? (string) get_permalink( $pid ) : '',
				'edit_url' => function_exists( 'get_edit_post_link' ) ? (string) get_edit_post_link( $pid, 'raw' ) : '',
			);
		}

		$tpl         = $templates[ $key ];
		$post_status = ( 'draft' === $status ) ? 'draft' : 'publish';
		$post_id     = wp_insert_post(
			array(
				'post_title'   => $tpl['title'],
				'post_name'    => $tpl['slug'],
				'post_content' => $tpl['shortcode'],
				'post_status'  => $post_status,
				'post_type'    => 'page',
			),
			true
		);

		if ( is_wp_error( $post_id ) || ! $post_id ) {
			return array(
				'ok'       => false,
				'created'  => false,
				'page_id'  => 0,
				'url'      => '',
				'edit_url' => '',
				'error'    => is_wp_error( $post_id ) ? $post_id->get_error_message() : 'Failed to create page.',
			);
		}

		$pid              = absint( $post_id );
		$existing[ $key ] = $pid;
		update_option( CLUBPULSE_PAGES_OPTION, $existing, false );

		return array(
			'ok'       => true,
			'created'  => true,
			'page_id'  => $pid,
			'url'      => function_exists( 'get_permalink' ) ? (string) get_permalink( $pid ) : '',
			'edit_url' => function_exists( 'get_edit_post_link' ) ? (string) get_edit_post_link( $pid, 'raw' ) : '',
		);
	}
}
