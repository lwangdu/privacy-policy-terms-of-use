<?php
/**
 * Plugin activation.
 *
 * @package Privacy_Policy_Terms_Of_Use
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Creates starter policy drafts and initial settings.
 */
final class PPTU_Activator {
	/**
	 * Runs on plugin activation.
	 *
	 * @return void
	 */
	public static function activate() {
		$privacy_page_id = (int) get_option( 'wp_page_for_privacy_policy' );

		if ( ! $privacy_page_id || 'page' !== get_post_type( $privacy_page_id ) || 'trash' === get_post_status( $privacy_page_id ) ) {
			$privacy_page_id = self::get_or_create_page(
				'privacy-policy',
				__( 'Privacy Policy', 'privacy-policy-terms-of-use' ),
				self::privacy_policy_content()
			);

			if ( $privacy_page_id ) {
				update_option( 'wp_page_for_privacy_policy', $privacy_page_id );
			}
		}

		$terms_page_id = self::get_or_create_page(
			'terms-of-use',
			__( 'Terms of Use', 'privacy-policy-terms-of-use' ),
			self::terms_content()
		);

		$defaults = array_merge(
			PPTU_Frontend::default_settings(),
			array(
				'privacy_page_id' => $privacy_page_id,
				'terms_page_id'   => $terms_page_id,
			)
		);

		if ( false === get_option( 'pptu_settings', false ) ) {
			add_option( 'pptu_settings', $defaults, '', false );
		}

		set_transient( 'pptu_activation_notice', 1, MINUTE_IN_SECONDS );
	}

	/**
	 * Safely initializes or migrates settings without changing policy content.
	 *
	 * Existing administrator choices are preserved. Automatic blocking remains
	 * disabled when upgrading from a version that did not expose those controls.
	 *
	 * @return void
	 */
	public static function maybe_upgrade_settings() {
		$stored   = get_option( 'pptu_settings', false );
		$defaults = PPTU_Frontend::default_settings();

		if ( false === $stored || ! is_array( $stored ) ) {
			$defaults['privacy_page_id'] = self::existing_privacy_page_id();
			$defaults['terms_page_id']   = self::existing_page_id( 'terms-of-use' );

			if ( false === $stored ) {
				add_option( 'pptu_settings', $defaults, '', false );
			} else {
				update_option( 'pptu_settings', $defaults, false );
			}

			return;
		}

		$stored_version = isset( $stored['settings_version'] ) ? absint( $stored['settings_version'] ) : 0;

		if ( PPTU_SETTINGS_VERSION === $stored_version ) {
			return;
		}

		$migrated = wp_parse_args( $stored, $defaults );

		if ( ! array_key_exists( 'auto_blocking', $stored ) ) {
			$migrated['auto_blocking'] = 0;
		}

		if ( ! array_key_exists( 'block_embeds', $stored ) ) {
			$migrated['block_embeds'] = 0;
		}

		if ( ! isset( $stored['services'] ) || ! is_array( $stored['services'] ) ) {
			$migrated['services'] = PPTU_Services::default_settings();
		} else {
			$migrated['services'] = PPTU_Services::sanitize_settings( $stored['services'] );
		}

		$migrated['settings_version'] = PPTU_SETTINGS_VERSION;
		update_option( 'pptu_settings', $migrated, false );
	}

	/**
	 * Returns the configured Privacy Policy page when it is still a page.
	 *
	 * @return int
	 */
	private static function existing_privacy_page_id() {
		$page_id = absint( get_option( 'wp_page_for_privacy_policy' ) );

		return $page_id && 'page' === get_post_type( $page_id ) && 'trash' !== get_post_status( $page_id ) ? $page_id : 0;
	}

	/**
	 * Finds an existing non-trashed page without creating or editing it.
	 *
	 * @param string $slug Page slug.
	 * @return int
	 */
	private static function existing_page_id( $slug ) {
		$page = get_page_by_path( $slug, OBJECT, 'page' );

		return $page instanceof WP_Post && 'trash' !== $page->post_status ? (int) $page->ID : 0;
	}

