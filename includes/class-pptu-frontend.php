<?php
/**
 * Front-end consent interface.
 *
 * @package Privacy_Policy_Terms_Of_Use
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Renders the consent UI and defers categorized scripts.
 */
final class PPTU_Frontend {
	/**
	 * Script handles keyed by handle with category values.
	 *
	 * @var array<string,string>
	 */
	private $consent_scripts = array();

	/**
	 * Returns default plugin settings.
	 *
	 * @return array
	 */
	public static function default_settings() {
		return array(
			'settings_version' => PPTU_SETTINGS_VERSION,
			'enabled'          => 1,
			'auto_blocking'    => 0,
			'block_embeds'     => 0,
			'respect_gpc'      => 1,
			'california'       => 1,
			'rights_page_id'   => 0,
			'privacy_page_id'  => 0,
			'terms_page_id'    => 0,
			'message'          => __( 'We use a necessary cookie to remember your choices. You can allow optional features, analytics and marketing separately. Review cookie details before choosing.', 'privacy-policy-terms-of-use' ),
			'policy_version'   => '1',
			'consent_duration' => 180,
			'banner_layout'    => 'bar',
			'banner_position'  => 'bottom',
			'background_color' => '#ffffff',
			'text_color'       => '#1f1f1f',
			'accent_color'     => '#003660',
			'accept_label'     => __( 'Accept optional', 'privacy-policy-terms-of-use' ),
			'reject_label'     => __( 'Reject optional', 'privacy-policy-terms-of-use' ),
			'manage_label'     => __( 'Manage choices', 'privacy-policy-terms-of-use' ),
			'save_label'       => __( 'Save choices', 'privacy-policy-terms-of-use' ),
			'services'         => PPTU_Services::default_settings(),
		);
	}

	/**
	 * Returns normalized settings.
	 *
	 * @return array
	 */
	public static function get_settings() {
		$settings             = get_option( 'pptu_settings', array() );
		$settings             = wp_parse_args( is_array( $settings ) ? $settings : array(), self::default_settings() );
		$settings['services'] = PPTU_Services::sanitize_settings( $settings['services'] );

		return $settings;
	}

