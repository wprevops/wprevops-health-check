<?php
/**
 * P1: Server response time (TTFB).
 *
 * @package WPRevOps\HealthCheck
 */

namespace WPRevOps\HealthCheck\Checks;

use WP_Error;
use WPRevOps\HealthCheck\Loopback;
use WPRevOps\HealthCheck\Result;
use WPRevOps\HealthCheck\Settings;
use WPRevOps\HealthCheck\Util;

defined( 'ABSPATH' ) || exit;

/**
 * Median time to first byte for the homepage plus one page the user picks.
 */
final class Response_Time extends Check {

	const WARNING_SECONDS  = 0.8;
	const CRITICAL_SECONDS = 1.8;
	const HOME_SAMPLES     = 3;

	/** {@inheritDoc} */
	public function id(): string {
		return 'P1';
	}

	/** {@inheritDoc} */
	public function group(): string {
		return self::PERFORMANCE;
	}

	/** {@inheritDoc} */
	public function label(): string {
		return __( 'Server response time', 'wprevops-health-check' );
	}

	/** {@inheritDoc} */
	public function why(): string {
		return __( 'This is how long your server takes to start sending a page (time to first byte). Everything else waits for it, so a slow server makes every page slow.', 'wprevops-health-check' );
	}

	/** {@inheritDoc} */
	public function impact(): string {
		return __( 'Slow pages lose visitors before they see your offer.', 'wprevops-health-check' );
	}

	/** {@inheritDoc} */
	protected function guide_slug(): string {
		return 'server-response-time';
	}

	/** {@inheritDoc} */
	public function run(): Result {
		$targets = array_fill( 0, self::HOME_SAMPLES, array( home_url( '/' ), __( 'Homepage', 'wprevops-health-check' ) ) );

		$page_id = (int) Settings::get( 'extra_page_id' );
		if ( $page_id && 'publish' === get_post_status( $page_id ) && ! post_password_required( $page_id ) ) {
			$link = get_permalink( $page_id );
			if ( $link ) {
				$targets[] = array( $link, get_the_title( $page_id ) );
			}
		}

		$samples = array();
		$by_page = array();
		$error   = null;

		foreach ( $targets as $target ) {
			list( $url, $name ) = $target;

			$result = Loopback::get( $url );
			if ( is_wp_error( $result ) ) {
				$error = $result;
				continue;
			}
			if ( $result['code'] >= 400 ) {
				/* translators: %d: HTTP status code. */
				$error = new WP_Error( 'wprhc_http', sprintf( __( 'The page answered with HTTP status %d.', 'wprevops-health-check' ), $result['code'] ) );
				continue;
			}

			$samples[]          = $result['ttfb'];
			$by_page[ $name ][] = $result['ttfb'];
		}

		if ( ! $samples ) {
			return Loopback::failed( $error ? $error : new WP_Error( 'wprhc_no_samples', __( 'No page could be timed.', 'wprevops-health-check' ) ) );
		}

		$median  = Util::median( $samples );
		$details = array();
		foreach ( $by_page as $name => $times ) {
			$details[] = sprintf(
				/* translators: 1: page name, 2: list of times, 3: median time. */
				__( '%1$s: %2$s (median %3$s)', 'wprevops-health-check' ),
				$name,
				implode( ', ', array_map( array( Util::class, 'ms' ), $times ) ),
				Util::ms( Util::median( $times ) )
			);
		}
		$details[] = __( 'Measured from your own server, so real visitors will usually wait a little longer.', 'wprevops-health-check' );

		/* translators: %s: time in milliseconds. */
		$summary = sprintf( __( 'Your server takes about %s to start sending a page.', 'wprevops-health-check' ), Util::ms( $median ) );
		$data    = array( 'median_ms' => (int) round( $median * 1000 ) );

		if ( $median > self::CRITICAL_SECONDS ) {
			return Result::critical( $summary, $details, $data );
		}
		if ( $median > self::WARNING_SECONDS ) {
			return Result::warning( $summary, $details, $data );
		}

		return Result::good( $summary, $details, $data );
	}
}
