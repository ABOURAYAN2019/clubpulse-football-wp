<?php
/**
 * Classic WordPress Sidebar Widgets for ClubPulse Football (AR/FR/EN).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

abstract class CP_Base_Widget extends WP_Widget {

	/**
	 * Renders shared optional language & theme override fields.
	 *
	 * @param array<string, mixed> $instance Saved values.
	 */
	protected function render_common_fields( $instance ) {
		$lang  = (string) ( $instance['lang'] ?? '' );
		$theme = (string) ( $instance['theme'] ?? 'auto' );
		?>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'lang' ) ); ?>"><?php echo esc_html( CP_I18n::t( 'widget_lang_override' ) ); ?></label>
			<select class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'lang' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'lang' ) ); ?>">
				<option value="" <?php selected( $lang, '' ); ?>><?php echo esc_html( CP_I18n::t( 'lang_auto' ) ); ?></option>
				<option value="ar" <?php selected( $lang, 'ar' ); ?>>العربية (RTL)</option>
				<option value="fr" <?php selected( $lang, 'fr' ); ?>>Français (LTR)</option>
				<option value="en" <?php selected( $lang, 'en' ); ?>>English (LTR)</option>
			</select>
		</p>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'theme' ) ); ?>"><?php echo esc_html( CP_I18n::t( 'widget_theme_override' ) ); ?></label>
			<select class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'theme' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'theme' ) ); ?>">
				<option value="auto" <?php selected( $theme, 'auto' ); ?>><?php echo esc_html( CP_I18n::t( 'theme_auto' ) ); ?></option>
				<option value="light" <?php selected( $theme, 'light' ); ?>><?php echo esc_html( CP_I18n::t( 'theme_light' ) ); ?></option>
				<option value="dark" <?php selected( $theme, 'dark' ); ?>><?php echo esc_html( CP_I18n::t( 'theme_dark' ) ); ?></option>
			</select>
		</p>
		<?php
	}

	/**
	 * Sanitizes lang & theme fields.
	 *
	 * @param array<string, mixed> $new_instance Input.
	 * @return array<string, string>
	 */
	protected function sanitize_common( $new_instance ) {
		$lang = strtolower( trim( (string) ( $new_instance['lang'] ?? '' ) ) );
		if ( ! in_array( $lang, array( 'ar', 'fr', 'en' ), true ) ) {
			$lang = '';
		}
		$theme = strtolower( trim( (string) ( $new_instance['theme'] ?? 'auto' ) ) );
		if ( ! in_array( $theme, array( 'auto', 'light', 'dark' ), true ) ) {
			$theme = 'auto';
		}
		return array(
			'lang'  => $lang,
			'theme' => $theme,
		);
	}
}

class CP_Hub_Widget extends CP_Base_Widget {

	public function __construct() {
		parent::__construct(
			'cp_hub_widget',
			CP_I18n::t( 'widget_hub_name' ),
			array( 'description' => CP_I18n::t( 'page_desc_hub' ) )
		);
	}

