<?php
/**
 * The outcome of a single check.
 *
 * @package WPRevOps\HealthCheck
 */

namespace WPRevOps\HealthCheck;

defined( 'ABSPATH' ) || exit;

/**
 * Immutable value object returned by every check's run() method.
 */
final class Result {

	const GOOD     = 'good';
	const WARNING  = 'warning';
	const CRITICAL = 'critical';
	const INFO     = 'info';
	const SKIPPED  = 'skipped';

	/**
	 * Points subtracted from the score for each status.
	 *
	 * @var array<string,int>
	 */
	const PENALTIES = array(
		self::CRITICAL => 12,
		self::WARNING  => 5,
	);

	/**
	 * One of the status constants.
	 *
	 * @var string
	 */
	public $status;

	/**
	 * One-line finding, shown in the collapsed row.
	 *
	 * @var string
	 */
	public $summary;

	/**
	 * Lines for "What we found".
	 *
	 * @var string[]
	 */
	public $details;

	/**
	 * Machine-readable extras (never shown as-is).
	 *
	 * @var array
	 */
	public $data;

	/**
	 * Constructor.
	 *
	 * @param string   $status  Status constant.
	 * @param string   $summary One-line finding.
	 * @param string[] $details Lines for "What we found".
	 * @param array    $data    Extra data.
	 */
	public function __construct( string $status, string $summary, array $details = array(), array $data = array() ) {
		$this->status  = $status;
		$this->summary = $summary;
		$this->details = array_values( array_map( 'strval', $details ) );
		$this->data    = $data;
	}

	/**
	 * Passed.
	 *
	 * @param string   $summary Summary.
	 * @param string[] $details Details.
	 * @param array    $data    Data.
	 */
	public static function good( string $summary, array $details = array(), array $data = array() ): self {
		return new self( self::GOOD, $summary, $details, $data );
	}

	/**
	 * Warning (-5).
	 *
	 * @param string   $summary Summary.
	 * @param string[] $details Details.
	 * @param array    $data    Data.
	 */
	public static function warning( string $summary, array $details = array(), array $data = array() ): self {
		return new self( self::WARNING, $summary, $details, $data );
	}

	/**
	 * Critical (-12).
	 *
	 * @param string   $summary Summary.
	 * @param string[] $details Details.
	 * @param array    $data    Data.
	 */
	public static function critical( string $summary, array $details = array(), array $data = array() ): self {
		return new self( self::CRITICAL, $summary, $details, $data );
	}

	/**
	 * Informational finding (not scored).
	 *
	 * @param string   $summary Summary.
	 * @param string[] $details Details.
	 * @param array    $data    Data.
	 */
	public static function info( string $summary, array $details = array(), array $data = array() ): self {
		return new self( self::INFO, $summary, $details, $data );
	}

	/**
	 * The check couldn't run (not a failure, not scored).
	 *
	 * @param string   $summary Why it couldn't run.
	 * @param string[] $details Details.
	 * @param array    $data    Data.
	 */
	public static function skipped( string $summary, array $details = array(), array $data = array() ): self {
		return new self( self::SKIPPED, $summary, $details, $data );
	}

	/**
	 * Points subtracted from the score.
	 */
	public function penalty(): int {
		return self::PENALTIES[ $this->status ] ?? 0;
	}

	/**
	 * Whether this result is something the owner should act on or know about.
	 */
	public function is_issue(): bool {
		return in_array( $this->status, array( self::CRITICAL, self::WARNING, self::INFO ), true );
	}

	/**
	 * Serialise for storage.
	 */
	public function to_array(): array {
		return array(
			'status'  => $this->status,
			'summary' => $this->summary,
			'details' => $this->details,
			'data'    => $this->data,
		);
	}

	/**
	 * Restore from storage.
	 *
	 * @param array $raw Stored array.
	 */
	public static function from_array( array $raw ): self {
		$allowed = array( self::GOOD, self::WARNING, self::CRITICAL, self::INFO, self::SKIPPED );
		$status  = isset( $raw['status'] ) && in_array( $raw['status'], $allowed, true ) ? $raw['status'] : self::SKIPPED;

		return new self(
			$status,
			isset( $raw['summary'] ) ? (string) $raw['summary'] : '',
			isset( $raw['details'] ) && is_array( $raw['details'] ) ? $raw['details'] : array(),
			isset( $raw['data'] ) && is_array( $raw['data'] ) ? $raw['data'] : array()
		);
	}
}
