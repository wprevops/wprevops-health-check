<?php
/**
 * REST routes used by the admin screens.
 *
 * Every route needs a logged-in user with the right capability, and the
 * standard wp_rest nonce (sent automatically by wp.apiFetch).
 *
 * @package WPRevOps\HealthCheck
 */

namespace WPRevOps\HealthCheck;

use WP_REST_Request;
use WP_REST_Response;

defined( 'ABSPATH' ) || exit;

/**
 * REST controller.
 */
final class Rest {

	const NS = 'wprevops-health-check/v1';

	/**
	 * Hooks.
	 */
	public static function init(): void {
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
	}

	/**
	 * Only administrators.
	 */
	public static function can_manage(): bool {
		return current_user_can( 'manage_options' );
	}

	/**
	 * Register routes.
	 */
	public static function routes(): void {
		register_rest_route(
			self::NS,
			'/run/start',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'start' ),
				'permission_callback' => array( __CLASS__, 'can_manage' ),
				'args'                => array(
					'wporg_check'   => array(
						'type'              => 'boolean',
						'sanitize_callback' => 'rest_sanitize_boolean',
					),
					'email_enabled' => array(
						'type'              => 'boolean',
						'sanitize_callback' => 'rest_sanitize_boolean',
					),
				),
			)
		);

		register_rest_route(
			self::NS,
			'/run/check',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'check' ),
				'permission_callback' => array( __CLASS__, 'can_manage' ),
				'args'                => array(
					'id' => array(
						'type'     => 'string',
						'required' => true,
						'enum'     => array_keys( Checks::all() ),
					),
				),
			)
		);

		register_rest_route(
			self::NS,
			'/run/finish',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'finish' ),
				'permission_callback' => array( __CLASS__, 'can_manage' ),
			)
		);

		register_rest_route(
			self::NS,
			'/notice/dismiss',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'dismiss_notice' ),
				'permission_callback' => array( __CLASS__, 'can_manage' ),
			)
		);

		register_rest_route(
			self::NS,
			'/site-health/(?P<test>[a-z-]+)',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'site_health' ),
				'permission_callback' => static function () {
					return current_user_can( 'view_site_health_checks' );
				},
				'args'                => array(
					'test' => array(
						'type' => 'string',
						'enum' => array_keys( Site_Health::TESTS ),
					),
				),
			)
		);
	}

	/**
	 * Start a run. On the first run, also stores the choices from the consent box.
	 *
	 * @param WP_REST_Request $request Request.
	 */
	public static function start( WP_REST_Request $request ): WP_REST_Response {
		$changes = array();
		foreach ( array( 'wporg_check', 'email_enabled' ) as $key ) {
			if ( null !== $request->get_param( $key ) ) {
				$changes[ $key ] = (bool) $request->get_param( $key );
			}
		}
		if ( $changes ) {
			Settings::update( $changes );
		}

		return new WP_REST_Response( array( 'checks' => Runner::start() ) );
	}

	/**
	 * Run one check.
	 *
	 * @param WP_REST_Request $request Request.
	 */
	public static function check( WP_REST_Request $request ): WP_REST_Response {
		$result = Runner::run_check( (string) $request->get_param( 'id' ) );

		return new WP_REST_Response(
			array(
				'id'     => (string) $request->get_param( 'id' ),
				'status' => $result ? $result->status : Result::SKIPPED,
			)
		);
	}

	/**
	 * Finish the run and store the report.
	 */
	public static function finish(): WP_REST_Response {
		$report = Runner::finish();

		return new WP_REST_Response(
			array(
				'score' => $report['score'],
				'grade' => $report['grade'],
			)
		);
	}

	/**
	 * Dismiss the activation notice for good.
	 */
	public static function dismiss_notice(): WP_REST_Response {
		delete_option( 'wprhc_show_notice' );
		return new WP_REST_Response( array( 'dismissed' => true ) );
	}

	/**
	 * Async Site Health test.
	 *
	 * @param WP_REST_Request $request Request.
	 */
	public static function site_health( WP_REST_Request $request ): WP_REST_Response {
		return new WP_REST_Response( Site_Health::result( (string) $request->get_param( 'test' ) ) );
	}
}
