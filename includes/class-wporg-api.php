<?php
/**
 * Optional WordPress.org plugin lookup.
 *
 * This is the only request to an outside server. It is off by default and
 * only runs after the user opts in. It sends plugin slugs, nothing else.
 *
 * @package WPRevOps\HealthCheck
 */

namespace WPRevOps\HealthCheck;

use WP_Error;

defined( 'ABSPATH' ) || exit;

/**
 * Looks up active plugins on api.wordpress.org.
 */
final class WPOrg_Api {

	const CACHE    = 'wprhc_wporg_cache';
	const ENDPOINT = 'https://api.wordpress.org/plugins/info/1.2/';

	/**
	 * Whether the user opted in.
	 */
	public static function enabled(): bool {
		return (bool) Settings::get( 'wporg_check' );
	}

	/**
	 * Result for checks that need the lookup when it's switched off.
	 */
	public static function disabled_result(): Result {
		return Result::skipped(
			__( 'Not run: the WordPress.org plugin check is switched off.', 'wprevops-health-check' ),
			array( __( 'Turn on “Check my plugins against WordPress.org” in Settings to find abandoned and closed plugins. Only plugin names are sent to api.wordpress.org.', 'wprevops-health-check' ) ),
			array( 'reason' => 'optin' )
		);
	}

	/**
	 * The WordPress.org slug for a plugin file, or '' if it's clearly not hosted there.
	 *
	 * @param string $file Plugin basename.
	 * @param array  $data Plugin header data.
	 */
	private static function slug( string $file, array $data ): string {
		$update_uri = isset( $data['UpdateURI'] ) ? (string) $data['UpdateURI'] : '';
		if ( '' !== $update_uri ) {
			$host = wp_parse_url( $update_uri, PHP_URL_HOST );
			if ( ! in_array( $host, array( 'w.org', 'wordpress.org' ), true ) ) {
				return '';
			}
		}

		$dir = dirname( $file );
		return sanitize_key( '.' === $dir ? basename( $file, '.php' ) : $dir );
	}

	/**
	 * Look up every active plugin.
	 *
	 * @return array|WP_Error List of [ name, slug, status (ok|closed|not_found), last_updated, closed_date, reason ].
	 */
	public static function lookup_active_plugins() {
		$cache   = get_transient( self::CACHE );
		$cache   = is_array( $cache ) ? $cache : array();
		$results = array();
		$errors  = 0;
		$changed = false;

		foreach ( Util::active_plugins() as $file => $data ) {
			$slug = self::slug( $file, $data );
			if ( '' === $slug ) {
				continue;
			}

			if ( ! isset( $cache[ $slug ] ) ) {
				$lookup = self::lookup( $slug );
				if ( is_wp_error( $lookup ) ) {
					++$errors;
					continue;
				}
				$cache[ $slug ] = $lookup;
				$changed        = true;
			}

			$results[] = array_merge( $cache[ $slug ], array( 'name' => $data['Name'] ? $data['Name'] : $slug ) );
		}

		if ( $changed ) {
			set_transient( self::CACHE, $cache, 12 * HOUR_IN_SECONDS );
		}

		if ( ! $results && $errors ) {
			return new WP_Error( 'wprhc_wporg_unreachable', __( 'Couldn’t reach api.wordpress.org.', 'wprevops-health-check' ) );
		}

		return $results;
	}

	/**
	 * Look up one plugin.
	 *
	 * @param string $slug Plugin slug.
	 * @return array|WP_Error
	 */
	private static function lookup( string $slug ) {
		$url = self::ENDPOINT . '?' . http_build_query(
			array(
				'action'  => 'plugin_information',
				'request' => array(
					'slug'   => $slug,
					'fields' => array(
						'sections'     => 0,
						'description'  => 0,
						'versions'     => 0,
						'screenshots'  => 0,
						'reviews'      => 0,
						'banners'      => 0,
						'icons'        => 0,
						'contributors' => 0,
						'ratings'      => 0,
						'tags'         => 0,
						'donate_link'  => 0,
					),
				),
			),
			'',
			'&'
		);

		$response = wp_remote_get(
			$url,
			array(
				'timeout'    => 8,
				'user-agent' => 'WPRevOps-Health-Check/' . WPRHC_VERSION,
			)
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		$body = json_decode( (string) wp_remote_retrieve_body( $response ), true );

		if ( ! is_array( $body ) ) {
			return new WP_Error( 'wprhc_wporg_bad_response', __( 'Unexpected answer from api.wordpress.org.', 'wprevops-health-check' ) );
		}

		$base = array(
			'slug'         => $slug,
			'status'       => 'ok',
			'last_updated' => 0,
			'closed_date'  => '',
			'reason'       => '',
		);

		if ( ! empty( $body['closed'] ) || ( isset( $body['error'] ) && 'closed' === $body['error'] ) ) {
			return array_merge(
				$base,
				array(
					'status'      => 'closed',
					'closed_date' => isset( $body['closed_date'] ) ? (string) $body['closed_date'] : '',
					'reason'      => isset( $body['reason_text'] ) ? (string) $body['reason_text'] : '',
				)
			);
		}

		if ( isset( $body['error'] ) || 404 === $code ) {
			// Premium, custom or renamed plugin: not on WordPress.org.
			return array_merge( $base, array( 'status' => 'not_found' ) );
		}

		if ( 200 !== $code ) {
			return new WP_Error( 'wprhc_wporg_http', __( 'Unexpected answer from api.wordpress.org.', 'wprevops-health-check' ) );
		}

		$updated = isset( $body['last_updated'] ) ? strtotime( (string) $body['last_updated'] ) : false;

		return array_merge( $base, array( 'last_updated' => $updated ? $updated : 0 ) );
	}
}