	/**
	 * Registers WordPress hooks.
	 *
	 * @return void
	 */
	public function register_hooks() {
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'wp_footer', array( $this, 'render_interface' ) );
		add_filter( 'script_loader_tag', array( $this, 'defer_consent_script' ), 10, 3 );
		foreach ( array( 'the_content', 'widget_text_content', 'widget_block_content', 'render_block' ) as $hook ) {
			add_filter( $hook, array( $this, 'defer_known_embeds' ), 99 );
		}
		add_action( 'init', array( $this, 'validate_request_consent' ), 1 );
		add_action( 'send_headers', array( $this, 'signal_headers' ) );
	}

	/** Detect the request header independently of JavaScript support. */
	public static function gpc_active() {
		return ! empty( self::get_settings()['respect_gpc'] ) && isset( $_SERVER['HTTP_SEC_GPC'] ) && '1' === $_SERVER['HTTP_SEC_GPC'];
	}

	/** Keep stale grants out of integrations reading the cookie during this request. */
	public function validate_request_consent() {
		if ( ! isset( $_COOKIE['pptu_consent'] ) ) {
			return;
		}

		$raw      = is_string( $_COOKIE['pptu_consent'] ) ? sanitize_text_field( wp_unslash( $_COOKIE['pptu_consent'] ) ) : '';
		$choice   = json_decode( $raw, true );
		$settings = self::get_settings();
		$created  = isset( $choice['created'] ) && is_string( $choice['created'] ) ? strtotime( $choice['created'] ) : false;
		if ( empty( $settings['enabled'] ) || self::gpc_active() || ! $created || $created > time() + MINUTE_IN_SECONDS ||
			$created <= time() - DAY_IN_SECONDS * absint( $settings['consent_duration'] ) ||
			! empty( $choice['sale'] ) || ! empty( $choice['sensitive'] ) || ! empty( $choice['gpc'] ) ||
			( $choice['policy'] ?? null ) !== (string) $settings['policy_version'] ||
			( $choice['revision'] ?? null ) !== self::notice_revision( $settings ) ) {
			unset( $_COOKIE['pptu_consent'] );
		}
	}

	/** Prevent reuse of a signal-specific response across visitors. */
	public function signal_headers() {
		if ( self::gpc_active() ) {
			do_action( 'pptu_gpc_opt_out' );
		}
		if ( ! headers_sent() && ! empty( self::get_settings()['respect_gpc'] ) ) {
			header( 'Vary: Sec-GPC', false );
			if ( self::gpc_active() ) {
				nocache_headers();
			}
		}
	}

	/**
	 * Registers an external script handle for consent gating.
	 *
	 * @param string $handle   WordPress script handle.
	 * @param string $category Consent category.
	 * @return bool
	 */
	public function register_consent_script( $handle, $category ) {
		$handle     = sanitize_key( $handle );
		$category   = sanitize_key( $category );
		$categories = array( 'functional', 'analytics', 'marketing' );

		if ( '' === $handle || ! in_array( $category, $categories, true ) ) {
			return false;
		}

		$this->consent_scripts[ $handle ] = $category;

		return true;
	}

	/**
	 * Enqueues the consent assets.
	 *
	 * @return void
	 */
	public function enqueue_assets() {
		$settings = self::get_settings();
		wp_register_style( 'pptu-consent', PPTU_URL . 'assets/css/consent.css', array(), PPTU_VERSION );

		if ( empty( $settings['enabled'] ) ) {
			return;
		}

		wp_enqueue_style( 'pptu-consent' );
		wp_add_inline_style(
			'pptu-consent',
			sprintf(
				'.pptu-banner,.pptu-dialog,.pptu-reopen{--pptu-background:%1$s;--pptu-text:%2$s;--pptu-accent:%3$s;--pptu-button-text:%4$s;--pptu-focus:%5$s;}',
				$settings['background_color'],
				$settings['text_color'],
				$settings['accent_color'],
				$this->contrast_text_color( $settings['accent_color'] ),
				$this->contrast_text_color( $settings['background_color'] )
			)
		);
		wp_enqueue_script( 'pptu-consent', PPTU_URL . 'assets/js/consent.js', array(), PPTU_VERSION . '-2', true );
		$cookie_path = wp_parse_url( home_url( '/' ), PHP_URL_PATH );

		wp_localize_script(
			'pptu-consent',
			'pptuConsentSettings',
			array(
				'cleanup'    => array_values(
					array_filter(
						array_map(
							static function ( $item ) {
								if ( ! in_array( $item['category'], PPTU_Services::categories(), true ) || ! preg_match( '/^[a-zA-Z0-9_.-]+\\*?$/D', $item['name'] ) ) {
									return null;
								}
								return array_intersect_key( $item, array_flip( array( 'name', 'category', 'domain' ) ) );
							},
							PPTU_Registry::get_items()
						)
					)
				),
				'serverGpc'  => self::gpc_active(),
				'version'    => PPTU_VERSION,
				'revision'   => self::notice_revision( $settings ),
				'cookieName' => 'pptu_consent',
				'cookiePath' => $cookie_path ? $cookie_path : '/',
				'maxAge'     => DAY_IN_SECONDS * absint( $settings['consent_duration'] ),
				'policy'     => (string) $settings['policy_version'],
				'respectGpc' => ! empty( $settings['respect_gpc'] ),
				'secure'     => is_ssl(),
			)
		);
	}

	/**
	 * Converts a categorized external script into an inert script template.
	 *
	 * @param string $tag    Script HTML.
	 * @param string $handle Script handle.
	 * @param string $src    Script source URL.
	 * @return string
	 */
	public function defer_consent_script( $tag, $handle, $src ) {
		$settings = self::get_settings();

		if ( is_admin() || empty( $settings['enabled'] ) || '' === $src ) {
			return $tag;
		}

		$category   = $this->consent_scripts[ $handle ] ?? '';
		$service_id = '';

		if ( '' === $category && ! empty( $settings['auto_blocking'] ) ) {
			$service_id = PPTU_Services::detect_script( $handle, $src );

			if ( $service_id && ! empty( $settings['services'][ $service_id ]['enabled'] ) ) {
				$category = $settings['services'][ $service_id ]['category'];
			}
		}

		if ( '' === $category ) {
			return $tag;
		}

		$processor = new WP_HTML_Tag_Processor( $tag );

		while ( $processor->next_tag( 'SCRIPT' ) ) {

			$original_type = $processor->get_attribute( 'type' );
			$processor->set_attribute( 'data-pptu-group', $handle );
			$processor->set_attribute( 'type', 'text/plain' );
			$processor->set_attribute( 'data-pptu-category', $category );

			if ( $service_id ) {
				$processor->set_attribute( 'data-pptu-service', $service_id );
			}

			if ( is_string( $original_type ) && '' !== $original_type ) {
				$processor->set_attribute( 'data-pptu-original-type', $original_type );
			}
		}
		return $processor->get_updated_html();
	}

	/**
	 * Converts known third-party iframes into local placeholders.
	 *
	 * @param string $content Post content HTML.
	 * @return string
	 */
	public function defer_known_embeds( $content ) {
		if ( false === stripos( $content, '<iframe' ) && false === stripos( $content, '<script' ) ) {
			return $content;
		}
		$settings = self::get_settings();

		if ( is_admin() || wp_is_json_request() || is_feed() || empty( $settings['enabled'] ) || ( empty( $settings['block_embeds'] ) && empty( $settings['auto_blocking'] ) ) ) {
			return $content;
		}

		$definitions = PPTU_Services::definitions();
		$processor   = new WP_HTML_Tag_Processor( $content );

		while ( $processor->next_tag() ) {
			$tag = $processor->get_tag();
			if ( 'SCRIPT' === $tag && ! empty( $settings['auto_blocking'] ) ) {
				$type = strtolower( (string) $processor->get_attribute( 'type' ) );
				if ( ! in_array( $type, array( '', 'text/javascript', 'application/javascript', 'module' ), true ) ) {
					continue;
				}
				$source   = $processor->get_attribute( 'src' );
				$matches  = is_string( $source ) ? array( PPTU_Services::detect_script( '', $source ) ) : PPTU_Services::detect_inline_services( $processor->get_modifiable_text() );
				$required = array();
				foreach ( $matches as $match ) {
					if ( ! empty( $settings['services'][ $match ]['enabled'] ) ) {
						$required[] = $settings['services'][ $match ]['category'];
					}
				}
				if ( $required ) {
					$processor->set_attribute( 'type', 'text/plain' );
					$processor->set_attribute( 'data-pptu-category', $required[0] );
					$processor->set_attribute( 'data-pptu-required', implode( ',', array_unique( $required ) ) );
					$processor->set_attribute( 'data-pptu-original-type', $type );
					$processor->set_attribute( 'data-pptu-group', 'pptu-content' );
				}
				continue;
			}
			if ( 'IFRAME' !== $tag || empty( $settings['block_embeds'] ) ) {
				continue;
			}
			$src = $processor->get_attribute( 'src' );

			if ( ! is_string( $src ) || '' !== (string) $processor->get_attribute( 'data-pptu-src' ) ) {
				continue;
			}

			$service_id = PPTU_Services::detect_embed( $src );

			if ( ! $service_id || empty( $settings['services'][ $service_id ]['enabled'] ) ) {
				continue;
			}

			$service_name   = $definitions[ $service_id ]['name'];
			$original_title = $processor->get_attribute( 'title' );
			$placeholder    = '<!doctype html><html><body style="display:grid;place-items:center;min-height:100%;margin:0;background:#f2f2f2;color:#1f1f1f;font:16px sans-serif;text-align:center"><p>'
				. esc_html( sprintf( /* translators: %s: third-party service name. */ __( '%s content is blocked until you allow its cookie category in Privacy settings.', 'privacy-policy-terms-of-use' ), $service_name ) )
				. '</p></body></html>';

			$processor->set_attribute( 'data-pptu-src', $src );
			$processor->set_attribute( 'data-pptu-category', $settings['services'][ $service_id ]['category'] );
			$processor->set_attribute( 'data-pptu-service', $service_id );
			$processor->set_attribute( 'data-pptu-active-title', is_string( $original_title ) && '' !== $original_title ? $original_title : $service_name . ' ' . __( 'content', 'privacy-policy-terms-of-use' ) );
			$processor->set_attribute( 'srcdoc', $placeholder );
			$processor->set_attribute( 'title', sprintf( /* translators: %s: third-party service name. */ __( '%s content blocked by privacy settings', 'privacy-policy-terms-of-use' ), $service_name ) );
			$processor->add_class( 'pptu-blocked-embed' );
			$processor->remove_attribute( 'src' );
		}

		return $processor->get_updated_html();
	}

	/** Identify the configured notice without storing a visitor identifier. */
	private static function notice_revision( $settings ) {
		return hash( 'sha256', wp_json_encode( array( $settings, PPTU_Registry::get_items(), determine_locale(), PPTU_VERSION ) ) );
	}

	/** Display documented providers and durations before consent. */
	private function disclosure( $settings ) {
		$items  = PPTU_Registry::get_items();
		$labels = array(
			'necessary'    => __( 'Necessary', 'privacy-policy-terms-of-use' ),
			'functional'   => __( 'Functional', 'privacy-policy-terms-of-use' ),
			'analytics'    => __( 'Analytics', 'privacy-policy-terms-of-use' ),
			'marketing'    => __( 'Marketing', 'privacy-policy-terms-of-use' ),
			'unclassified' => __( 'Unclassified', 'privacy-policy-terms-of-use' ),
		);
		?>
		<details class="pptu-details">
			<summary><?php esc_html_e( 'Cookie names, providers and durations', 'privacy-policy-terms-of-use' ); ?></summary>
			<dl>
				<dt>pptu_consent · <?php echo esc_html( $labels['necessary'] ); ?></dt>
				<dd><?php echo esc_html( sprintf( /* translators: %d: days. */ __( 'This site remembers your choices, notice revision and decision time for %d days.', 'privacy-policy-terms-of-use' ), $settings['consent_duration'] ) ); ?></dd>
				<?php foreach ( $items as $item ) : ?>
					<?php
					if ( 'pptu_consent' === $item['name'] ) {
						continue;
					}
					?>
					<dt><?php echo esc_html( $item['name'] . ' · ' . $labels[ $item['category'] ] ); ?></dt>
					<dd><?php echo esc_html( implode( ' · ', array_filter( array( $item['service'], $item['domain'], $item['purpose'], $item['duration'] ) ) ) ); ?>
					<?php
					if ( $item['privacy_url'] ) :
						?>
						<a href="<?php echo esc_url( $item['privacy_url'] ); ?>"><?php esc_html_e( 'Provider privacy policy', 'privacy-policy-terms-of-use' ); ?></a><?php endif; ?></dd>
				<?php endforeach; ?>
			</dl>
		</details>
		<?php
	}

	/**
	 * Renders the compact banner, preference dialog, and reopen control.
	 *
	 * @return void
	 */
	public function render_interface() {
		$settings = self::get_settings();

		if ( empty( $settings['enabled'] ) ) {
			return;
		}

		$locale = determine_locale();
		foreach ( array( 'message', 'accept_label', 'reject_label', 'manage_label', 'save_label' ) as $key ) {
			$text             = $settings['translations'][ $locale ][ $key ] ?? $settings[ $key ];
			$settings[ $key ] = apply_filters( 'pptu_banner_text', $text, $key, $locale );
		}
		$privacy_url  = $this->published_page_url( $settings['privacy_page_id'] );
		$terms_url    = $this->published_page_url( $settings['terms_page_id'] );
		$banner_class = 'pptu-banner pptu-banner--layout-' . $settings['banner_layout'] . ' pptu-banner--position-' . $settings['banner_position'];
		?>
		<section id="pptu-banner" class="<?php echo esc_attr( $banner_class ); ?>" role="region" aria-label="<?php esc_attr_e( 'Privacy choices', 'privacy-policy-terms-of-use' ); ?>" data-nosnippet hidden>
			<div class="pptu-banner__content">
				<strong><?php esc_html_e( 'Your privacy choices', 'privacy-policy-terms-of-use' ); ?></strong>
				<p class="pptu-banner__message"><?php echo esc_html( $settings['message'] ); ?></p>
				<div class="pptu-banner__links">
					<?php if ( ! empty( $settings['california'] ) ) : ?>
						<button type="button" class="pptu-link-button" data-pptu-action="privacy"><?php esc_html_e( 'Your Privacy Choices', 'privacy-policy-terms-of-use' ); ?></button>
					<?php endif; ?>
					<?php if ( $privacy_url ) : ?>
						<a href="<?php echo esc_url( $privacy_url ); ?>"><?php esc_html_e( 'Privacy Policy', 'privacy-policy-terms-of-use' ); ?></a>
					<?php endif; ?>
					<?php if ( $terms_url ) : ?>
						<a href="<?php echo esc_url( $terms_url ); ?>"><?php esc_html_e( 'Terms of Use', 'privacy-policy-terms-of-use' ); ?></a>
					<?php endif; ?>
				</div>
			</div>
			<div class="pptu-banner__actions">
				<button type="button" class="pptu-button pptu-button--primary" data-pptu-action="accept"><?php echo esc_html( $settings['accept_label'] ); ?></button>
				<button type="button" class="pptu-button pptu-button--primary" data-pptu-action="reject"><?php echo esc_html( $settings['reject_label'] ); ?></button>
				<button type="button" class="pptu-link-button" data-pptu-action="manage"><?php echo esc_html( $settings['manage_label'] ); ?></button>
			</div>
		</section>

		<button id="pptu-reopen" class="pptu-reopen" type="button" data-pptu-action="manage" data-nosnippet hidden><?php echo ! empty( $settings['california'] ) ? esc_html__( 'Your Privacy Choices', 'privacy-policy-terms-of-use' ) : esc_html__( 'Privacy settings', 'privacy-policy-terms-of-use' ); ?></button>

		<dialog id="pptu-dialog" class="pptu-dialog" aria-labelledby="pptu-dialog-title" data-nosnippet>
			<form id="pptu-preferences-form" method="dialog">
				<div class="pptu-dialog__header">
					<h2 id="pptu-dialog-title"><?php esc_html_e( 'Privacy settings', 'privacy-policy-terms-of-use' ); ?></h2>
					<button class="pptu-dialog__close" type="button" data-pptu-action="close" aria-label="<?php esc_attr_e( 'Close privacy settings', 'privacy-policy-terms-of-use' ); ?>">&times;</button>
				</div>
				<p><?php esc_html_e( 'Necessary cookies are always active. Choose whether this site may use other categories.', 'privacy-policy-terms-of-use' ); ?></p>
				<div class="pptu-preference">
					<div><strong><?php esc_html_e( 'Necessary', 'privacy-policy-terms-of-use' ); ?></strong><span><?php esc_html_e( 'Stores your privacy choice and supports essential site features.', 'privacy-policy-terms-of-use' ); ?></span></div>
					<input type="checkbox" checked disabled aria-label="<?php esc_attr_e( 'Necessary cookies always enabled', 'privacy-policy-terms-of-use' ); ?>">
				</div>
				<?php $this->render_preference( 'functional', __( 'Functional', 'privacy-policy-terms-of-use' ), __( 'Remembers optional settings or enables enhanced features.', 'privacy-policy-terms-of-use' ) ); ?>
				<?php $this->render_preference( 'analytics', __( 'Analytics', 'privacy-policy-terms-of-use' ), __( 'Helps measure how visitors use the site.', 'privacy-policy-terms-of-use' ) ); ?>
				<?php $this->render_preference( 'marketing', __( 'Marketing', 'privacy-policy-terms-of-use' ), __( 'Supports advertising or cross-site measurement.', 'privacy-policy-terms-of-use' ) ); ?>
				<?php $this->disclosure( $settings ); ?>
				<?php if ( ! empty( $settings['california'] ) ) : ?>
					<fieldset id="pptu-california">
						<legend><?php esc_html_e( 'California privacy choices', 'privacy-policy-terms-of-use' ); ?></legend>
						<p><?php esc_html_e( 'Either restriction turns off all optional content managed by this plugin in this browser. Save your choices below. For other systems, contact the site operator.', 'privacy-policy-terms-of-use' ); ?></p>
						<label><input type="checkbox" name="sale"> <?php esc_html_e( 'Do Not Sell or Share My Personal Information', 'privacy-policy-terms-of-use' ); ?></label>
						<label><input type="checkbox" name="sensitive"> <?php esc_html_e( 'Limit the Use of My Sensitive Personal Information', 'privacy-policy-terms-of-use' ); ?></label>
					</fieldset>
				<?php endif; ?>
				<?php $rights = $this->published_page_url( $settings['rights_page_id'] ); ?>
				<?php
				if ( $rights ) :
					?>
					<p><a href="<?php echo esc_url( $rights ); ?>"><?php esc_html_e( 'Request access or deletion', 'privacy-policy-terms-of-use' ); ?></a></p><?php endif; ?>
				<p id="pptu-gpc" hidden><?php esc_html_e( 'Global Privacy Control is on. Optional cookies are turned off.', 'privacy-policy-terms-of-use' ); ?></p>
				<div class="pptu-dialog__actions">
					<button type="submit" class="pptu-button pptu-button--primary" data-pptu-action="save"><?php echo esc_html( $settings['save_label'] ); ?></button>
					<button type="button" class="pptu-button pptu-button--primary" data-pptu-action="reject"><?php echo esc_html( $settings['reject_label'] ); ?></button>
				</div>
			</form>
		</dialog>
		<?php
	}

	/**
	 * Renders an optional category control.
	 *
	 * @param string $category   Category key.
	 * @param string $label      Category label.
	 * @param string $description Category description.
	 * @return void
	 */
	private function render_preference( $category, $label, $description ) {
		$field_id = 'pptu-category-' . $category;
		?>
		<label class="pptu-preference" for="<?php echo esc_attr( $field_id ); ?>">
			<span><strong><?php echo esc_html( $label ); ?></strong><span><?php echo esc_html( $description ); ?></span></span>
			<input id="<?php echo esc_attr( $field_id ); ?>" name="<?php echo esc_attr( $category ); ?>" type="checkbox">
		</label>
		<?php
	}

	/**
	 * Returns a URL only for a published page.
	 *
	 * @param mixed $page_id Page ID.
	 * @return string
	 */
	private function published_page_url( $page_id ) {
		$page_id = absint( $page_id );

		if ( ! $page_id || post_password_required( $page_id ) || 'publish' !== get_post_status( $page_id ) || 'page' !== get_post_type( $page_id ) ) {
			return '';
		}

		$url = get_permalink( $page_id );

		return is_string( $url ) ? $url : '';
	}

	/**
	 * Chooses readable black or white text for a configured button color.
	 *
	 * @param string $hex_color Six-digit hexadecimal color.
	 * @return string
	 */
	private function contrast_text_color( $hex_color ) {
		$hex_color = ltrim( $hex_color, '#' );

		if ( 3 === strlen( $hex_color ) ) {
			$hex_color = $hex_color[0] . $hex_color[0] . $hex_color[1] . $hex_color[1] . $hex_color[2] . $hex_color[2];
		}

		$red       = hexdec( substr( $hex_color, 0, 2 ) );
		$green     = hexdec( substr( $hex_color, 2, 2 ) );
		$blue      = hexdec( substr( $hex_color, 4, 2 ) );
		$luminance = $this->relative_luminance( $red, $green, $blue );

		return $luminance > 0.179 ? '#000000' : '#ffffff';
	}

	/**
	 * Calculates WCAG relative luminance from RGB channel values.
	 *
	 * @param int $red   Red channel.
	 * @param int $green Green channel.
	 * @param int $blue  Blue channel.
	 * @return float
	 */
	private function relative_luminance( $red, $green, $blue ) {
		$channels = array( $red / 255, $green / 255, $blue / 255 );

		foreach ( $channels as &$channel ) {
			$channel = $channel <= 0.04045 ? $channel / 12.92 : ( ( $channel + 0.055 ) / 1.055 ) ** 2.4;
		}
		unset( $channel );

		return ( 0.2126 * $channels[0] ) + ( 0.7152 * $channels[1] ) + ( 0.0722 * $channels[2] );
	}
}
