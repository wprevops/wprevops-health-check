<?php
/**
 * M4: XML-RPC open.
 *
 * @package WPRevOps\HealthCheck
 */

namespace WPRevOps\HealthCheck\Checks;

use WPRevOps\HealthCheck\Loopback;
use WPRevOps\HealthCheck\Result;
use WPRevOps\HealthCheck\Util;

defined( 'ABSPATH' ) || exit;

/**
 * Whether xmlrpc.php answers to the public.
 */
final class Xmlrpc extends Check {

	/** {@inheritDoc} */
	public function id(): string {
		return 'M4';
	}

	/** {@inheritDoc} */
	public function group(): string {
		return self::MAINTENANCE;
	}

	/** {@inheritDoc} */
	public function label(): string {
		return __( 'XML-RPC', 'wprevops-health-check' );
	}

	/** {@inheritDoc} */
	public function why(): string {
		return __( 'XML-RPC is an old remote-publishing interface that bots use to guess passwords in bulk. Most sites don’t need it anymore, but Jetpack and some apps do.', 'wprevops-health-check' );
	}

	/** {@inheritDoc} */
	public function impact(): string {
		return __( 'Bots can use XML-RPC to try hundreds of passwords in a single request.', 'wprevops-health-check' );
	}

	/** {@inheritDoc} */
	protected function guide_slug(): string {
		return 'xml-rpc';
	}

	/** {@inheritDoc} */
	public function run(): Result {
		$body = '<?xml version="1.0"?><methodCall><methodName>system.listMethods</methodName><params></params></methodCall>';

		$result = Loopback::post(
			site_url( 'xmlrpc.php' ),
			array(
				'body'                => $body,
				'headers'             => array( 'Content-Type' => 'text/xml' ),
				'limit_response_size' => 65536,
			)
		);

		if ( is_wp_error( $result ) ) {
			return Loopback::failed( $result );
		}

		$response = (string) wp_remote_retrieve_body( $result['response'] );
		$open     = 200 === $result['code'] && false !== strpos( $response, '<methodResponse' ) && false !== strpos( $response, 'system.listMethods' );

		if ( ! $open ) {
			return Result::good( __( 'XML-RPC is closed to the public.', 'wprevops-health-check' ) );
		}

		if ( Util::is_plugin_active( 'jetpack/jetpack.php' ) ) {
			return Result::good(
				__( 'XML-RPC is open, and Jetpack needs it.', 'wprevops-health-check' ),
				array( __( 'Keep it open while you use Jetpack, and make sure every admin has a strong password.', 'wprevops-health-check' ) )
			);
		}

		return Result::info(
			__( 'XML-RPC is open and nothing on your site seems to use it.', 'wprevops-health-check' ),
			array( __( 'xmlrpc.php answered a public request with its list of methods.', 'wprevops-health-check' ) )
		);
	}
}
