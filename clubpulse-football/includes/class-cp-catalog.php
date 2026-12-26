<?php
/**
 * Curated global football competitions catalog + live 365Scores search & team loader.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CP_Catalog {

	/**
	 * Live-verified curated competitions list with AR/FR/EN display names.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function curated_competitions() {
		return array(
			array( 'id' => 7,    'region' => 'England',       'en' => 'Premier League',          'fr' => 'Premier League',               'ar' => 'الدوري الإنجليزي الممتاز' ),
			array( 'id' => 11,   'region' => 'Spain',         'en' => 'LaLiga',                  'fr' => 'LaLiga',                       'ar' => 'الدوري الإسباني' ),
			array( 'id' => 35,   'region' => 'France',        'en' => 'Ligue 1',                 'fr' => 'Ligue 1',                      'ar' => 'الدوري الفرنسي - الدرجة الأولى' ),
			array( 'id' => 36,   'region' => 'France',        'en' => 'Ligue 2',                 'fr' => 'Ligue 2',                      'ar' => 'الدوري الفرنسي - الدرجة الثانية' ),
			array( 'id' => 17,   'region' => 'Italy',         'en' => 'Serie A',                 'fr' => 'Serie A',                      'ar' => 'الدوري الإيطالي' ),
			array( 'id' => 25,   'region' => 'Germany',       'en' => 'Bundesliga',              'fr' => 'Bundesliga',                   'ar' => 'الدوري الألماني' ),
			array( 'id' => 572,  'region' => 'Europe',        'en' => 'UEFA Champions League',   'fr' => 'Ligue des Champions UEFA',     'ar' => 'دوري أبطال أوروبا' ),
			array( 'id' => 573,  'region' => 'Europe',        'en' => 'UEFA Europa League',      'fr' => 'Ligue Europa UEFA',            'ar' => 'الدوري الأوروبي' ),
			array( 'id' => 557,  'region' => 'Morocco',       'en' => 'Botola Pro 1',            'fr' => 'Botola Pro D1',                'ar' => 'البطولة الاحترافية - القسم الأول' ),
			array( 'id' => 5651, 'region' => 'Morocco',       'en' => 'Botola Pro 2',            'fr' => 'Botola Pro D2',                'ar' => 'البطولة الاحترافية - القسم الثاني' ),
			array( 'id' => 624,  'region' => 'Africa',        'en' => 'CAF Champions League',    'fr' => 'Ligue des Champions CAF',      'ar' => 'دوري أبطال إفريقيا' ),
			array( 'id' => 649,  'region' => 'Saudi Arabia',  'en' => 'Saudi Pro League',        'fr' => 'Saudi Pro League',             'ar' => 'دوري روشن السعودي' ),
			array( 'id' => 552,  'region' => 'Egypt',         'en' => 'Egyptian Premier League', 'fr' => 'Premier League Égyptienne',    'ar' => 'الدوري المصري الممتاز' ),
			array( 'id' => 57,   'region' => 'Netherlands',   'en' => 'Eredivisie',              'fr' => 'Eredivisie',                   'ar' => 'الدوري الهولندي' ),
			array( 'id' => 73,   'region' => 'Portugal',      'en' => 'Liga Portugal',           'fr' => 'Liga Portugal',                'ar' => 'الدوري البرتغالي' ),
			array( 'id' => 78,   'region' => 'Turkey',        'en' => 'Süper Lig',               'fr' => 'Süper Lig',                    'ar' => 'الدوري التركي' ),
			array( 'id' => 104,  'region' => 'USA',           'en' => 'MLS',                     'fr' => 'MLS',                          'ar' => 'الدوري الأمريكي للمحترفين' ),
		);
	}

	/**
	 * Returns localized competition label by ID from curated list, or empty string.
	 *
	 * @param int         $comp_id Competition ID.
	 * @param string|null $lang    Language code.
	 * @return string
	 */
	public static function get_curated_name( $comp_id, $lang = null ) {
		$code = CP_I18n::resolve_lang( $lang );
		$id   = absint( $comp_id );
		foreach ( self::curated_competitions() as $item ) {
			if ( (int) $item['id'] === $id ) {
				return (string) ( $item[ $code ] ?? $item['en'] );
			}
		}
		return '';
	}

	/**
	 * Normalizes a raw 365Scores /web/search/ payload.
	 *
	 * @param array<string, mixed> $json Raw API JSON.
	 * @return array{competitions: array<int, array<string, mixed>>, teams: array<int, array<string, mixed>>}
	 */
	public static function normalize_search_results( $json ) {
		$competitions = array();
		$teams        = array();

		if ( ! empty( $json['competitions'] ) && is_array( $json['competitions'] ) ) {
			foreach ( array_slice( $json['competitions'], 0, 12 ) as $c ) {
				if ( ! is_array( $c ) || empty( $c['id'] ) ) {
					continue;
				}
				$competitions[] = array(
					'id'      => absint( $c['id'] ),
					'name'    => sanitize_text_field( (string) ( $c['name'] ?? '' ) ),
					'country' => sanitize_text_field( (string) ( $c['countryName'] ?? '' ) ),
				);
			}
		}

		if ( ! empty( $json['competitors'] ) && is_array( $json['competitors'] ) ) {
			foreach ( array_slice( $json['competitors'], 0, 15 ) as $t ) {
				if ( ! is_array( $t ) || empty( $t['id'] ) ) {
					continue;
				}
				$cid = absint( $t['id'] );
				$ver = isset( $t['imageVersion'] ) ? max( 1, absint( $t['imageVersion'] ) ) : 1;
				$teams[] = array(
					'id'                  => $cid,
					'name'                => sanitize_text_field( (string) ( $t['name'] ?? '' ) ),
					'main_competition_id' => absint( $t['mainCompetitionId'] ?? 0 ),
					'logo_url'            => CP_API::competitor_logo_url( $cid, $ver, 48 ),
				);
			}
		}

		return array(
			'competitions' => $competitions,
			'teams'        => $teams,
		);
	}

	/**
	 * Searches 365Scores globally for competitions and teams.
	 *
	 * @param string      $query Search query.
	 * @param string|null $lang  Language code.
	 * @return array<string, mixed>
	 */
	public static function search_remote( $query, $lang = null ) {
		$q = trim( sanitize_text_field( (string) $query ) );
		if ( strlen( $q ) < 2 ) {
			return array(
				'ok'           => true,
				'competitions' => array(),
				'teams'        => array(),
			);
		}
		$lang_id = CP_I18n::api_lang_id( $lang );
		$url     = add_query_arg(
			array(
				'appTypeId' => 5,
				'langId'    => $lang_id,
				'query'     => $q,
			),
			CP_API::API_BASE . '/search/'
		);

		$res = CP_API::remote_get_json( $url );
		if ( empty( $res['ok'] ) ) {
			return array(
				'ok'    => false,
				'error' => $res['error'] ?? 'Search failed',
			);
		}
		$norm       = self::normalize_search_results( $res['json'] );
		$norm['ok'] = true;
		return $norm;
	}

	/**
	 * Extracts sorted team dropdown entries from a standings JSON payload.
	 *
	 * @param array<string, mixed> $json Raw standings payload.
	 * @return array<int, array<string, mixed>>
	 */
	public static function extract_teams_from_standings( $json ) {
		$teams = array();
		$seen  = array();

		if ( empty( $json['standings'][0]['rows'] ) || ! is_array( $json['standings'][0]['rows'] ) ) {
			return $teams;
		}
		foreach ( $json['standings'][0]['rows'] as $row ) {
			if ( empty( $row['competitor'] ) || ! is_array( $row['competitor'] ) ) {
				continue;
			}
			$comp = $row['competitor'];
			$tid  = absint( $comp['id'] ?? 0 );
			if ( ! $tid || isset( $seen[ $tid ] ) ) {
				continue;
			}
			$seen[ $tid ] = true;
			$ver          = isset( $comp['imageVersion'] ) ? max( 1, absint( $comp['imageVersion'] ) ) : 1;
			$teams[]      = array(
				'id'       => $tid,
				'name'     => sanitize_text_field( (string) ( $comp['name'] ?? '' ) ),
				'logo_url' => CP_API::competitor_logo_url( $tid, $ver, 48 ),
				'color'    => sanitize_hex_color( (string) ( $comp['color'] ?? '#0E7C42' ) ) ?: '#0E7C42',
			);
		}

		usort(
			$teams,
			function ( $a, $b ) {
				return strcmp( (string) $a['name'], (string) $b['name'] );
			}
		);
		return $teams;
	}

	/**
	 * Fetches teams belonging to a competition from 365Scores standings endpoint.
	 *
	 * @param int         $comp_id Competition ID.
	 * @param string|null $lang    Language code.
	 * @return array<string, mixed>
	 */
	public static function fetch_competition_teams( $comp_id, $lang = null ) {
		$cid     = absint( $comp_id );
		$lang_id = CP_I18n::api_lang_id( $lang );
		if ( $cid < 1 ) {
			return array(
				'ok'    => false,
				'error' => 'Invalid competition ID',
			);
		}

		$url = add_query_arg(
			array(
				'appTypeId'    => 5,
				'langId'       => $lang_id,
				'competitions' => $cid,
			),
			CP_API::API_BASE . '/standings/'
		);

		$res = CP_API::remote_get_json( $url );
		if ( empty( $res['ok'] ) ) {
			return array(
				'ok'    => false,
				'error' => $res['error'] ?? 'Failed to fetch teams',
			);
		}

		$comp_name = '';
		if ( ! empty( $res['json']['competitions'][0]['name'] ) ) {
			$comp_name = sanitize_text_field( (string) $res['json']['competitions'][0]['name'] );
		}

		return array(
			'ok'               => true,
			'competition_id'   => $cid,
			'competition_name' => $comp_name,
			'teams'            => self::extract_teams_from_standings( $res['json'] ),
		);
	}
}