	public function widget( $args, $instance ) {
		echo $args['before_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		$title = ! empty( $instance['title'] ) ? $instance['title'] : CP_I18n::t( 'match_center', $instance['lang'] ?? null );
		if ( $title ) {
			echo $args['before_title'] . esc_html( $title ) . $args['after_title']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		echo CP_Renderer::render_hub( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			array(
				'default_tab'     => $instance['default_tab'] ?? 'standings',
				'standings_limit' => isset( $instance['standings_limit'] ) ? (int) $instance['standings_limit'] : 8,
				'matches_limit'   => isset( $instance['matches_limit'] ) ? (int) $instance['matches_limit'] : 5,
				'team_only'       => ! isset( $instance['team_only'] ) || ! empty( $instance['team_only'] ),
				'show_summary'    => ! isset( $instance['show_summary'] ) || ! empty( $instance['show_summary'] ),
				'lang'            => $instance['lang'] ?? '',
				'theme'           => $instance['theme'] ?? 'auto',
			)
		);
		echo $args['after_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	public function form( $instance ) {
		$title           = (string) ( $instance['title'] ?? CP_I18n::t( 'match_center' ) );
		$default_tab     = (string) ( $instance['default_tab'] ?? 'standings' );
		$standings_limit = isset( $instance['standings_limit'] ) ? (int) $instance['standings_limit'] : 8;
		$matches_limit   = isset( $instance['matches_limit'] ) ? (int) $instance['matches_limit'] : 5;
		$team_only       = ! isset( $instance['team_only'] ) || ! empty( $instance['team_only'] );
		$show_summary    = ! isset( $instance['show_summary'] ) || ! empty( $instance['show_summary'] );
		?>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>"><?php echo esc_html( CP_I18n::t( 'widget_title_field' ) ); ?></label>
			<input class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'title' ) ); ?>" type="text" value="<?php echo esc_attr( $title ); ?>" />
		</p>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'default_tab' ) ); ?>"><?php echo esc_html( CP_I18n::t( 'widget_default_tab' ) ); ?></label>
			<select class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'default_tab' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'default_tab' ) ); ?>">
				<option value="standings" <?php selected( $default_tab, 'standings' ); ?>><?php echo esc_html( CP_I18n::t( 'standings' ) ); ?></option>
				<option value="fixtures" <?php selected( $default_tab, 'fixtures' ); ?>><?php echo esc_html( CP_I18n::t( 'fixtures' ) ); ?></option>
				<option value="results" <?php selected( $default_tab, 'results' ); ?>><?php echo esc_html( CP_I18n::t( 'results' ) ); ?></option>
			</select>
		</p>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'standings_limit' ) ); ?>"><?php echo esc_html( CP_I18n::t( 'widget_standings_limit' ) ); ?></label>
			<input class="tiny-text" id="<?php echo esc_attr( $this->get_field_id( 'standings_limit' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'standings_limit' ) ); ?>" type="number" min="0" max="40" value="<?php echo esc_attr( (string) $standings_limit ); ?>" />
		</p>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'matches_limit' ) ); ?>"><?php echo esc_html( CP_I18n::t( 'widget_matches_limit' ) ); ?></label>
			<input class="tiny-text" id="<?php echo esc_attr( $this->get_field_id( 'matches_limit' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'matches_limit' ) ); ?>" type="number" min="1" max="20" value="<?php echo esc_attr( (string) $matches_limit ); ?>" />
		</p>
		<p>
			<input type="checkbox" id="<?php echo esc_attr( $this->get_field_id( 'team_only' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'team_only' ) ); ?>" value="1" <?php checked( $team_only ); ?> />
			<label for="<?php echo esc_attr( $this->get_field_id( 'team_only' ) ); ?>"><?php echo esc_html( CP_I18n::t( 'team_only_label' ) ); ?></label>
		</p>
		<p>
			<input type="checkbox" id="<?php echo esc_attr( $this->get_field_id( 'show_summary' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'show_summary' ) ); ?>" value="1" <?php checked( $show_summary ); ?> />
			<label for="<?php echo esc_attr( $this->get_field_id( 'show_summary' ) ); ?>"><?php echo esc_html( CP_I18n::t( 'show_summary_label' ) ); ?></label>
		</p>
		<?php
		$this->render_common_fields( $instance );
	}

	public function update( $new_instance, $old_instance ) {
		$tab = (string) ( $new_instance['default_tab'] ?? 'standings' );
		if ( ! in_array( $tab, array( 'standings', 'fixtures', 'results' ), true ) ) {
			$tab = 'standings';
		}
		return array_merge(
			array(
				'title'           => sanitize_text_field( (string) ( $new_instance['title'] ?? '' ) ),
				'default_tab'     => $tab,
				'standings_limit' => max( 0, min( 40, absint( $new_instance['standings_limit'] ?? 8 ) ) ),
				'matches_limit'   => max( 1, min( 20, absint( $new_instance['matches_limit'] ?? 5 ) ) ),
				'team_only'       => ! empty( $new_instance['team_only'] ) ? 1 : 0,
				'show_summary'    => ! empty( $new_instance['show_summary'] ) ? 1 : 0,
			),
			$this->sanitize_common( $new_instance )
		);
	}
}

class CP_Standings_Widget extends CP_Base_Widget {

	public function __construct() {
		parent::__construct(
			'cp_standings_widget',
			CP_I18n::t( 'widget_standings_name' ),
			array( 'description' => CP_I18n::t( 'page_desc_standings' ) )
		);
	}

