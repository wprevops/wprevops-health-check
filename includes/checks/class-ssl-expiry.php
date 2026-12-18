<?php
/**
 * M2: SSL certificate expiry.
 *
 * @package WPRevOps\HealthCheck
 */

namespace WPRevOps\HealthCheck\Checks;

use WPRevOps\HealthCheck\Result;
use WPRevOps\HealthCheck\Util;

defined( 'ABSPATH' ) || exit;

/**
 * Reads the site's own certificate and checks when it expires.
 */
final class Ssl_Expiry extends Check {

	const CRITICAL_DAYS = 14;
	const WARNING_DAYS  = 30;

	/** {@inheritDoc} */
	public function id(): string {
		return 'M2';
	}

	/** {@inheritDoc} */
	public function group(): string {
		return self::MAINTENANCE;
	}

	/** {@inheritDoc} */
	public function label(): string {
		return __( 'SSL certificate expiry', 'wprevops-health-check' );
	}

	/** {@inheritDoc} */
	public function why(): string {
		return __( 'When the certificate expires, browsers show visitors a full-page security warning and most of them leave. Automatic renewal sometimes fails without telling anyone.', 'wprevops-health-check' );
	}

	/** {@inheritDoc} */
	public function impact(): string {
		return __( 'An expired certificate puts a security warning in front of every visitor.', 'wprevops-health-check' );
	}

	/** {@inheritDoc} */
	protected function guide_slug(): string {
		return 'ssl-certificate-expiry';
	}

	/** {@inheritDoc} */
	public function run(): Result {
		$parts = wp_parse_url( home_url() );

		if ( empty( $parts['scheme'] ) || 'https' !== $parts['scheme'] || empty( $parts['host'] ) ) {
			return Result::skipped( __( 'Not run: your site doesn’t use HTTPS, so there’s no certificate to check.', 'wprevops-health-check' ), array( __( 'Tools → Site Health tells you how to switch to HTTPS.', 'wprevops-health-check' ) ) );
		}

		if ( ! function_exists( 'stream_socket_client' ) || ! function_exists( 'openssl_x509_parse' ) ) {
			return Result::skipped( __( 'Couldn’t run: your server’s PHP can’t read certificates (OpenSSL is missing).', 'wprevops-health-check' ) );
		}

		$host    = $parts['host'];
		$port    = isset( $parts['port'] ) ? (int) $parts['port'] : 443;
		$context = stream_context_create(
			array(
				'ssl' => array(
					'capture_peer_cert' => true,
					'verify_peer'       => false,
					'verify_peer_name'  => false,
					'SNI_enabled'       => true,
					'peer_name'         => $host,
				),
			)
		);

		$errno  = 0;
		$errstr = '';
		// Connects only to this site's own host. Errors are reported below, so silence PHP's warning.
		// phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		$client = @stream_socket_client( 'ssl://' . $host . ':' . $port, $errno, $errstr, 10, STREAM_CLIENT_CONNECT, $context );

		if ( ! $client ) {
			return Result::skipped(
				__( 'Couldn’t run: we couldn’t connect to your site over HTTPS.', 'wprevops-health-check' ),
				/* translators: %s: error message. */
				array( sprintf( __( 'Error: %s', 'wprevops-health-check' ), $errstr ? $errstr : __( 'unknown', 'wprevops-health-check' ) ) )
			);
		}

		$params = stream_context_get_params( $client );
		fclose( $client ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Network socket, not a file.

		$cert = $params['options']['ssl']['peer_certificate'] ?? null;
		$info = $cert ? openssl_x509_parse( $cert ) : false;

		if ( ! is_array( $info ) || empty( $info['validTo_time_t'] ) ) {
			return Result::skipped( __( 'Couldn’t run: your certificate couldn’t be read.', 'wprevops-health-check' ) );
		}

		$expires = (int) $info['validTo_time_t'];
		$days    = (int) floor( ( $expires - time() ) / DAY_IN_SECONDS );
		$issuer  = $info['issuer']['O'] ?? ( $info['issuer']['CN'] ?? '' );

		/* translators: %s: date. */
		$details = array( sprintf( __( 'Expires on %s', 'wprevops-health-check' ), Util::date( $expires ) ) );
		if ( $issuer ) {
			/* translators: %s: certificate issuer, e.g. Let's Encrypt. */
			$details[] = sprintf( __( 'Issued by %s', 'wprevops-health-check' ), $issuer );
		}
		$data = array( 'days_left' => $days );

		if ( $days < 0 ) {
			return Result::critical( __( 'Your SSL certificate has expired.', 'wprevops-health-check' ), $details, $data );
		}

		/* translators: %d: number of days. */
		$summary = sprintf( _n( 'Your SSL certificate expires in %d day.', 'Your SSL certificate expires in %d days.', $days, 'wprevops-health-check' ), $days );

		if ( $days < self::CRITICAL_DAYS ) {
			return Result::critical( $summary, $details, $data );
		}
		if ( $days < self::WARNING_DAYS ) {
			return Result::warning( $summary, $details, $data );
		}

		return Result::good( $summary, $details, $data );
	}
}
