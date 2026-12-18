<?php
/**
 * S6: Security headers.
 *
 * @package WPRevOps\HealthCheck
 */

namespace WPRevOps\HealthCheck\Checks;

use WPRevOps\HealthCheck\Loopback;
use WPRevOps\HealthCheck\Result;

defined( 'ABSPATH' ) || exit;

/**
 * Common security response headers on the homepage.
 */
final class Security_Headers extends Check {

	/** {@inheritDoc} */
	public function id(): string {
		return 'S6';
	}

	/** {@inheritDoc} */
	public function group(): string {
		return self::SECURITY;
	}

	/** {@inheritDoc} */
	public function label(): string {
		return __( 'Security headers', 'wprevops-health-check' );
	}

	/** {@inheritDoc} */
	public function why(): string {
		return __( 'Security headers tell browsers to block common attacks such as clickjacking and content sniffing. They’re set once on the server and protect every visitor.', 'wprevops-health-check' );
	}

	/** {@inheritDoc} */
	public function impact(): string {
		return __( 'Without these headers it’s easier to trick your visitors on your own site.', 'wprevops-health-check' );
	}

	/** {@inheritDoc} */
	protected function guide_slug(): string {
		return 'security-headers';
	}

	/** {@inheritDoc} */
	public function run(): Result {
		$home = Loopback::homepage();
		if ( is_wp_error( $home ) ) {
			return Loopback::failed( $home );
		}

		$h   = $home['headers'];
		$csp = $h['content-security-policy'] ?? '';

		$checks = array(
			'Strict-Transport-Security' => isset( $h['strict-transport-security'] ),
			'X-Content-Type-Options'    => isset( $h['x-content-type-options'] ) && false !== stripos( $h['x-content-type-options'], 'nosniff' ),
			'X-Frame-Options'           => isset( $h['x-frame-options'] ) || false !== stripos( $csp, 'frame-ancestors' ),
			'Referrer-Policy'           => isset( $h['referrer-policy'] ),
		);

		$details = array();
		$missing = array();
		foreach ( $checks as $name => $present ) {
			if ( $present ) {
				/* translators: %s: HTTP header name. */
				$details[] = sprintf( __( '%s: set', 'wprevops-health-check' ), $name );
			} else {
				$missing[] = $name;
				/* translators: %s: HTTP header name. */
				$details[] = sprintf( __( '%s: missing', 'wprevops-health-check' ), $name );
			}
		}

		$count = count( $missing );

		if ( $count >= 2 ) {
			return Result::warning(
				sprintf(
					/* translators: 1: number of missing headers, 2: total number of headers checked. */
					__( '%1$d of %2$d important security headers are missing.', 'wprevops-health-check' ),
					$count,
					count( $checks )
				),
				$details
			);
		}

		return Result::good(
			$count
				/* translators: %s: HTTP header name. */
				? sprintf( __( 'Security headers are mostly in place (%s is missing).', 'wprevops-health-check' ), $missing[0] )
				: __( 'All four security headers are in place.', 'wprevops-health-check' ),
			$details
		);
	}
}