	public function widget( $args, $instance ) {
		echo $args['before_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		$title = ! empty( $instance['title'] ) ? $instance['title'] : CP_I18n::t( 'standings', $instance['lang'] ?? null );
		if ( $title ) {
			echo $args['before_title'] . esc_html( $title ) . $args['after_title']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		echo CP_Renderer::render_standings( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			array(
				'mode'         => ( 'full' === ( $instance['mode'] ?? 'compact' ) ) ? 'full' : 'compact',
				'limit'        => isset( $instance['limit'] ) ? (int) $instance['limit'] : 8,
				'show_summary' => ! isset( $instance['show_summary'] ) || ! empty( $instance['show_summary'] ),
				'show_legend'  => ! empty( $instance['show_legend'] ),
				'lang'         => $instance['lang'] ?? '',
				'theme'        => $instance['theme'] ?? 'auto',
			)
		);
		echo $args['after_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	public function form( $instance ) {
		$title        = (string) ( $instance['title'] ?? CP_I18n::t( 'standings' ) );
		$mode         = (string) ( $instance['mode'] ?? 'compact' );
		$limit        = isset( $instance['limit'] ) ? (int) $instance['limit'] : 8;
		$show_summary = ! isset( $instance['show_summary'] ) || ! empty( $instance['show_summary'] );
		$show_legend  = ! empty( $instance['show_legend'] );
		?>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>"><?php echo esc_html( CP_I18n::t( 'widget_title_field' ) ); ?></label>
			<input class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'title' ) ); ?>" type="text" value="<?php echo esc_attr( $title ); ?>" />
		</p>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'mode' ) ); ?>"><?php echo esc_html( CP_I18n::t( 'mode_label' ) ); ?></label>
			<select class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'mode' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'mode' ) ); ?>">
				<option value="compact" <?php selected( $mode, 'compact' ); ?>><?php echo esc_html( CP_I18n::t( 'mode_compact' ) ); ?></option>
				<option value="full" <?php selected( $mode, 'full' ); ?>><?php echo esc_html( CP_I18n::t( 'mode_full' ) ); ?></option>
			</select>
		</p>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'limit' ) ); ?>"><?php echo esc_html( CP_I18n::t( 'widget_standings_limit' ) ); ?></label>
			<input class="tiny-text" id="<?php echo esc_attr( $this->get_field_id( 'limit' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'limit' ) ); ?>" type="number" min="0" max="40" value="<?php echo esc_attr( (string) $limit ); ?>" />
		</p>
		<p>
			<input type="checkbox" id="<?php echo esc_attr( $this->get_field_id( 'show_summary' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'show_summary' ) ); ?>" value="1" <?php checked( $show_summary ); ?> />
			<label for="<?php echo esc_attr( $this->get_field_id( 'show_summary' ) ); ?>"><?php echo esc_html( CP_I18n::t( 'show_summary_label' ) ); ?></label>
		</p>
		<p>
			<input type="checkbox" id="<?php echo esc_attr( $this->get_field_id( 'show_legend' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'show_legend' ) ); ?>" value="1" <?php checked( $show_legend ); ?> />
			<label for="<?php echo esc_attr( $this->get_field_id( 'show_legend' ) ); ?>"><?php echo esc_html( CP_I18n::t( 'show_legend_label' ) ); ?></label>
		</p>
		<?php
		$this->render_common_fields( $instance );
	}

	public function update( $new_instance, $old_instance ) {
		return array_merge(
			array(
				'title'        => sanitize_text_field( (string) ( $new_instance['title'] ?? '' ) ),
				'mode'         => ( 'full' === ( $new_instance['mode'] ?? 'compact' ) ) ? 'full' : 'compact',
				'limit'        => max( 0, min( 40, absint( $new_instance['limit'] ?? 8 ) ) ),
				'show_summary' => ! empty( $new_instance['show_summary'] ) ? 1 : 0,
				'show_legend'  => ! empty( $new_instance['show_legend'] ) ? 1 : 0,
			),
			$this->sanitize_common( $new_instance )
		);
	}
}

class CP_Fixtures_Widget extends CP_Base_Widget {

	public function __construct() {
		parent::__construct(
			'cp_fixtures_widget',
			CP_I18n::t( 'widget_fixtures_name' ),
			array( 'description' => CP_I18n::t( 'page_desc_fixtures' ) )
		);
	}

