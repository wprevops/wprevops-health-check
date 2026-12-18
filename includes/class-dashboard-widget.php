<?php
/**
 * Dashboard widget with the score and grade.
 *
 * @package WPRevOps\HealthCheck
 */

namespace WPRevOps\HealthCheck;

defined( 'ABSPATH' ) || exit;

/**
 * Optional dashboard widget (can be switched off in settings).
 */
final class Dashboard_Widget {

	/**
	 * Hooks.
	 */
	public static function init(): void {
		add_action( 'wp_dashboard_setup', array( __CLASS__, 'register' ) );
	}

	/**
	 * Register the widget.
	 */
	public static function register(): void {
		if ( ! Settings::get( 'dashboard_widget' ) || ! current_user_can( 'manage_options' ) ) {
			return;
		}

		wp_add_dashboard_widget( 'wprhc_dashboard_widget', __( 'Health Score', 'wprevops-health-check' ), array( __CLASS__, 'render' ) );
		wp_enqueue_style( 'wprhc-admin', WPRHC_URL . 'assets/css/admin.css', array(), WPRHC_VERSION );
	}

	/**
	 * Widget output.
	 */
	public static function render(): void {
		$report = Report::get();

		if ( ! $report ) {
			?>
			<p><?php esc_html_e( 'Find out how healthy your site is: 15 checks for security, speed and maintenance in about 60 seconds.', 'wprevops-health-check' ); ?></p>
			<p><a class="button button-primary" href="<?php echo esc_url( Links::results_page() ); ?>"><?php esc_html_e( 'Run your first check', 'wprevops-health-check' ); ?></a></p>
			<?php
			return;
		}
		?>
		<div class="wprhc-widget">
			<?php Admin::ring( (int) $report['score'], (string) $report['grade'], 96 ); ?>
			<div>
				<p class="wprhc-widget__counts"><?php echo esc_html( Admin::counts_text( $report ) ); ?></p>
				<p class="wprhc-muted">
					<?php
					/* translators: %s: human-readable time difference such as "3 days". */
					echo esc_html( sprintf( __( 'Checked %s ago', 'wprevops-health-check' ), human_time_diff( (int) $report['time'] ) ) );
					?>
				</p>
				<p><a href="<?php echo esc_url( Links::results_page() ); ?>"><?php esc_html_e( 'See details', 'wprevops-health-check' ); ?></a></p>
			</div>
		</div>
		<?php
	}
}
