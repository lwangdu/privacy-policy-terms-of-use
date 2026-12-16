<?php
/**
 * Plugin administration.
 *
 * @package Privacy_Policy_Terms_Of_Use
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers settings and privacy guidance.
 */
final class PPTU_Admin {
	/**
	 * Registers WordPress hooks.
	 *
	 * @return void
	 */
	public function register_hooks() {
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_init', array( $this, 'add_privacy_policy_content' ) );
		add_action( 'admin_menu', array( $this, 'add_settings_page' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'admin_notices', array( $this, 'activation_notice' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( PPTU_FILE ), array( $this, 'action_links' ) );
	}

	/**
	 * Adds the settings screen.
	 *
	 * @return void
	 */
	public function add_settings_page() {
		add_options_page(
			__( 'Privacy & Terms', 'privacy-policy-terms-of-use' ),
			__( 'Privacy & Terms', 'privacy-policy-terms-of-use' ),
			'manage_options',
			'pptu-settings',
			array( $this, 'render_settings_page' )
		);
	}

	/**
	 * Registers the plugin option and fields.
	 *
	 * @return void
	 */
	public function register_settings() {
		register_setting(
			'pptu_settings_group',
			'pptu_settings',
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize_settings' ),
				'default'           => PPTU_Frontend::default_settings(),
			)
		);
		register_setting(
			'pptu_settings_group',
			'pptu_cookie_registry',
			array(
				'type'              => 'array',
				'sanitize_callback' => array( 'PPTU_Registry', 'sanitize_items' ),
				'default'           => array(),
			)
		);

		add_settings_section(
			'pptu_banner_section',
			__( 'Consent banner', 'privacy-policy-terms-of-use' ),
			array( $this, 'render_banner_section' ),
			'pptu-settings'
		);

		add_settings_field( 'pptu_enabled', __( 'Banner', 'privacy-policy-terms-of-use' ), array( $this, 'render_enabled_field' ), 'pptu-settings', 'pptu_banner_section' );
		add_settings_field( 'pptu_message', __( 'Banner message', 'privacy-policy-terms-of-use' ), array( $this, 'render_message_field' ), 'pptu-settings', 'pptu_banner_section' );
		add_settings_field( 'pptu_policy_version', __( 'Policy version', 'privacy-policy-terms-of-use' ), array( $this, 'render_version_field' ), 'pptu-settings', 'pptu_banner_section' );
		add_settings_field( 'pptu_consent_duration', __( 'Consent duration', 'privacy-policy-terms-of-use' ), array( $this, 'render_duration_field' ), 'pptu-settings', 'pptu_banner_section' );
		add_settings_section( 'pptu_services_section', __( 'Services', 'privacy-policy-terms-of-use' ), '__return_empty_string', 'pptu-settings' );
		add_settings_field( 'pptu_automatic_blocking', __( 'Automatic blocking', 'privacy-policy-terms-of-use' ), array( $this, 'render_automatic_blocking_field' ), 'pptu-settings', 'pptu_services_section' );
		add_settings_field( 'pptu_banner_design', __( 'Banner design', 'privacy-policy-terms-of-use' ), array( $this, 'render_banner_design_field' ), 'pptu-settings', 'pptu_banner_section' );
		add_settings_field( 'pptu_button_labels', __( 'Button labels', 'privacy-policy-terms-of-use' ), array( $this, 'render_button_labels_field' ), 'pptu-settings', 'pptu_banner_section' );
		add_settings_field( 'pptu_languages', __( 'Translations', 'privacy-policy-terms-of-use' ), array( $this, 'render_languages' ), 'pptu-settings', 'pptu_banner_section' );
		add_settings_field( 'pptu_services', __( 'Known services', 'privacy-policy-terms-of-use' ), array( $this, 'render_services_field' ), 'pptu-settings', 'pptu_services_section' );

		add_settings_section(
			'pptu_pages_section',
			__( 'Policy pages', 'privacy-policy-terms-of-use' ),
			array( $this, 'render_pages_section' ),
			'pptu-settings'
		);

		add_settings_field( 'pptu_rights_page', __( 'Privacy request page', 'privacy-policy-terms-of-use' ), array( $this, 'render_rights' ), 'pptu-settings', 'pptu_pages_section' );
		add_settings_field( 'pptu_privacy_page', __( 'Privacy Policy page', 'privacy-policy-terms-of-use' ), array( $this, 'render_privacy_page_field' ), 'pptu-settings', 'pptu_pages_section' );
		add_settings_field( 'pptu_terms_page', __( 'Terms of Use page', 'privacy-policy-terms-of-use' ), array( $this, 'render_terms_page_field' ), 'pptu-settings', 'pptu_pages_section' );

		add_settings_section(
			'pptu_registry_section',
			__( 'Cookie inventory', 'privacy-policy-terms-of-use' ),
			array( $this, 'render_registry_section' ),
			'pptu-settings'
		);
		add_settings_field( 'pptu_cookie_registry', __( 'Documented cookies', 'privacy-policy-terms-of-use' ), array( $this, 'render_cookie_registry_field' ), 'pptu-settings', 'pptu_registry_section' );
	}

	/**
	 * Loads settings-screen assets only on this plugin's page.
	 *
	 * @param string $hook_suffix Current admin screen hook.
	 * @return void
	 */
	public function enqueue_assets( $hook_suffix ) {
		if ( 'settings_page_pptu-settings' !== $hook_suffix ) {
			return;
		}

		wp_enqueue_style( 'pptu-preview', PPTU_URL . 'assets/css/consent.css', array(), PPTU_VERSION );
		wp_enqueue_style( 'pptu-admin', PPTU_URL . 'assets/css/admin.css', array(), PPTU_VERSION );
		wp_enqueue_script( 'pptu-admin', PPTU_URL . 'assets/js/admin.js', array(), PPTU_VERSION, true );
	}

	/**
	 * Sanitizes all plugin settings.
	 *
	 * @param mixed $input Submitted option value.
	 * @return array
	 */
	public function sanitize_settings( $input ) {
		$defaults         = PPTU_Frontend::default_settings();
		$input            = is_array( $input ) ? $input : array();
		$duration         = isset( $input['consent_duration'] ) ? absint( $input['consent_duration'] ) : $defaults['consent_duration'];
		$version          = isset( $input['policy_version'] ) ? sanitize_text_field( $input['policy_version'] ) : $defaults['policy_version'];
		$privacy          = $this->sanitize_page_id( $input['privacy_page_id'] ?? 0 );
		$layout           = isset( $input['banner_layout'] ) ? sanitize_key( $input['banner_layout'] ) : $defaults['banner_layout'];
		$position         = isset( $input['banner_position'] ) ? sanitize_key( $input['banner_position'] ) : $defaults['banner_position'];
		$background_color = $this->sanitize_color( $input['background_color'] ?? '', $defaults['background_color'] );
		$text_color       = $this->sanitize_contrasting_color( $input['text_color'] ?? '', $background_color, $defaults['text_color'] );
		$accent_color     = $this->sanitize_contrasting_color( $input['accent_color'] ?? '', $background_color, $defaults['accent_color'] );

		$translations = array();
		foreach ( (array) ( $input['translations'] ?? array() ) as $row ) {
			if ( ! is_array( $row ) || ! preg_match( '/^[a-zA-Z0-9_@-]{2,32}$/D', (string) ( $row['locale'] ?? '' ) ) ) {
				continue;
			}
			foreach ( array( 'message', 'accept_label', 'reject_label', 'manage_label', 'save_label' ) as $key ) {
				$value = sanitize_text_field( $row[ $key ] ?? '' );
				if ( '' !== $value ) {
					$translations[ $row['locale'] ][ $key ] = $value;
				}
			}
		}

		if ( $privacy ) {
			update_option( 'wp_page_for_privacy_policy', $privacy );
		}

		return array(
			'translations'     => $translations,
			'settings_version' => PPTU_SETTINGS_VERSION,
			'enabled'          => empty( $input['enabled'] ) ? 0 : 1,
			'auto_blocking'    => empty( $input['auto_blocking'] ) ? 0 : 1,
			'block_embeds'     => empty( $input['block_embeds'] ) ? 0 : 1,
			'california'       => empty( $input['california'] ) ? 0 : 1,
			'rights_page_id'   => $this->sanitize_page_id( $input['rights_page_id'] ?? 0 ),
			'respect_gpc'      => empty( $input['respect_gpc'] ) ? 0 : 1,
			'privacy_page_id'  => $privacy,
			'terms_page_id'    => $this->sanitize_page_id( $input['terms_page_id'] ?? 0 ),
			'message'          => isset( $input['message'] ) ? sanitize_textarea_field( $input['message'] ) : $defaults['message'],
			'policy_version'   => '' === $version ? $defaults['policy_version'] : $version,
			'consent_duration' => min( 365, max( 1, $duration ) ),
			'banner_layout'    => in_array( $layout, array( 'bar', 'box' ), true ) ? $layout : $defaults['banner_layout'],
			'banner_position'  => in_array( $position, array( 'bottom', 'top' ), true ) ? $position : $defaults['banner_position'],
			'background_color' => $background_color,
			'text_color'       => $text_color,
			'accent_color'     => $accent_color,
			'accept_label'     => $this->sanitize_label( $input['accept_label'] ?? '', $defaults['accept_label'] ),
			'reject_label'     => $this->sanitize_label( $input['reject_label'] ?? '', $defaults['reject_label'] ),
			'manage_label'     => $this->sanitize_label( $input['manage_label'] ?? '', $defaults['manage_label'] ),
			'save_label'       => $this->sanitize_label( $input['save_label'] ?? '', $defaults['save_label'] ),
			'services'         => PPTU_Services::sanitize_settings( $input['services'] ?? array() ),
		);
	}

	/**
	 * Sanitizes a hexadecimal color with a known fallback.
	 *
	 * @param mixed  $color    Submitted color.
	 * @param string $fallback Default color.
	 * @return string
	 */
	private function sanitize_color( $color, $fallback ) {
		$color = sanitize_hex_color( (string) $color );

		return $color ? $color : $fallback;
	}

	/**
	 * Ensures a configured foreground color has WCAG AA text contrast.
	 *
	 * @param mixed  $color      Submitted foreground color.
	 * @param string $background Sanitized background color.
	 * @param string $fallback   Preferred fallback color.
	 * @return string
	 */
	private function sanitize_contrasting_color( $color, $background, $fallback ) {
		$color = $this->sanitize_color( $color, $fallback );

		if ( $this->contrast_ratio( $color, $background ) >= 4.5 ) {
			return $color;
		}

		if ( $this->contrast_ratio( $fallback, $background ) >= 4.5 ) {
			return $fallback;
		}

		return $this->contrast_ratio( '#000000', $background ) >= $this->contrast_ratio( '#ffffff', $background ) ? '#000000' : '#ffffff';
	}

	/**
	 * Calculates the WCAG contrast ratio between two six-digit hex colors.
	 *
	 * @param string $first  First color.
	 * @param string $second Second color.
	 * @return float
	 */
	private function contrast_ratio( $first, $second ) {
		$first_luminance  = $this->relative_luminance( $first );
		$second_luminance = $this->relative_luminance( $second );
		$lighter          = max( $first_luminance, $second_luminance );
		$darker           = min( $first_luminance, $second_luminance );

		return ( $lighter + 0.05 ) / ( $darker + 0.05 );
	}

	/**
	 * Calculates WCAG relative luminance for a six-digit hex color.
	 *
	 * @param string $color Hex color.
	 * @return float
	 */
	private function relative_luminance( $color ) {
		$color = ltrim( $color, '#' );

		if ( 3 === strlen( $color ) ) {
			$color = $color[0] . $color[0] . $color[1] . $color[1] . $color[2] . $color[2];
		}

		$channels = array(
			hexdec( substr( $color, 0, 2 ) ) / 255,
			hexdec( substr( $color, 2, 2 ) ) / 255,
			hexdec( substr( $color, 4, 2 ) ) / 255,
		);

		foreach ( $channels as &$channel ) {
			$channel = $channel <= 0.04045 ? $channel / 12.92 : ( ( $channel + 0.055 ) / 1.055 ) ** 2.4;
		}
		unset( $channel );

		return ( 0.2126 * $channels[0] ) + ( 0.7152 * $channels[1] ) + ( 0.0722 * $channels[2] );
	}

	/**
	 * Sanitizes a required button label.
	 *
	 * @param mixed  $label    Submitted label.
	 * @param string $fallback Default label.
	 * @return string
	 */
	private function sanitize_label( $label, $fallback ) {
		$label = sanitize_text_field( (string) $label );

		return '' === $label ? $fallback : $label;
	}

	/**
	 * Ensures the selected post is a page.
	 *
	 * @param mixed $page_id Submitted page ID.
	 * @return int
	 */
	private function sanitize_page_id( $page_id ) {
		$page_id = absint( $page_id );

		return $page_id && 'page' === get_post_type( $page_id ) ? $page_id : 0;
	}

	/**
	 * Renders the settings page.
	 *
	 * @return void
	 */
	public function render_settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		?>
		<div class="wrap pptu-dashboard">
			<h1><?php esc_html_e( 'Privacy Policy & Terms of Use', 'privacy-policy-terms-of-use' ); ?></h1>
			<p><?php esc_html_e( 'Review and publish the starter pages before linking them publicly. The templates are not legal advice.', 'privacy-policy-terms-of-use' ); ?></p>
			<?php $this->review_panel(); ?>
			<nav class="nav-tab-wrapper" hidden aria-label="<?php esc_attr_e( 'Privacy settings', 'privacy-policy-terms-of-use' ); ?>"></nav>
			<form action="options.php" method="post" id="pptu-options">
				<?php
				settings_fields( 'pptu_settings_group' );
				global $wp_settings_sections;
				foreach ( $wp_settings_sections['pptu-settings'] as $section ) {
					?>
					<section class="pptu-admin-panel" id="<?php echo esc_attr( $section['id'] ); ?>">
						<h2><?php echo esc_html( $section['title'] ); ?></h2>
						<?php call_user_func( $section['callback'], $section ); ?>
						<table class="form-table" role="presentation"><?php do_settings_fields( 'pptu-settings', $section['id'] ); ?></table>
						<?php if ( 'pptu_banner_section' === $section['id'] ) : ?>
							<h3><?php esc_html_e( 'Live preview', 'privacy-policy-terms-of-use' ); ?></h3>
							<div id="pptu-preview" inert>
								<div class="pptu-banner">
									<div class="pptu-banner__content"><strong><?php esc_html_e( 'Your privacy choices', 'privacy-policy-terms-of-use' ); ?></strong><p class="pptu-banner__message"></p></div>
									<div class="pptu-banner__actions"><span class="pptu-button pptu-button--primary"></span><span class="pptu-button pptu-button--primary"></span><span class="pptu-link-button"></span></div>
								</div>
							</div>
						<?php endif; ?>
					</section>
					<?php
				}
				submit_button();
				?>
			</form>
			<?php PPTU_Scanner::render_panel(); ?>
		</div>
		<?php
	}

