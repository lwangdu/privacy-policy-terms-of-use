<?php
/**
 * Main plugin coordinator.
 *
 * @package Privacy_Policy_Terms_Of_Use
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Coordinates the admin and front-end components.
 */
final class PPTU_Plugin {
	/**
	 * Singleton instance.
	 *
	 * @var PPTU_Plugin|null
	 */
	private static $instance = null;

	/**
	 * Front-end component.
	 *
	 * @var PPTU_Frontend
	 */
	private $frontend;

	/**
	 * Returns the plugin instance.
	 *
	 * @return PPTU_Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Creates plugin components without registering hooks.
	 */
	private function __construct() {
		$this->frontend = new PPTU_Frontend();
	}

	/**
	 * Registers plugin hooks.
	 *
	 * @return void
	 */
	public function run() {
		PPTU_Activator::maybe_upgrade_settings();

		PPTU_Rights::register_hooks();
		$registry = new PPTU_Registry();
		$registry->register_hooks();
		$this->frontend->register_hooks();

		if ( is_admin() ) {
			$admin = new PPTU_Admin();
			$admin->register_hooks();

			$scanner = new PPTU_Scanner();
			$scanner->register_hooks();
		}
	}

	/**
	 * Returns the front-end component.
	 *
	 * @return PPTU_Frontend
	 */
	public function frontend() {
		return $this->frontend;
	}
}
