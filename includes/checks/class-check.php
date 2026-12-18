<?php
/**
 * Base class for all checks.
 *
 * @package WPRevOps\HealthCheck
 */

namespace WPRevOps\HealthCheck\Checks;

use WPRevOps\HealthCheck\Links;
use WPRevOps\HealthCheck\Result;

defined( 'ABSPATH' ) || exit;

/**
 * A single health check. Add a check by extending this class and adding it to
 * the list in Checks::all() (or the wprhc_checks filter).
 */
abstract class Check {

	const SECURITY    = 'security';
	const PERFORMANCE = 'performance';
	const MAINTENANCE = 'maintenance';

	/**
	 * Short code, e.g. "S1". Used in links to wprevops.com.
	 */
	abstract public function id(): string;

	/**
	 * One of the group constants.
	 */
	abstract public function group(): string;

	/**
	 * Check name.
	 */
	abstract public function label(): string;

	/**
	 * "Why it matters": one or two plain sentences.
	 */
	abstract public function why(): string;

	/**
	 * One sentence in business terms, used in "Top 3 fixes".
	 */
	abstract public function impact(): string;

	/**
	 * Slug of the matching guide on wprevops.com.
	 */
	abstract protected function guide_slug(): string;

	/**
	 * Run the check. Must only read, never change anything.
	 */
	abstract public function run(): Result;

	/**
	 * "Fix it yourself" link.
	 */
	public function guide_url(): string {
		return Links::guide( $this->guide_slug() );
	}
}
