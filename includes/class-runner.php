<?php
/**
 * Runs checks, one per request from the browser or all at once from cron.
 *
 * @package WPRevOps\HealthCheck
 */

namespace WPRevOps\HealthCheck;

use Throwable;

defined( 'ABSPATH' ) || exit;

/**
 * Check runner.
 */
final class Runner {

	const PARTIAL = 'wprhc_run_partial';

	/**
	 * Start a run: reset partial results and the homepage snapshot.
	 *
	 * @return array<int,array{id:string,label:string}>
	 */
	public static function start(): array {
		Loopback::clear();
		update_option(
			self::PARTIAL,
			array(
				'started' => time(),
				'results' => array(),
			),
			false
		);

		$list = array();
		foreach ( Checks::all() as $id => $check ) {
			$list[] = array(
				'id'    => $id,
				'label' => $check->label(),
			);
		}

		return $list;
	}

	/**
	 * Run one check and store its result in the partial run.
	 *
	 * @param string $id Check code.
	 */
	public static function run_check( string $id ): ?Result {
		$check = Checks::get( $id );
		if ( ! $check ) {
			return null;
		}

		$result = self::safe_run( $check );

		$partial = get_option( self::PARTIAL );
		if ( ! is_array( $partial ) || ! isset( $partial['results'] ) ) {
			$partial = array(
				'started' => time(),
				'results' => array(),
			);
		}
		$partial['results'][ $id ] = $result->to_array();
		update_option( self::PARTIAL, $partial, false );

		return $result;
	}

	/**
	 * Turn the partial run into the stored report.
	 */
	public static function finish(): array {
		$partial = get_option( self::PARTIAL );
		$stored  = is_array( $partial ) && isset( $partial['results'] ) ? (array) $partial['results'] : array();

		$results = array();
		foreach ( Checks::all() as $id => $check ) {
			$results[ $id ] = isset( $stored[ $id ] )
				? Result::from_array( (array) $stored[ $id ] )
				: Result::skipped( __( 'Couldn’t run: this check didn’t finish.', 'wprevops-health-check' ), array( __( 'Your server may have stopped the request because it took too long. Try running the health check again.', 'wprevops-health-check' ) ) );
		}

		delete_option( self::PARTIAL );
		Loopback::clear();

		return Report::save( $results );
	}

	/**
	 * Run every check in one go (weekly cron).
	 */
	public static function run_all(): array {
		Loopback::clear();

		$results = array();
		foreach ( Checks::all() as $id => $check ) {
			$results[ $id ] = self::safe_run( $check );
		}

		Loopback::clear();

		return Report::save( $results );
	}

	/**
	 * Run a check, turning any error into "Couldn't run".
	 *
	 * @param Checks\Check $check Check.
	 */
	public static function safe_run( Checks\Check $check ): Result {
		try {
			return $check->run();
		} catch ( Throwable $e ) {
			return Result::skipped(
				__( 'Couldn’t run: something went wrong during this check.', 'wprevops-health-check' ),
				/* translators: %s: error message. */
				array( sprintf( __( 'Error: %s', 'wprevops-health-check' ), $e->getMessage() ) )
			);
		}
	}
}
