<?php
/**
 * Loopback requests: the site requesting its own pages.
 *
 * These go only to the site's own URL, never to an outside server.
 *
 * @package WPRevOps\HealthCheck
 */

namespace WPRevOps\HealthCheck;

use WP_Error;

defined( 'ABSPATH' ) || exit;

/**
 * Loopback helper with timing and a short-lived homepage snapshot.
 */
final class Loopback {

	const SNAPSHOT = 'wprhc_home_snapshot';

	/**
	 * Last cURL transfer info, captured from the Requests hook.
	 *
	 * @var array|null
	 */
	private static $curl_info = null;

	/**
	 * Default request arguments.
	 *
	 * @param array $extra Overrides.
	 */
	public static function args( array $extra = array() ): array {
		return array_merge(
			array(
				'timeout'     => 10,
				'redirection' => 3,
				// Same default core uses for its own loopback requests (local certificates are often self-signed).
				// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core filter.
				'sslverify'   => apply_filters( 'https_local_ssl_verify', false ),
				'user-agent'  => 'WPRevOps-Health-Check/' . WPRHC_VERSION,
			),
			$extra
		);
	}

	/**
	 * Whether a URL points at this site.
	 *
	 * @param string $url URL.
	 */
	public static function is_own_url( string $url ): bool {
		$target = wp_parse_url( $url, PHP_URL_HOST );
		$hosts  = array_filter(
			array(
				wp_parse_url( home_url(), PHP_URL_HOST ),
				wp_parse_url( site_url(), PHP_URL_HOST ),
			)
		);

		return is_string( $target ) && in_array( strtolower( $target ), array_map( 'strtolower', $hosts ), true );
	}

	/**
	 * GET one of the site's own URLs and measure time to first byte.
	 *
	 * @param string $url  URL on this site.
	 * @param array  $args Extra request args.
	 * @return array|WP_Error Array with response, code, ttfb (seconds).
	 */
	public static function get( string $url, array $args = array() ) {
		return self::request( 'GET', $url, $args );
	}

	/**
	 * POST to one of the site's own URLs.
	 *
	 * @param string $url  URL on this site.
	 * @param array  $args Extra request args.
	 * @return array|WP_Error
	 */
	public static function post( string $url, array $args = array() ) {
		return self::request( 'POST', $url, $args );
	}

	/**
	 * Perform a timed loopback request.
	 *
	 * @param string $method HTTP method.
	 * @param string $url    URL.
	 * @param array  $args   Extra args.
	 * @return array|WP_Error
	 */
	private static function request( string $method, string $url, array $args ) {
		if ( ! self::is_own_url( $url ) ) {
			return new WP_Error( 'wprhc_not_loopback', __( 'Only requests to this site are allowed.', 'wprevops-health-check' ) );
		}

		self::$curl_info = null;
		add_action( 'requests-curl.after_request', array( __CLASS__, 'capture_curl_info' ), 10, 2 );

		$start    = microtime( true );
		$response = wp_remote_request( $url, self::args( array_merge( $args, array( 'method' => $method ) ) ) );
		$elapsed  = microtime( true ) - $start;

		remove_action( 'requests-curl.after_request', array( __CLASS__, 'capture_curl_info' ), 10 );

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$ttfb = $elapsed;
		if ( is_array( self::$curl_info ) && ! empty( self::$curl_info['starttransfer_time'] ) ) {
			$ttfb = (float) self::$curl_info['starttransfer_time'];
		}

		return array(
			'response' => $response,
			'code'     => (int) wp_remote_retrieve_response_code( $response ),
			'ttfb'     => $ttfb,
		);
	}

	/**
	 * Requests hook: keep cURL's transfer info so we can read time to first byte.
	 *
	 * @param mixed $headers Raw headers (unused).
	 * @param mixed $info    curl_getinfo() array.
	 */
	public static function capture_curl_info( $headers, $info = null ): void {
		if ( is_array( $info ) ) {
			self::$curl_info = $info;
		}
	}

	/**
	 * Fetch the homepage once per run and keep the numbers several checks need.
	 *
	 * @return array|WP_Error Keys: code, headers, size, scripts, styles, ttfb.
	 */
	public static function homepage() {
		$cached = get_transient( self::SNAPSHOT );
		if ( is_array( $cached ) ) {
			return $cached;
		}

		$result = self::get( home_url( '/' ) );
		if ( is_wp_error( $result ) ) {
			return $result;
		}

		$code = $result['code'];
		if ( $code < 200 || $code >= 400 ) {
			return new WP_Error(
				'wprhc_http_' . $code,
				/* translators: %d: HTTP status code. */
				sprintf( __( 'Your homepage answered with HTTP status %d instead of showing the page.', 'wprevops-health-check' ), $code )
			);
		}

		$body    = (string) wp_remote_retrieve_body( $result['response'] );
		$headers = array();
		foreach ( wp_remote_retrieve_headers( $result['response'] ) as $name => $value ) {
			$headers[ strtolower( (string) $name ) ] = is_array( $value ) ? implode( ', ', $value ) : (string) $value;
		}

		$snapshot = array(
			'code'    => $code,
			'headers' => $headers,
			'size'    => strlen( $body ),
			'scripts' => (int) preg_match_all( '/<script\b/i', $body ),
			'styles'  => (int) preg_match_all( '/<link\b[^>]*\brel=["\']?stylesheet\b[^>]*>/i', $body ),
			'ttfb'    => $result['ttfb'],
		);

		set_transient( self::SNAPSHOT, $snapshot, 5 * MINUTE_IN_SECONDS );

		return $snapshot;
	}

	/**
	 * Forget the homepage snapshot (start of every run).
	 */
	public static function clear(): void {
		delete_transient( self::SNAPSHOT );
	}

	/**
	 * Standard "Couldn't run" result for a failed loopback.
	 *
	 * @param WP_Error $error The error.
	 */
	public static function failed( WP_Error $error ): Result {
		return Result::skipped(
			__( 'Couldn’t run: your site couldn’t connect to itself.', 'wprevops-health-check' ),
			array(
				__( 'This check works by loading your own site from the server (a “loopback request”). That request failed, which usually means a firewall, security plugin or host setting blocks it. Tools → Site Health has more details.', 'wprevops-health-check' ),
				/* translators: %s: error message. */
				sprintf( __( 'Error: %s', 'wprevops-health-check' ), $error->get_error_message() ),
			),
			array( 'reason' => 'loopback' )
		);
	}
}
