<?php
/**
 * P4: Autoloaded options bloat.
 *
 * @package WPRevOps\HealthCheck
 */

namespace WPRevOps\HealthCheck\Checks;

use WPRevOps\HealthCheck\Result;

defined( 'ABSPATH' ) || exit;

/**
 * Total size of options WordPress loads on every request.
 */
final class Autoloaded_Options extends Check {

	const WARNING_BYTES  = 800 * 1024;
	const CRITICAL_BYTES = 2 * 1024 * 1024;

	/** {@inheritDoc} */
	public function id(): string {
		return 'P4';
	}

	/** {@inheritDoc} */
	public function group(): string {
		return self::PERFORMANCE;
	}

	/** {@inheritDoc} */
	public function label(): string {
		return __( 'Autoloaded data', 'wprevops-health-check' );
	}

	/** {@inheritDoc} */
	public function why(): string {
		return __( 'WordPress loads all “autoloaded” settings on every single page view. Leftovers from old plugins often bloat this and slow down every request, including the admin.', 'wprevops-health-check' );
	}

	/** {@inheritDoc} */
	public function impact(): string {
		return __( 'Bloated autoloaded data slows down every page, for every visitor.', 'wprevops-health-check' );
	}

	/** {@inheritDoc} */
	protected function guide_slug(): string {
		return 'autoloaded-options';
	}

	/** {@inheritDoc} */
	public function run(): Result {
		global $wpdb;

		// Read-only diagnostics on the options table; no API exists for these numbers and caching them would defeat the check.
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$total = (int) $wpdb->get_var( "SELECT SUM(LENGTH(option_value)) FROM {$wpdb->options} WHERE autoload IN ( 'yes', 'on', 'auto-on', 'auto' )" );
		$top   = $wpdb->get_results( "SELECT option_name, LENGTH(option_value) AS size FROM {$wpdb->options} WHERE autoload IN ( 'yes', 'on', 'auto-on', 'auto' ) ORDER BY size DESC LIMIT 10", ARRAY_A );
		// phpcs:enable

		$details = array( __( 'Largest autoloaded options:', 'wprevops-health-check' ) );
		foreach ( (array) $top as $row ) {
			/* translators: 1: option name, 2: size. */
			$details[] = sprintf( __( '%1$s: %2$s', 'wprevops-health-check' ), $row['option_name'], size_format( (int) $row['size'], 1 ) );
		}

		/* translators: %s: size such as "1.2 MB". */
		$summary = sprintf( __( 'WordPress loads %s of settings on every page view.', 'wprevops-health-check' ), size_format( $total, 1 ) );
		$data    = array( 'bytes' => $total );

		if ( $total > self::CRITICAL_BYTES ) {
			return Result::critical( $summary, $details, $data );
		}
		if ( $total > self::WARNING_BYTES ) {
			return Result::warning( $summary, $details, $data );
		}

		return Result::good( $summary, $details, $data );
	}
}
