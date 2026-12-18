<?php
/**
 * Outbound and internal links.
 *
 * Outbound links only carry the score, grade, issue codes and plugin version.
 * Never the site address, user names or email addresses. Nothing is sent until
 * the user clicks a link.
 *
 * @package WPRevOps\HealthCheck
 */

namespace WPRevOps\HealthCheck;

defined( 'ABSPATH' ) || exit;

/**
 * URL builders.
 */
final class Links {

	const SITE = 'https://wprevops.com/';

	/**
	 * Tracking parameters for a link.
	 *
	 * @param string $campaign utm_campaign value.
	 */
	private static function utm( string $campaign ): array {
		return array(
			'utm_source'   => 'wp-plugin',
			'utm_medium'   => 'health-check',
			'utm_campaign' => $campaign,
		);
	}

	/**
	 * Score parameters for a report.
	 *
	 * @param array|null $report Report.
	 */
	private static function score_args( ?array $report ): array {
		if ( ! $report ) {
			return array( 'v' => WPRHC_VERSION );
		}

		return array(
			'score'  => (int) $report['score'],
			'grade'  => (string) $report['grade'],
			'issues' => implode( ',', Report::issue_codes( $report ) ),
			'v'      => WPRHC_VERSION,
		);
	}

	/**
	 * The "Fix it for me" link.
	 *
	 * @param array|null $report   Report.
	 * @param string     $check    Optional check code the user clicked on.
	 * @param string     $campaign utm_campaign value.
	 */
	public static function fix( ?array $report, string $check = '', string $campaign = 'fix-button' ): string {
		$args = self::score_args( $report );
		if ( '' !== $check ) {
			$args['check'] = $check;
		}

		return add_query_arg( array_merge( $args, self::utm( $campaign ) ), self::SITE . 'fix/' );
	}

	/**
	 * A "Fix it yourself" guide.
	 *
	 * @param string $slug Guide slug.
	 */
	public static function guide( string $slug ): string {
		return add_query_arg( self::utm( 'guide' ), self::SITE . 'guides/' . rawurlencode( $slug ) . '/' );
	}

	/**
	 * Free expert review.
	 *
	 * @param array|null $report Report.
	 */
	public static function free_audit( ?array $report ): string {
		return add_query_arg( array_merge( self::score_args( $report ), self::utm( 'free-audit' ) ), self::SITE . 'free-audit/' );
	}

	/**
	 * The plugin's results page in wp-admin.
	 */
	public static function results_page(): string {
		return admin_url( 'tools.php?page=' . Admin::SLUG );
	}

	/**
	 * The plugin's settings tab in wp-admin.
	 */
	public static function settings_page(): string {
		return admin_url( 'tools.php?page=' . Admin::SLUG . '&tab=settings' );
	}
}