	/** Link a reviewed page to the preference dialog. */
	public function render_rights() {
		$this->render_page_dropdown( 'rights_page_id' );
		echo '<p>' . esc_html__( 'Place [pptu_privacy_request] on the selected page. Exclude it from page caching and test outgoing email.', 'privacy-policy-terms-of-use' ) . '</p>';
	}

	/** Show review tasks without inferring legal compliance. */
	private function review_panel() {
		$s        = PPTU_Frontend::get_settings();
		$scan     = get_option( 'pptu_scan_results', array() );
		$warnings = array();
		foreach ( array(
			'privacy_page_id' => __( 'Publish a reviewed privacy notice and select it under Policy pages.', 'privacy-policy-terms-of-use' ),
			'terms_page_id'   => __( 'The terms page is missing or unpublished.', 'privacy-policy-terms-of-use' ),
			'rights_page_id'  => __( 'Select a published page for privacy requests.', 'privacy-policy-terms-of-use' ),
		) as $key => $message ) {
			if ( ! $s[ $key ] || 'publish' !== get_post_status( $s[ $key ] ) || post_password_required( $s[ $key ] ) ) {
				$warnings[] = $message;
			}
		}
		foreach ( array(
			'enabled'       => __( 'The consent banner is off.', 'privacy-policy-terms-of-use' ),
			'auto_blocking' => __( 'Script blocking is off.', 'privacy-policy-terms-of-use' ),
			'block_embeds'  => __( 'Embed blocking is off.', 'privacy-policy-terms-of-use' ),
			'respect_gpc'   => __( 'Global Privacy Control handling is off.', 'privacy-policy-terms-of-use' ),
			'california'    => __( 'California controls are hidden.', 'privacy-policy-terms-of-use' ),
		) as $key => $message ) {
			if ( empty( $s[ $key ] ) ) {
				$warnings[] = $message;
			}
		}
		if ( empty( $scan['last_run'] ) || $scan['last_run'] < current_datetime()->modify( '-30 days' )->format( 'Y-m-d H:i:s' ) || ! empty( $scan['failures'] ) ) {
			$warnings[] = __( 'Run a new scan. The last scan is missing, incomplete or over 30 days old.', 'privacy-policy-terms-of-use' );
		}
		foreach ( array_keys( $scan['services'] ?? array() ) as $id ) {
			if ( empty( $s['services'][ $id ]['enabled'] ) ) {
				$warnings[] = sprintf( /* translators: %s: service ID. */ __( 'Review disabled blocking for %s.', 'privacy-policy-terms-of-use' ), $id );
			}
		}
		if ( in_array( 'unclassified', wp_list_pluck( PPTU_Registry::get_items(), 'category' ), true ) ) {
			$warnings[] = __( 'Review unclassified cookies in Cookie inventory.', 'privacy-policy-terms-of-use' );
		}
		?>
		<div class="card pptu-review">
			<h2><?php esc_html_e( 'Privacy review', 'privacy-policy-terms-of-use' ); ?></h2>
			<ul class="ul-disc">
				<?php foreach ( $warnings as $warning ) : ?>
					<li><?php echo esc_html( $warning ); ?></li>
				<?php endforeach; ?>
			</ul>
			<p><?php esc_html_e( 'Check actual network traffic and vendor opt-outs separately. Process confirmed requests in WordPress Tools.', 'privacy-policy-terms-of-use' ); ?></p>
			<?php if ( current_user_can( 'export_others_personal_data' ) ) : ?>
				<a class="button" href="<?php echo esc_url( admin_url( 'export-personal-data.php' ) ); ?>"><?php esc_html_e( 'Export Personal Data', 'privacy-policy-terms-of-use' ); ?></a>
			<?php endif; ?>
			<?php if ( current_user_can( 'erase_others_personal_data' ) ) : ?>
				<a class="button" href="<?php echo esc_url( admin_url( 'erase-personal-data.php' ) ); ?>"><?php esc_html_e( 'Erase Personal Data', 'privacy-policy-terms-of-use' ); ?></a>
			<?php endif; ?>
			<details><summary><?php esc_html_e( 'Editable policy starters to copy into a draft', 'privacy-policy-terms-of-use' ); ?></summary>
				<?php echo wp_kses_post( PPTU_Activator::regional_content() ); ?>
			</details>
		</div>
		<?php
	}

