<?php
/**
 * Local website scanner.
 *
 * @package Privacy_Policy_Terms_Of_Use
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Scans same-site public HTML for response cookies and known services.
 */
final class PPTU_Scanner {
	/**
	 * Registers the scan action.
	 *
	 * @return void
	 */
	public function register_hooks() {
		add_action( 'admin_post_pptu_run_scan', array( $this, 'handle_scan' ) );
	}

	/**
	 * Runs a scan after capability and nonce checks.
	 *
	 * @return void
	 */
	public function handle_scan() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to scan this website.', 'privacy-policy-terms-of-use' ) );
		}

		check_admin_referer( 'pptu_run_scan' );

		$results = $this->run_scan();
		$added   = PPTU_Registry::merge_scan_results( array_keys( $results['services'] ), $results['cookies'] );

		update_option( 'pptu_scan_history', $this->updated_history( $results, $added ), false );
		update_option( 'pptu_scan_results', $results, false );
		set_transient(
			'pptu_scan_notice_' . get_current_user_id(),
			array(
				'added'    => $added,
				'failures' => count( $results['failures'] ),
			),
			MINUTE_IN_SECONDS
		);

		wp_safe_redirect( admin_url( 'options-general.php?page=pptu-settings#pptu-scanner' ) );
		exit;
	}

	/** Builds a bounded history without retaining raw response data. */
	private function updated_history( $results, $added ) {
		$history = (array) get_option( 'pptu_scan_history', array() );
		array_unshift(
			$history,
			array(
				'date'    => $results['last_run'],
				'scanned' => $results['urls_scanned'],
				'total'   => $results['urls_total'],
				'added'   => $added,
			)
		);
		return array_slice( $history, 0, 10 );
	}

	/**
	 * Crawls the home page and a limited set of published pages.
	 *
	 * @return array<string,mixed>
	 */
	private function run_scan() {
		$urls     = $this->get_scan_urls();
		$services = array();
		$cookies  = array();
		$failures = array();
		$scanned  = 0;

		foreach ( $urls as $url ) {
			$response = wp_remote_get(
				$url,
				array(
					'timeout'             => 15,
					'redirection'         => 0,
					'limit_response_size' => 2 * MB_IN_BYTES,
					'user-agent'          => 'Privacy-Policy-Terms-Scanner/' . PPTU_VERSION . '; ' . home_url( '/' ),
				)
			);

			if ( is_wp_error( $response ) ) {
				$failures[] = $this->url_path( $url );
				continue;
			}

			$status = (int) wp_remote_retrieve_response_code( $response );

			if ( $status < 200 || $status >= 300 ) {
				$failures[] = $this->url_path( $url );
				continue;
			}

			++$scanned;
			$this->scan_html( wp_remote_retrieve_body( $response ), $services );
			$this->scan_response_cookies( wp_remote_retrieve_cookies( $response ), $cookies );
		}

		ksort( $services );

		return array(
			'last_run'     => current_time( 'mysql' ),
			'urls_scanned' => $scanned,
			'urls_total'   => count( $urls ),
			'failures'     => array_values( array_unique( $failures ) ),
			'services'     => $services,
			'cookies'      => array_values( $cookies ),
		);
	}

	/**
	 * Returns trusted same-site URLs to scan.
	 *
	 * @return string[]
	 */
	private function get_scan_urls() {
		$urls     = array( home_url( '/' ) );
		$page_ids = get_posts(
			array(
				'post_type'              => 'page',
				'post_status'            => 'publish',
				'posts_per_page'         => 9,
				'orderby'                => 'modified',
				'order'                  => 'DESC',
				'fields'                 => 'ids',
				'no_found_rows'          => true,
				'update_post_meta_cache' => false,
				'update_post_term_cache' => false,
			)
		);

		foreach ( $page_ids as $page_id ) {
			$url = get_permalink( $page_id );

			if ( is_string( $url ) && $this->is_same_site_url( $url ) ) {
				$urls[] = $url;
			}
		}

		return array_values( array_unique( $urls ) );
	}

	/**
	 * Inspects script and iframe sources plus known inline signatures.
	 *
	 * @param string                         $html     Page HTML.
	 * @param array<string,array<string,mixed>> $services Detected services, passed by reference.
	 * @return void
	 */
	private function scan_html( $html, &$services ) {
		$scripts = new WP_HTML_Tag_Processor( $html );

		while ( $scripts->next_tag( 'SCRIPT' ) ) {
			$src        = $scripts->get_attribute( 'src' );
			$service_id = is_string( $src ) ? PPTU_Services::detect_script( '', $src ) : '';

			if ( $service_id ) {
				$this->add_service( $services, $service_id, $src );
			}
		}

		$iframes = new WP_HTML_Tag_Processor( $html );

		while ( $iframes->next_tag( 'IFRAME' ) ) {
			$src = $iframes->get_attribute( 'src' );

			if ( ! is_string( $src ) || '' === $src ) {
				$src = $iframes->get_attribute( 'data-pptu-src' );
			}

			$service_id = is_string( $src ) ? PPTU_Services::detect_embed( $src ) : '';

			if ( $service_id ) {
				$this->add_service( $services, $service_id, $src );
			}
		}

		foreach ( PPTU_Services::detect_inline_services( $html ) as $service_id ) {
			$this->add_service( $services, $service_id, __( 'Inline markup', 'privacy-policy-terms-of-use' ) );
		}
	}

	/**
	 * Adds a service and a privacy-safe source label.
	 *
	 * @param array<string,array<string,mixed>> $services  Detected services.
	 * @param string                            $service_id Service ID.
	 * @param string                            $source     Source URL or label.
	 * @return void
	 */
	private function add_service( &$services, $service_id, $source ) {
		$definitions = PPTU_Services::definitions();

		if ( ! isset( $definitions[ $service_id ] ) ) {
			return;
		}

		if ( ! isset( $services[ $service_id ] ) ) {
			$services[ $service_id ] = array(
				'name'    => $definitions[ $service_id ]['name'],
				'sources' => array(),
			);
		}

		$host  = wp_parse_url( $source, PHP_URL_HOST );
		$label = is_string( $host ) && '' !== $host ? strtolower( $host ) : __( 'Inline markup', 'privacy-policy-terms-of-use' );

		if ( '' !== $label && ! in_array( $label, $services[ $service_id ]['sources'], true ) ) {
			$services[ $service_id ]['sources'][] = $label;
		}
	}

	/**
	 * Adds response cookies without storing cookie values.
	 *
	 * @param WP_Http_Cookie[]               $response_cookies Response cookie objects.
	 * @param array<string,array<string,string>> $cookies         Detected cookies.
	 * @return void
	 */
	private function scan_response_cookies( $response_cookies, &$cookies ) {
		foreach ( $response_cookies as $cookie ) {
			if ( ! $cookie instanceof WP_Http_Cookie || '' === (string) $cookie->name ) {
				continue;
			}

			$duration = __( 'Session', 'privacy-policy-terms-of-use' );

			if ( ! empty( $cookie->expires ) && (int) $cookie->expires > time() ) {
				$duration = human_time_diff( time(), (int) $cookie->expires );
			}

			$key             = strtolower( (string) $cookie->name . '|' . (string) $cookie->domain );
			$cookies[ $key ] = array(
				'name'     => (string) $cookie->name,
				'domain'   => (string) $cookie->domain,
				'duration' => $duration,
			);
		}
	}

	/**
	 * Confirms that a URL belongs to the configured site host.
	 *
	 * @param string $url URL to inspect.
	 * @return bool
	 */
	private function is_same_site_url( $url ) {
		$home   = wp_parse_url( home_url( '/' ) );
		$target = wp_parse_url( $url );
		return isset( $target['host'], $target['scheme'] )
			&& ! isset( $target['user'] )
			&& ! isset( $target['pass'] )
			&& in_array( $target['scheme'], array( 'http', 'https' ), true )
			&& $home['scheme'] === $target['scheme']
			&& strtolower( $home['host'] ) === strtolower( $target['host'] )
			&& ( $home['port'] ?? null ) === ( $target['port'] ?? null );
	}

	/**
	 * Returns only the URL path for admin error reporting.
	 *
	 * @param string $url URL.
	 * @return string
	 */
	private function url_path( $url ) {
		$path = wp_parse_url( $url, PHP_URL_PATH );

		return is_string( $path ) && '' !== $path ? $path : '/';
	}

	/**
	 * Renders the scanner controls and latest results.
	 *
	 * @return void
	 */
	public static function render_panel() {
		$results = get_option( 'pptu_scan_results', array() );
		$notice  = get_transient( 'pptu_scan_notice_' . get_current_user_id() );

		if ( $notice ) {
			delete_transient( 'pptu_scan_notice_' . get_current_user_id() );
			?>
			<div class="notice notice-success inline"><p>
				<?php
				echo esc_html(
					sprintf(
						/* translators: 1: added cookie rows, 2: failed URLs. */
						__( 'Scan complete. %1$d new cookie rows were added for review; %2$d URLs could not be scanned.', 'privacy-policy-terms-of-use' ),
						(int) $notice['added'],
						(int) $notice['failures']
					)
				);
				?>
			</p></div>
			<?php
		}
		?>

		<section id="pptu-scanner" class="pptu-admin-panel">
			<h2><?php esc_html_e( 'Website scanner', 'privacy-policy-terms-of-use' ); ?></h2>
			<p><?php esc_html_e( 'Scan the home page and up to nine recently modified public pages. The local scanner inventories server-set cookies and known services found in HTML; it does not execute JavaScript like a browser inspector.', 'privacy-policy-terms-of-use' ); ?></p>
			<p id="pptu-unsaved" hidden role="status"><?php esc_html_e( 'Save settings before scanning to keep your edits.', 'privacy-policy-terms-of-use' ); ?></p>
			<form action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post">
				<input type="hidden" name="action" value="pptu_run_scan">
				<?php wp_nonce_field( 'pptu_run_scan' ); ?>
				<?php submit_button( __( 'Scan website', 'privacy-policy-terms-of-use' ), 'secondary', 'submit', false ); ?>
			<div hidden id="pptu-progress" role="status"><progress></progress> <?php esc_html_e( 'Scanning public pages…', 'privacy-policy-terms-of-use' ); ?></div>
			</form>
			<?php if ( ! empty( $results['failures'] ) ) : ?>
				<p><?php esc_html_e( 'Could not scan', 'privacy-policy-terms-of-use' ); ?> — <?php echo esc_html( implode( ', ', $results['failures'] ) ); ?></p>
			<?php endif; ?>

			<?php if ( is_array( $results ) && ! empty( $results['last_run'] ) ) : ?>
				<h3><?php esc_html_e( 'Latest scan', 'privacy-policy-terms-of-use' ); ?></h3>
				<p>
					<?php
					echo esc_html(
						sprintf(
							/* translators: 1: scan date, 2: scanned count, 3: total count. */
							__( '%1$s — scanned %2$d of %3$d URLs.', 'privacy-policy-terms-of-use' ),
							$results['last_run'],
							(int) $results['urls_scanned'],
							(int) $results['urls_total']
						)
					);
					?>
				</p>
				<?php if ( ! empty( $results['services'] ) ) : ?>
					<table class="widefat striped">
						<thead><tr><th><?php esc_html_e( 'Detected service', 'privacy-policy-terms-of-use' ); ?></th><th><?php esc_html_e( 'Source', 'privacy-policy-terms-of-use' ); ?></th></tr></thead>
						<tbody>
						<?php foreach ( $results['services'] as $service ) : ?>
							<tr><td><?php echo esc_html( $service['name'] ); ?></td><td><?php echo esc_html( implode( ', ', $service['sources'] ) ); ?></td></tr>
						<?php endforeach; ?>
						</tbody>
					</table>
				<?php else : ?>
					<p><?php esc_html_e( 'No known third-party services were detected in the scanned HTML.', 'privacy-policy-terms-of-use' ); ?></p>
				<?php endif; ?>
			<?php endif; ?>
		<h3><?php esc_html_e( 'Last 10 scans', 'privacy-policy-terms-of-use' ); ?></h3>
			<table class="widefat striped">
				<thead><tr><th><?php esc_html_e( 'Date', 'privacy-policy-terms-of-use' ); ?></th><th><?php esc_html_e( 'Pages scanned', 'privacy-policy-terms-of-use' ); ?></th><th><?php esc_html_e( 'Cookies added', 'privacy-policy-terms-of-use' ); ?></th></tr></thead>
				<tbody>
				<?php foreach ( get_option( 'pptu_scan_history', array() ) as $scan ) : ?>
					<tr><td><?php echo esc_html( $scan['date'] ); ?></td><td><?php echo absint( $scan['scanned'] ) . ' / ' . absint( $scan['total'] ); ?></td><td><?php echo absint( $scan['added'] ); ?></td></tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</section>
		<?php
	}
}
