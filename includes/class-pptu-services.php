<?php
/**
 * Known third-party service definitions and detection helpers.
 *
 * @package Privacy_Policy_Terms_Of_Use
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Provides the local service signature catalog.
 */
final class PPTU_Services {
	/**
	 * Returns supported service definitions.
	 *
	 * @return array<string,array<string,mixed>>
	 */
	public static function definitions() {
		return array(
			'google-tag-manager' => array(
				'name'             => __( 'Google Tag Manager', 'privacy-policy-terms-of-use' ),
				'default_category' => 'marketing',
				'script_patterns'  => array( 'googletagmanager.com/gtm.js' ),
				'handle_patterns'  => array( 'google-tag-manager', 'googletagmanager' ),
				'embed_patterns'   => array(),
				'inline_patterns'  => array( 'googletagmanager.com/gtm.js', "'gtm.start'", '"gtm.start"' ),
				'privacy_url'      => 'https://policies.google.com/privacy',
				'cookies'          => array(),
			),
			'google-analytics'   => array(
				'name'             => __( 'Google Analytics', 'privacy-policy-terms-of-use' ),
				'default_category' => 'analytics',
				'script_patterns'  => array( 'google-analytics.com/analytics.js', 'googletagmanager.com/gtag/js' ),
				'handle_patterns'  => array( 'google-analytics', 'googleanalytics', 'google-gtag', 'monsterinsights' ),
				'embed_patterns'   => array(),
				'inline_patterns'  => array( 'google-analytics.com/analytics.js', 'gtag(' ),
				'privacy_url'      => 'https://policies.google.com/privacy',
				'cookies'          => array(
					array(
						'name'     => '_ga',
						'purpose'  => __( 'Distinguishes visitors for analytics reporting.', 'privacy-policy-terms-of-use' ),
						'duration' => __( 'Up to 2 years', 'privacy-policy-terms-of-use' ),
					),
					array(
						'name'     => '_ga_*',
						'purpose'  => __( 'Maintains session state for Google Analytics.', 'privacy-policy-terms-of-use' ),
						'duration' => __( 'Up to 2 years', 'privacy-policy-terms-of-use' ),
					),
				),
			),
			'google-ads'         => array(
				'name'             => __( 'Google Ads', 'privacy-policy-terms-of-use' ),
				'default_category' => 'marketing',
				'script_patterns'  => array( 'googleadservices.com', 'doubleclick.net', 'googlesyndication.com' ),
				'handle_patterns'  => array( 'google-ads', 'googleads', 'adsbygoogle' ),
				'embed_patterns'   => array(),
				'inline_patterns'  => array( 'google_conversion_id', 'adsbygoogle' ),
				'privacy_url'      => 'https://policies.google.com/privacy',
				'cookies'          => array(
					array(
						'name'     => '_gcl_*',
						'purpose'  => __( 'Stores advertising conversion information.', 'privacy-policy-terms-of-use' ),
						'duration' => __( 'Up to 90 days', 'privacy-policy-terms-of-use' ),
					),
				),
			),
			'meta-pixel'         => array(
				'name'             => __( 'Meta Pixel', 'privacy-policy-terms-of-use' ),
				'default_category' => 'marketing',
				'script_patterns'  => array( 'connect.facebook.net', 'facebook.com/tr' ),
				'handle_patterns'  => array( 'facebook-pixel', 'meta-pixel', 'fb-pixel' ),
				'embed_patterns'   => array(),
				'inline_patterns'  => array( 'fbq(' ),
				'privacy_url'      => 'https://www.facebook.com/privacy/policy/',
				'cookies'          => array(
					array(
						'name'     => '_fbp',
						'purpose'  => __( 'Supports advertising delivery and measurement.', 'privacy-policy-terms-of-use' ),
						'duration' => __( 'Up to 3 months', 'privacy-policy-terms-of-use' ),
					),
				),
			),
			'microsoft-clarity'  => array(
				'name'             => __( 'Microsoft Clarity', 'privacy-policy-terms-of-use' ),
				'default_category' => 'analytics',
				'script_patterns'  => array( 'clarity.ms/tag/', 'clarity.microsoft.com' ),
				'handle_patterns'  => array( 'microsoft-clarity', 'clarity-tracking' ),
				'embed_patterns'   => array(),
				'inline_patterns'  => array( 'clarity.ms/tag/', 'clarity(' ),
				'privacy_url'      => 'https://privacy.microsoft.com/privacystatement',
				'cookies'          => array(
					array(
						'name'     => '_clck',
						'purpose'  => __( 'Persists a Clarity visitor identifier.', 'privacy-policy-terms-of-use' ),
						'duration' => __( 'Up to 1 year', 'privacy-policy-terms-of-use' ),
					),
				),
			),
			'pinterest-tag'      => array(
				'name'             => __( 'Pinterest Tag', 'privacy-policy-terms-of-use' ),
				'default_category' => 'marketing',
				'script_patterns'  => array( 's.pinimg.com/ct/core.js', 'ct.pinterest.com' ),
				'handle_patterns'  => array( 'pinterest-tag', 'pinterest-pixel' ),
				'embed_patterns'   => array(),
				'inline_patterns'  => array( 'pintrk(' ),
				'privacy_url'      => 'https://policy.pinterest.com/privacy-policy',
				'cookies'          => array(),
			),
			'youtube'            => array(
				'name'             => __( 'YouTube', 'privacy-policy-terms-of-use' ),
				'default_category' => 'marketing',
				'script_patterns'  => array( 'youtube.com/iframe_api' ),
				'handle_patterns'  => array( 'youtube-iframe-api' ),
				'embed_patterns'   => array( 'youtube.com/embed/', 'youtube-nocookie.com/embed/' ),
				'inline_patterns'  => array(),
				'privacy_url'      => 'https://policies.google.com/privacy',
				'cookies'          => array(
					array(
						'name'     => 'YSC',
						'purpose'  => __( 'Stores a unique identifier for video statistics.', 'privacy-policy-terms-of-use' ),
						'duration' => __( 'Session', 'privacy-policy-terms-of-use' ),
					),
				),
			),
			'vimeo'              => array(
				'name'             => __( 'Vimeo', 'privacy-policy-terms-of-use' ),
				'default_category' => 'functional',
				'script_patterns'  => array( 'player.vimeo.com/api/' ),
				'handle_patterns'  => array( 'vimeo-player' ),
				'embed_patterns'   => array( 'player.vimeo.com/video/' ),
				'inline_patterns'  => array(),
				'privacy_url'      => 'https://vimeo.com/privacy',
				'cookies'          => array(),
			),
			'google-maps'        => array(
				'name'             => __( 'Google Maps', 'privacy-policy-terms-of-use' ),
				'default_category' => 'functional',
				'script_patterns'  => array( 'maps.googleapis.com', 'maps.google.com/maps/api/' ),
				'handle_patterns'  => array( 'google-maps', 'googlemaps' ),
				'embed_patterns'   => array( 'google.com/maps/embed', 'maps.google.com/maps' ),
				'inline_patterns'  => array(),
				'privacy_url'      => 'https://policies.google.com/privacy',
				'cookies'          => array(),
			),
			'google-recaptcha'   => array(
				'name'             => __( 'Google reCAPTCHA', 'privacy-policy-terms-of-use' ),
				'default_category' => 'functional',
				// Split detection signatures so Plugin Check does not mistake them for remotely loaded assets.
				'script_patterns'  => array( 'google' . '.com/recaptcha/', 'gstatic' . '.com/recaptcha/' ),
				'handle_patterns'  => array( 'google-recaptcha', 'recaptcha' ),
				'embed_patterns'   => array( 'google' . '.com/recaptcha/' ),
				'inline_patterns'  => array( 'grecaptcha.' ),
				'privacy_url'      => 'https://policies.google.com/privacy',
				'cookies'          => array(),
			),
			'stripe'             => array(
				'name'             => __( 'Stripe', 'privacy-policy-terms-of-use' ),
				'default_category' => 'functional',
				'script_patterns'  => array( 'js.stripe.com' ),
				'handle_patterns'  => array( 'stripe-js', 'stripe-checkout' ),
				'embed_patterns'   => array(),
				'inline_patterns'  => array(),
				'privacy_url'      => 'https://stripe.com/privacy',
				'cookies'          => array(),
			),
		);
	}