	/**
	 * Describes banner settings.
	 *
	 * @return void
	 */
	public function render_banner_section() {
		echo '<p>' . esc_html__( 'Review the Services tab to enable blocking for individual services. Save changes before scanning.', 'privacy-policy-terms-of-use' ) . '</p>';
	}

	/**
	 * Describes page settings.
	 *
	 * @return void
	 */
	public function render_pages_section() {
		echo '<p>' . esc_html__( 'Only published pages are linked from the consent interface.', 'privacy-policy-terms-of-use' ) . '</p>';
	}

	/**
	 * Describes the editable cookie inventory.
	 *
	 * @return void
	 */
	public function render_registry_section() {
		echo '<p>' . wp_kses_post( __( 'Review scanner suggestions, add missing cookies, and use <code>[pptu_cookie_policy]</code> on a policy page to display this inventory.', 'privacy-policy-terms-of-use' ) ) . '</p>';
	}

	/**
	 * Renders the enabled field.
	 *
	 * @return void
	 */
	public function render_enabled_field() {
		$settings = PPTU_Frontend::get_settings();
		?>
		<label>
			<input type="checkbox" name="pptu_settings[enabled]" value="1" <?php checked( $settings['enabled'], 1 ); ?>>
			<?php esc_html_e( 'Show the consent banner and Privacy settings control.', 'privacy-policy-terms-of-use' ); ?>
		</label>
		<?php
	}

