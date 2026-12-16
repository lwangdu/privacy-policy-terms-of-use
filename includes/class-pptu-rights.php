<?php
/**
 * Confirmed personal data requests via WordPress core.
 *
 * @package Privacy_Policy_Terms_Of_Use
 */

defined( 'ABSPATH' ) || exit;

/** Handles access and deletion requests without storing consent records. */
final class PPTU_Rights {
	/** Register both visitor and authenticated flows. */
	public static function register_hooks() {
		add_shortcode( 'pptu_privacy_request', array( self::class, 'form' ) );
		add_action( 'admin_post_pptu_rights', array( self::class, 'submit' ) );
		add_action( 'admin_post_nopriv_pptu_rights', array( self::class, 'submit' ) );
	}

	/** Render an opt-in shortcode on an administrator-selected page. */
	public static function form() {
		ob_start();
		?>
		<form class="pptu-request" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post">
			<input type="hidden" name="action" value="pptu_rights">
			<input type="hidden" name="pptu_nonce" value="<?php echo esc_attr( wp_create_nonce( 'pptu_rights' ) ); ?>">
			<p><?php esc_html_e( 'WordPress stores your email and request type for review. Confirm by email. This form does not delete data automatically.', 'privacy-policy-terms-of-use' ); ?></p>
			<label><?php esc_html_e( 'Email address', 'privacy-policy-terms-of-use' ); ?> <input type="email" required autocomplete="email" name="pptu_email"></label>
			<label><?php esc_html_e( 'Request type', 'privacy-policy-terms-of-use' ); ?>
				<select name="pptu_kind">
					<option value="export_personal_data"><?php esc_html_e( 'Get a copy of my data', 'privacy-policy-terms-of-use' ); ?></option>
					<option value="remove_personal_data"><?php esc_html_e( 'Request deletion', 'privacy-policy-terms-of-use' ); ?></option>
				</select>
			</label>
			<button type="submit"><?php esc_html_e( 'Request confirmation email', 'privacy-policy-terms-of-use' ); ?></button>
		</form>
		<?php
		return ob_get_clean();
	}

	/** Validate input and leave fulfillment to the native privacy tools. */
	public static function submit() {
		check_admin_referer( 'pptu_rights', 'pptu_nonce' );
		$email = isset( $_POST['pptu_email'] ) && is_string( $_POST['pptu_email'] ) ? sanitize_email( wp_unslash( $_POST['pptu_email'] ) ) : '';
		$kind  = isset( $_POST['pptu_kind'] ) && is_string( $_POST['pptu_kind'] ) ? sanitize_key( wp_unslash( $_POST['pptu_kind'] ) ) : '';
		if ( ! is_email( $email ) || ! in_array( $kind, array( 'export_personal_data', 'remove_personal_data' ), true ) ) {
			wp_die( esc_html__( 'Check the email address and request type.', 'privacy-policy-terms-of-use' ), '', array( 'response' => 400 ) );
		}

		$address = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		$key     = 'pptu_limit_' . wp_hash( $address );
		$count   = (int) get_transient( $key );
		if ( $count >= 5 ) {
			wp_die( esc_html__( 'Too many requests. Try again in 15 minutes.', 'privacy-policy-terms-of-use' ), '', array( 'response' => 429 ) );
		}
		set_transient( $key, $count + 1, 15 * MINUTE_IN_SECONDS );
		$id = wp_create_user_request( $email, $kind );
		if ( ! is_wp_error( $id ) ) {
			wp_send_user_request( $id );
		}
		wp_die(
			esc_html__( 'Check your inbox for a confirmation link. If no message arrives or you already have a pending request, contact the site administrator.', 'privacy-policy-terms-of-use' ),
			'',
			array(
				'response'  => 200,
				'back_link' => true,
			)
		);
	}
}
