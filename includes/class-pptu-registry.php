<?php
/**
 * Cookie inventory and policy table.
 *
 * @package Privacy_Policy_Terms_Of_Use
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Stores documented cookies and renders their public inventory.
 */
final class PPTU_Registry {
	/**
	 * Registers the cookie-policy shortcode.
	 *
	 * @return void
	 */
	public function register_hooks() {
		add_action( 'init', array( $this, 'register_block' ) );
		add_shortcode( 'pptu_cookie_policy', array( $this, 'render_shortcode' ) );
	}

	/** Registers the dynamic inventory block. */
	public function register_block() {
		wp_register_script( 'pptu-block', PPTU_URL . 'assets/js/block.js', array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-server-side-render', 'wp-i18n' ), PPTU_VERSION, true );
		wp_set_script_translations( 'pptu-block', 'privacy-policy-terms-of-use' );
		register_block_type(
			'pptu/cookie-policy',
			array(
				'api_version'     => 3,
				'title'           => __( 'Cookie policy', 'privacy-policy-terms-of-use' ),
				'category'        => 'widgets',
				'editor_script'   => 'pptu-block',
				'render_callback' => array( $this, 'render_shortcode' ),
			)
		);
	}

	/**
	 * Returns the sanitized cookie registry.
	 *
	 * @return array<int,array<string,string>>
	 */
	public static function get_items() {
		return self::sanitize_items( get_option( 'pptu_cookie_registry', array() ) );
	}

	/**
	 * Sanitizes cookie inventory rows.
	 *
	 * @param mixed $input Submitted rows.
	 * @return array<int,array<string,string>>
	 */
	public static function sanitize_items( $input ) {
		$input      = is_array( $input ) ? $input : array();
		$categories = array_merge( array( 'necessary', 'unclassified' ), PPTU_Services::categories() );
		$items      = array();

		foreach ( array_slice( $input, 0, 100 ) as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}

			$name     = isset( $row['name'] ) ? sanitize_text_field( $row['name'] ) : '';
			$category = isset( $row['category'] ) ? sanitize_key( $row['category'] ) : 'unclassified';

			if ( '' === $name ) {
				continue;
			}

			$items[] = array(
				'name'        => $name,
				'service'     => isset( $row['service'] ) ? sanitize_text_field( $row['service'] ) : '',
				'category'    => in_array( $category, $categories, true ) ? $category : 'unclassified',
				'purpose'     => isset( $row['purpose'] ) ? sanitize_textarea_field( $row['purpose'] ) : '',
				'duration'    => isset( $row['duration'] ) ? sanitize_text_field( $row['duration'] ) : '',
				'domain'      => isset( $row['domain'] ) ? sanitize_text_field( $row['domain'] ) : '',
				'privacy_url' => isset( $row['privacy_url'] ) ? esc_url_raw( $row['privacy_url'] ) : '',
			);
		}

		return $items;
	}

	/**
	 * Adds newly detected services and cookies without overwriting edited rows.
	 *
	 * @param string[]                         $service_ids Detected service IDs.
	 * @param array<int,array<string,string>>   $cookies     Detected response cookies.
	 * @return int Number of added rows.
	 */
	public static function merge_scan_results( $service_ids, $cookies ) {
		$items       = self::get_items();
		$definitions = PPTU_Services::definitions();
		$settings    = PPTU_Frontend::get_settings();
		$existing    = array();
		$initial     = count( $items );

		foreach ( $items as $item ) {
			$existing[ self::item_key( $item['name'], $item['service'] ) ] = true;
		}

		foreach ( array_unique( $service_ids ) as $service_id ) {
			if ( ! isset( $definitions[ $service_id ] ) ) {
				continue;
			}

			$definition = $definitions[ $service_id ];

			foreach ( $definition['cookies'] as $cookie ) {
				$key = self::item_key( $cookie['name'], $definition['name'] );

				if ( isset( $existing[ $key ] ) ) {
					continue;
				}

				$items[]          = array(
					'name'        => $cookie['name'],
					'service'     => $definition['name'],
					'category'    => $settings['services'][ $service_id ]['category'],
					'purpose'     => $cookie['purpose'],
					'duration'    => $cookie['duration'],
					'domain'      => '',
					'privacy_url' => $definition['privacy_url'],
				);
				$existing[ $key ] = true;
			}
		}

		foreach ( $cookies as $cookie ) {
			$name = isset( $cookie['name'] ) ? sanitize_text_field( $cookie['name'] ) : '';
			$key  = self::item_key( $name, __( 'This website', 'privacy-policy-terms-of-use' ) );

			if ( '' === $name || isset( $existing[ $key ] ) ) {
				continue;
			}

			$items[]          = array(
				'name'        => $name,
				'service'     => __( 'This website', 'privacy-policy-terms-of-use' ),
				'category'    => 'unclassified',
				'purpose'     => __( 'Detected during the local website scan. Review and classify this cookie.', 'privacy-policy-terms-of-use' ),
				'duration'    => isset( $cookie['duration'] ) ? sanitize_text_field( $cookie['duration'] ) : __( 'Unknown', 'privacy-policy-terms-of-use' ),
				'domain'      => isset( $cookie['domain'] ) ? sanitize_text_field( $cookie['domain'] ) : '',
				'privacy_url' => '',
			);
			$existing[ $key ] = true;
		}

		$items = self::sanitize_items( $items );
		return update_option( 'pptu_cookie_registry', $items, false ) ? count( $items ) - $initial : 0;
	}