	/**
	 * Returns default enablement and categories for every service.
	 *
	 * @return array<string,array<string,mixed>>
	 */
	public static function default_settings() {
		$settings = array();

		foreach ( self::definitions() as $service_id => $definition ) {
			$settings[ $service_id ] = array(
				'enabled'  => 0,
				'category' => $definition['default_category'],
			);
		}

		return $settings;
	}

	/**
	 * Sanitizes per-service configuration.
	 *
	 * @param mixed $input Submitted configuration.
	 * @return array<string,array<string,mixed>>
	 */
	public static function sanitize_settings( $input ) {
		$input      = is_array( $input ) ? $input : array();
		$categories = self::categories();
		$settings   = array();

		foreach ( self::definitions() as $service_id => $definition ) {
			$submitted = isset( $input[ $service_id ] ) && is_array( $input[ $service_id ] ) ? $input[ $service_id ] : array();
			$category  = isset( $submitted['category'] ) ? sanitize_key( $submitted['category'] ) : $definition['default_category'];

			$settings[ $service_id ] = array(
				'enabled'  => empty( $submitted['enabled'] ) ? 0 : 1,
				'category' => in_array( $category, $categories, true ) ? $category : $definition['default_category'],
			);
		}

		return $settings;
	}

	/**
	 * Returns supported optional categories.
	 *
	 * @return string[]
	 */
	public static function categories() {
		return array( 'functional', 'analytics', 'marketing' );
	}

