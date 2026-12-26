<?php
/**
 * Trilingual (Arabic / French / English) localization engine for ClubPulse Football.
 * Maps WordPress locales and overrides directly to verified 365Scores langId values.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CP_I18n {

	/**
	 * Verified 365Scores language identifiers.
	 */
	const API_LANG_MAP = array(
		'en' => 1,
		'fr' => 15,
		'ar' => 27,
	);

	const SUPPORTED = array( 'ar', 'fr', 'en' );

	const MONTHS = array(
		'ar' => array(
			1  => 'يناير',
			2  => 'فبراير',
			3  => 'مارس',
			4  => 'أبريل',
			5  => 'ماي',
			6  => 'يونيو',
			7  => 'يوليوز',
			8  => 'غشت',
			9  => 'شتنبر',
			10 => 'أكتوبر',
			11 => 'نونبر',
			12 => 'دجنبر',
		),
		'fr' => array(
			1  => 'janv.',
			2  => 'févr.',
			3  => 'mars',
			4  => 'avr.',
			5  => 'mai',
			6  => 'juin',
			7  => 'juil.',
			8  => 'août',
			9  => 'sept.',
			10 => 'oct.',
			11 => 'nov.',
			12 => 'déc.',
		),
		'en' => array(
			1  => 'Jan',
			2  => 'Feb',
			3  => 'Mar',
			4  => 'Apr',
			5  => 'May',
			6  => 'Jun',
			7  => 'Jul',
			8  => 'Aug',
			9  => 'Sep',
			10 => 'Oct',
			11 => 'Nov',
			12 => 'Dec',
		),
	);

	/**
	 * Resolves active language ('ar' | 'fr' | 'en').
	 *
	 * @param string|null $override Optional explicit override.
	 * @return string
	 */
	public static function resolve_lang( $override = null ) {
		if ( is_string( $override ) ) {
			$clean = strtolower( trim( $override ) );
			if ( in_array( $clean, self::SUPPORTED, true ) ) {
				return $clean;
			}
		}

		$settings = function_exists( 'clubpulse_get_settings' ) ? clubpulse_get_settings() : array();
		$pref     = strtolower( trim( (string) ( $settings['language'] ?? 'auto' ) ) );
		if ( in_array( $pref, self::SUPPORTED, true ) ) {
			return $pref;
		}

		$locale = function_exists( 'get_locale' ) ? strtolower( (string) get_locale() ) : 'en_us';
		if ( 0 === strpos( $locale, 'ar' ) ) {
			return 'ar';
		}
		if ( 0 === strpos( $locale, 'fr' ) ) {
			return 'fr';
		}
		return 'en';
	}

	/**
	 * Maps language code to verified 365Scores langId.
	 *
	 * @param string|null $lang Optional language override.
	 * @return int
	 */
	public static function api_lang_id( $lang = null ) {
		$code = self::resolve_lang( $lang );
		return self::API_LANG_MAP[ $code ] ?? 1;
	}

	/**
	 * Returns true if resolved language is right-to-left.
	 *
	 * @param string|null $lang Optional language override.
	 * @return bool
	 */
	public static function is_rtl( $lang = null ) {
		return 'ar' === self::resolve_lang( $lang );
	}

	/**
	 * Returns 'rtl' or 'ltr'.
	 *
	 * @param string|null $lang Optional language override.
	 * @return string
	 */
	public static function dir_attr( $lang = null ) {
		return self::is_rtl( $lang ) ? 'rtl' : 'ltr';
	}

	/**
	 * Formats ISO 8601 datetime in active language and timezone.
	 *
	 * @param string      $iso  ISO timestamp.
	 * @param string|null $lang Optional language override.
	 * @param string|null $tz   Optional IANA timezone override.
	 * @return array{date: string, time: string}
	 */
	public static function format_datetime( $iso, $lang = null, $tz = null ) {
		$code = self::resolve_lang( $lang );
		if ( empty( $iso ) ) {
			return array(
				'date' => self::t( 'tbd_date', $code ),
				'time' => '--:--',
			);
		}
		try {
			$tz_name = function_exists( 'clubpulse_resolve_timezone' ) ? clubpulse_resolve_timezone( $tz ) : ( $tz ?: 'UTC' );
			$dt_obj  = new DateTimeImmutable( $iso );
			$dt_obj  = $dt_obj->setTimezone( new DateTimeZone( $tz_name ) );
			$month   = (int) $dt_obj->format( 'n' );
			$m_name  = self::MONTHS[ $code ][ $month ] ?? $dt_obj->format( 'M' );

			if ( 'en' === $code ) {
				$date_str = $m_name . ' ' . $dt_obj->format( 'j, Y' );
			} else {
				$date_str = $dt_obj->format( 'j' ) . ' ' . $m_name . ' ' . $dt_obj->format( 'Y' );
			}
			return array(
				'date' => $date_str,
				'time' => $dt_obj->format( 'H:i' ),
			);
		} catch ( Exception $e ) {
			return array(
				'date' => self::t( 'tbd_date', $code ),
				'time' => '--:--',
			);
		}
	}

	/**
	 * Translates a UI string key into AR, FR, or EN.
	 *
	 * @param string      $key  Dictionary key.
	 * @param string|null $lang Optional language override.
	 * @return string
	 */
	public static function t( $key, $lang = null ) {
		$code = self::resolve_lang( $lang );
		$dict = self::dictionary();
		if ( isset( $dict[ $key ][ $code ] ) ) {
			return $dict[ $key ][ $code ];
		}
		if ( isset( $dict[ $key ]['en'] ) ) {
			return $dict[ $key ]['en'];
		}
		return $key;
	}

	/**
	 * Full trilingual dictionary for front-end, widgets, page generator, and admin UI.
	 *
	 * @return array<string, array{ar: string, fr: string, en: string}>
	 */
	public static function dictionary() {
		return array(
			// General / Nav
			'plugin_title'           => array(
				'ar' => 'ClubPulse Football — إعدادات البطولة والنادي',
				'fr' => 'ClubPulse Football — Configuration Ligue & Club',
				'en' => 'ClubPulse Football — League & Club Settings',
			),
			'plugin_subtitle'        => array(
				'ar' => 'اختر فريقك وبطولتك وطريقة التحديث، وأنشئ ويدجت وصفحات متجاوبة مع أي قالب ووردبريس.',
				'fr' => 'Choisissez votre club, votre compétition et votre mode de mise à jour, puis générez des widgets et pages adaptés à tout thème WordPress.',
				'en' => 'Pick your club, competition, and update mode, then generate responsive widgets and pages tailored to any WordPress theme.',
			),
			'settings'               => array( 'ar' => 'الإعدادات', 'fr' => 'Réglages', 'en' => 'Settings' ),
			'tab_setup'              => array( 'ar' => 'النادي والبطولة والمظهر', 'fr' => 'Club, Ligue & Thème', 'en' => 'Club, League & Theme' ),
			'tab_sync'               => array( 'ar' => 'وضع التحديث والمزامنة', 'fr' => 'Mode de mise à jour', 'en' => 'Update Mode & Sync' ),
			'tab_builder'            => array( 'ar' => 'الصفحات والأكواد المختصرة', 'fr' => 'Pages & Shortcodes', 'en' => 'Pages & Shortcodes' ),
			'save_changes'           => array( 'ar' => 'حفظ الإعدادات', 'fr' => 'Enregistrer les réglages', 'en' => 'Save Changes' ),
			'saved_notice'           => array( 'ar' => 'تم حفظ الإعدادات بنجاح.', 'fr' => 'Réglages enregistrés avec succès.', 'en' => 'Settings saved successfully.' ),

			// Front-end tabs & headings
			'standings'              => array( 'ar' => 'الترتيب', 'fr' => 'Classement', 'en' => 'Standings' ),
			'fixtures'               => array( 'ar' => 'البرنامج', 'fr' => 'Calendrier', 'en' => 'Fixtures' ),
			'results'                => array( 'ar' => 'النتائج', 'fr' => 'Résultats', 'en' => 'Results' ),
			'match_center'           => array( 'ar' => 'مركز البطولة', 'fr' => 'Centre de Match', 'en' => 'Match Center' ),
			'default_league_name'    => array( 'ar' => 'البطولة', 'fr' => 'Compétition', 'en' => 'League' ),
			'rank_prefix'            => array( 'ar' => 'المركز', 'fr' => 'Rang', 'en' => 'Rank' ),
			'pts_word'               => array( 'ar' => 'نقطة', 'fr' => 'pts', 'en' => 'pts' ),
			'matches_word'           => array( 'ar' => 'مباراة', 'fr' => 'matchs', 'en' => 'played' ),
			'teams_word'             => array( 'ar' => 'فريق', 'fr' => 'équipes', 'en' => 'teams' ),
			'goals_word'             => array( 'ar' => 'الأهداف', 'fr' => 'Buts', 'en' => 'Goals' ),
			'goals_for_lbl'          => array( 'ar' => 'له', 'fr' => 'BP', 'en' => 'GF' ),
			'goals_against_lbl'      => array( 'ar' => 'عليه', 'fr' => 'BC', 'en' => 'GA' ),
			'last_5'                 => array( 'ar' => 'آخر 5:', 'fr' => 'Forme :', 'en' => 'Form:' ),
			'latest_match'           => array( 'ar' => 'آخر مباراة', 'fr' => 'Dernier match', 'en' => 'Latest' ),
			'win'                    => array( 'ar' => 'فوز', 'fr' => 'Victoire', 'en' => 'Win' ),
			'draw'                   => array( 'ar' => 'تعادل', 'fr' => 'Nul', 'en' => 'Draw' ),
			'loss'                   => array( 'ar' => 'خسارة', 'fr' => 'Défaite', 'en' => 'Loss' ),
			'w_short'                => array( 'ar' => 'ف', 'fr' => 'V', 'en' => 'W' ),
			'd_short'                => array( 'ar' => 'ت', 'fr' => 'N', 'en' => 'D' ),
			'l_short'                => array( 'ar' => 'خ', 'fr' => 'D', 'en' => 'L' ),
			'vs'                     => array( 'ar' => 'ضد', 'fr' => 'vs', 'en' => 'vs' ),
			'live'                   => array( 'ar' => 'مباشر', 'fr' => 'EN DIRECT', 'en' => 'LIVE' ),
			'finished'               => array( 'ar' => 'انتهت', 'fr' => 'Terminé', 'en' => 'FT' ),
			'scheduled'              => array( 'ar' => 'لم تبدأ', 'fr' => 'À venir', 'en' => 'Upcoming' ),
			'round'                  => array( 'ar' => 'الجولة', 'fr' => 'Journée', 'en' => 'Round' ),
			'tbd_date'               => array( 'ar' => 'موعد غير محدد', 'fr' => 'Date à définir', 'en' => 'Date TBD' ),
			'updated_label'          => array( 'ar' => 'آخر تحديث:', 'fr' => 'Mis à jour :', 'en' => 'Updated:' ),
			'stale_badge'            => array( 'ar' => 'نسخة محفوظة', 'fr' => 'Cache local', 'en' => 'Cached' ),
			'league_mode_badge'      => array( 'ar' => 'كل البطولة', 'fr' => 'Toute la ligue', 'en' => 'Full League' ),

			// Table columns
			'col_pos'                => array( 'ar' => '#', 'fr' => '#', 'en' => '#' ),
			'col_team'               => array( 'ar' => 'الفريق', 'fr' => 'Équipe', 'en' => 'Club' ),
			'col_played'             => array( 'ar' => 'ل', 'fr' => 'J', 'en' => 'P' ),
			'col_won'                => array( 'ar' => 'ف', 'fr' => 'G', 'en' => 'W' ),
			'col_drawn'              => array( 'ar' => 'ت', 'fr' => 'N', 'en' => 'D' ),
			'col_lost'               => array( 'ar' => 'خ', 'fr' => 'P', 'en' => 'L' ),
			'col_gf'                 => array( 'ar' => 'له', 'fr' => 'BP', 'en' => 'GF' ),
			'col_ga'                 => array( 'ar' => 'عليه', 'fr' => 'BC', 'en' => 'GA' ),
			'col_gd'                 => array( 'ar' => '+/-', 'fr' => 'Diff', 'en' => 'GD' ),
			'col_pts'                => array( 'ar' => 'ن', 'fr' => 'Pts', 'en' => 'Pts' ),
			'col_form'               => array( 'ar' => 'الأداء', 'fr' => 'Forme', 'en' => 'Form' ),

			// Empty / error messages
			'empty_standings_db'     => array(
				'ar' => 'لا توجد بيانات ترتيب محفوظة بعد. شغّل المزامنة من لوحة ClubPulse.',
				'fr' => 'Aucun classement enregistré. Lancez une synchronisation depuis ClubPulse.',
				'en' => 'No standings stored yet. Run a sync from the ClubPulse dashboard.',
			),
			'empty_fixtures_db'      => array(
				'ar' => 'لا توجد مباريات مبرمجة حاليا في قاعدة البيانات.',
				'fr' => 'Aucun match à venir enregistré dans la base de données.',
				'en' => 'No upcoming fixtures stored in the database yet.',
			),
			'empty_results_db'       => array(
				'ar' => 'لا توجد نتائج محفوظة حاليا في قاعدة البيانات.',
				'fr' => 'Aucun résultat enregistré dans la base de données.',
				'en' => 'No results stored in the database yet.',
			),

			// Admin setup labels
			'language_label'         => array( 'ar' => 'لغة الإضافة والبيانات', 'fr' => 'Langue du plugin & des données', 'en' => 'Plugin & Data Language' ),
			'lang_auto'              => array( 'ar' => 'تلقائي (حسب لغة الموقع)', 'fr' => 'Automatique (langue du site)', 'en' => 'Auto (follow site locale)' ),
			'search_heading'         => array( 'ar' => 'بحث فوري عن أي نادي أو بطولة عالميا', 'fr' => 'Recherche en direct d\'un club ou d\'une ligue', 'en' => 'Live Search Any Club or League Worldwide' ),
			'search_placeholder'     => array( 'ar' => 'مثال: Arsenal, Wydad, PSG, Botola, LaLiga...', 'fr' => 'Ex : PSG, Arsenal, Wydad, Ligue 1, Botola...', 'en' => 'e.g. Arsenal, PSG, Barcelona, Botola, Serie A...' ),
			'search_btn'             => array( 'ar' => 'بحث', 'fr' => 'Rechercher', 'en' => 'Search' ),
			'search_hint'            => array(
				'ar' => 'انقر على أي نادي لتحديد البطولة والنادي معا تلقائيا.',
				'fr' => 'Cliquez sur un club pour remplir automatiquement la compétition et l\'équipe.',
				'en' => 'Click any club to automatically set both competition and team.',
			),
			'competition_label'      => array( 'ar' => 'البطولة / الدوري', 'fr' => 'Compétition / Championnat', 'en' => 'Competition / League' ),
			'competition_id_label'   => array( 'ar' => 'معرّف البطولة (ID)', 'fr' => 'ID Compétition', 'en' => 'Competition ID' ),
			'team_label'             => array( 'ar' => 'الفريق المفضل (اختياري)', 'fr' => 'Équipe favorite (optionnel)', 'en' => 'Favorite Team (optional)' ),
			'entire_league_opt'      => array( 'ar' => '— كل البطولة (دون تمييز فريق) —', 'fr' => '— Toute la ligue (aucune équipe ciblée) —', 'en' => '— Entire League (no single club) —' ),
			'load_teams_btn'         => array( 'ar' => 'تحميل فرق البطولة', 'fr' => 'Charger les équipes', 'en' => 'Load League Teams' ),
			'team_id_label'          => array( 'ar' => 'معرّف الفريق (0 = كل البطولة)', 'fr' => 'ID Équipe (0 = ligue entière)', 'en' => 'Team ID (0 = entire league)' ),
			'timezone_label'         => array( 'ar' => 'المنطقة الزمنية للمباريات', 'fr' => 'Fuseau horaire des matchs', 'en' => 'Match Timezone' ),
			'tz_auto'                => array( 'ar' => 'تلقائي (إعدادات ووردبريس)', 'fr' => 'Automatique (WordPress)', 'en' => 'Auto (WordPress setting)' ),
			'theme_mode_label'       => array( 'ar' => 'وضع المظهر', 'fr' => 'Mode d\'apparence', 'en' => 'Theme Mode' ),
			'theme_auto'             => array( 'ar' => 'تلقائي (يتكيّف مع القالب والوضع الليلي)', 'fr' => 'Auto (s\'adapte au thème & mode sombre)', 'en' => 'Auto (matches theme & dark mode)' ),
			'theme_light'            => array( 'ar' => 'فاتح', 'fr' => 'Clair', 'en' => 'Light' ),
			'theme_dark'             => array( 'ar' => 'داكن', 'fr' => 'Sombre', 'en' => 'Dark' ),
			'accent_color_label'     => array( 'ar' => 'اللون الرئيسي للنادي', 'fr' => 'Couleur principale du club', 'en' => 'Brand Accent Color' ),
			'dark_surface_label'     => array( 'ar' => 'لون الخلفية الداكنة للبطاقة', 'fr' => 'Couleur sombre de l\'en-tête', 'en' => 'Hero Dark Surface Color' ),
			'color_presets_label'    => array( 'ar' => 'ألوان جاهزة:', 'fr' => 'Palettes rapides :', 'en' => 'Quick presets:' ),

			// Sync & Mode tab
			'mode_heading'           => array( 'ar' => 'اختر طريقة تحديث البيانات', 'fr' => 'Choisir le mode de mise à jour', 'en' => 'Choose Data Update Mode' ),
			'mode_db_title'          => array( 'ar' => 'تخزين الموقع (MySQL) — موصى به', 'fr' => 'Buffer local MySQL — Recommandé', 'en' => 'Local MySQL Buffer — Recommended' ),
			'mode_db_desc'           => array(
				'ar' => 'صفر طلبات خارجية أثناء تصفح الزوار، سرعة فائقة، وحماية كاملة إذا تعطّلت 365Scores. يتم التحديث تلقائيا عبر WP-Cron أو cPanel Cron.',
				'fr' => 'Zéro appel externe pour les visiteurs, chargement ultra-rapide et protection totale en cas de panne API. Synchronisation auto via WP-Cron / cPanel Cron.',
				'en' => 'Zero outbound requests on visitor loads, blazing speed, and full resilience during API outages. Auto-updated via WP-Cron or cPanel Cron.',
			),
			'mode_live_title'        => array( 'ar' => 'اتصال مباشر بـ 365Scores (Live)', 'fr' => 'Connexion directe 365Scores (Live)', 'en' => 'Direct Live 365Scores' ),
			'mode_live_desc'         => array(
				'ar' => 'جلب مباشر مع كاش مؤقت (2-120 دقيقة، دقيقتان أثناء المباريات الحية) ونسخة احتياطية تلقائية في MySQL عند أي خطأ.',
				'fr' => 'Récupération directe avec cache temporaire (2-120 min, 2 min en direct) et sauvegarde automatique MySQL en secours.',
				'en' => 'Live fetch with smart transient cache (2–120 min, 2 min during live games) and automatic MySQL backup fallback.',
			),
			'schedule_label'         => array( 'ar' => 'تكرار التحديث التلقائي (WP-Cron)', 'fr' => 'Fréquence WP-Cron', 'en' => 'WP-Cron Sync Schedule' ),
			'sched_daily'            => array( 'ar' => 'مرة يوميا (موصى به)', 'fr' => '1 fois par jour (recommandé)', 'en' => 'Once daily (recommended)' ),
			'sched_twicedaily'       => array( 'ar' => 'مرتين يوميا', 'fr' => '2 fois par jour', 'en' => 'Twice daily' ),
			'sched_6h'               => array( 'ar' => 'كل 6 ساعات', 'fr' => 'Toutes les 6 heures', 'en' => 'Every 6 hours' ),
			'sched_2h'               => array( 'ar' => 'كل ساعتين', 'fr' => 'Toutes les 2 heures', 'en' => 'Every 2 hours' ),
			'cache_minutes_label'    => array( 'ar' => 'مدة الكاش في الوضع المباشر (بالدقائق)', 'fr' => 'Durée du cache Live (minutes)', 'en' => 'Live Mode Cache TTL (minutes)' ),
			'health_heading'         => array( 'ar' => 'حالة قاعدة البيانات والمزامنة', 'fr' => 'État de la base & synchronisation', 'en' => 'Database & Sync Health' ),
			'active_mode_lbl'        => array( 'ar' => 'الوضع النشط:', 'fr' => 'Mode actif :', 'en' => 'Active mode:' ),
			'stored_rows_lbl'        => array( 'ar' => 'المخزن في MySQL:', 'fr' => 'Stocké en MySQL :', 'en' => 'Stored in MySQL:' ),
			'last_sync_lbl'          => array( 'ar' => 'آخر مزامنة ناجحة:', 'fr' => 'Dernière synchro :', 'en' => 'Last sync:' ),
			'next_cron_lbl'          => array( 'ar' => 'التشغيل القادم:', 'fr' => 'Prochaine exécution :', 'en' => 'Next cron run:' ),
			'last_error_lbl'         => array( 'ar' => 'آخر خطأ:', 'fr' => 'Dernière erreur :', 'en' => 'Last error:' ),
			'never'                  => array( 'ar' => 'لم تتم بعد', 'fr' => 'Jamais', 'en' => 'Never' ),
			'not_scheduled'          => array( 'ar' => 'غير مجدول', 'fr' => 'Non planifié', 'en' => 'Not scheduled' ),
			'sync_now_btn'           => array( 'ar' => 'مزامنة الآن (من الخادم)', 'fr' => 'Synchroniser maintenant (serveur)', 'en' => 'Sync Now (Server)' ),
			'browser_sync_btn'       => array( 'ar' => 'جلب عبر المتصفح وحفظ في MySQL', 'fr' => 'Importer via navigateur → MySQL', 'en' => 'Fetch via Browser & Save to MySQL' ),
			'browser_sync_desc'      => array(
				'ar' => 'مفيد إذا حظرت شركة الاستضافة الاتصال المباشر بـ 365Scores.',
				'fr' => 'Utile si votre hébergeur bloque les appels sortants vers 365Scores.',
				'en' => 'Useful if your hosting provider blocks outbound requests to 365Scores.',
			),
			'cpanel_heading'         => array( 'ar' => 'جدولة خارجية عبر cPanel Cron (اختياري)', 'fr' => 'Cron externe cPanel / Crontab (optionnel)', 'en' => 'External cPanel / Crontab Webhook (Optional)' ),
			'copy_btn'               => array( 'ar' => 'نسخ', 'fr' => 'Copier', 'en' => 'Copy' ),
			'copied'                 => array( 'ar' => 'تم النسخ!', 'fr' => 'Copié !', 'en' => 'Copied!' ),
			'regen_token_btn'        => array( 'ar' => 'تجديد المفتاح السري', 'fr' => 'Régénérer le jeton', 'en' => 'Regenerate Token' ),
			'sync_ok_notice'         => array( 'ar' => 'تمت المزامنة بنجاح وحُفظت البيانات في MySQL.', 'fr' => 'Synchronisation réussie et enregistrée en MySQL.', 'en' => 'Sync completed and saved to MySQL.' ),
			'sync_partial_notice'    => array( 'ar' => 'تم تحديث جزء من البيانات مع الاحتفاظ بالباقي بأمان.', 'fr' => 'Mise à jour partielle : les anciennes données manquantes ont été conservées.', 'en' => 'Partial sync completed. Existing missing datasets were preserved.' ),
			'sync_error_notice'      => array( 'ar' => 'تعذر الاتصال من الخادم. البيانات القديمة محفوظة. جرّب الجلب عبر المتصفح.', 'fr' => 'Erreur réseau serveur. Vos données locales sont préservées. Essayez l\'import navigateur.', 'en' => 'Server fetch failed. Existing database rows are safely preserved. Try Browser Fetch.' ),
			'token_regen_notice'     => array( 'ar' => 'تم إنشاء مفتاح Cron جديد.', 'fr' => 'Nouveau jeton Cron généré.', 'en' => 'New Cron token generated.' ),

			// Page Generator & Builder tab
			'page_gen_heading'       => array( 'ar' => 'إنشاء صفحات جاهزة بنقرة واحدة', 'fr' => 'Générateur de pages en 1 clic', 'en' => 'One-Click Page Generator' ),
			'page_gen_desc'          => array(
				'ar' => 'أنشئ صفحات متكاملة تحتوي على الأكواد المختصرة المناسبة للغتك وفريقك المختار.',
				'fr' => 'Créez automatiquement des pages prêtes à publier dans votre langue et pour votre club.',
				'en' => 'Automatically create ready-to-use WordPress pages tailored to your language and club.',
			),
			'status_publish'         => array( 'ar' => 'نشر مباشر', 'fr' => 'Publier', 'en' => 'Publish' ),
			'status_draft'           => array( 'ar' => 'مسودة', 'fr' => 'Brouillon', 'en' => 'Draft' ),
			'create_page_btn'        => array( 'ar' => 'إنشاء الصفحة', 'fr' => 'Créer la page', 'en' => 'Create Page' ),
			'view_page'              => array( 'ar' => 'عرض', 'fr' => 'Voir', 'en' => 'View' ),
			'edit_page'              => array( 'ar' => 'تعديل', 'fr' => 'Modifier', 'en' => 'Edit' ),
			'page_created_notice'    => array( 'ar' => 'تم إنشاء الصفحة بنجاح!', 'fr' => 'Page créée avec succès !', 'en' => 'Page created successfully!' ),
			'page_exists_notice'     => array( 'ar' => 'هذه الصفحة موجودة بالفعل ولم يتم تكرارها.', 'fr' => 'Cette page existe déjà (aucun doublon créé).', 'en' => 'This page already exists (no duplicate created).' ),
			'builder_heading'        => array( 'ar' => 'منشئ الأكواد المختصرة (Shortcode Builder)', 'fr' => 'Générateur de Shortcodes', 'en' => 'Interactive Shortcode Builder' ),
			'type_label'             => array( 'ar' => 'النوع', 'fr' => 'Type', 'en' => 'Type' ),
			'mode_label'             => array( 'ar' => 'التخطيط', 'fr' => 'Mise en page', 'en' => 'Layout' ),
			'mode_compact'           => array( 'ar' => 'مدمج (Sidebar)', 'fr' => 'Compact (Sidebar)', 'en' => 'Compact (Sidebar)' ),
			'mode_full'              => array( 'ar' => 'كامل (صفحة)', 'fr' => 'Complet (Page)', 'en' => 'Full (Page)' ),
			'limit_label'            => array( 'ar' => 'الحد الأقصى', 'fr' => 'Limite', 'en' => 'Limit' ),
			'team_only_label'        => array( 'ar' => 'مباريات فريقي فقط', 'fr' => 'Mon équipe uniquement', 'en' => 'My team only' ),
			'show_summary_label'     => array( 'ar' => 'إظهار بطاقة الملخص', 'fr' => 'Afficher l\'en-tête résumé', 'en' => 'Show hero summary' ),
			'show_legend_label'      => array( 'ar' => 'إظهار دليل المناطق', 'fr' => 'Afficher la légende', 'en' => 'Show zone legend' ),

			// Page Generator Titles
			'page_title_hub'         => array( 'ar' => 'مركز المباريات والترتيب', 'fr' => 'Centre de Match & Classement', 'en' => 'Match Center' ),
			'page_title_standings'   => array( 'ar' => 'جدول الترتيب الكامل', 'fr' => 'Classement Complet', 'en' => 'League Standings' ),
			'page_title_fixtures'    => array( 'ar' => 'المباريات القادمة', 'fr' => 'Calendrier des Matchs', 'en' => 'Upcoming Fixtures' ),
			'page_title_results'     => array( 'ar' => 'آخر النتائج', 'fr' => 'Derniers Résultats', 'en' => 'Latest Results' ),
			'page_desc_hub'          => array( 'ar' => 'واجهة مبوبة تجمع الترتيب والبرنامج والنتائج.', 'fr' => 'Vue à onglets : Classement, Calendrier et Résultats.', 'en' => 'Tabbed center combining standings, fixtures, and results.' ),
			'page_desc_standings'    => array( 'ar' => 'جدول الترتيب الكامل مع الإحصائيات ودليل التأهل.', 'fr' => 'Tableau complet avec stats détaillées et légende.', 'en' => 'Full league table with detailed stats and legend.' ),
			'page_desc_fixtures'     => array( 'ar' => 'قائمة المباريات القادمة بالتاريخ والملعب والتوقيت المحلي.', 'fr' => 'Prochains matchs avec dates, stades et heures locales.', 'en' => 'Upcoming matches with dates, venues, and local kick-off times.' ),
			'page_desc_results'      => array( 'ar' => 'آخر النتائج مع أيقونات الفوز والتعادل والخسارة.', 'fr' => 'Derniers scores avec badges victoire/nul/défaite.', 'en' => 'Recent scores with clean win/draw/loss indicators.' ),

			// Widgets
			'widget_hub_name'        => array( 'ar' => 'ClubPulse: مركز البطولة', 'fr' => 'ClubPulse : Centre de Match', 'en' => 'ClubPulse: Match Center Hub' ),
			'widget_standings_name'  => array( 'ar' => 'ClubPulse: جدول الترتيب', 'fr' => 'ClubPulse : Classement', 'en' => 'ClubPulse: League Standings' ),
			'widget_fixtures_name'   => array( 'ar' => 'ClubPulse: المباريات القادمة', 'fr' => 'ClubPulse : Calendrier', 'en' => 'ClubPulse: Upcoming Fixtures' ),
			'widget_results_name'    => array( 'ar' => 'ClubPulse: آخر النتائج', 'fr' => 'ClubPulse : Résultats', 'en' => 'ClubPulse: Latest Results' ),
			'widget_title_field'     => array( 'ar' => 'العنوان:', 'fr' => 'Titre :', 'en' => 'Title:' ),
			'widget_default_tab'     => array( 'ar' => 'التبويب الافتراضي:', 'fr' => 'Onglet par défaut :', 'en' => 'Default tab:' ),
			'widget_standings_limit' => array( 'ar' => 'عدد فرق الترتيب:', 'fr' => 'Nb équipes (classement) :', 'en' => 'Standings rows:' ),
			'widget_matches_limit'   => array( 'ar' => 'عدد المباريات:', 'fr' => 'Nb matchs :', 'en' => 'Matches limit:' ),
			'widget_lang_override'   => array( 'ar' => 'اللغة (اختياري):', 'fr' => 'Langue (optionnel) :', 'en' => 'Language override:' ),
			'widget_theme_override'  => array( 'ar' => 'المظهر:', 'fr' => 'Thème :', 'en' => 'Theme:' ),
			'star_cta'               => array(
				'ar' => 'هل أعجبتك الإضافة؟ ادعم المشروع المفتوح المصدر (Apache 2.0) بنجمة على GitHub.',
				'fr' => 'Vous aimez ClubPulse ? Soutenez le projet open source (Apache 2.0) avec une étoile sur GitHub.',
				'en' => 'Enjoying ClubPulse? Support this Apache-2.0 open-source plugin with a star on GitHub.',
			),
		);
	}
}
