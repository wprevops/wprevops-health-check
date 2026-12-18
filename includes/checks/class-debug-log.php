<?php
/**
 * S5: Public debug log.
 *
 * @package WPRevOps\HealthCheck
 */

namespace WPRevOps\HealthCheck\Checks;

use WPRevOps\HealthCheck\Loopback;
use WPRevOps\HealthCheck\Result;

defined( 'ABSPATH' ) || exit;

/**
 * Whether debug.log can be downloaded by anyone.
 */
final class Debug_Log extends Check {

	/** {@inheritDoc} */
	public function id(): string {
		return 'S5';
	}

	/** {@inheritDoc} */
	public function group(): string {
		return self::SECURITY;
	}

	/** {@inheritDoc} */
	public function label(): string {
		return __( 'Public debug log', 'wprevops-health-check' );
	}

	/** {@inheritDoc} */
	public function why(): string {
		return __( 'The debug log can contain file paths, database errors and sometimes personal data. Anyone who knows the address can read it.', 'wprevops-health-check' );
	}

	/** {@inheritDoc} */
	public function impact(): string {
		return __( 'A public log hands attackers a map of your site and can expose customer data.', 'wprevops-health-check' );
	}

	/** {@inheritDoc} */
	protected function guide_slug(): string {
		return 'public-debug-log';
	}

	/**
	 * Log URLs to try: the default location plus a custom WP_DEBUG_LOG path inside the web root.
	 *
	 * @return string[]
	 */
	private function urls(): array {
		$urls = array( content_url( 'debug.log' ) );

		if ( defined( 'WP_DEBUG_LOG' ) && is_string( WP_DEBUG_LOG ) && '' !== WP_DEBUG_LOG ) {
			$path = wp_normalize_path( WP_DEBUG_LOG );
			$root = wp_normalize_path( ABSPATH );
			if ( 0 === strpos( $path, $root ) ) {
				$urls[] = site_url( substr( $path, strlen( $root ) ) );
			}
		}

		return array_unique( $urls );
	}

	/** {@inheritDoc} */
	public function run(): Result {
		$public = array();
		$error  = null;
		$tested = 0;

		foreach ( $this->urls() as $url ) {
			$result = Loopback::get( $url, array( 'limit_response_size' => 4096 ) );
			if ( is_wp_error( $result ) ) {
				$error = $result;
				continue;
			}
			++$tested;

			if ( 200 !== $result['code'] ) {
				continue;
			}

			$body = (string) wp_remote_retrieve_body( $result['response'] );
			$type = (string) wp_remote_retrieve_header( $result['response'], 'content-type' );

			// Some hosts answer missing files with an HTML page and status 200. That's not a log.
			$is_html = false !== stripos( $type, 'html' ) || false !== stripos( $body, '<html' ) || false !== stripos( $body, '<!doctype' );

			if ( '' !== trim( $body ) && ! $is_html ) {
				$public[] = $url;
			}
		}

		if ( ! $tested && $error ) {
			return Loopback::failed( $error );
		}

		if ( $public ) {
			$details = array();
			foreach ( $public as $url ) {
				/* translators: %s: URL of the log file. */
				$details[] = sprintf( __( 'Anyone can open %s', 'wprevops-health-check' ), $url );
			}

			return Result::critical( __( 'Your debug log is publicly readable.', 'wprevops-health-check' ), $details );
		}

		$details = array();
		if ( file_exists( WP_CONTENT_DIR . '/debug.log' ) ) {
			$details[] = __( 'A debug.log file exists, but visitors can’t open it.', 'wprevops-health-check' );
		}

		return Result::good( __( 'No public debug log found.', 'wprevops-health-check' ), $details );
	}
}
