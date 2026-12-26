<?php
/**
 * Shortcodes for ClubPulse Football.
 * [clubpulse_hub], [clubpulse_standings], [clubpulse_fixtures], [clubpulse_results]
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CP_Shortcodes {

	public static function register() {
		add_shortcode( 'clubpulse_hub', array( __CLASS__, 'hub' ) );
		add_shortcode( 'clubpulse_standings', array( __CLASS__, 'standings' ) );
		add_shortcode( 'clubpulse_fixtures', array( __CLASS__, 'fixtures' ) );
		add_shortcode( 'clubpulse_results', array( __CLASS__, 'results' ) );
	}

	private static function parse_bool( $val ) {
		if ( is_bool( $val ) ) {
			return $val;
		}
		$clean = strtolower( trim( (string) $val ) );
		return in_array( $clean, array( '1', 'true', 'yes', 'on' ), true );
	}

	private static function common_args( $atts ) {
		return array(
			'competition_id' => '' !== (string) $atts['competition_id'] ? absint( $atts['competition_id'] ) : null,
			'team_id'        => '' !== (string) $atts['team_id'] ? absint( $atts['team_id'] ) : null,
			'lang'           => sanitize_key( (string) $atts['lang'] ),
			'theme'          => sanitize_key( (string) $atts['theme'] ),
			'accent'         => sanitize_hex_color( (string) $atts['accent'] ) ?: '',
		);
	}

	public static function hub( $atts ) {
		$atts = shortcode_atts(
			array(
				'competition_id'  => '',
				'team_id'         => '',
				'lang'            => '',
				'theme'           => '',
				'accent'          => '',
				'default_tab'     => 'standings',
				'standings_limit' => '8',
				'matches_limit'   => '5',
				'team_only'       => '1',
				'show_summary'    => '1',
			),
			$atts,
			'clubpulse_hub'
		);

		return CP_Renderer::render_hub(
			array_merge(
				self::common_args( $atts ),
				array(
					'default_tab'     => sanitize_key( (string) $atts['default_tab'] ),
					'standings_limit' => max( 0, absint( $atts['standings_limit'] ) ),
					'matches_limit'   => max( 1, absint( $atts['matches_limit'] ) ),
					'team_only'       => self::parse_bool( $atts['team_only'] ),
					'show_summary'    => self::parse_bool( $atts['show_summary'] ),
				)
			)
		);
	}

	public static function standings( $atts ) {
		$atts = shortcode_atts(
			array(
				'competition_id' => '',
				'team_id'        => '',
				'lang'           => '',
				'theme'          => '',
				'accent'         => '',
				'mode'           => 'full',
				'limit'          => '0',
				'show_summary'   => '1',
				'show_legend'    => '1',
			),
			$atts,
			'clubpulse_standings'
		);

		return CP_Renderer::render_standings(
			array_merge(
				self::common_args( $atts ),
				array(
					'mode'         => ( 'compact' === $atts['mode'] ) ? 'compact' : 'full',
					'limit'        => max( 0, absint( $atts['limit'] ) ),
					'show_summary' => self::parse_bool( $atts['show_summary'] ),
					'show_legend'  => self::parse_bool( $atts['show_legend'] ),
				)
			)
		);
	}

	public static function fixtures( $atts ) {
		$atts = shortcode_atts(
			array(
				'competition_id' => '',
				'team_id'        => '',
				'lang'           => '',
				'theme'          => '',
				'accent'         => '',
				'team_only'      => '1',
				'limit'          => '5',
			),
			$atts,
			'clubpulse_fixtures'
		);

		return CP_Renderer::render_fixtures(
			array_merge(
				self::common_args( $atts ),
				array(
					'team_only' => self::parse_bool( $atts['team_only'] ),
					'limit'     => max( 1, absint( $atts['limit'] ) ),
				)
			)
		);
	}

	public static function results( $atts ) {
		$atts = shortcode_atts(
			array(
				'competition_id' => '',
				'team_id'        => '',
				'lang'           => '',
				'theme'          => '',
				'accent'         => '',
				'team_only'      => '1',
				'limit'          => '5',
			),
			$atts,
			'clubpulse_results'
		);

		return CP_Renderer::render_results(
			array_merge(
				self::common_args( $atts ),
				array(
					'team_only' => self::parse_bool( $atts['team_only'] ),
					'limit'     => max( 1, absint( $atts['limit'] ) ),
				)
			)
		);
	}
}