	/**
	 * Renders the message field.
	 *
	 * @return void
	 */
	public function render_message_field() {
		$settings = PPTU_Frontend::get_settings();
		?>
		<textarea class="large-text" rows="3" name="pptu_settings[message]" required><?php echo esc_textarea( $settings['message'] ); ?></textarea>
		<?php
	}

	/**
	 * Renders the policy version field.
	 *
	 * @return void
	 */
	public function render_version_field() {
		$settings = PPTU_Frontend::get_settings();
		?>
		<input class="regular-text" type="text" name="pptu_settings[policy_version]" value="<?php echo esc_attr( $settings['policy_version'] ); ?>" required>
		<p class="description"><?php esc_html_e( 'Change this value after a material policy update to request consent again.', 'privacy-policy-terms-of-use' ); ?></p>
		<?php
	}

	/**
	 * Renders the duration field.
	 *
	 * @return void
	 */
	public function render_duration_field() {
		$settings = PPTU_Frontend::get_settings();
		?>
		<input class="small-text" type="number" min="1" max="365" name="pptu_settings[consent_duration]" value="<?php echo esc_attr( $settings['consent_duration'] ); ?>"> <?php esc_html_e( 'days', 'privacy-policy-terms-of-use' ); ?>
		<?php
	}

	/**
	 * Renders automatic blocking and privacy-signal controls.
	 *
	 * @return void
	 */
	public function render_automatic_blocking_field() {
		$settings = PPTU_Frontend::get_settings();
		?>
		<fieldset>
			<label><input type="checkbox" name="pptu_settings[auto_blocking]" value="1" <?php checked( $settings['auto_blocking'], 1 ); ?>> <?php esc_html_e( 'Automatically gate known external WordPress scripts.', 'privacy-policy-terms-of-use' ); ?></label><br>
			<label><input type="checkbox" name="pptu_settings[block_embeds]" value="1" <?php checked( $settings['block_embeds'], 1 ); ?>> <?php esc_html_e( 'Replace known third-party iframes in post content with local placeholders.', 'privacy-policy-terms-of-use' ); ?></label><br>
			<label><input type="checkbox" name="pptu_settings[california]" value="1" <?php checked( $settings['california'], 1 ); ?>> <?php esc_html_e( 'Show California sale, sharing and sensitive information choices for this browser.', 'privacy-policy-terms-of-use' ); ?></label><br>
			<label><input type="checkbox" name="pptu_settings[respect_gpc]" value="1" <?php checked( $settings['respect_gpc'], 1 ); ?>> <?php esc_html_e( 'Treat a browser Global Privacy Control signal as rejection of optional categories.', 'privacy-policy-terms-of-use' ); ?></label>
		</fieldset>
		<p class="description"><?php esc_html_e( 'Automatic blocking is signature-based. Test every tracking and embed integration on the public site.', 'privacy-policy-terms-of-use' ); ?></p>
		<?php
	}

