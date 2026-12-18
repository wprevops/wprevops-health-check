<?php
/**
 * M1: Backup freshness.
 *
 * @package WPRevOps\HealthCheck
 */

namespace WPRevOps\HealthCheck\Checks;

use WPRevOps\HealthCheck\Result;
use WPRevOps\HealthCheck\Util;

defined( 'ABSPATH' ) || exit;

/**
 * Detects known backup plugins and, where possible, when they last ran.
 */
final class Backups extends Check {

	const MAX_AGE_DAYS = 7;

	/** {@inheritDoc} */
	public function id(): string {
		return 'M1';
	}

	/** {@inheritDoc} */
	public function group(): string {
		return self::MAINTENANCE;
	}

	/** {@inheritDoc} */
	public function label(): string {
		return __( 'Backup freshness', 'wprevops-health-check' );
	}

	/** {@inheritDoc} */
	public function why(): string {
		return __( 'If the site is hacked, the host fails or an update goes wrong, a recent backup is the difference between a ten-minute restore and rebuilding from scratch.', 'wprevops-health-check' );
	}

	/** {@inheritDoc} */
	public function impact(): string {
		return __( 'Without a recent backup, one bad update could cost you your whole site.', 'wprevops-health-check' );
	}

	/** {@inheritDoc} */
	protected function guide_slug(): string {
		return 'backups';
	}

	/**
	 * Known backup plugins.
	 *
	 * Each "last" callback returns a timestamp, 0 when the plugin has no backups yet,
	 * or null when it keeps the date somewhere we can't read (e.g. in the cloud).
	 *
	 * @return array<string,array{name:string,files:string[],last:callable}>
	 */
	private function providers(): array {
		return array(
			'updraftplus' => array(
				'name'  => 'UpdraftPlus',
				'files' => array( 'updraftplus/updraftplus.php' ),
				'last'  => array( $this, 'updraftplus_last' ),
			),
			'backwpup'    => array(
				'name'  => 'BackWPup',
				'files' => array( 'backwpup/backwpup.php', 'backwpup-pro/backwpup.php' ),
				'last'  => array( $this, 'backwpup_last' ),
			),
			'jetpack'     => array(
				'name'  => 'Jetpack Backup / VaultPress',
				'files' => array( 'jetpack-backup/jetpack-backup.php', 'vaultpress/vaultpress.php' ),
				'last'  => '__return_null',
			),
			'blogvault'   => array(
				'name'  => 'BlogVault',
				'files' => array( 'blogvault-real-time-backup/blogvault.php' ),
				'last'  => '__return_null',
			),
			'ai1wm'       => array(
				'name'  => 'All-in-One WP Migration',
				'files' => array( 'all-in-one-wp-migration/all-in-one-wp-migration.php' ),
				'last'  => array( $this, 'ai1wm_last' ),
			),
		);
	}

	/**
	 * UpdraftPlus keeps the last backup time in an option.
	 *
	 * @return int|null
	 */
	public function updraftplus_last() {
		$last = get_option( 'updraft_last_backup' );
		if ( ! is_array( $last ) ) {
			return 0;
		}

		$times = array_filter(
			array(
				isset( $last['backup_time'] ) ? (int) $last['backup_time'] : 0,
				isset( $last['nonincremental_backup_time'] ) ? (int) $last['nonincremental_backup_time'] : 0,
			)
		);

		return $times ? max( $times ) : 0;
	}

	/**
	 * BackWPup keeps a "lastrun" time per job.
	 *
	 * @return int|null
	 */
	public function backwpup_last() {
		$jobs = get_site_option( 'backwpup_jobs' );
		if ( ! is_array( $jobs ) ) {
			return 0;
		}

		$last = 0;
		foreach ( $jobs as $job ) {
			if ( is_array( $job ) && ! empty( $job['lastrun'] ) ) {
				$last = max( $last, (int) $job['lastrun'] );
			}
		}

		return $last;
	}

	/**
	 * All-in-One WP Migration stores .wpress files in its backups folder.
	 *
	 * @return int|null
	 */
	public function ai1wm_last() {
		$dir   = defined( 'AI1WM_BACKUPS_PATH' ) ? AI1WM_BACKUPS_PATH : WP_CONTENT_DIR . '/ai1wm-backups';
		$files = glob( trailingslashit( $dir ) . '*.wpress' );
		if ( ! $files ) {
			return 0;
		}

		return (int) max( array_map( 'filemtime', $files ) );
	}

	/** {@inheritDoc} */
	public function run(): Result {
		$found      = array();
		$latest     = 0;
		$unreadable = array();

		foreach ( $this->providers() as $provider ) {
			$active = false;
			foreach ( $provider['files'] as $file ) {
				if ( Util::is_plugin_active( $file ) ) {
					$active = true;
					break;
				}
			}
			if ( ! $active ) {
				continue;
			}

			$found[] = $provider['name'];
			$last    = call_user_func( $provider['last'] );

			if ( null === $last ) {
				$unreadable[] = $provider['name'];
			} else {
				$latest = max( $latest, (int) $last );
			}
		}

		if ( ! $found ) {
			$names = array();
			foreach ( $this->providers() as $provider ) {
				$names[] = $provider['name'];
			}

			return Result::critical(
				__( 'No backup plugin found.', 'wprevops-health-check' ),
				array(
					/* translators: %s: comma-separated list of plugin names. */
					sprintf( __( 'We looked for: %s.', 'wprevops-health-check' ), implode( ', ', $names ) ),
					__( 'If your host makes backups for you, check that they run at least daily and that you know how to restore one.', 'wprevops-health-check' ),
				)
			);
		}

		/* translators: %s: comma-separated list of plugin names. */
		$details = array( sprintf( __( 'Backup plugin found: %s', 'wprevops-health-check' ), implode( ', ', $found ) ) );

		if ( $latest ) {
			/* translators: %s: date and time. */
			$details[] = sprintf( __( 'Last backup: %s', 'wprevops-health-check' ), Util::datetime( $latest ) );
		}

		if ( $latest && $latest >= time() - self::MAX_AGE_DAYS * DAY_IN_SECONDS ) {
			/* translators: %s: human-readable time difference such as "2 days". */
			return Result::good( sprintf( __( 'Your last backup ran %s ago.', 'wprevops-health-check' ), human_time_diff( $latest ) ), $details );
		}

		if ( ! $latest && $unreadable ) {
			$details[] = __( 'This plugin keeps its backup history in its own dashboard or in the cloud, so we can’t see the date. Check there that backups run at least weekly.', 'wprevops-health-check' );

			/* translators: %s: comma-separated list of plugin names. */
			return Result::good( sprintf( __( 'Backups are handled by %s.', 'wprevops-health-check' ), implode( ', ', $unreadable ) ), $details );
		}

		return Result::warning(
			$latest
				/* translators: %s: human-readable time difference such as "2 weeks". */
				? sprintf( __( 'Your last backup is %s old.', 'wprevops-health-check' ), human_time_diff( $latest ) )
				: __( 'A backup plugin is installed, but we found no backups.', 'wprevops-health-check' ),
			$details
		);
	}
}