	/**
	 * Finds an existing page by path or creates a draft.
	 *
	 * @param string $slug    Page slug.
	 * @param string $title   Page title.
	 * @param string $content Starter content.
	 * @return int Page ID, or zero on failure.
	 */
	private static function get_or_create_page( $slug, $title, $content ) {
		$page = get_page_by_path( $slug, OBJECT, 'page' );

		if ( $page instanceof WP_Post && 'trash' !== $page->post_status ) {
			return (int) $page->ID;
		}

		$page_id = wp_insert_post(
			array(
				'post_title'   => $title,
				'post_name'    => $slug,
				'post_content' => $content,
				'post_status'  => 'draft',
				'post_type'    => 'page',
			),
			true
		);

		return is_wp_error( $page_id ) ? 0 : (int) $page_id;
	}

	/** Guidance for new drafts and the privacy policy guide. */
	public static function regional_content() {
		return '<h2>' . esc_html__( 'European privacy rights', 'privacy-policy-terms-of-use' ) . '</h2><p>' .
			esc_html__( 'Identify the controller, representative and data protection contact where applicable. For each purpose, list the data, source, lawful basis, legitimate interests, recipients, international transfers and safeguards, and retention period or criteria. Explain required fields, consequences of withholding data and any automated decisions.', 'privacy-policy-terms-of-use' ) . '</p><p>' .
			esc_html__( 'Explain how to withdraw consent, access, correct, erase, restrict, object, request portability and complain to a supervisory authority. Include contact details and describe how to change cookie choices.', 'privacy-policy-terms-of-use' ) . '</p><h2>' .
			esc_html__( 'California privacy rights', 'privacy-policy-terms-of-use' ) . '</h2><p>' .
			esc_html__( 'Add the effective date. Describe categories of personal and sensitive information collected in the past 12 months, sources, purposes, retention by category, disclosures, sales, sharing and recipients. Explain how notices are provided at collection and how minors are protected.', 'privacy-policy-terms-of-use' ) . '</p><p>' .
			esc_html__( 'Describe how to request access, correction and deletion, opt out of sale or sharing and limit sensitive information use where applicable. Explain Global Privacy Control, browser and account scope, verification, authorized agents, non-discrimination and contact methods.', 'privacy-policy-terms-of-use' ) . '</p>';
	}

	/**
	 * Returns editable starter content for the privacy policy.
	 *
	 * @return string
	 */
	private static function privacy_policy_content() {
		return implode(
			"\n\n",
			array(
				'<!-- wp:paragraph {"className":"pptu-template-notice"} --><p class="pptu-template-notice"><strong>' . esc_html__( 'Starter text only:', 'privacy-policy-terms-of-use' ) . '</strong> ' . esc_html__( 'Review and adapt this policy for your organization, services, location, and legal requirements before publishing.', 'privacy-policy-terms-of-use' ) . '</p><!-- /wp:paragraph -->',
				'<!-- wp:heading --><h2 class="wp-block-heading">' . esc_html__( 'Who we are', 'privacy-policy-terms-of-use' ) . '</h2><!-- /wp:heading -->',
				'<!-- wp:paragraph --><p>' . esc_html__( 'Our website address is [website URL]. The organization responsible for this website is [organization name].', 'privacy-policy-terms-of-use' ) . '</p><!-- /wp:paragraph -->',
				'<!-- wp:heading --><h2 class="wp-block-heading">' . esc_html__( 'Information we collect', 'privacy-policy-terms-of-use' ) . '</h2><!-- /wp:heading -->',
				'<!-- wp:paragraph --><p>' . esc_html__( 'Describe information submitted through forms, accounts, comments, purchases, analytics, or other services on this website.', 'privacy-policy-terms-of-use' ) . '</p><!-- /wp:paragraph -->',
				'<!-- wp:heading --><h2 class="wp-block-heading">' . esc_html__( 'Cookies and optional technologies', 'privacy-policy-terms-of-use' ) . '</h2><!-- /wp:heading -->',
				'<!-- wp:paragraph --><p>' . esc_html__( 'We use a necessary cookie to remember your privacy choices. Optional functional, analytics, or marketing technologies are enabled only according to the choices you make in Privacy settings.', 'privacy-policy-terms-of-use' ) . '</p><!-- /wp:paragraph -->',
				'<!-- wp:heading --><h2 class="wp-block-heading">' . esc_html__( 'Sharing, retention, and your rights', 'privacy-policy-terms-of-use' ) . '</h2><!-- /wp:heading -->',
				'<!-- wp:paragraph --><p>' . esc_html__( 'Explain who receives personal information, how long it is retained, and how visitors can request access, correction, or deletion where applicable.', 'privacy-policy-terms-of-use' ) . '</p><!-- /wp:paragraph -->',
				self::regional_content(),
				'<!-- wp:heading --><h2 class="wp-block-heading">' . esc_html__( 'Contact', 'privacy-policy-terms-of-use' ) . '</h2><!-- /wp:heading -->',
				'<!-- wp:paragraph --><p>' . esc_html__( 'For privacy questions, contact [name or role] at [email or postal address].', 'privacy-policy-terms-of-use' ) . '</p><!-- /wp:paragraph -->',
			)
		);
	}