	/**
	 * Renders banner layout and color controls.
	 *
	 * @return void
	 */
	public function render_banner_design_field() {
		$settings = PPTU_Frontend::get_settings();
		?>
		<div class="pptu-design-grid">
			<label><?php esc_html_e( 'Layout', 'privacy-policy-terms-of-use' ); ?>
				<select name="pptu_settings[banner_layout]">
					<option value="bar" <?php selected( $settings['banner_layout'], 'bar' ); ?>><?php esc_html_e( 'Compact bar', 'privacy-policy-terms-of-use' ); ?></option>
					<option value="box" <?php selected( $settings['banner_layout'], 'box' ); ?>><?php esc_html_e( 'Compact box', 'privacy-policy-terms-of-use' ); ?></option>
				</select>
			</label>
			<label><?php esc_html_e( 'Position', 'privacy-policy-terms-of-use' ); ?>
				<select name="pptu_settings[banner_position]">
					<option value="bottom" <?php selected( $settings['banner_position'], 'bottom' ); ?>><?php esc_html_e( 'Bottom', 'privacy-policy-terms-of-use' ); ?></option>
					<option value="top" <?php selected( $settings['banner_position'], 'top' ); ?>><?php esc_html_e( 'Top', 'privacy-policy-terms-of-use' ); ?></option>
				</select>
			</label>
			<label><?php esc_html_e( 'Background', 'privacy-policy-terms-of-use' ); ?> <input type="color" name="pptu_settings[background_color]" value="<?php echo esc_attr( $settings['background_color'] ); ?>"></label>
			<label><?php esc_html_e( 'Text', 'privacy-policy-terms-of-use' ); ?> <input type="color" name="pptu_settings[text_color]" value="<?php echo esc_attr( $settings['text_color'] ); ?>"></label>
			<label><?php esc_html_e( 'Buttons', 'privacy-policy-terms-of-use' ); ?> <input type="color" name="pptu_settings[accent_color]" value="<?php echo esc_attr( $settings['accent_color'] ); ?>"></label>
		</div>
		<?php
	}