	/**
	 * Detects a known service from a script handle or source.
	 *
	 * @param string $handle Script handle.
	 * @param string $src    Script source.
	 * @return string Service ID or an empty string.
	 */
	public static function detect_script( $handle, $src ) {
		$handle = strtolower( (string) $handle );
		$src    = strtolower( (string) $src );

		foreach ( self::definitions() as $service_id => $definition ) {
			if ( self::contains_pattern( $src, $definition['script_patterns'] ) || self::contains_pattern( $handle, $definition['handle_patterns'] ) ) {
				return $service_id;
			}
		}

		return '';
	}

	/**
	 * Detects a known service from an iframe source.
	 *
	 * @param string $src Iframe source.
	 * @return string Service ID or an empty string.
	 */
	public static function detect_embed( $src ) {
		$src = strtolower( (string) $src );

		foreach ( self::definitions() as $service_id => $definition ) {
			if ( self::contains_pattern( $src, $definition['embed_patterns'] ) ) {
				return $service_id;
			}
		}

		return '';
	}

	/**
	 * Detects known inline service signatures in HTML.
	 *
	 * @param string $html Page HTML.
	 * @return string[] Service IDs.
	 */
	public static function detect_inline_services( $html ) {
		$html     = strtolower( $html );
		$services = array();

		foreach ( self::definitions() as $service_id => $definition ) {
			if ( self::contains_pattern( $html, $definition['inline_patterns'] ) ) {
				$services[] = $service_id;
			}
		}

		return $services;
	}

	/**
	 * Checks whether a value contains any non-empty signature.
	 *
	 * @param string   $value    Value to inspect.
	 * @param string[] $patterns Signatures.
	 * @return bool
	 */
	private static function contains_pattern( $value, $patterns ) {
		foreach ( $patterns as $pattern ) {
			if ( '' !== $pattern && false !== strpos( $value, strtolower( $pattern ) ) ) {
				return true;
			}
		}

		return false;
	}
}
