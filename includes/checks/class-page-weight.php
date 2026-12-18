<?php
/**
 * P2: Page weight.
 *
 * @package WPRevOps\HealthCheck
 */

namespace WPRevOps\HealthCheck\Checks;

use WPRevOps\HealthCheck\Loopback;
use WPRevOps\HealthCheck\Result;

defined( 'ABSPATH' ) || exit;

/**
 * Scripts, stylesheets and HTML size of the homepage.
 */
final class Page_Weight extends Check {

	const MAX_SCRIPTS = 25;
	const MAX_HTML    = 300 * 1024;

	/** {@inheritDoc} */
	public function id(): string {
		return 'P2';
	}

	/** {@inheritDoc} */
	public function group(): string {
		return self::PERFORMANCE;
	}

	/** {@inheritDoc} */
	public function label(): string {
		return __( 'Homepage weight', 'wprevops-health-check' );
	}

	/** {@inheritDoc} */
	public function why(): string {
		return __( 'Every script and stylesheet is another file the browser has to download and run before the page is ready. Heavy pages load slowly, especially on phones.', 'wprevops-health-check' );
	}

	/** {@inheritDoc} */
	public function impact(): string {
		return __( 'A heavy homepage makes mobile visitors wait, and many of them won’t.', 'wprevops-health-check' );
	}

	/** {@inheritDoc} */
	protected function guide_slug(): string {
		return 'page-weight';
	}

	/** {@inheritDoc} */
	public function run(): Result {
		$home = Loopback::homepage();
		if ( is_wp_error( $home ) ) {
			return Loopback::failed( $home );
		}

		$summary = sprintf(
			/* translators: 1: number of scripts, 2: number of stylesheets, 3: HTML size such as "120 KB". */
			__( 'Homepage: %1$d scripts, %2$d stylesheets, %3$s of HTML.', 'wprevops-health-check' ),
			$home['scripts'],
			$home['styles'],
			size_format( $home['size'] )
		);

		$details = array();
		if ( $home['scripts'] > self::MAX_SCRIPTS ) {
			/* translators: 1: number of scripts, 2: limit. */
			$details[] = sprintf( __( '%1$d <script> tags (more than %2$d)', 'wprevops-health-check' ), $home['scripts'], self::MAX_SCRIPTS );
		}
		if ( $home['size'] > self::MAX_HTML ) {
			/* translators: 1: HTML size, 2: limit. */
			$details[] = sprintf( __( '%1$s of HTML (more than %2$s)', 'wprevops-health-check' ), size_format( $home['size'] ), size_format( self::MAX_HTML ) );
		}

		$data = array(
			'scripts' => $home['scripts'],
			'styles'  => $home['styles'],
			'size'    => $home['size'],
		);

		return $details ? Result::warning( $summary, $details, $data ) : Result::good( $summary, array(), $data );
	}
}
