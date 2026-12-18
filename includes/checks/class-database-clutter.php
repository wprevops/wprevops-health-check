<?php
/**
 * P5: Database clutter.
 *
 * @package WPRevOps\HealthCheck
 */

namespace WPRevOps\HealthCheck\Checks;

use WPRevOps\HealthCheck\Result;

defined( 'ABSPATH' ) || exit;

/**
 * Post revisions and expired transients.
 */
final class Database_Clutter extends Check {

	const MAX_REVISIONS  = 5000;
	const MAX_TRANSIENTS = 1000;

	/** {@inheritDoc} */
	public function id(): string {
		return 'P5';
	}

	/** {@inheritDoc} */
	public function group(): string {
		return self::PERFORMANCE;
	}

	/** {@inheritDoc} */
	public function label(): string {
		return __( 'Database clutter', 'wprevops-health-check' );
	}

	/** {@inheritDoc} */
	public function why(): string {
		return __( 'Thousands of old revisions and expired temporary data make the database bigger and backups slower. It isn’t urgent, but it’s worth tidying up regularly.', 'wprevops-health-check' );
	}

	/** {@inheritDoc} */
	public function impact(): string {
		return __( 'A cluttered database makes backups slower and restores riskier.', 'wprevops-health-check' );
	}

	/** {@inheritDoc} */
	protected function guide_slug(): string {
		return 'database-cleanup';
	}

	/** {@inheritDoc} */
	public function run(): Result {
		global $wpdb;

		$revisions = (int) array_sum( (array) wp_count_posts( 'revision' ) );

		// Read-only count; there is no API for expired transients.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$expired = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$wpdb->options} WHERE ( option_name LIKE %s OR option_name LIKE %s ) AND option_value < %d",
				$wpdb->esc_like( '_transient_timeout_' ) . '%',
				$wpdb->esc_like( '_site_transient_timeout_' ) . '%',
				time()
			)
		);

		$details = array(
			/* translators: %s: number of revisions. */
			sprintf( __( 'Post revisions: %s', 'wprevops-health-check' ), number_format_i18n( $revisions ) ),
			/* translators: %s: number of expired transients. */
			sprintf( __( 'Expired temporary data (transients): %s', 'wprevops-health-check' ), number_format_i18n( $expired ) ),
		);
		$data    = array(
			'revisions'  => $revisions,
			'transients' => $expired,
		);

		if ( $revisions > self::MAX_REVISIONS || $expired > self::MAX_TRANSIENTS ) {
			return Result::info( __( 'Your database has a lot of clutter worth cleaning up.', 'wprevops-health-check' ), $details, $data );
		}

		return Result::good( __( 'Your database is reasonably tidy.', 'wprevops-health-check' ), $details, $data );
	}
}
