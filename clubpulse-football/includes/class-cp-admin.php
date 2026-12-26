<?php
/**
 * WordPress Admin Console for ClubPulse Football (AR / FR / EN).
 * 3 clean tabs: Club & League Setup | Update Mode & Sync | Pages & Shortcodes.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CP_Admin {

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'add_menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
		add_action( 'admin_post_clubpulse_sync_now', array( __CLASS__, 'handle_sync_now' ) );
		add_action( 'admin_post_clubpulse_regen_token', array( __CLASS__, 'handle_regen_token' ) );
		add_action( 'admin_post_clubpulse_create_page', array( __CLASS__, 'handle_create_page' ) );
	}

	public static function add_menu() {
		add_menu_page(
			'ClubPulse Football',
			'ClubPulse',
			'manage_options',
			'clubpulse-settings',
			array( __CLASS__, 'render_page' ),
			'dashicons-awards',
			58
		);
	}

	public static function register_settings() {
		register_setting(
			'clubpulse_group',
			CLUBPULSE_OPTION_KEY,
			array(
				'sanitize_callback' => array( __CLASS__, 'sanitize_settings' ),
			)
		);
	}

	public static function enqueue_assets( $hook ) {
		if ( false === strpos( (string) $hook, 'clubpulse-settings' ) ) {
			return;
		}
		wp_enqueue_style(
			'clubpulse-style',
			CLUBPULSE_URL . 'assets/css/clubpulse.css',
			array(),
			CLUBPULSE_VERSION
		);
		wp_enqueue_script(
			'clubpulse-admin',
			CLUBPULSE_URL . 'assets/js/clubpulse-admin.js',
			array(),
			CLUBPULSE_VERSION,
			true
		);
	}

	/**
	 * Sanitizes settings POST payload and keeps WP-Cron in sync.
	 *
	 * @param mixed $input Raw settings array.
	 * @return array<string, mixed>
	 */
	public static function sanitize_settings( $input ) {
		$defaults = clubpulse_default_settings();
		$existing = clubpulse_get_settings();
		if ( ! is_array( $input ) ) {
			return $existing;
		}

		$lang = strtolower( trim( (string) ( $input['language'] ?? $existing['language'] ) ) );
		if ( ! in_array( $lang, array( 'auto', 'ar', 'fr', 'en' ), true ) ) {
			$lang = 'auto';
		}

		$mode_raw = (string) ( $input['data_source_mode'] ?? $existing['data_source_mode'] );
		$mode     = ( 'direct_live' === $mode_raw ) ? 'direct_live' : 'db_cache';

		$allowed_sched = array( 'daily', 'twicedaily', 'cp_every_6h', 'cp_every_2h' );
		$schedule      = (string) ( $input['sync_schedule'] ?? $existing['sync_schedule'] );
		if ( ! in_array( $schedule, $allowed_sched, true ) ) {
			$schedule = 'daily';
		}

		$theme = strtolower( trim( (string) ( $input['theme_mode'] ?? $existing['theme_mode'] ) ) );
		if ( ! in_array( $theme, array( 'auto', 'light', 'dark' ), true ) ) {
			$theme = 'auto';
		}

		$tz = sanitize_text_field( (string) ( $input['timezone'] ?? $existing['timezone'] ) );
		if ( '' === $tz ) {
			$tz = 'auto';
		}

		$accent = sanitize_hex_color( (string) ( $input['accent_color'] ?? $existing['accent_color'] ) ) ?: $defaults['accent_color'];
		$dark   = sanitize_hex_color( (string) ( $input['dark_surface'] ?? $existing['dark_surface'] ) ) ?: $defaults['dark_surface'];

		$comp_id   = max( 1, absint( $input['competition_id'] ?? $existing['competition_id'] ) );
		$comp_name = sanitize_text_field( (string) ( $input['competition_name'] ?? $existing['competition_name'] ) );
		$team_id   = absint( $input['team_id'] ?? $existing['team_id'] );
		$team_name = $team_id > 0 ? sanitize_text_field( (string) ( $input['team_name'] ?? $existing['team_name'] ) ) : '';

		CP_Cron::reschedule( $schedule );
		CP_API::clear_all_caches();

		return array(
			'language'         => $lang,
			'data_source_mode' => $mode,
			'competition_id'   => $comp_id,
			'competition_name' => $comp_name,
			'team_id'          => $team_id,
			'team_name'        => $team_name,
			'cache_minutes'    => max( 2, min( 120, absint( $input['cache_minutes'] ?? $existing['cache_minutes'] ) ) ),
			'sync_schedule'    => $schedule,
			'timezone'         => $tz,
			'theme_mode'       => $theme,
			'accent_color'     => $accent,
			'dark_surface'     => $dark,
			'cron_token'       => ! empty( $existing['cron_token'] ) ? (string) $existing['cron_token'] : clubpulse_generate_token(),
		);
	}

	public static function handle_sync_now() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Unauthorized' );
		}
		check_admin_referer( 'clubpulse_sync_now_action' );
		$report = CP_Cron::run_sync( 'manual' );
		wp_safe_redirect(
			add_query_arg(
				array(
					'page'   => 'clubpulse-settings',
					'tab'    => 'sync',
					'synced' => sanitize_key( (string) $report['status'] ),
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	public static function handle_regen_token() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Unauthorized' );
		}
		check_admin_referer( 'clubpulse_regen_token_action' );
		$settings               = clubpulse_get_settings();
		$settings['cron_token'] = clubpulse_generate_token();
		update_option( CLUBPULSE_OPTION_KEY, $settings );
		wp_safe_redirect(
			add_query_arg(
				array(
					'page'  => 'clubpulse-settings',
					'tab'   => 'sync',
					'token' => '1',
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	public static function handle_create_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Unauthorized' );
		}
		check_admin_referer( 'clubpulse_create_page_action' );
		$key    = isset( $_POST['page_key'] ) ? sanitize_key( (string) wp_unslash( $_POST['page_key'] ) ) : '';
		$status = ( isset( $_POST['page_status'] ) && 'draft' === $_POST['page_status'] ) ? 'draft' : 'publish';
		$res    = CP_Page_Generator::create_page( $key, $status );
		$code   = ! empty( $res['ok'] ) ? ( ! empty( $res['created'] ) ? 'created' : 'exists' ) : 'error';

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'    => 'clubpulse-settings',
					'tab'     => 'builder',
					'cp_page' => $code,
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	public static function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$s         = clubpulse_get_settings();
		$lang      = CP_I18n::resolve_lang();
		$dir       = CP_I18n::dir_attr( $lang );
		$tab       = isset( $_GET['tab'] ) ? sanitize_key( (string) wp_unslash( $_GET['tab'] ) ) : 'setup'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( ! in_array( $tab, array( 'setup', 'sync', 'builder' ), true ) ) {
			$tab = 'setup';
		}

		$cid       = absint( $s['competition_id'] );
		$tid       = absint( $s['team_id'] );
		$counts    = CP_DB::get_counts( $cid, $lang );
		$meta      = CP_DB::get_meta( $cid, $lang );
		$standings = CP_API::get_standings( $cid, $tid, $lang );
		$fav_row   = $standings['favorite_row'] ?? null;
		$next_cron = wp_next_scheduled( CP_Cron::HOOK_SCHEDULED );
		$tz_name   = clubpulse_resolve_timezone();
		$tz        = new DateTimeZone( $tz_name );

		$cron_url   = add_query_arg( array( 'token' => $s['cron_token'] ), rest_url( CP_Cron::REST_NAMESPACE . '/sync' ) );
		$import_url = rest_url( CP_Cron::REST_NAMESPACE . '/import' );
		$search_url = rest_url( CP_Cron::REST_NAMESPACE . '/catalog/search' );
		$teams_url  = rest_url( CP_Cron::REST_NAMESPACE . '/catalog/teams' );
		$endpoints  = CP_API::get_remote_endpoints( $cid, $tid, $lang );
		$rest_nonce = wp_create_nonce( 'wp_rest' );
		$base_url   = admin_url( 'admin.php?page=clubpulse-settings' );

		$js_cfg = array(
			'lang'       => $lang,
			'apiLangId'  => CP_I18n::api_lang_id( $lang ),
			'apiBase'    => CP_API::API_BASE,
			'nonce'      => $rest_nonce,
			'searchUrl'  => $search_url,
			'teamsUrl'   => $teams_url,
			'importUrl'  => $import_url,
			'endpoints'  => $endpoints,
			'compId'     => $cid,
			'teamId'     => $tid,
			'i18n'       => array(
				'copied'       => CP_I18n::t( 'copied', $lang ),
				'entireLeague' => CP_I18n::t( 'entire_league_opt', $lang ),
				'searching'    => '…',
				'noResults'    => '—',
			),
		);

		$presets = array(
			array( 'name' => 'Emerald', 'accent' => '#0E7C42', 'dark' => '#0B1F15' ),
			array( 'name' => 'Royal Blue', 'accent' => '#1D4ED8', 'dark' => '#0B1733' ),
			array( 'name' => 'Crimson', 'accent' => '#B91C1C', 'dark' => '#260B0B' ),
			array( 'name' => 'Gold', 'accent' => '#B7791F', 'dark' => '#1A160B' ),
			array( 'name' => 'Purple', 'accent' => '#6D28D9', 'dark' => '#160D29' ),
		);
		?>
		<div class="wrap cp-admin-wrap" dir="<?php echo esc_attr( $dir ); ?>" lang="<?php echo esc_attr( $lang ); ?>">
			<div class="cp-admin-header">
				<div>
					<h1><?php echo esc_html( CP_I18n::t( 'plugin_title', $lang ) ); ?> <span class="cp-ver">v<?php echo esc_html( CLUBPULSE_VERSION ); ?></span></h1>
					<p><?php echo esc_html( CP_I18n::t( 'plugin_subtitle', $lang ) ); ?></p>
				</div>
				<a class="button button-secondary" href="https://github.com/ABOURAYAN2019/clubpulse-football-wp" target="_blank" rel="noopener noreferrer">★ GitHub (Apache 2.0)</a>
			</div>

			<?php if ( ! empty( $_GET['synced'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
				<?php $st = sanitize_key( (string) wp_unslash( $_GET['synced'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
				<?php if ( 'ok' === $st ) : ?>
					<div class="notice notice-success is-dismissible"><p><?php echo esc_html( CP_I18n::t( 'sync_ok_notice', $lang ) ); ?></p></div>
				<?php elseif ( 'partial' === $st ) : ?>
					<div class="notice notice-warning is-dismissible"><p><?php echo esc_html( CP_I18n::t( 'sync_partial_notice', $lang ) ); ?></p></div>
				<?php else : ?>
					<div class="notice notice-error is-dismissible"><p><?php echo esc_html( CP_I18n::t( 'sync_error_notice', $lang ) ); ?></p></div>
				<?php endif; ?>
			<?php endif; ?>

			<?php if ( ! empty( $_GET['token'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
				<div class="notice notice-success is-dismissible"><p><?php echo esc_html( CP_I18n::t( 'token_regen_notice', $lang ) ); ?></p></div>
			<?php endif; ?>

			<?php if ( ! empty( $_GET['cp_page'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
				<?php $pg = sanitize_key( (string) wp_unslash( $_GET['cp_page'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
				<?php if ( 'created' === $pg ) : ?>
					<div class="notice notice-success is-dismissible"><p><?php echo esc_html( CP_I18n::t( 'page_created_notice', $lang ) ); ?></p></div>
				<?php elseif ( 'exists' === $pg ) : ?>
					<div class="notice notice-info is-dismissible"><p><?php echo esc_html( CP_I18n::t( 'page_exists_notice', $lang ) ); ?></p></div>
				<?php endif; ?>
			<?php endif; ?>

			<h2 class="nav-tab-wrapper cp-admin-tabs">
				<a href="<?php echo esc_url( add_query_arg( 'tab', 'setup', $base_url ) ); ?>" class="nav-tab<?php echo 'setup' === $tab ? ' nav-tab-active' : ''; ?>"><?php echo esc_html( CP_I18n::t( 'tab_setup', $lang ) ); ?></a>
				<a href="<?php echo esc_url( add_query_arg( 'tab', 'sync', $base_url ) ); ?>" class="nav-tab<?php echo 'sync' === $tab ? ' nav-tab-active' : ''; ?>"><?php echo esc_html( CP_I18n::t( 'tab_sync', $lang ) ); ?></a>
				<a href="<?php echo esc_url( add_query_arg( 'tab', 'builder', $base_url ) ); ?>" class="nav-tab<?php echo 'builder' === $tab ? ' nav-tab-active' : ''; ?>"><?php echo esc_html( CP_I18n::t( 'tab_builder', $lang ) ); ?></a>
			</h2>

			<script type="application/json" id="cp-admin-config"><?php echo wp_json_encode( $js_cfg ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></script>

			<?php if ( 'setup' === $tab ) : ?>
				<div class="cp-card">
					<h3><?php echo esc_html( CP_I18n::t( 'search_heading', $lang ) ); ?></h3>
					<p class="description"><?php echo esc_html( CP_I18n::t( 'search_hint', $lang ) ); ?></p>
					<div class="cp-search-bar">
						<input type="search" id="cp-live-search-input" class="regular-text" placeholder="<?php echo esc_attr( CP_I18n::t( 'search_placeholder', $lang ) ); ?>" />
						<button type="button" id="cp-live-search-btn" class="button button-secondary"><?php echo esc_html( CP_I18n::t( 'search_btn', $lang ) ); ?></button>
					</div>
					<div id="cp-live-search-results" class="cp-search-results" hidden></div>
				</div>

				<form method="post" action="options.php" class="cp-card">
					<?php settings_fields( 'clubpulse_group' ); ?>
					<input type="hidden" name="<?php echo esc_attr( CLUBPULSE_OPTION_KEY ); ?>[data_source_mode]" value="<?php echo esc_attr( (string) $s['data_source_mode'] ); ?>" />
					<input type="hidden" name="<?php echo esc_attr( CLUBPULSE_OPTION_KEY ); ?>[sync_schedule]" value="<?php echo esc_attr( (string) $s['sync_schedule'] ); ?>" />
					<input type="hidden" name="<?php echo esc_attr( CLUBPULSE_OPTION_KEY ); ?>[cache_minutes]" value="<?php echo esc_attr( (string) $s['cache_minutes'] ); ?>" />
					<input type="hidden" name="<?php echo esc_attr( CLUBPULSE_OPTION_KEY ); ?>[competition_name]" id="cp-comp-name" value="<?php echo esc_attr( (string) $s['competition_name'] ); ?>" />
					<input type="hidden" name="<?php echo esc_attr( CLUBPULSE_OPTION_KEY ); ?>[team_name]" id="cp-team-name" value="<?php echo esc_attr( (string) $s['team_name'] ); ?>" />

					<table class="form-table" role="presentation">
						<tr>
							<th scope="row"><label for="cp-language"><?php echo esc_html( CP_I18n::t( 'language_label', $lang ) ); ?></label></th>
							<td>
								<select id="cp-language" name="<?php echo esc_attr( CLUBPULSE_OPTION_KEY ); ?>[language]">
									<option value="auto" <?php selected( $s['language'], 'auto' ); ?>><?php echo esc_html( CP_I18n::t( 'lang_auto', $lang ) ); ?></option>
									<option value="ar" <?php selected( $s['language'], 'ar' ); ?>>العربية (RTL)</option>
									<option value="fr" <?php selected( $s['language'], 'fr' ); ?>>Français (LTR)</option>
									<option value="en" <?php selected( $s['language'], 'en' ); ?>>English (LTR)</option>
								</select>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="cp-comp-select"><?php echo esc_html( CP_I18n::t( 'competition_label', $lang ) ); ?></label></th>
							<td>
								<select id="cp-comp-select">
									<option value="">—</option>
									<?php foreach ( CP_Catalog::curated_competitions() as $comp ) : ?>
										<option value="<?php echo esc_attr( (string) $comp['id'] ); ?>" data-name="<?php echo esc_attr( (string) ( $comp[ $lang ] ?? $comp['en'] ) ); ?>" <?php selected( $cid, (int) $comp['id'] ); ?>>
											<?php echo esc_html( (string) ( $comp[ $lang ] ?? $comp['en'] ) . ' (' . $comp['region'] . ' — #' . $comp['id'] . ')' ); ?>
										</option>
									<?php endforeach; ?>
								</select>
								<button type="button" id="cp-load-teams-btn" class="button button-secondary"><?php echo esc_html( CP_I18n::t( 'load_teams_btn', $lang ) ); ?></button>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="cp-comp-id"><?php echo esc_html( CP_I18n::t( 'competition_id_label', $lang ) ); ?></label></th>
							<td>
								<input type="number" id="cp-comp-id" name="<?php echo esc_attr( CLUBPULSE_OPTION_KEY ); ?>[competition_id]" value="<?php echo esc_attr( (string) $cid ); ?>" class="small-text" min="1" />
								<span id="cp-comp-label-preview" class="description"><?php echo esc_html( (string) $s['competition_name'] ); ?></span>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="cp-team-select"><?php echo esc_html( CP_I18n::t( 'team_label', $lang ) ); ?></label></th>
							<td>
								<select id="cp-team-select">
									<option value="0"><?php echo esc_html( CP_I18n::t( 'entire_league_opt', $lang ) ); ?></option>
									<?php if ( $tid > 0 && ! empty( $s['team_name'] ) ) : ?>
										<option value="<?php echo esc_attr( (string) $tid ); ?>" selected><?php echo esc_html( (string) $s['team_name'] . ' (#' . $tid . ')' ); ?></option>
									<?php endif; ?>
								</select>
								<span id="cp-team-load-status" class="description"></span>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="cp-team-id"><?php echo esc_html( CP_I18n::t( 'team_id_label', $lang ) ); ?></label></th>
							<td>
								<input type="number" id="cp-team-id" name="<?php echo esc_attr( CLUBPULSE_OPTION_KEY ); ?>[team_id]" value="<?php echo esc_attr( (string) $tid ); ?>" class="small-text" min="0" />
								<span id="cp-team-label-preview" class="description"><?php echo esc_html( (string) $s['team_name'] ); ?></span>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="cp-timezone"><?php echo esc_html( CP_I18n::t( 'timezone_label', $lang ) ); ?></label></th>
							<td>
								<select id="cp-timezone" name="<?php echo esc_attr( CLUBPULSE_OPTION_KEY ); ?>[timezone]">
									<?php
									$tz_choices = array( 'auto', 'UTC', 'Africa/Casablanca', 'Europe/Paris', 'Europe/London', 'Europe/Madrid', 'Asia/Riyadh', 'Africa/Cairo', 'America/New_York' );
									foreach ( $tz_choices as $tzc ) :
										?>
										<option value="<?php echo esc_attr( $tzc ); ?>" <?php selected( $s['timezone'], $tzc ); ?>>
											<?php echo esc_html( 'auto' === $tzc ? CP_I18n::t( 'tz_auto', $lang ) : $tzc ); ?>
										</option>
									<?php endforeach; ?>
								</select>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="cp-theme-mode"><?php echo esc_html( CP_I18n::t( 'theme_mode_label', $lang ) ); ?></label></th>
							<td>
								<select id="cp-theme-mode" name="<?php echo esc_attr( CLUBPULSE_OPTION_KEY ); ?>[theme_mode]">
									<option value="auto" <?php selected( $s['theme_mode'], 'auto' ); ?>><?php echo esc_html( CP_I18n::t( 'theme_auto', $lang ) ); ?></option>
									<option value="light" <?php selected( $s['theme_mode'], 'light' ); ?>><?php echo esc_html( CP_I18n::t( 'theme_light', $lang ) ); ?></option>
									<option value="dark" <?php selected( $s['theme_mode'], 'dark' ); ?>><?php echo esc_html( CP_I18n::t( 'theme_dark', $lang ) ); ?></option>
								</select>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="cp-accent-color"><?php echo esc_html( CP_I18n::t( 'accent_color_label', $lang ) ); ?></label></th>
							<td>
								<input type="color" id="cp-accent-color" name="<?php echo esc_attr( CLUBPULSE_OPTION_KEY ); ?>[accent_color]" value="<?php echo esc_attr( (string) $s['accent_color'] ); ?>" />
								<span class="cp-presets-wrap">
									<strong><?php echo esc_html( CP_I18n::t( 'color_presets_label', $lang ) ); ?></strong>
									<?php foreach ( $presets as $p ) : ?>
										<button type="button" class="button button-small cp-preset-btn" data-accent="<?php echo esc_attr( $p['accent'] ); ?>" data-dark="<?php echo esc_attr( $p['dark'] ); ?>">
											<span class="cp-swatch" style="background:<?php echo esc_attr( $p['accent'] ); ?>;"></span><?php echo esc_html( $p['name'] ); ?>
										</button>
									<?php endforeach; ?>
								</span>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="cp-dark-surface"><?php echo esc_html( CP_I18n::t( 'dark_surface_label', $lang ) ); ?></label></th>
							<td>
								<input type="color" id="cp-dark-surface" name="<?php echo esc_attr( CLUBPULSE_OPTION_KEY ); ?>[dark_surface]" value="<?php echo esc_attr( (string) $s['dark_surface'] ); ?>" />
							</td>
						</tr>
					</table>
					<?php submit_button( CP_I18n::t( 'save_changes', $lang ) ); ?>
				</form>

			<?php elseif ( 'sync' === $tab ) : ?>
				<div class="cp-card">
					<h3><?php echo esc_html( CP_I18n::t( 'health_heading', $lang ) ); ?></h3>
					<p>
						<strong><?php echo esc_html( CP_I18n::t( 'active_mode_lbl', $lang ) ); ?></strong>
						<span class="cp-pill <?php echo 'direct_live' === $s['data_source_mode'] ? 'is-live' : 'is-db'; ?>">
							<?php echo esc_html( 'direct_live' === $s['data_source_mode'] ? CP_I18n::t( 'mode_live_title', $lang ) : CP_I18n::t( 'mode_db_title', $lang ) ); ?>
						</span>
					</p>
					<p>
						<strong><?php echo esc_html( CP_I18n::t( 'stored_rows_lbl', $lang ) ); ?></strong>
						<?php echo esc_html( sprintf( '%d %s • %d %s • %d %s', $counts['standings'], CP_I18n::t( 'teams_word', $lang ), $counts['fixtures'], CP_I18n::t( 'fixtures', $lang ), $counts['results'], CP_I18n::t( 'results', $lang ) ) ); ?>
					</p>
					<?php if ( ! empty( $fav_row ) ) : ?>
						<p>
							<strong><?php echo esc_html( (string) $fav_row['team_name'] ); ?>:</strong>
							#<?php echo (int) $fav_row['position']; ?> • <?php echo (int) $fav_row['points']; ?> <?php echo esc_html( CP_I18n::t( 'pts_word', $lang ) ); ?>
						</p>
					<?php endif; ?>
					<p>
						<strong><?php echo esc_html( CP_I18n::t( 'last_sync_lbl', $lang ) ); ?></strong>
						<?php echo ! empty( $meta['last_sync_at'] ) ? esc_html( wp_date( 'Y-m-d H:i', (int) $meta['last_sync_at'], $tz ) . ' (' . ( $meta['last_sync_source'] ?? '' ) . ')' ) : esc_html( CP_I18n::t( 'never', $lang ) ); ?>
						&nbsp;|&nbsp;
						<strong><?php echo esc_html( CP_I18n::t( 'next_cron_lbl', $lang ) ); ?></strong>
						<?php echo $next_cron ? esc_html( wp_date( 'Y-m-d H:i', (int) $next_cron, $tz ) ) : esc_html( CP_I18n::t( 'not_scheduled', $lang ) ); ?>
					</p>
					<?php if ( ! empty( $meta['last_sync_error'] ) ) : ?>
						<p class="cp-error-box"><strong><?php echo esc_html( CP_I18n::t( 'last_error_lbl', $lang ) ); ?></strong> <?php echo esc_html( (string) $meta['last_sync_error'] ); ?></p>
					<?php endif; ?>

					<div class="cp-actions-row">
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
							<?php wp_nonce_field( 'clubpulse_sync_now_action' ); ?>
							<input type="hidden" name="action" value="clubpulse_sync_now" />
							<button type="submit" class="button button-primary"><?php echo esc_html( CP_I18n::t( 'sync_now_btn', $lang ) ); ?></button>
						</form>
						<button type="button" id="cp-browser-sync-btn" class="button button-secondary"><?php echo esc_html( CP_I18n::t( 'browser_sync_btn', $lang ) ); ?></button>
						<span id="cp-browser-sync-status" class="description"></span>
					</div>
					<p class="description"><?php echo esc_html( CP_I18n::t( 'browser_sync_desc', $lang ) ); ?></p>
				</div>

				<form method="post" action="options.php" class="cp-card">
					<?php settings_fields( 'clubpulse_group' ); ?>
					<input type="hidden" name="<?php echo esc_attr( CLUBPULSE_OPTION_KEY ); ?>[language]" value="<?php echo esc_attr( (string) $s['language'] ); ?>" />
					<input type="hidden" name="<?php echo esc_attr( CLUBPULSE_OPTION_KEY ); ?>[competition_id]" value="<?php echo esc_attr( (string) $cid ); ?>" />
					<input type="hidden" name="<?php echo esc_attr( CLUBPULSE_OPTION_KEY ); ?>[competition_name]" value="<?php echo esc_attr( (string) $s['competition_name'] ); ?>" />
					<input type="hidden" name="<?php echo esc_attr( CLUBPULSE_OPTION_KEY ); ?>[team_id]" value="<?php echo esc_attr( (string) $tid ); ?>" />
					<input type="hidden" name="<?php echo esc_attr( CLUBPULSE_OPTION_KEY ); ?>[team_name]" value="<?php echo esc_attr( (string) $s['team_name'] ); ?>" />
					<input type="hidden" name="<?php echo esc_attr( CLUBPULSE_OPTION_KEY ); ?>[timezone]" value="<?php echo esc_attr( (string) $s['timezone'] ); ?>" />
					<input type="hidden" name="<?php echo esc_attr( CLUBPULSE_OPTION_KEY ); ?>[theme_mode]" value="<?php echo esc_attr( (string) $s['theme_mode'] ); ?>" />
					<input type="hidden" name="<?php echo esc_attr( CLUBPULSE_OPTION_KEY ); ?>[accent_color]" value="<?php echo esc_attr( (string) $s['accent_color'] ); ?>" />
					<input type="hidden" name="<?php echo esc_attr( CLUBPULSE_OPTION_KEY ); ?>[dark_surface]" value="<?php echo esc_attr( (string) $s['dark_surface'] ); ?>" />

					<h3><?php echo esc_html( CP_I18n::t( 'mode_heading', $lang ) ); ?></h3>
					<div class="cp-mode-grid">
						<label class="cp-mode-option<?php echo 'db_cache' === $s['data_source_mode'] ? ' is-selected' : ''; ?>">
							<input type="radio" name="<?php echo esc_attr( CLUBPULSE_OPTION_KEY ); ?>[data_source_mode]" value="db_cache" <?php checked( $s['data_source_mode'], 'db_cache' ); ?> />
							<strong><?php echo esc_html( CP_I18n::t( 'mode_db_title', $lang ) ); ?></strong>
							<span><?php echo esc_html( CP_I18n::t( 'mode_db_desc', $lang ) ); ?></span>
						</label>
						<label class="cp-mode-option<?php echo 'direct_live' === $s['data_source_mode'] ? ' is-selected' : ''; ?>">
							<input type="radio" name="<?php echo esc_attr( CLUBPULSE_OPTION_KEY ); ?>[data_source_mode]" value="direct_live" <?php checked( $s['data_source_mode'], 'direct_live' ); ?> />
							<strong><?php echo esc_html( CP_I18n::t( 'mode_live_title', $lang ) ); ?></strong>
							<span><?php echo esc_html( CP_I18n::t( 'mode_live_desc', $lang ) ); ?></span>
						</label>
					</div>

					<table class="form-table" role="presentation">
						<tr>
							<th scope="row"><label for="cp-schedule"><?php echo esc_html( CP_I18n::t( 'schedule_label', $lang ) ); ?></label></th>
							<td>
								<select id="cp-schedule" name="<?php echo esc_attr( CLUBPULSE_OPTION_KEY ); ?>[sync_schedule]">
									<option value="daily" <?php selected( $s['sync_schedule'], 'daily' ); ?>><?php echo esc_html( CP_I18n::t( 'sched_daily', $lang ) ); ?></option>
									<option value="twicedaily" <?php selected( $s['sync_schedule'], 'twicedaily' ); ?>><?php echo esc_html( CP_I18n::t( 'sched_twicedaily', $lang ) ); ?></option>
									<option value="cp_every_6h" <?php selected( $s['sync_schedule'], 'cp_every_6h' ); ?>><?php echo esc_html( CP_I18n::t( 'sched_6h', $lang ) ); ?></option>
									<option value="cp_every_2h" <?php selected( $s['sync_schedule'], 'cp_every_2h' ); ?>><?php echo esc_html( CP_I18n::t( 'sched_2h', $lang ) ); ?></option>
								</select>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="cp-cache-mins"><?php echo esc_html( CP_I18n::t( 'cache_minutes_label', $lang ) ); ?></label></th>
							<td>
								<input type="number" id="cp-cache-mins" name="<?php echo esc_attr( CLUBPULSE_OPTION_KEY ); ?>[cache_minutes]" value="<?php echo esc_attr( (string) $s['cache_minutes'] ); ?>" class="small-text" min="2" max="120" />
							</td>
						</tr>
					</table>
					<?php submit_button( CP_I18n::t( 'save_changes', $lang ) ); ?>
				</form>

				<div class="cp-card">
					<h3><?php echo esc_html( CP_I18n::t( 'cpanel_heading', $lang ) ); ?></h3>
					<div class="cp-copy-row" dir="ltr">
						<code id="cp-cron-cmd">curl -s "<?php echo esc_url( $cron_url ); ?>" >/dev/null 2>&1</code>
						<button type="button" class="button button-secondary cp-copy-btn" data-target="cp-cron-cmd"><?php echo esc_html( CP_I18n::t( 'copy_btn', $lang ) ); ?></button>
					</div>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin-top:10px;">
						<?php wp_nonce_field( 'clubpulse_regen_token_action' ); ?>
						<input type="hidden" name="action" value="clubpulse_regen_token" />
						<button type="submit" class="button button-small"><?php echo esc_html( CP_I18n::t( 'regen_token_btn', $lang ) ); ?></button>
					</form>
				</div>

			<?php else : ?>
				<?php
				$templates = CP_Page_Generator::templates( $lang );
				$existing  = CP_Page_Generator::get_existing_pages();
				?>
				<div class="cp-card">
					<h3><?php echo esc_html( CP_I18n::t( 'page_gen_heading', $lang ) ); ?></h3>
					<p class="description"><?php echo esc_html( CP_I18n::t( 'page_gen_desc', $lang ) ); ?></p>
					<div class="cp-gen-grid">
						<?php foreach ( $templates as $key => $tpl ) : ?>
							<div class="cp-gen-item">
								<h4><?php echo esc_html( $tpl['title'] ); ?></h4>
								<p><?php echo esc_html( $tpl['desc'] ); ?></p>
								<code dir="ltr"><?php echo esc_html( $tpl['shortcode'] ); ?></code>
								<div class="cp-gen-actions">
									<?php if ( ! empty( $existing[ $key ] ) ) : ?>
										<?php $pid = (int) $existing[ $key ]; ?>
										<a class="button button-primary" href="<?php echo esc_url( (string) get_permalink( $pid ) ); ?>" target="_blank" rel="noopener"><?php echo esc_html( CP_I18n::t( 'view_page', $lang ) ); ?></a>
										<a class="button button-secondary" href="<?php echo esc_url( (string) get_edit_post_link( $pid ) ); ?>"><?php echo esc_html( CP_I18n::t( 'edit_page', $lang ) ); ?></a>
									<?php else : ?>
										<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="cp-inline-form">
											<?php wp_nonce_field( 'clubpulse_create_page_action' ); ?>
											<input type="hidden" name="action" value="clubpulse_create_page" />
											<input type="hidden" name="page_key" value="<?php echo esc_attr( $key ); ?>" />
											<select name="page_status">
												<option value="publish"><?php echo esc_html( CP_I18n::t( 'status_publish', $lang ) ); ?></option>
												<option value="draft"><?php echo esc_html( CP_I18n::t( 'status_draft', $lang ) ); ?></option>
											</select>
											<button type="submit" class="button button-primary"><?php echo esc_html( CP_I18n::t( 'create_page_btn', $lang ) ); ?></button>
										</form>
									<?php endif; ?>
								</div>
							</div>
						<?php endforeach; ?>
					</div>
				</div>

				<div class="cp-card">
					<h3><?php echo esc_html( CP_I18n::t( 'builder_heading', $lang ) ); ?></h3>
					<div class="cp-builder-grid">
						<label>
							<span><?php echo esc_html( CP_I18n::t( 'type_label', $lang ) ); ?></span>
							<select id="cp-sc-type">
								<option value="clubpulse_hub">Hub (Standings + Fixtures + Results)</option>
								<option value="clubpulse_standings"><?php echo esc_html( CP_I18n::t( 'standings', $lang ) ); ?></option>
								<option value="clubpulse_fixtures"><?php echo esc_html( CP_I18n::t( 'fixtures', $lang ) ); ?></option>
								<option value="clubpulse_results"><?php echo esc_html( CP_I18n::t( 'results', $lang ) ); ?></option>
							</select>
						</label>
						<label>
							<span><?php echo esc_html( CP_I18n::t( 'mode_label', $lang ) ); ?></span>
							<select id="cp-sc-mode">
								<option value="compact"><?php echo esc_html( CP_I18n::t( 'mode_compact', $lang ) ); ?></option>
								<option value="full"><?php echo esc_html( CP_I18n::t( 'mode_full', $lang ) ); ?></option>
							</select>
						</label>
						<label>
							<span><?php echo esc_html( CP_I18n::t( 'limit_label', $lang ) ); ?></span>
							<input type="number" id="cp-sc-limit" value="8" min="0" max="40" />
						</label>
						<label>
							<span><?php echo esc_html( CP_I18n::t( 'theme_mode_label', $lang ) ); ?></span>
							<select id="cp-sc-theme">
								<option value="auto"><?php echo esc_html( CP_I18n::t( 'theme_auto', $lang ) ); ?></option>
								<option value="light"><?php echo esc_html( CP_I18n::t( 'theme_light', $lang ) ); ?></option>
								<option value="dark"><?php echo esc_html( CP_I18n::t( 'theme_dark', $lang ) ); ?></option>
							</select>
						</label>
						<label>
							<span><?php echo esc_html( CP_I18n::t( 'language_label', $lang ) ); ?></span>
							<select id="cp-sc-lang">
								<option value=""><?php echo esc_html( CP_I18n::t( 'lang_auto', $lang ) ); ?></option>
								<option value="ar">AR (RTL)</option>
								<option value="fr">FR (LTR)</option>
								<option value="en">EN (LTR)</option>
							</select>
						</label>
						<label class="cp-check-field">
							<input type="checkbox" id="cp-sc-teamonly" <?php checked( $tid > 0 ); ?> />
							<span><?php echo esc_html( CP_I18n::t( 'team_only_label', $lang ) ); ?></span>
						</label>
					</div>
					<div class="cp-copy-row" dir="ltr" style="margin-top:12px;">
						<code id="cp-sc-output">[clubpulse_hub standings_limit="8" matches_limit="5" team_only="<?php echo $tid > 0 ? '1' : '0'; ?>"]</code>
						<button type="button" class="button button-primary cp-copy-btn" data-target="cp-sc-output"><?php echo esc_html( CP_I18n::t( 'copy_btn', $lang ) ); ?></button>
					</div>
				</div>
			<?php endif; ?>

			<p class="cp-star-note"><?php echo esc_html( CP_I18n::t( 'star_cta', $lang ) ); ?></p>
		</div>
		<?php
	}
}
