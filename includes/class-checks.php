<?php
/**
 * Check registry.
 *
 * @package WPRevOps\HealthCheck
 */

namespace WPRevOps\HealthCheck;

use WPRevOps\HealthCheck\Checks\Check;

defined( 'ABSPATH' ) || exit;

/**
 * Lists every check in display order.
 */
final class Checks {

	/**
	 * Instances, keyed by code.
	 *
	 * @var array<string,Check>|null
	 */
	private static $checks = null;

	/**
	 * All checks keyed by code ("S1" …).
	 *
	 * @return array<string,Check>
	 */
	public static function all(): array {
		if ( null !== self::$checks ) {
			return self::$checks;
		}

		$list = array(
			new Checks\Abandoned_Plugins(),
			new Checks\Closed_Plugins(),
			new Checks\Admin_Accounts(),
			new Checks\File_Editor(),
			new Checks\Debug_Log(),
			new Checks\Security_Headers(),
			new Checks\Response_Time(),
			new Checks\Page_Weight(),
			new Checks\Heavy_Images(),
			new Checks\Autoloaded_Options(),
			new Checks\Database_Clutter(),
			new Checks\Backups(),
			new Checks\Ssl_Expiry(),
			new Checks\Pending_Updates(),
			new Checks\Xmlrpc(),
		);

		/**
		 * Filters the list of checks. Each item must extend WPRevOps\HealthCheck\Checks\Check.
		 *
		 * @param Check[] $list Checks in display order.
		 */
		$list = apply_filters( 'wprhc_checks', $list );

		self::$checks = array();
		foreach ( (array) $list as $check ) {
			if ( $check instanceof Check ) {
				self::$checks[ $check->id() ] = $check;
			}
		}

		return self::$checks;
	}

	/**
	 * One check by code.
	 *
	 * @param string $id Code.
	 */
	public static function get( string $id ): ?Check {
		$all = self::all();
		return $all[ $id ] ?? null;
	}

	/**
	 * Group labels in display order.
	 *
	 * @return array<string,string>
	 */
	public static function groups(): array {
		return array(
			Check::SECURITY    => __( 'Security', 'wprevops-health-check' ),
			Check::PERFORMANCE => __( 'Performance', 'wprevops-health-check' ),
			Check::MAINTENANCE => __( 'Maintenance', 'wprevops-health-check' ),
		);
	}
}
