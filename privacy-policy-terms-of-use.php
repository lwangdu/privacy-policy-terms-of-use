<?php
/**
 * Plugin Name:       Privacy Policy & Terms of Use
 * Description:       Adds editable policy-page starters and a compact, accessible consent banner with optional-cookie preferences.
 * Version:           1.3.0
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Author:            Lobsang Wangdu
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       privacy-policy-terms-of-use
 *
 * @package Privacy_Policy_Terms_Of_Use
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'PPTU_VERSION', '1.3.0' );
define( 'PPTU_SETTINGS_VERSION', 2 );
define( 'PPTU_FILE', __FILE__ );
define( 'PPTU_PATH', plugin_dir_path( __FILE__ ) );
define( 'PPTU_URL', plugin_dir_url( __FILE__ ) );

require_once PPTU_PATH . 'includes/class-pptu-activator.php';
require_once PPTU_PATH . 'includes/class-pptu-services.php';
require_once PPTU_PATH . 'includes/class-pptu-registry.php';
require_once PPTU_PATH . 'includes/class-pptu-scanner.php';
require_once PPTU_PATH . 'includes/class-pptu-admin.php';
require_once PPTU_PATH . 'includes/class-pptu-frontend.php';
require_once PPTU_PATH . 'includes/class-pptu-rights.php';
require_once PPTU_PATH . 'includes/class-pptu-plugin.php';

register_activation_hook( __FILE__, array( 'PPTU_Activator', 'activate' ) );

/**
 * Registers an enqueued external script as requiring optional consent.
 *
 * Register the script with WordPress first, then call this function before the
 * script is printed. The filtered tag includes attached before and after scripts.
 *
 * @param string $handle   Registered WordPress script handle.
 * @param string $category Consent category: functional, analytics, or marketing.
 * @return bool Whether the script was registered.
 */
function pptu_register_consent_script( $handle, $category ) {
	return PPTU_Plugin::instance()->frontend()->register_consent_script( $handle, $category );
}

PPTU_Plugin::instance()->run();
