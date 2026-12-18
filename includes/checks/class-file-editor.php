<?php
/**
 * S4: File editor enabled.
 *
 * @package WPRevOps\HealthCheck
 */

namespace WPRevOps\HealthCheck\Checks;

use WPRevOps\HealthCheck\Result;

defined( 'ABSPATH' ) || exit;

/**
 * The built-in theme/plugin file editor.
 */
final class File_Editor extends Check {

	/** {@inheritDoc} */
	public function id(): string {
		return 'S4';
	}

	/** {@inheritDoc} */
	public function group(): string {
		return self::SECURITY;
	}

	/** {@inheritDoc} */
	public function label(): string {
		return __( 'Built-in file editor', 'wprevops-health-check' );
	}

	/** {@inheritDoc} */
	public function why(): string {
		return __( 'With the file editor on, anyone who gets into an admin account can change your site’s code straight from the dashboard. Turning it off takes one line in wp-config.php.', 'wprevops-health-check' );
	}

	/** {@inheritDoc} */
	public function impact(): string {
		return __( 'If an admin password leaks, the file editor lets an attacker rewrite your site in seconds.', 'wprevops-health-check' );
	}

	/** {@inheritDoc} */
	protected function guide_slug(): string {
		return 'disable-file-editor';
	}

	/** {@inheritDoc} */
	public function run(): Result {
		$edit_off = defined( 'DISALLOW_FILE_EDIT' ) && DISALLOW_FILE_EDIT;
		$mods_off = defined( 'DISALLOW_FILE_MODS' ) && DISALLOW_FILE_MODS;

		if ( $edit_off || $mods_off ) {
			return Result::good( __( 'The theme and plugin file editor is turned off.', 'wprevops-health-check' ) );
		}

		return Result::warning(
			__( 'The theme and plugin file editor is turned on.', 'wprevops-health-check' ),
			array( __( 'DISALLOW_FILE_EDIT is not set to true in wp-config.php.', 'wprevops-health-check' ) )
		);
	}
}
