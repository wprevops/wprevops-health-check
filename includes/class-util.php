<?php
/**
 * Small helpers shared by checks and screens.
 *
 * @package WPRevOps\HealthCheck
 */

namespace WPRevOps\HealthCheck;

defined( 'ABSPATH' ) || exit;

/**
 * Static helpers.
 */
final class Util {

	/**
	 * Make get_plugins() and friends available outside wp-admin (REST, cron).
	 */
	public static function load_plugin_functions(): void {
		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
	}

	/**
	 * Active plugins (site and network) with their header data.
	 *
	 * @return array<string,array> Plugin file => plugin data.
	 */
	public static function active_plugins(): array {
		self::load_plugin_functions();

		$all    = get_plugins();
		$active = (array) get_option( 'active_plugins', array() );

		if ( is_multisite() ) {
			$active = array_merge( $active, array_keys( (array) get_site_option( 'active_sitewide_plugins', array() ) ) );
		}

		$out = array();
		foreach ( array_unique( $active ) as $file ) {
			if ( is_string( $file ) && isset( $all[ $file ] ) ) {
				$out[ $file ] = $all[ $file ];
			}
		}

		return $out;
	}

	/**
	 * Whether a plugin file (e.g. "jetpack/jetpack.php") is active.
	 *
	 * @param string $file Plugin basename.
	 */
	public static function is_plugin_active( string $file ): bool {
		self::load_plugin_functions();
		return is_plugin_active( $file ) || ( is_multisite() && is_plugin_active_for_network( $file ) );
	}

	/**
	 * Format seconds as a localised millisecond string.
	 *
	 * @param float $seconds Seconds.
	 */
	public static function ms( float $seconds ): string {
		/* translators: %s: number of milliseconds. */
		return sprintf( __( '%s ms', 'wprevops-health-check' ), number_format_i18n( round( $seconds * 1000 ) ) );
	}

	/**
	 * Median of a list of numbers.
	 *
	 * @param float[] $values Values.
	 */
	public static function median( array $values ): float {
		if ( ! $values ) {
			return 0.0;
		}
		sort( $values );
		$count  = count( $values );
		$middle = intdiv( $count, 2 );

		return $count % 2 ? (float) $values[ $middle ] : ( $values[ $middle - 1 ] + $values[ $middle ] ) / 2;
	}

	/**
	 * Localised date in the site's format.
	 *
	 * @param int $timestamp Unix timestamp.
	 */
	public static function date( int $timestamp ): string {
		return (string) wp_date( (string) get_option( 'date_format' ), $timestamp );
	}

	/**
	 * Localised date and time in the site's format.
	 *
	 * @param int $timestamp Unix timestamp.
	 */
	public static function datetime( int $timestamp ): string {
		return (string) wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $timestamp );
	}
}