	/** Renders existing locale overrides plus a blank row. */
	public function render_languages() {
		$settings = PPTU_Frontend::get_settings();
		$rows     = $settings['translations'] ?? array();
		$rows[''] = array();
		$fields   = array(
			'locale'       => __( 'Locale (e.g. es_ES)', 'privacy-policy-terms-of-use' ),
			'message'      => __( 'Message', 'privacy-policy-terms-of-use' ),
			'accept_label' => __( 'Accept', 'privacy-policy-terms-of-use' ),
			'reject_label' => __( 'Reject', 'privacy-policy-terms-of-use' ),
			'manage_label' => __( 'Manage', 'privacy-policy-terms-of-use' ),
			'save_label'   => __( 'Save', 'privacy-policy-terms-of-use' ),
		);
		foreach ( $rows as $locale => $row ) {
			$row['locale'] = $locale;
			echo '<fieldset>';
			foreach ( $fields as $key => $label ) {
				?>
				<label class="pptu-inline-field"><?php echo esc_html( $label ); ?>
					<input name="pptu_settings[translations][<?php echo esc_attr( $locale ? $locale : 'new' ); ?>][<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( $row[ $key ] ?? '' ); ?>">
				</label>
				<?php
			}
			echo '</fieldset>';
		}
	}

	/**
	 * Renders editable action labels.
	 *
	 * @return void
	 */
	public function render_button_labels_field() {
		$settings = PPTU_Frontend::get_settings();
		$labels   = array(
			'accept_label' => __( 'Accept', 'privacy-policy-terms-of-use' ),
			'reject_label' => __( 'Reject', 'privacy-policy-terms-of-use' ),
			'manage_label' => __( 'Manage', 'privacy-policy-terms-of-use' ),
			'save_label'   => __( 'Save', 'privacy-policy-terms-of-use' ),
		);

		foreach ( $labels as $key => $label ) {
			?>
			<label class="pptu-inline-field"><?php echo esc_html( $label ); ?> <input type="text" name="pptu_settings[<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( $settings[ $key ] ); ?>" required></label>
			<?php
		}
	}

