<?php
/**
 * Plugin Name:       WPRevOps Health Check – Speed, Security & Maintenance Score
 * Plugin URI:        https://wprevops.com/health-check-plugin/
 * Description:       A 60-second health score for your WordPress site, with plain-English fixes.
 * Version:           1.0.0
 * Requires at least: 6.4
 * Requires PHP:      7.4
 * Author:            WPRevOps
 * Author URI:        https://wprevops.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wprevops-health-check
 *
 * @package WPRevOps\HealthCheck
 */

defined( 'ABSPATH' ) || exit;

define( 'WPRHC_VERSION', '1.0.0' );
define( 'WPRHC_FILE', __FILE__ );
define( 'WPRHC_DIR', plugin_dir_path( __FILE__ ) );
define( 'WPRHC_URL', plugin_dir_url( __FILE__ ) );

require_once WPRHC_DIR . 'includes/class-result.php';
require_once WPRHC_DIR . 'includes/class-util.php';
require_once WPRHC_DIR . 'includes/class-settings.php';
require_once WPRHC_DIR . 'includes/class-links.php';
require_once WPRHC_DIR . 'includes/class-loopback.php';
require_once WPRHC_DIR . 'includes/class-wporg-api.php';
require_once WPRHC_DIR . 'includes/checks/class-check.php';
require_once WPRHC_DIR . 'includes/checks/class-abandoned-plugins.php';
require_once WPRHC_DIR . 'includes/checks/class-closed-plugins.php';
require_once WPRHC_DIR . 'includes/checks/class-admin-accounts.php';
require_once WPRHC_DIR . 'includes/checks/class-file-editor.php';
require_once WPRHC_DIR . 'includes/checks/class-debug-log.php';
require_once WPRHC_DIR . 'includes/checks/class-security-headers.php';
require_once WPRHC_DIR . 'includes/checks/class-response-time.php';
require_once WPRHC_DIR . 'includes/checks/class-page-weight.php';
require_once WPRHC_DIR . 'includes/checks/class-heavy-images.php';
require_once WPRHC_DIR . 'includes/checks/class-autoloaded-options.php';
require_once WPRHC_DIR . 'includes/checks/class-database-clutter.php';
require_once WPRHC_DIR . 'includes/checks/class-backups.php';
require_once WPRHC_DIR . 'includes/checks/class-ssl-expiry.php';
require_once WPRHC_DIR . 'includes/checks/class-pending-updates.php';
require_once WPRHC_DIR . 'includes/checks/class-xmlrpc.php';
require_once WPRHC_DIR . 'includes/class-checks.php';
require_once WPRHC_DIR . 'includes/class-report.php';
require_once WPRHC_DIR . 'includes/class-runner.php';
require_once WPRHC_DIR . 'includes/class-email.php';
require_once WPRHC_DIR . 'includes/class-rest.php';
require_once WPRHC_DIR . 'includes/class-site-health.php';
require_once WPRHC_DIR . 'includes/class-admin.php';
require_once WPRHC_DIR . 'includes/class-dashboard-widget.php';
require_once WPRHC_DIR . 'includes/class-plugin.php';

register_activation_hook( __FILE__, array( 'WPRevOps\\HealthCheck\\Plugin', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'WPRevOps\\HealthCheck\\Plugin', 'deactivate' ) );

add_action( 'plugins_loaded', array( 'WPRevOps\\HealthCheck\\Plugin', 'init' ) );
