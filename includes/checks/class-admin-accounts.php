<?php
/**
 * S3: Default "admin" username / too many admins.
 *
 * @package WPRevOps\HealthCheck
 */

namespace WPRevOps\HealthCheck\Checks;

use WPRevOps\HealthCheck\Result;

defined( 'ABSPATH' ) || exit;

/**
 * Risky administrator accounts.
 */
final class Admin_Accounts extends Check {

	const MAX_ADMINS = 3;

	/** {@inheritDoc} */
	public function id(): string {
		return 'S3';
	}

	/** {@inheritDoc} */
	public function group(): string {
		return self::SECURITY;
	}

	/** {@inheritDoc} */
	public function label(): string {
		return __( 'Administrator accounts', 'wprevops-health-check' );
	}

	/** {@inheritDoc} */
	public function why(): string {
		return __( '“admin” is the first username bots try when they guess passwords, and every extra administrator is one more login that can be stolen.', 'wprevops-health-check' );
	}

	/** {@inheritDoc} */
	public function impact(): string {
		return __( 'Every extra admin login is another key to your business that can be lost or stolen.', 'wprevops-health-check' );
	}

	/** {@inheritDoc} */
	protected function guide_slug(): string {
		return 'admin-accounts';
	}

	/** {@inheritDoc} */
	public function run(): Result {
		$admins = get_users(
			array(
				'role'   => 'administrator',
				'fields' => array( 'user_login' ),
				'number' => 100,
			)
		);

		$count     = count( $admins );
		$has_admin = (bool) username_exists( 'admin' );
		$problems  = array();

		if ( $has_admin ) {
			$problems[] = __( 'A user with the login “admin” exists. Bots try this username first.', 'wprevops-health-check' );
		}

		if ( $count > self::MAX_ADMINS ) {
			$logins     = wp_list_pluck( $admins, 'user_login' );
			$problems[] = sprintf(
				/* translators: 1: number of administrators, 2: comma-separated list of usernames. */
				__( '%1$d administrator accounts: %2$s', 'wprevops-health-check' ),
				$count,
				implode( ', ', array_slice( $logins, 0, 20 ) )
			);
		}

		if ( ! $problems ) {
			return Result::good(
				sprintf(
					/* translators: %d: number of administrators. */
					_n( 'No “admin” username and %d administrator account.', 'No “admin” username and %d administrator accounts.', $count, 'wprevops-health-check' ),
					$count
				)
			);
		}

		if ( $has_admin && $count > self::MAX_ADMINS ) {
			$summary = __( 'There’s an “admin” username and more than 3 administrators.', 'wprevops-health-check' );
		} elseif ( $has_admin ) {
			$summary = __( 'A user called “admin” exists.', 'wprevops-health-check' );
		} else {
			/* translators: %d: number of administrators. */
			$summary = sprintf( __( '%d people have full administrator access.', 'wprevops-health-check' ), $count );
		}

		return Result::warning( $summary, $problems );
	}
}
