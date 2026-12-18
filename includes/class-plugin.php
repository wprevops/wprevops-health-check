<?php
/**
 * Bootstrap.
 *
 * @package WPRevOps\HealthCheck
 */

namespace WPRevOps\HealthCheck;

defined( 'ABSPATH' ) || exit;

/**
 * Wires everything together.
 */
final class Plugin {

	/**
	 * Hooks (plugins_loaded).
	 */
	public static function init(): void {
		Settings::init();
		Email::init();
		Rest::init();
		Site_Health::init();

		if ( is_admin() ) {
			Admin::init();
			Dashboard_Widget::init();
		}
	}

	/**
	 * Activation: show the one-time notice until the first run or dismissal.
	 */
	public static function activate(): void {
		if ( ! Report::get() ) {
			add_option( 'wprhc_show_notice', 1, '', false );
		}
		Email::sync();
	}

	/**
	 * Deactivation: stop the weekly email.
	 */
	public static function deactivate(): void {
		wp_clear_scheduled_hook( Email::HOOK );
	}
}