	/**
	 * Returns editable starter content for terms of use.
	 *
	 * @return string
	 */
	private static function terms_content() {
		return implode(
			"\n\n",
			array(
				'<!-- wp:paragraph {"className":"pptu-template-notice"} --><p class="pptu-template-notice"><strong>' . esc_html__( 'Starter text only:', 'privacy-policy-terms-of-use' ) . '</strong> ' . esc_html__( 'These terms are not legal advice. Review and adapt them before publishing.', 'privacy-policy-terms-of-use' ) . '</p><!-- /wp:paragraph -->',
				'<!-- wp:heading --><h2 class="wp-block-heading">' . esc_html__( 'Acceptance of these terms', 'privacy-policy-terms-of-use' ) . '</h2><!-- /wp:heading -->',
				'<!-- wp:paragraph --><p>' . esc_html__( 'By using this website, you agree to these Terms of Use. If you do not agree, please do not use the website.', 'privacy-policy-terms-of-use' ) . '</p><!-- /wp:paragraph -->',
				'<!-- wp:heading --><h2 class="wp-block-heading">' . esc_html__( 'Permitted use', 'privacy-policy-terms-of-use' ) . '</h2><!-- /wp:heading -->',
				'<!-- wp:paragraph --><p>' . esc_html__( 'Use the website lawfully and do not interfere with its operation, security, or other visitors.', 'privacy-policy-terms-of-use' ) . '</p><!-- /wp:paragraph -->',
				'<!-- wp:heading --><h2 class="wp-block-heading">' . esc_html__( 'Content and intellectual property', 'privacy-policy-terms-of-use' ) . '</h2><!-- /wp:heading -->',
				'<!-- wp:paragraph --><p>' . esc_html__( 'Describe ownership and permitted reuse of site content, trademarks, downloads, and visitor submissions.', 'privacy-policy-terms-of-use' ) . '</p><!-- /wp:paragraph -->',
				'<!-- wp:heading --><h2 class="wp-block-heading">' . esc_html__( 'External services and disclaimers', 'privacy-policy-terms-of-use' ) . '</h2><!-- /wp:heading -->',
				'<!-- wp:paragraph --><p>' . esc_html__( 'Explain responsibility for external links, service availability, warranties, and liability as appropriate for your organization and jurisdiction.', 'privacy-policy-terms-of-use' ) . '</p><!-- /wp:paragraph -->',
				'<!-- wp:heading --><h2 class="wp-block-heading">' . esc_html__( 'Changes and contact', 'privacy-policy-terms-of-use' ) . '</h2><!-- /wp:heading -->',
				'<!-- wp:paragraph --><p>' . esc_html__( 'State how changes will be communicated and provide contact details for questions about these terms.', 'privacy-policy-terms-of-use' ) . '</p><!-- /wp:paragraph -->',
			)
		);
	}
}
