<?php
/**
 * M3: Pending plugin updates.
 *
 * @package WPRevOps\HealthCheck
 */

namespace WPRevOps\HealthCheck\Checks;

use WPRevOps\HealthCheck\Result;
use WPRevOps\HealthCheck\Util;

defined( 'ABSPATH' ) || exit;

/**
 * Plugin updates piling up.
 */
final class Pending_Updates extends Check {

	const THRESHOLD = 5;

	/** {@inheritDoc} */
	public function id(): string {
		return 'M3';
	}

	/** {@inheritDoc} */
	public function group(): string {
		return self::MAINTENANCE;
	}

	/** {@inheritDoc} */
	public function label(): string {
		return __( 'Pending plugin updates', 'wprevops-health-check' );
	}

	/** {@inheritDoc} */
	public function why(): string {
		return __( 'Updates often contain security fixes. The longer they pile up, the riskier and harder each round of updates becomes.', 'wprevops-health-check' );
	}

	/** {@inheritDoc} */
	public function impact(): string {
		return __( 'Every pending update may be a security fix you don’t have yet.', 'wprevops-health-check' );
	}

	/** {@inheritDoc} */
	protected function guide_slug(): string {
		return 'pending-updates';
	}

	/** {@inheritDoc} */
	public function run(): Result {
		$updates = get_site_transient( 'update_plugins' );

		if ( ! is_object( $updates ) || empty( $updates->last_checked ) ) {
			return Result::skipped( __( 'Not run: WordPress hasn’t checked for plugin updates yet.', 'wprevops-health-check' ), array( __( 'Open Dashboard → Updates once, then run the health check again.', 'wprevops-health-check' ) ) );
		}

		$pending = isset( $updates->response ) && is_array( $updates->response ) ? $updates->response : array();
		$count   = count( $pending );

		Util::load_plugin_functions();
		$plugins = get_plugins();
		$details = array();
		foreach ( $pending as $file => $update ) {
			$name    = isset( $plugins[ $file ]['Name'] ) ? $plugins[ $file ]['Name'] : $file;
			$current = isset( $plugins[ $file ]['Version'] ) ? $plugins[ $file ]['Version'] : '?';
			$new     = is_object( $update ) && isset( $update->new_version ) ? $update->new_version : '?';
			/* translators: 1: plugin name, 2: installed version, 3: available version. */
			$details[] = sprintf( __( '%1$s: %2$s → %3$s', 'wprevops-health-check' ), $name, $current, $new );
		}

		$data = array( 'count' => $count );

		if ( ! $count ) {
			return Result::good( __( 'All plugins are up to date.', 'wprevops-health-check' ), array(), $data );
		}

		/* translators: %d: number of updates. */
		$summary = sprintf( _n( '%d plugin update is waiting.', '%d plugin updates are waiting.', $count, 'wprevops-health-check' ), $count );

		return $count >= self::THRESHOLD ? Result::warning( $summary, $details, $data ) : Result::good( $summary, $details, $data );
	}
}
