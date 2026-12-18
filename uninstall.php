<?php
/**
 * Uninstall: remove the cron event and, unless the user opted out, all plugin data.
 *
 * @package WPRevOps\HealthCheck
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

/**
 * Clean up the current site.
 */
function wprhc_uninstall_site() {
	wp_clear_scheduled_hook( 'wprhc_weekly_check' );

	$settings = get_option( 'wprhc_settings' );
	$delete   = ! is_array( $settings ) || ! array_key_exists( 'delete_on_uninstall', $settings ) || ! empty( $settings['delete_on_uninstall'] );

	if ( ! $delete ) {
		return;
	}

	foreach ( array( 'wprhc_settings', 'wprhc_report', 'wprhc_history', 'wprhc_run_partial', 'wprhc_show_notice' ) as $option ) {
		delete_option( $option );
	}

	delete_transient( 'wprhc_home_snapshot' );
	delete_transient( 'wprhc_wporg_cache' );
}

if ( is_multisite() ) {
	foreach ( get_sites( array( 'fields' => 'ids' ) ) as $wprhc_site_id ) {
		switch_to_blog( $wprhc_site_id );
		wprhc_uninstall_site();
		restore_current_blog();
	}
} else {
	wprhc_uninstall_site();
}
