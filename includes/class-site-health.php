<?php
/**
 * Adds three tests to Tools → Site Health.
 *
 * @package WPRevOps\HealthCheck
 */

namespace WPRevOps\HealthCheck;

defined( 'ABSPATH' ) || exit;

/**
 * Site Health integration (S2, S5, M1).
 */
final class Site_Health {

	/**
	 * Test key => check code.
	 */
	const TESTS = array(
		'closed-plugins' => 'S2',
		'debug-log'      => 'S5',
		'backups'        => 'M1',
	);

	/**
	 * Hooks.
	 */
	public static function init(): void {
		add_filter( 'site_status_tests', array( __CLASS__, 'register' ) );
	}

	/**
	 * Register async tests (they can make loopback/API requests, so they shouldn't block the screen).
	 *
	 * @param array $tests Core tests.
	 */
	public static function register( $tests ): array {
		$tests = is_array( $tests ) ? $tests : array();

		foreach ( self::TESTS as $key => $id ) {
			$check = Checks::get( $id );
			if ( ! $check ) {
				continue;
			}
			// The closed-plugins test needs the WordPress.org lookup, which is opt-in.
			if ( 'S2' === $id && ! WPOrg_Api::enabled() ) {
				continue;
			}

			$tests['async'][ 'wprhc_' . str_replace( '-', '_', $key ) ] = array(
				'label'             => $check->label(),
				'test'              => rest_url( Rest::NS . '/site-health/' . $key ),
				'has_rest'          => true,
				'async_direct_test' => static function () use ( $key ) {
					return Site_Health::result( $key );
				},
			);
		}

		return $tests;
	}

	/**
	 * Build a Site Health result for a test. Uses today's report if there is one.
	 *
	 * @param string $key Test key.
	 */
	public static function result( string $key ): array {
		$id    = self::TESTS[ $key ] ?? '';
		$check = Checks::get( $id );
		$test  = 'wprhc_' . str_replace( '-', '_', $key );

		if ( ! $check ) {
			return array(
				'label'       => __( 'Unknown test', 'wprevops-health-check' ),
				'status'      => 'good',
				'badge'       => array(
					'label' => __( 'Security', 'wprevops-health-check' ),
					'color' => 'blue',
				),
				'description' => '',
				'actions'     => '',
				'test'        => $test,
			);
		}

		$report = Report::get();
		$result = null;
		if ( Report::is_fresh( $report ) && isset( $report['results'][ $id ] ) ) {
			$result = Result::from_array( (array) $report['results'][ $id ] );
		}
		if ( ! $result || Result::SKIPPED === $result->status ) {
			$result = Runner::safe_run( $check );
		}

		$map = array(
			Result::CRITICAL => 'critical',
			Result::WARNING  => 'recommended',
			Result::INFO     => 'recommended',
			Result::SKIPPED  => 'recommended',
			Result::GOOD     => 'good',
		);

		$groups      = Checks::groups();
		$description = '<p>' . esc_html( $check->why() ) . '</p>';
		if ( $result->details ) {
			$description .= '<ul>';
			foreach ( $result->details as $line ) {
				$description .= '<li>' . esc_html( $line ) . '</li>';
			}
			$description .= '</ul>';
		}

		$actions = '';
		if ( Result::GOOD !== $result->status ) {
			$actions .= sprintf(
				'<a href="%1$s" target="_blank" rel="noopener">%2$s<span class="screen-reader-text"> %3$s</span><span aria-hidden="true" class="dashicons dashicons-external"></span></a> · ',
				esc_url( $check->guide_url() ),
				esc_html__( 'How to fix this', 'wprevops-health-check' ),
				esc_html__( '(opens in a new tab)', 'wprevops-health-check' )
			);
		}
		$actions .= sprintf(
			'<a href="%1$s">%2$s</a>',
			esc_url( Links::results_page() ),
			esc_html__( 'See your full Health Score', 'wprevops-health-check' )
		);

		return array(
			'label'       => $result->summary,
			'status'      => $map[ $result->status ] ?? 'recommended',
			'badge'       => array(
				'label' => $groups[ $check->group() ] ?? __( 'Security', 'wprevops-health-check' ),
				'color' => 'blue',
			),
			'description' => $description,
			'actions'     => '<p>' . $actions . '</p>',
			'test'        => $test,
		);
	}
}