	/**
	 * Renders enablement and category controls for known services.
	 *
	 * @return void
	 */
	public function render_services_field() {
		$settings    = PPTU_Frontend::get_settings();
		$definitions = PPTU_Services::definitions();
		$categories  = $this->category_labels();
		?>
		<table class="widefat striped pptu-services-table">
			<thead><tr><th><?php esc_html_e( 'Block', 'privacy-policy-terms-of-use' ); ?></th><th><?php esc_html_e( 'Service', 'privacy-policy-terms-of-use' ); ?></th><th><?php esc_html_e( 'Category', 'privacy-policy-terms-of-use' ); ?></th></tr></thead>
			<tbody>
			<?php foreach ( $definitions as $service_id => $definition ) : ?>
				<tr>
					<td><input type="checkbox" name="pptu_settings[services][<?php echo esc_attr( $service_id ); ?>][enabled]" value="1" <?php checked( $settings['services'][ $service_id ]['enabled'], 1 ); ?> aria-label="<?php echo esc_attr( sprintf( /* translators: %s: service name. */ __( 'Automatically block %s', 'privacy-policy-terms-of-use' ), $definition['name'] ) ); ?>"></td>
					<td><?php echo esc_html( $definition['name'] ); ?></td>
					<td><select name="pptu_settings[services][<?php echo esc_attr( $service_id ); ?>][category]" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: service name. */ __( '%s category', 'privacy-policy-terms-of-use' ), $definition['name'] ) ); ?>">
						<?php foreach ( $categories as $category => $label ) : ?>
							<option value="<?php echo esc_attr( $category ); ?>" <?php selected( $settings['services'][ $service_id ]['category'], $category ); ?>><?php echo esc_html( $label ); ?></option>
						<?php endforeach; ?>
					</select></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		<?php
	}

	/**
	 * Renders the privacy page field.
	 *
	 * @return void
	 */
	public function render_privacy_page_field() {
		$this->render_page_dropdown( 'privacy_page_id' );
	}

	/**
	 * Renders the terms page field.
	 *
	 * @return void
	 */
	public function render_terms_page_field() {
		$this->render_page_dropdown( 'terms_page_id' );
	}

	/**
	 * Renders a page selector.
	 *
	 * @param string $key Setting key.
	 * @return void
	 */
	private function render_page_dropdown( $key ) {
		$settings = PPTU_Frontend::get_settings();

		echo wp_kses(
			wp_dropdown_pages(
				array(
					'name'              => 'pptu_settings[' . $key . ']',
					'echo'              => 0,
					'show_option_none'  => __( '— Select a page —', 'privacy-policy-terms-of-use' ),
					'option_none_value' => '0',
					'selected'          => $settings[ $key ],
					'post_status'       => array( 'publish', 'draft', 'private' ),
				)
			),
			array(
				'select' => array(
					'name' => true,
					'id'   => true,
				),
				'option' => array(
					'value'    => true,
					'selected' => true,
				),
			)
		);
	}

	/**
	 * Renders editable cookie inventory rows.
	 *
	 * @return void
	 */
	public function render_cookie_registry_field() {
		$items      = PPTU_Registry::get_items();
		$blank_item = array(
			'name'        => '',
			'service'     => '',
			'category'    => 'unclassified',
			'purpose'     => '',
			'duration'    => '',
			'domain'      => '',
			'privacy_url' => '',
		);
		?>
		<div class="pptu-cookie-editor">
			<p><?php esc_html_e( 'Limit of 100 cookies. At capacity, new suggestions are skipped. Review unclassified cookies before including them in your policy. Optional entries are used for cookie removal on withdrawal. Use a trailing * for a name prefix.', 'privacy-policy-terms-of-use' ); ?></p>
			<p role="status"><span id="pptu-count"></span> / 100</p>
			<table class="widefat striped">
				<thead><tr>
					<th><?php esc_html_e( 'Cookie / service', 'privacy-policy-terms-of-use' ); ?></th>
					<th><?php esc_html_e( 'Category / duration', 'privacy-policy-terms-of-use' ); ?></th>
					<th><?php esc_html_e( 'Purpose / domain / privacy URL', 'privacy-policy-terms-of-use' ); ?></th>
					<th><span class="screen-reader-text"><?php esc_html_e( 'Actions', 'privacy-policy-terms-of-use' ); ?></span></th>
				</tr></thead>
				<tbody id="pptu-cookie-rows" data-next-index="<?php echo esc_attr( count( $items ) + 1 ); ?>">
				<?php
				foreach ( $items as $index => $item ) {
					$this->render_cookie_row( $item, (string) $index );
				}
				if ( count( $items ) < 100 ) {
					$this->render_cookie_row( $blank_item, (string) count( $items ) );
				}
				?>
				</tbody>
			</table>
			<p><button type="button" class="button" id="pptu-add-cookie"><?php esc_html_e( 'Add cookie', 'privacy-policy-terms-of-use' ); ?></button></p>
			<template id="pptu-cookie-row-template">
				<?php $this->render_cookie_row( $blank_item, '__INDEX__' ); ?>
			</template>
		</div>
		<?php
	}

	/**
	 * Renders one cookie inventory row.
	 *
	 * @param array<string,string> $item  Cookie data.
	 * @param string               $index Form row index.
	 * @return void
	 */
	private function render_cookie_row( $item, $index ) {
		$name_prefix = 'pptu_cookie_registry[' . $index . ']';
		$categories  = array_merge(
			array(
				'unclassified' => __( 'Unclassified', 'privacy-policy-terms-of-use' ),
				'necessary'    => __( 'Necessary', 'privacy-policy-terms-of-use' ),
			),
			$this->category_labels()
		);
		?>
		<tr class="pptu-cookie-row">
			<td>
				<label><span><?php esc_html_e( 'Cookie name', 'privacy-policy-terms-of-use' ); ?></span><input type="text" name="<?php echo esc_attr( $name_prefix ); ?>[name]" value="<?php echo esc_attr( $item['name'] ); ?>"></label>
				<label><span><?php esc_html_e( 'Service', 'privacy-policy-terms-of-use' ); ?></span><input type="text" name="<?php echo esc_attr( $name_prefix ); ?>[service]" value="<?php echo esc_attr( $item['service'] ); ?>"></label>
			</td>
			<td>
				<label><span><?php esc_html_e( 'Category', 'privacy-policy-terms-of-use' ); ?></span><select name="<?php echo esc_attr( $name_prefix ); ?>[category]">
				<?php foreach ( $categories as $category => $label ) : ?>
					<option value="<?php echo esc_attr( $category ); ?>" <?php selected( $item['category'], $category ); ?>><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
				</select></label>
				<label><span><?php esc_html_e( 'Duration', 'privacy-policy-terms-of-use' ); ?></span><input type="text" name="<?php echo esc_attr( $name_prefix ); ?>[duration]" value="<?php echo esc_attr( $item['duration'] ); ?>"></label>
			</td>
			<td>
				<label><span><?php esc_html_e( 'Purpose', 'privacy-policy-terms-of-use' ); ?></span><textarea name="<?php echo esc_attr( $name_prefix ); ?>[purpose]" rows="2"><?php echo esc_textarea( $item['purpose'] ); ?></textarea></label>
				<label><span><?php esc_html_e( 'Domain', 'privacy-policy-terms-of-use' ); ?></span><input type="text" name="<?php echo esc_attr( $name_prefix ); ?>[domain]" value="<?php echo esc_attr( $item['domain'] ); ?>"></label>
				<label><span><?php esc_html_e( 'Privacy URL', 'privacy-policy-terms-of-use' ); ?></span><input type="url" name="<?php echo esc_attr( $name_prefix ); ?>[privacy_url]" value="<?php echo esc_attr( $item['privacy_url'] ); ?>"></label>
			</td>
			<td><button type="button" class="button-link-delete pptu-remove-cookie"><?php esc_html_e( 'Remove', 'privacy-policy-terms-of-use' ); ?></button></td>
		</tr>
		<?php
	}

	/**
	 * Returns translated optional-category labels.
	 *
	 * @return array<string,string>
	 */
	private function category_labels() {
		return array(
			'functional' => __( 'Functional', 'privacy-policy-terms-of-use' ),
			'analytics'  => __( 'Analytics', 'privacy-policy-terms-of-use' ),
			'marketing'  => __( 'Marketing', 'privacy-policy-terms-of-use' ),
		);
	}

	/**
	 * Adds disclosure text to WordPress's Privacy Policy Guide.
	 *
	 * @return void
	 */
	public function add_privacy_policy_content() {
		$content = '<p>'
			. esc_html__( 'This site uses a necessary cookie named “pptu_consent” to remember a visitor’s optional-cookie choices, the policy version, and the time of the choice. The cookie is stored in the visitor’s browser and is not sent to a separate service by this plugin.', 'privacy-policy-terms-of-use' )
			. '</p>';

		wp_add_privacy_policy_content(
			__( 'Privacy Policy & Terms of Use', 'privacy-policy-terms-of-use' ),
			wp_kses_post( $content . PPTU_Activator::regional_content() )
		);
	}

	/**
	 * Displays the post-activation review notice once.
	 *
	 * @return void
	 */
	public function activation_notice() {
		if ( ! get_transient( 'pptu_activation_notice' ) || ! current_user_can( 'manage_options' ) ) {
			return;
		}

		delete_transient( 'pptu_activation_notice' );
		$url = admin_url( 'options-general.php?page=pptu-settings' );
		?>
		<div class="notice notice-info is-dismissible">
			<p>
				<?php esc_html_e( 'Privacy Policy & Terms of Use created editable starter drafts. Review the pages and consent settings before publishing.', 'privacy-policy-terms-of-use' ); ?>
				<a href="<?php echo esc_url( $url ); ?>"><?php esc_html_e( 'Review settings', 'privacy-policy-terms-of-use' ); ?></a>
			</p>
		</div>
		<?php
	}

	/**
	 * Adds a Settings link on the Plugins screen.
	 *
	 * @param array $links Existing action links.
	 * @return array
	 */
	public function action_links( $links ) {
		$settings_link = '<a href="' . esc_url( admin_url( 'options-general.php?page=pptu-settings' ) ) . '">' . esc_html__( 'Settings', 'privacy-policy-terms-of-use' ) . '</a>';
		array_unshift( $links, $settings_link );

		return $links;
	}
}