	/**
	 * Renders the live cookie inventory.
	 *
	 * @return string
	 */
	public function render_shortcode() {
		$items = self::get_items();

		if ( empty( $items ) ) {
			return '<p class="pptu-cookie-policy__empty">' . esc_html__( 'No cookies have been documented yet.', 'privacy-policy-terms-of-use' ) . '</p>';
		}

		wp_enqueue_style( 'pptu-consent' );

		$labels = array(
			'unclassified' => __( 'Unclassified', 'privacy-policy-terms-of-use' ),
			'necessary'    => __( 'Necessary', 'privacy-policy-terms-of-use' ),
			'functional'   => __( 'Functional', 'privacy-policy-terms-of-use' ),
			'analytics'    => __( 'Analytics', 'privacy-policy-terms-of-use' ),
			'marketing'    => __( 'Marketing', 'privacy-policy-terms-of-use' ),
		);
		$output = '<div class="pptu-cookie-policy">';

		foreach ( $labels as $category => $label ) {
			$category_items = array_values(
				array_filter(
					$items,
					static function ( $item ) use ( $category ) {
						return $category === $item['category'];
					}
				)
			);

			if ( empty( $category_items ) ) {
				continue;
			}

			$output .= '<h3>' . esc_html( $label ) . '</h3>';
			$output .= '<div class="pptu-cookie-policy__scroll" tabindex="0" role="region" aria-label="' . esc_attr( $label ) . '"><table><caption class="screen-reader-text">' . esc_html( sprintf( /* translators: %s: cookie category. */ __( '%s cookies', 'privacy-policy-terms-of-use' ), $label ) ) . '</caption><thead><tr>';
			$output .= '<th scope="col">' . esc_html__( 'Cookie', 'privacy-policy-terms-of-use' ) . '</th>';
			$output .= '<th scope="col">' . esc_html__( 'Service', 'privacy-policy-terms-of-use' ) . '</th>';
			$output .= '<th scope="col">' . esc_html__( 'Domain', 'privacy-policy-terms-of-use' ) . '</th>';
			$output .= '<th scope="col">' . esc_html__( 'Purpose', 'privacy-policy-terms-of-use' ) . '</th>';
			$output .= '<th scope="col">' . esc_html__( 'Duration', 'privacy-policy-terms-of-use' ) . '</th>';
			$output .= '</tr></thead><tbody>';

			foreach ( $category_items as $item ) {
				$service = esc_html( $item['service'] );

				if ( $item['privacy_url'] ) {
					$service = '<a href="' . esc_url( $item['privacy_url'] ) . '">' . $service . '</a>';
				}

				$output .= '<tr><th scope="row"><code>' . esc_html( $item['name'] ) . '</code></th>';
				$output .= '<td>' . $service . '</td>';
				$output .= '<td>' . esc_html( $item['domain'] ) . '</td>';
				$output .= '<td>' . esc_html( $item['purpose'] ) . '</td>';
				$output .= '<td>' . esc_html( $item['duration'] ) . '</td></tr>';
			}

			$output .= '</tbody></table></div>';
		}

		$output .= '</div>';

		return $output;
	}

	/**
	 * Creates a stable comparison key.
	 *
	 * @param string $name    Cookie name.
	 * @param string $service Service name.
	 * @return string
	 */
	private static function item_key( $name, $service ) {
		return strtolower( trim( $name ) . '|' . trim( $service ) );
	}
}
