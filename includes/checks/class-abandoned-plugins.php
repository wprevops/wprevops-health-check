<?php
/**
 * S1: Abandoned plugins.
 *
 * @package WPRevOps\HealthCheck
 */

namespace WPRevOps\HealthCheck\Checks;

use WPRevOps\HealthCheck\Result;
use WPRevOps\HealthCheck\Util;
use WPRevOps\HealthCheck\WPOrg_Api;

defined( 'ABSPATH' ) || exit;

/**
 * Active plugins not updated on WordPress.org for 2+ years.
 */
final class Abandoned_Plugins extends Check {

	/** {@inheritDoc} */
	public function id(): string {
		return 'S1';
	}

	/** {@inheritDoc} */
	public function group(): string {
		return self::SECURITY;
	}

	/** {@inheritDoc} */
	public function label(): string {
		return __( 'Abandoned plugins', 'wprevops-health-check' );
	}

	/** {@inheritDoc} */
	public function why(): string {
		return __( 'Plugins that haven’t been updated in two years often don’t get security fixes anymore, and they can break when WordPress or PHP is updated.', 'wprevops-health-check' );
	}

	/** {@inheritDoc} */
	public function impact(): string {
		return __( 'Unmaintained plugins are one of the most common ways small business sites get hacked.', 'wprevops-health-check' );
	}

	/** {@inheritDoc} */
	protected function guide_slug(): string {
		return 'abandoned-plugins';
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

		$cutoff  = strtotime( '-2 years' );
		$checked = 0;
		$old     = array();

		foreach ( $plugins as $plugin ) {
			if ( 'ok' !== $plugin['status'] || ! $plugin['last_updated'] ) {
				continue;
			}
			++$checked;
			if ( $plugin['last_updated'] < $cutoff ) {
				$old[] = $plugin;
			}
		}

		if ( ! $old ) {
			return Result::good(
				sprintf(
					/* translators: %d: number of plugins. */
					_n( 'The %d plugin found on WordPress.org was updated in the last 2 years.', 'All %d plugins found on WordPress.org were updated in the last 2 years.', $checked, 'wprevops-health-check' ),
					$checked
				)
			);
		}

		usort(
			$old,
			static function ( $a, $b ) {
				return $a['last_updated'] <=> $b['last_updated'];
			}
		);

		$details = array();
		foreach ( $old as $plugin ) {
			/* translators: 1: plugin name, 2: date. */
			$details[] = sprintf( __( '%1$s: last updated %2$s', 'wprevops-health-check' ), $plugin['name'], Util::date( (int) $plugin['last_updated'] ) );
		}

		$count   = count( $old );
		$summary = sprintf(
			/* translators: %d: number of plugins. */
			_n( '%d active plugin hasn’t been updated in over 2 years.', '%d active plugins haven’t been updated in over 2 years.', $count, 'wprevops-health-check' ),
			$count
		);

		return $count >= 3 ? Result::critical( $summary, $details ) : Result::warning( $summary, $details );
	}
}
