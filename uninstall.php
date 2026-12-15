<?php
/**
 * Removes plugin-owned settings on uninstall.
 *
 * Starter pages are intentionally retained because administrators may have
 * edited and published them as site content.
 *
 * @package Privacy_Policy_Terms_Of_Use
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'pptu_settings' );
delete_option( 'pptu_cookie_registry' );
delete_option( 'pptu_scan_results' );
delete_transient( 'pptu_activation_notice' );
delete_option( 'pptu_scan_history' );
