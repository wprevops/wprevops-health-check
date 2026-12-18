<?php
/**
 * Stored report, score and grade.
 *
 * @package WPRevOps\HealthCheck
 */

namespace WPRevOps\HealthCheck;

defined( 'ABSPATH' ) || exit;

/**
 * Builds, stores and reads the latest report.
 */
final class Report {

	const OPTION  = 'wprhc_report';
	const HISTORY = 'wprhc_history';
	const FRESH   = DAY_IN_SECONDS;

	/**
	 * The latest report, or null if no check has run yet.
	 */
	public static function get(): ?array {
		$report = get_option( self::OPTION );
		return is_array( $report ) && isset( $report['score'], $report['results'] ) ? $report : null;
	}

	/**
	 * Whether the report is less than 24 hours old.
	 *
	 * @param array|null $report Report.
	 */
	public static function is_fresh( ?array $report ): bool {
		return $report && ( time() - (int) $report['time'] ) < self::FRESH;
	}

	/**
	 * Score out of 100.
	 *
	 * @param Result[] $results Results.
	 */
	public static function score( array $results ): int {
		$penalty = 0;
		foreach ( $results as $result ) {
			$penalty += $result->penalty();
		}
		return max( 0, 100 - $penalty );
	}

	/**
	 * Grade letter for a score.
	 *
	 * @param int $score Score.
	 */
	public static function grade( int $score ): string {
		if ( $score >= 90 ) {
			return 'A';
		}
		if ( $score >= 75 ) {
			return 'B';
		}
		if ( $score >= 60 ) {
			return 'C';
		}
		if ( $score >= 40 ) {
			return 'D';
		}
		return 'F';
	}

	/**
	 * Build, store and return a report from a set of results.
	 *
	 * @param Result[] $results Results keyed by check code.
	 */
	public static function save( array $results ): array {
		$counts = array_fill_keys( array( Result::CRITICAL, Result::WARNING, Result::INFO, Result::GOOD, Result::SKIPPED ), 0 );
		$stored = array();
		foreach ( $results as $id => $result ) {
			++$counts[ $result->status ];
			$stored[ $id ] = $result->to_array();
		}

		$score  = self::score( $results );
		$report = array(
			'time'     => time(),
			'score'    => $score,
			'grade'    => self::grade( $score ),
			'counts'   => $counts,
			'results'  => $stored,
			'version'  => WPRHC_VERSION,
			'previous' => self::week_ago_score(),
		);

		update_option( self::OPTION, $report, false );

		$history   = self::history();
		$history[] = array(
			'time'  => $report['time'],
			'score' => $score,
		);
		update_option( self::HISTORY, array_slice( $history, -30 ), false );

		delete_option( 'wprhc_show_notice' );

		return $report;
	}

	/**
	 * Past scores, oldest first.
	 *
	 * @return array<int,array{time:int,score:int}>
	 */
	public static function history(): array {
		$history = get_option( self::HISTORY, array() );
		return is_array( $history ) ? $history : array();
	}

	/**
	 * The most recent score that is at least six days old (for "down 4 from last week").
	 */
	private static function week_ago_score(): ?int {
		$cutoff = time() - 6 * DAY_IN_SECONDS;
		foreach ( array_reverse( self::history() ) as $entry ) {
			if ( isset( $entry['time'], $entry['score'] ) && (int) $entry['time'] <= $cutoff ) {
				return (int) $entry['score'];
			}
		}
		return null;
	}

	/**
	 * Result objects for a report, in check order.
	 *
	 * @param array $report Report.
	 * @return array<string,Result>
	 */
	public static function results( array $report ): array {
		$out = array();
		foreach ( (array) $report['results'] as $id => $raw ) {
			$out[ (string) $id ] = Result::from_array( (array) $raw );
		}
		return $out;
	}

	/**
	 * Issues (critical, warning, info) sorted by penalty, highest first.
	 *
	 * @param array $report Report.
	 * @return array<string,Result>
	 */
	public static function issues( array $report ): array {
		$issues = array_filter(
			self::results( $report ),
			static function ( Result $result ) {
				return $result->is_issue();
			}
		);

		$order = array_flip( array_keys( Checks::all() ) );
		uksort(
			$issues,
			static function ( $a, $b ) use ( $issues, $order ) {
				$diff = $issues[ $b ]->penalty() <=> $issues[ $a ]->penalty();
				return $diff ? $diff : ( $order[ $a ] ?? 99 ) <=> ( $order[ $b ] ?? 99 );
			}
		);

		return $issues;
	}

	/**
	 * Issue codes for links, e.g. [ "S2", "S5", "P1" ].
	 *
	 * @param array $report Report.
	 * @return string[]
	 */
	public static function issue_codes( array $report ): array {
		return array_map( 'strval', array_keys( self::issues( $report ) ) );
	}
}
