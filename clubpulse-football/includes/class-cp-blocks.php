<?php
/**
 * Dynamic Gutenberg Blocks for ClubPulse Football.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CP_Blocks {

	public static function register() {
		if ( ! function_exists( 'register_block_type' ) ) {
			return;
		}

		wp_register_script(
			'clubpulse-blocks',
			CLUBPULSE_URL . 'assets/js/clubpulse-blocks.js',
			array( 'wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-server-side-render' ),
			CLUBPULSE_VERSION,
			true
		);

		$common_attrs = array(
			'lang'  => array( 'type' => 'string', 'default' => '' ),
			'theme' => array( 'type' => 'string', 'default' => 'auto' ),
		);

		register_block_type(
			'clubpulse/hub',
			array(
				'editor_script'   => 'clubpulse-blocks',
				'style'           => 'clubpulse-style',
				'render_callback' => array( __CLASS__, 'render_hub' ),
				'attributes'      => array_merge(
					$common_attrs,
					array(
						'defaultTab'     => array( 'type' => 'string', 'default' => 'standings' ),
						'standingsLimit' => array( 'type' => 'number', 'default' => 8 ),
						'matchesLimit'   => array( 'type' => 'number', 'default' => 5 ),
						'teamOnly'       => array( 'type' => 'boolean', 'default' => true ),
						'showSummary'    => array( 'type' => 'boolean', 'default' => true ),
					)
				),
			)
		);

		register_block_type(
			'clubpulse/standings',
			array(
				'editor_script'   => 'clubpulse-blocks',
				'style'           => 'clubpulse-style',
				'render_callback' => array( __CLASS__, 'render_standings' ),
				'attributes'      => array_merge(
					$common_attrs,
					array(
						'mode'        => array( 'type' => 'string', 'default' => 'full' ),
						'limit'       => array( 'type' => 'number', 'default' => 0 ),
						'showSummary' => array( 'type' => 'boolean', 'default' => true ),
						'showLegend'  => array( 'type' => 'boolean', 'default' => true ),
					)
				),
			)
		);

		register_block_type(
			'clubpulse/fixtures',
			array(
				'editor_script'   => 'clubpulse-blocks',
				'style'           => 'clubpulse-style',
				'render_callback' => array( __CLASS__, 'render_fixtures' ),
				'attributes'      => array_merge(
					$common_attrs,
					array(
						'teamOnly' => array( 'type' => 'boolean', 'default' => true ),
						'limit'    => array( 'type' => 'number', 'default' => 5 ),
					)
				),
			)
		);

		register_block_type(
			'clubpulse/results',
			array(
				'editor_script'   => 'clubpulse-blocks',
				'style'           => 'clubpulse-style',
				'render_callback' => array( __CLASS__, 'render_results' ),
				'attributes'      => array_merge(
					$common_attrs,
					array(
						'teamOnly' => array( 'type' => 'boolean', 'default' => true ),
						'limit'    => array( 'type' => 'number', 'default' => 5 ),
					)
				),
			)
		);
	}

	public static function render_hub( $attrs ) {
		return CP_Renderer::render_hub(
			array(
				'default_tab'     => $attrs['defaultTab'] ?? 'standings',
				'standings_limit' => (int) ( $attrs['standingsLimit'] ?? 8 ),
				'matches_limit'   => (int) ( $attrs['matchesLimit'] ?? 5 ),
				'team_only'       => ! empty( $attrs['teamOnly'] ),
				'show_summary'    => ! empty( $attrs['showSummary'] ),
				'lang'            => $attrs['lang'] ?? '',
				'theme'           => $attrs['theme'] ?? 'auto',
			)
		);
	}

	public static function render_standings( $attrs ) {
		return CP_Renderer::render_standings(
			array(
				'mode'         => $attrs['mode'] ?? 'full',
				'limit'        => (int) ( $attrs['limit'] ?? 0 ),
				'show_summary' => ! empty( $attrs['showSummary'] ),
				'show_legend'  => ! empty( $attrs['showLegend'] ),
				'lang'         => $attrs['lang'] ?? '',
				'theme'        => $attrs['theme'] ?? 'auto',
			)
		);
	}

	public static function render_fixtures( $attrs ) {
		return CP_Renderer::render_fixtures(
			array(
				'team_only' => ! empty( $attrs['teamOnly'] ),
				'limit'     => (int) ( $attrs['limit'] ?? 5 ),
				'lang'      => $attrs['lang'] ?? '',
				'theme'     => $attrs['theme'] ?? 'auto',
			)
		);
	}

	public static function render_results( $attrs ) {
		return CP_Renderer::render_results(
			array(
				'team_only' => ! empty( $attrs['teamOnly'] ),
				'limit'     => (int) ( $attrs['limit'] ?? 5 ),
				'lang'      => $attrs['lang'] ?? '',
				'theme'     => $attrs['theme'] ?? 'auto',
			)
		);
	}
}
