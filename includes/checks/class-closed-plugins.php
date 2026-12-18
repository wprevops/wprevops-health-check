<?php
/**
 * S2: Plugins closed on WordPress.org.
 *
 * @package WPRevOps\HealthCheck
 */

namespace WPRevOps\HealthCheck\Checks;

use WPRevOps\HealthCheck\Result;
use WPRevOps\HealthCheck\Util;
use WPRevOps\HealthCheck\WPOrg_Api;

defined( 'ABSPATH' ) || exit;

/**
 * Active plugins that WordPress.org has closed.
 */
final class Closed_Plugins extends Check {

	/** {@inheritDoc} */
	public function id(): string {
		return 'S2';
	}

	/** {@inheritDoc} */
	public function group(): string {
		return self::SECURITY;
	}

	/** {@inheritDoc} */
	public function label(): string {
		return __( 'Plugins closed on WordPress.org', 'wprevops-health-check' );
	}

	/** {@inheritDoc} */
	public function why(): string {
		return __( 'WordPress.org closes plugins that have security problems or break its rules. A closed plugin no longer gets updates through your dashboard, so any known hole stays open.', 'wprevops-health-check' );
	}

	/** {@inheritDoc} */
	public function impact(): string {
		return __( 'A closed plugin can be a known, unpatched security hole on the site your customers trust.', 'wprevops-health-check' );
	}

	/** {@inheritDoc} */
	protected function guide_slug(): string {
		return 'closed-plugins';
	}

	/** {@inheritDoc} */
	public function run(): Result {
		if ( ! WPOrg_Api::enabled() ) {
			return WPOrg_Api::disabled_result();
		}

		$plugins = WPOrg_Api::lookup_active_plugins();
		if ( is_wp_error( $plugins ) ) {
			return Result::skipped( __( 'Couldn’t run: WordPress.org didn’t answer.', 'wprevops-health-check' ), array( $plugins->get_error_message() ) );
		}

		$closed = array();
		foreach ( $plugins as $plugin ) {
			if ( 'closed' !== $plugin['status'] ) {
				continue;
			}

			$line = $plugin['name'];
			$closed_on = '' !== $plugin['closed_date'] ? strtotime( $plugin['closed_date'] ) : false;
			if ( $closed_on ) {
				/* translators: 1: plugin name, 2: date. */
				$line = sprintf( __( '%1$s: closed on %2$s', 'wprevops-health-check' ), $plugin['name'], Util::date( $closed_on ) );
			}
			if ( '' !== $plugin['reason'] ) {
				/* translators: 1: plugin name and date, 2: reason given by WordPress.org. */
				$line = sprintf( __( '%1$s (reason: %2$s)', 'wprevops-health-check' ), $line, $plugin['reason'] );
			}
			$closed[] = $line;
		}

		if ( ! $closed ) {
			return Result::good( __( 'None of your active plugins have been closed on WordPress.org.', 'wprevops-health-check' ) );
		}

		$count = count( $closed );

		return Result::critical(
			sprintf(
				/* translators: %d: number of plugins. */
				_n( '%d plugin you use was closed on WordPress.org.', '%d plugins you use were closed on WordPress.org.', $count, 'wprevops-health-check' ),
				$count
			),
			$closed
		);
	}
}