	public function widget( $args, $instance ) {
		echo $args['before_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		$title = ! empty( $instance['title'] ) ? $instance['title'] : CP_I18n::t( 'fixtures', $instance['lang'] ?? null );
		if ( $title ) {
			echo $args['before_title'] . esc_html( $title ) . $args['after_title']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		echo CP_Renderer::render_fixtures( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			array(
				'team_only' => ! isset( $instance['team_only'] ) || ! empty( $instance['team_only'] ),
				'limit'     => isset( $instance['limit'] ) ? (int) $instance['limit'] : 5,
				'lang'      => $instance['lang'] ?? '',
				'theme'     => $instance['theme'] ?? 'auto',
			)
		);
		echo $args['after_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	public function form( $instance ) {
		$title     = (string) ( $instance['title'] ?? CP_I18n::t( 'fixtures' ) );
		$limit     = isset( $instance['limit'] ) ? (int) $instance['limit'] : 5;
		$team_only = ! isset( $instance['team_only'] ) || ! empty( $instance['team_only'] );
		?>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>"><?php echo esc_html( CP_I18n::t( 'widget_title_field' ) ); ?></label>
			<input class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'title' ) ); ?>" type="text" value="<?php echo esc_attr( $title ); ?>" />
		</p>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'limit' ) ); ?>"><?php echo esc_html( CP_I18n::t( 'widget_matches_limit' ) ); ?></label>
			<input class="tiny-text" id="<?php echo esc_attr( $this->get_field_id( 'limit' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'limit' ) ); ?>" type="number" min="1" max="20" value="<?php echo esc_attr( (string) $limit ); ?>" />
		</p>
		<p>
			<input type="checkbox" id="<?php echo esc_attr( $this->get_field_id( 'team_only' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'team_only' ) ); ?>" value="1" <?php checked( $team_only ); ?> />
			<label for="<?php echo esc_attr( $this->get_field_id( 'team_only' ) ); ?>"><?php echo esc_html( CP_I18n::t( 'team_only_label' ) ); ?></label>
		</p>
		<?php
		$this->render_common_fields( $instance );
	}

	public function update( $new_instance, $old_instance ) {
		return array_merge(
			array(
				'title'     => sanitize_text_field( (string) ( $new_instance['title'] ?? '' ) ),
				'limit'     => max( 1, min( 20, absint( $new_instance['limit'] ?? 5 ) ) ),
				'team_only' => ! empty( $new_instance['team_only'] ) ? 1 : 0,
			),
			$this->sanitize_common( $new_instance )
		);
	}
}

class CP_Results_Widget extends CP_Base_Widget {

	public function __construct() {
		parent::__construct(
			'cp_results_widget',
			CP_I18n::t( 'widget_results_name' ),
			array( 'description' => CP_I18n::t( 'page_desc_results' ) )
		);
	}

	public function widget( $args, $instance ) {
		echo $args['before_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		$title = ! empty( $instance['title'] ) ? $instance['title'] : CP_I18n::t( 'results', $instance['lang'] ?? null );
		if ( $title ) {
			echo $args['before_title'] . esc_html( $title ) . $args['after_title']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		echo CP_Renderer::render_results( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			array(
				'team_only' => ! isset( $instance['team_only'] ) || ! empty( $instance['team_only'] ),
				'limit'     => isset( $instance['limit'] ) ? (int) $instance['limit'] : 5,
				'lang'      => $instance['lang'] ?? '',
				'theme'     => $instance['theme'] ?? 'auto',
			)
		);
		echo $args['after_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	public function form( $instance ) {
		$title     = (string) ( $instance['title'] ?? CP_I18n::t( 'results' ) );
		$limit     = isset( $instance['limit'] ) ? (int) $instance['limit'] : 5;
		$team_only = ! isset( $instance['team_only'] ) || ! empty( $instance['team_only'] );
		?>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>"><?php echo esc_html( CP_I18n::t( 'widget_title_field' ) ); ?></label>
			<input class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'title' ) ); ?>" type="text" value="<?php echo esc_attr( $title ); ?>" />
		</p>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'limit' ) ); ?>"><?php echo esc_html( CP_I18n::t( 'widget_matches_limit' ) ); ?></label>
			<input class="tiny-text" id="<?php echo esc_attr( $this->get_field_id( 'limit' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'limit' ) ); ?>" type="number" min="1" max="20" value="<?php echo esc_attr( (string) $limit ); ?>" />
		</p>
		<p>
			<input type="checkbox" id="<?php echo esc_attr( $this->get_field_id( 'team_only' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'team_only' ) ); ?>" value="1" <?php checked( $team_only ); ?> />
			<label for="<?php echo esc_attr( $this->get_field_id( 'team_only' ) ); ?>"><?php echo esc_html( CP_I18n::t( 'team_only_label' ) ); ?></label>
		</p>
		<?php
		$this->render_common_fields( $instance );
	}

	public function update( $new_instance, $old_instance ) {
		return array_merge(
			array(
				'title'     => sanitize_text_field( (string) ( $new_instance['title'] ?? '' ) ),
				'limit'     => max( 1, min( 20, absint( $new_instance['limit'] ?? 5 ) ) ),
				'team_only' => ! empty( $new_instance['team_only'] ) ? 1 : 0,
			),
			$this->sanitize_common( $new_instance )
		);
	}
}
