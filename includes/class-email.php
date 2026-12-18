<?php
/**
 * Weekly health summary email (opt-in).
 *
 * @package WPRevOps\HealthCheck
 */

namespace WPRevOps\HealthCheck;

defined( 'ABSPATH' ) || exit;

/**
 * Schedules and sends the weekly email through WP-Cron and wp_mail().
 */
final class Email {

	const HOOK = 'wprhc_weekly_check';

	/**
	 * Hooks.
	 */
	public static function init(): void {
		add_action( self::HOOK, array( __CLASS__, 'send' ) );
	}

	/**
	 * Schedule or unschedule the event to match the setting.
	 */
	public static function sync(): void {
		$enabled = (bool) Settings::get( 'email_enabled' );
		$next    = wp_next_scheduled( self::HOOK );

		if ( $enabled && ! $next ) {
			wp_schedule_event( time() + WEEK_IN_SECONDS, 'weekly', self::HOOK );
		} elseif ( ! $enabled && $next ) {
			wp_clear_scheduled_hook( self::HOOK );
		}
	}

	/**
	 * Cron callback: run all checks and email the summary.
	 */
	public static function send(): void {
		if ( ! Settings::get( 'email_enabled' ) ) {
			wp_clear_scheduled_hook( self::HOOK );
			return;
		}

		$report = Runner::run_all();

		wp_mail( Settings::email_recipient(), self::subject( $report ), self::body( $report ) );
	}

	/**
	 * Subject line, e.g. "[My Shop] health score: 62/100 (C), down 4 from last week".
	 *
	 * @param array $report Report.
	 */
	public static function subject( array $report ): string {
		$site  = wp_specialchars_decode( (string) get_bloginfo( 'name' ), ENT_QUOTES );
		$score = (int) $report['score'];
		$delta = isset( $report['previous'] ) ? $score - (int) $report['previous'] : null;

		if ( null === $delta ) {
			/* translators: 1: site name, 2: score, 3: grade letter. */
			return sprintf( __( '[%1$s] health score: %2$d/100 (%3$s)', 'wprevops-health-check' ), $site, $score, $report['grade'] );
		}

		if ( 0 === $delta ) {
			/* translators: 1: site name, 2: score, 3: grade letter. */
			return sprintf( __( '[%1$s] health score: %2$d/100 (%3$s), same as last week', 'wprevops-health-check' ), $site, $score, $report['grade'] );
		}

		if ( $delta > 0 ) {
			/* translators: 1: site name, 2: score, 3: grade letter, 4: points gained. */
			return sprintf( __( '[%1$s] health score: %2$d/100 (%3$s), up %4$d from last week', 'wprevops-health-check' ), $site, $score, $report['grade'], $delta );
		}

		/* translators: 1: site name, 2: score, 3: grade letter, 4: points lost. */
		return sprintf( __( '[%1$s] health score: %2$d/100 (%3$s), down %4$d from last week', 'wprevops-health-check' ), $site, $score, $report['grade'], abs( $delta ) );
	}

	/**
	 * Plain-text body.
	 *
	 * @param array $report Report.
	 */
	public static function body( array $report ): string {
		$issues   = Report::issues( $report );
		$critical = array_filter(
			$issues,
			static function ( Result $r ) {
				return Result::CRITICAL === $r->status;
			}
		);
		$warnings = array_filter(
			$issues,
			static function ( Result $r ) {
				return Result::WARNING === $r->status;
			}
		);

		$lines = array();

		if ( $critical ) {
			$count   = count( $critical );
			$lines[] = sprintf(
				/* translators: %d: number of critical issues. */
				_n( '%d critical issue needs attention:', '%d critical issues need attention:', $count, 'wprevops-health-check' ),
				$count
			);
			foreach ( $critical as $result ) {
				$lines[] = '• ' . $result->summary;
			}
			$lines[] = '';
		}

		if ( $warnings ) {
			$count   = count( $warnings );
			$lines[] = sprintf(
				/* translators: %d: number of warnings. */
				_n( '%d warning to look at:', '%d warnings to look at:', $count, 'wprevops-health-check' ),
				$count
			);
			foreach ( $warnings as $result ) {
				$lines[] = '• ' . $result->summary;
			}
			$lines[] = '';
		}

		if ( ! $critical && ! $warnings ) {
			$lines[] = __( 'No critical issues or warnings this week. Nice work.', 'wprevops-health-check' );
			$lines[] = '';
		}

		/* translators: %s: URL. */
		$lines[] = sprintf( __( 'See details: %s', 'wprevops-health-check' ), Links::results_page() );
		$lines[] = '';

		if ( $critical || $warnings ) {
			/* translators: %s: URL. */
			$lines[] = sprintf( __( 'Want these fixed? Fixed price, done in 5 working days: %s', 'wprevops-health-check' ), Links::fix( $report, '', 'weekly-email' ) );
			$lines[] = '';
		}

		$lines[] = '--';
		$lines[] = __( 'You’re getting this because you turned on weekly emails in WPRevOps Health Check.', 'wprevops-health-check' );
		/* translators: %s: URL. */
		$lines[] = sprintf( __( 'Turn them off: %s', 'wprevops-health-check' ), Links::settings_page() );

		return implode( "\n", $lines );
	}
}
