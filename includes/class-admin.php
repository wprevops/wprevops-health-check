<?php
/**
 * Tools → Health Score screen, settings tab and activation notice.
 *
 * @package WPRevOps\HealthCheck
 */

namespace WPRevOps\HealthCheck;

use WPRevOps\HealthCheck\Checks\Check;

defined( 'ABSPATH' ) || exit;

/**
 * Admin screens.
 */
final class Admin {

	const SLUG = 'wprevops-health-check';

	/**
	 * Page hook suffix.
	 *
	 * @var string
	 */
	private static $hook = '';

	/**
	 * Hooks.
	 */
	public static function init(): void {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_notices', array( __CLASS__, 'activation_notice' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( WPRHC_FILE ), array( __CLASS__, 'action_links' ) );
	}

	/**
	 * Tools → Health Score.
	 */
	public static function menu(): void {
		$hook = add_management_page(
			__( 'Health Score', 'wprevops-health-check' ),
			__( 'Health Score', 'wprevops-health-check' ),
			'manage_options',
			self::SLUG,
			array( __CLASS__, 'render' )
		);

		self::$hook = $hook ? $hook : '';
	}

	/**
	 * "Health Score" link on the Plugins screen.
	 *
	 * @param array $links Links.
	 */
	public static function action_links( $links ): array {
		$links = is_array( $links ) ? $links : array();
		array_unshift(
			$links,
			sprintf( '<a href="%1$s">%2$s</a>', esc_url( Links::results_page() ), esc_html__( 'Health Score', 'wprevops-health-check' ) )
		);
		return $links;
	}

	/**
	 * Scripts and styles, only where needed.
	 *
	 * @param string $hook_suffix Current screen.
	 */
	public static function assets( $hook_suffix ): void {
		if ( self::$hook && self::$hook === $hook_suffix ) {
			wp_enqueue_style( 'wprhc-admin', WPRHC_URL . 'assets/css/admin.css', array( 'dashicons' ), WPRHC_VERSION );
			wp_enqueue_script( 'wprhc-admin', WPRHC_URL . 'assets/js/admin.js', array( 'wp-api-fetch' ), WPRHC_VERSION, true );
			wp_localize_script(
				'wprhc-admin',
				'wprhcAdmin',
				array(
					'namespace'  => '/' . Rest::NS,
					'resultsUrl' => Links::results_page(),
					'i18n'       => array(
						'starting'  => __( 'Getting ready…', 'wprevops-health-check' ),
						/* translators: 1: check name, 2: number of the current check, 3: total number of checks. */
						'checking'  => __( 'Checking %1$s (%2$d of %3$d)…', 'wprevops-health-check' ),
						'finishing' => __( 'Working out your score…', 'wprevops-health-check' ),
						'error'     => __( 'The health check couldn’t finish. Please reload the page and try again.', 'wprevops-health-check' ),
					),
				)
			);
		}

		if ( 'plugins.php' === $hook_suffix && self::show_notice() ) {
			wp_enqueue_script( 'wprhc-notice', WPRHC_URL . 'assets/js/notice.js', array( 'wp-api-fetch' ), WPRHC_VERSION, true );
			wp_localize_script( 'wprhc-notice', 'wprhcNotice', array( 'path' => '/' . Rest::NS . '/notice/dismiss' ) );
		}
	}

	/**
	 * Whether the activation notice should show.
	 */
	private static function show_notice(): bool {
		return get_option( 'wprhc_show_notice' ) && ! Report::get() && current_user_can( 'manage_options' );
	}

	/**
	 * One dismissible notice, only on the Plugins screen, only until the first run.
	 */
	public static function activation_notice(): void {
		$screen = get_current_screen();
		if ( ! $screen || 'plugins' !== $screen->id || ! self::show_notice() ) {
			return;
		}
		?>
		<div id="wprhc-activation-notice" class="notice notice-info is-dismissible">
			<p>
				<strong><?php esc_html_e( 'Health Score is ready.', 'wprevops-health-check' ); ?></strong>
				<?php esc_html_e( 'Run your first check. It takes about 60 seconds.', 'wprevops-health-check' ); ?>
				<a class="button button-primary" style="margin-left:8px" href="<?php echo esc_url( Links::results_page() ); ?>"><?php esc_html_e( 'Run health check', 'wprevops-health-check' ); ?></a>
			</p>
		</div>
		<?php
	}

	/**
	 * Visual data for a status.
	 *
	 * @param string $status Status.
	 * @return array{label:string,icon:string}
	 */
	public static function status_meta( string $status ): array {
		switch ( $status ) {
			case Result::CRITICAL:
				return array(
					'label' => __( 'Critical', 'wprevops-health-check' ),
					'icon'  => 'dashicons-dismiss',
				);
			case Result::WARNING:
				return array(
					'label' => __( 'Warning', 'wprevops-health-check' ),
					'icon'  => 'dashicons-warning',
				);
			case Result::INFO:
				return array(
					'label' => __( 'Info', 'wprevops-health-check' ),
					'icon'  => 'dashicons-info',
				);
			case Result::GOOD:
				return array(
					'label' => __( 'Passed', 'wprevops-health-check' ),
					'icon'  => 'dashicons-yes-alt',
				);
			default:
				return array(
					'label' => __( 'Couldn’t run', 'wprevops-health-check' ),
					'icon'  => 'dashicons-minus',
				);
		}
	}

	/**
	 * Score ring SVG.
	 *
	 * @param int    $score Score.
	 * @param string $grade Grade.
	 * @param int    $size  Pixel size.
	 */
	public static function ring( int $score, string $grade, int $size = 160 ): void {
		$radius        = 52;
		$circumference = 2 * M_PI * $radius;
		$offset        = $circumference * ( 1 - max( 0, min( 100, $score ) ) / 100 );
		?>
		<div class="wprhc-ring wprhc-grade-<?php echo esc_attr( strtolower( $grade ) ); ?>" style="width:<?php echo (int) $size; ?>px;height:<?php echo (int) $size; ?>px">
			<svg viewBox="0 0 120 120" width="<?php echo (int) $size; ?>" height="<?php echo (int) $size; ?>" aria-hidden="true" focusable="false">
				<circle class="wprhc-ring__track" cx="60" cy="60" r="<?php echo (int) $radius; ?>" />
				<circle class="wprhc-ring__value" cx="60" cy="60" r="<?php echo (int) $radius; ?>"
					stroke-dasharray="<?php echo esc_attr( number_format( $circumference, 2, '.', '' ) ); ?>"
					stroke-dashoffset="<?php echo esc_attr( number_format( $offset, 2, '.', '' ) ); ?>"
					transform="rotate(-90 60 60)" />
			</svg>
			<div class="wprhc-ring__label">
				<span class="wprhc-ring__score"><?php echo (int) $score; ?></span><span class="wprhc-ring__max">/100</span>
				<span class="wprhc-ring__grade">
					<?php
					/* translators: %s: grade letter A–F. */
					echo esc_html( sprintf( __( 'Grade %s', 'wprevops-health-check' ), $grade ) );
					?>
				</span>
			</div>
		</div>
		<?php
	}

	/**
	 * "3 critical, 5 warnings, 7 passed".
	 *
	 * @param array $report Report.
	 */
	public static function counts_text( array $report ): string {
		$c     = (array) $report['counts'];
		$parts = array(
			/* translators: %d: number of critical issues. */
			sprintf( _n( '%d critical', '%d critical', (int) ( $c['critical'] ?? 0 ), 'wprevops-health-check' ), (int) ( $c['critical'] ?? 0 ) ),
			/* translators: %d: number of warnings. */
			sprintf( _n( '%d warning', '%d warnings', (int) ( $c['warning'] ?? 0 ), 'wprevops-health-check' ), (int) ( $c['warning'] ?? 0 ) ),
			/* translators: %d: number of passed checks. */
			sprintf( _n( '%d passed', '%d passed', (int) ( $c['good'] ?? 0 ), 'wprevops-health-check' ), (int) ( $c['good'] ?? 0 ) ),
		);

		return implode( ', ', $parts );
	}

	/**
	 * Current tab.
	 */
	private static function tab(): string {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only tab switch.
		$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : '';
		return 'settings' === $tab ? 'settings' : 'results';
	}

	/**
	 * Page output.
	 */
	public static function render(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$tab = self::tab();
		?>
		<div class="wrap wprhc">
			<h1 class="wprhc-title">
				<?php esc_html_e( 'Health Score', 'wprevops-health-check' ); ?>
				<span class="wprhc-title__by"><?php esc_html_e( 'by WPRevOps', 'wprevops-health-check' ); ?></span>
			</h1>

			<nav class="nav-tab-wrapper wprhc-no-print" aria-label="<?php esc_attr_e( 'Health Score sections', 'wprevops-health-check' ); ?>">
				<a href="<?php echo esc_url( Links::results_page() ); ?>" class="nav-tab <?php echo 'results' === $tab ? 'nav-tab-active' : ''; ?>"<?php echo 'results' === $tab ? ' aria-current="page"' : ''; ?>><?php esc_html_e( 'Results', 'wprevops-health-check' ); ?></a>
				<a href="<?php echo esc_url( Links::settings_page() ); ?>" class="nav-tab <?php echo 'settings' === $tab ? 'nav-tab-active' : ''; ?>"<?php echo 'settings' === $tab ? ' aria-current="page"' : ''; ?>><?php esc_html_e( 'Settings', 'wprevops-health-check' ); ?></a>
			</nav>

			<?php
			if ( 'settings' === $tab ) {
				self::render_settings();
			} else {
				self::render_results();
			}
			?>
		</div>
		<?php
	}

	/**
	 * Progress bar used while checks run.
	 */
	private static function render_progress(): void {
		?>
		<div class="wprhc-progress" hidden>
			<div class="wprhc-progress__bar" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0" aria-label="<?php esc_attr_e( 'Health check progress', 'wprevops-health-check' ); ?>"><span></span></div>
			<p class="wprhc-progress__label" aria-live="polite"></p>
		</div>
		<?php
	}

	/**
	 * Results tab.
	 */
	private static function render_results(): void {
		$report = Report::get();

		if ( ! $report ) {
			self::render_first_run();
			return;
		}

		$results = Report::results( $report );
		?>
		<div class="wprhc-print-header">
			<?php
			/* translators: 1: site name, 2: date. */
			echo esc_html( sprintf( __( 'Health report for %1$s, %2$s', 'wprevops-health-check' ), get_bloginfo( 'name' ), Util::datetime( (int) $report['time'] ) ) );
			?>
			<br><?php echo esc_html( home_url() ); ?>
		</div>

		<?php self::render_score_card( $report ); ?>
		<?php self::render_top_fixes( $report ); ?>

		<?php foreach ( Checks::groups() as $group => $group_label ) : ?>
			<section class="wprhc-group">
				<h2><?php echo esc_html( $group_label ); ?></h2>
				<div class="wprhc-list">
					<?php
					foreach ( Checks::all() as $id => $check ) {
						if ( $check->group() === $group ) {
							self::render_row( $check, $results[ $id ] ?? null, $report );
						}
					}
					?>
				</div>
			</section>
		<?php endforeach; ?>

		<?php self::render_expert_box( $report ); ?>

		<p class="wprhc-footnote">
			<?php esc_html_e( 'All checks run on your own server. Nothing about your site is sent anywhere unless you turned on the WordPress.org plugin check, which sends only plugin names to api.wordpress.org.', 'wprevops-health-check' ); ?>
		</p>
		<?php
	}

	/**
	 * Intro and consent box before the first run.
	 */
	private static function render_first_run(): void {
		$settings = Settings::all();
		?>
		<div class="wprhc-card wprhc-first-run" data-wprhc-runner>
			<h2><?php esc_html_e( 'A 60-second health score for your site', 'wprevops-health-check' ); ?></h2>
			<p>
				<?php esc_html_e( '15 checks for security, speed and maintenance that WordPress’s built-in Site Health screen doesn’t cover. You get a score out of 100 and a plain-English explanation of anything that needs fixing. Nothing on your site is changed.', 'wprevops-health-check' ); ?>
			</p>

			<fieldset class="wprhc-consent">
				<legend><?php esc_html_e( 'Before you start (both optional):', 'wprevops-health-check' ); ?></legend>
				<label>
					<input type="checkbox" id="wprhc-consent-wporg" <?php checked( ! empty( $settings['wporg_check'] ) ); ?>>
					<?php esc_html_e( 'Check my plugins against WordPress.org to find abandoned or closed plugins (sends the list of plugin names to api.wordpress.org).', 'wprevops-health-check' ); ?>
				</label>
				<label>
					<input type="checkbox" id="wprhc-consent-email" <?php checked( ! empty( $settings['email_enabled'] ) ); ?>>
					<?php
					/* translators: %s: email address. */
					echo esc_html( sprintf( __( 'Email me a weekly health summary (to %s).', 'wprevops-health-check' ), Settings::email_recipient() ) );
					?>
				</label>
			</fieldset>

			<p>
				<button type="button" class="button button-primary button-hero" data-wprhc-run><?php esc_html_e( 'Run health check', 'wprevops-health-check' ); ?></button>
			</p>
			<?php self::render_progress(); ?>
		</div>
		<?php
	}

	/**
	 * Score card.
	 *
	 * @param array $report Report.
	 */
	private static function render_score_card( array $report ): void {
		$stale = ! Report::is_fresh( $report );
		?>
		<div class="wprhc-card wprhc-scorecard" data-wprhc-runner>
			<?php self::ring( (int) $report['score'], (string) $report['grade'] ); ?>
			<div class="wprhc-scorecard__body">
				<p class="wprhc-scorecard__headline"><?php echo esc_html( self::headline( (string) $report['grade'] ) ); ?></p>
				<p class="wprhc-scorecard__counts"><?php echo esc_html( self::counts_text( $report ) ); ?></p>
				<p class="wprhc-scorecard__date">
					<?php
					/* translators: %s: date and time. */
					echo esc_html( sprintf( __( 'Last checked %s', 'wprevops-health-check' ), Util::datetime( (int) $report['time'] ) ) );
					if ( $stale ) {
						echo ' · <strong>' . esc_html__( 'More than a day old, run it again for fresh results.', 'wprevops-health-check' ) . '</strong>';
					}
					?>
				</p>
				<p class="wprhc-actions">
					<button type="button" class="button button-primary" data-wprhc-run><?php esc_html_e( 'Run again', 'wprevops-health-check' ); ?></button>
					<button type="button" class="button" data-wprhc-print><span class="dashicons dashicons-printer" aria-hidden="true"></span> <?php esc_html_e( 'Print / Save as PDF', 'wprevops-health-check' ); ?></button>
				</p>
				<?php self::render_progress(); ?>
			</div>
		</div>
		<?php
	}

	/**
	 * One-line verdict for a grade.
	 *
	 * @param string $grade Grade.
	 */
	private static function headline( string $grade ): string {
		switch ( $grade ) {
			case 'A':
				return __( 'Your site is in great shape.', 'wprevops-health-check' );
			case 'B':
				return __( 'Your site is in good shape, with a few things to tidy up.', 'wprevops-health-check' );
			case 'C':
				return __( 'Your site works, but some issues need attention.', 'wprevops-health-check' );
			case 'D':
				return __( 'Your site has several issues that put it at risk.', 'wprevops-health-check' );
			default:
				return __( 'Your site needs attention soon.', 'wprevops-health-check' );
		}
	}

	/**
	 * Top 3 fixes.
	 *
	 * @param array $report Report.
	 */
	private static function render_top_fixes( array $report ): void {
		$issues = array_filter(
			Report::issues( $report ),
			static function ( Result $r ) {
				return $r->penalty() > 0;
			}
		);
		$issues = array_slice( $issues, 0, 3, true );

		if ( ! $issues ) {
			return;
		}
		?>
		<section class="wprhc-card wprhc-top">
			<h2><?php esc_html_e( 'Your top fixes', 'wprevops-health-check' ); ?></h2>
			<ol class="wprhc-top__list">
				<?php
				foreach ( $issues as $id => $result ) :
					$check = Checks::get( (string) $id );
					if ( ! $check ) {
						continue;
					}
					$meta = self::status_meta( $result->status );
					?>
					<li class="wprhc-top__item wprhc-status-<?php echo esc_attr( $result->status ); ?>">
						<span class="dashicons <?php echo esc_attr( $meta['icon'] ); ?>" aria-hidden="true"></span>
						<div>
							<a class="wprhc-top__title" href="#wprhc-check-<?php echo esc_attr( strtolower( (string) $id ) ); ?>"><?php echo esc_html( $result->summary ); ?></a>
							<p><?php echo esc_html( $check->impact() ); ?></p>
						</div>
						<span class="wprhc-top__penalty">
							<?php
							/* translators: %d: points. */
							echo esc_html( sprintf( __( '−%d points', 'wprevops-health-check' ), $result->penalty() ) );
							?>
						</span>
					</li>
				<?php endforeach; ?>
			</ol>
			<p class="wprhc-actions">
				<a class="button button-primary" href="<?php echo esc_url( Links::fix( $report ) ); ?>" target="_blank" rel="noopener">
					<?php esc_html_e( 'Fix it for me', 'wprevops-health-check' ); ?><span class="screen-reader-text"> <?php esc_html_e( '(opens wprevops.com in a new tab)', 'wprevops-health-check' ); ?></span>
				</a>
				<span class="wprhc-muted"><?php esc_html_e( 'Fixed price, done in 5 working days. Or use the free guide under each issue below.', 'wprevops-health-check' ); ?></span>
			</p>
		</section>
		<?php
	}

	/**
	 * One check row.
	 *
	 * @param Check       $check  Check.
	 * @param Result|null $result Result, or null if the check was added after the last run.
	 * @param array       $report Report.
	 */
	private static function render_row( Check $check, ?Result $result, array $report ): void {
		if ( ! $result ) {
			$result = Result::skipped( __( 'Not run yet. Run the health check again to include it.', 'wprevops-health-check' ) );
		}
		$meta = self::status_meta( $result->status );
		$id   = $check->id();
		if ( isset( $result->data['reason'] ) && 'optin' === $result->data['reason'] ) {
			$meta['label'] = __( 'Turned off', 'wprevops-health-check' );
		}
		?>
		<details class="wprhc-check wprhc-status-<?php echo esc_attr( $result->status ); ?>" id="wprhc-check-<?php echo esc_attr( strtolower( $id ) ); ?>">
			<summary>
				<span class="wprhc-check__icon dashicons <?php echo esc_attr( $meta['icon'] ); ?>" aria-hidden="true"></span>
				<span class="screen-reader-text"><?php echo esc_html( $meta['label'] ); ?>:</span>
				<span class="wprhc-check__name"><?php echo esc_html( $check->label() ); ?></span>
				<span class="wprhc-check__summary"><?php echo esc_html( $result->summary ); ?></span>
				<span class="wprhc-check__badge"><?php echo esc_html( $meta['label'] ); ?></span>
			</summary>
			<div class="wprhc-check__body">
				<?php if ( $result->details ) : ?>
					<h3><?php esc_html_e( 'What we found', 'wprevops-health-check' ); ?></h3>
					<ul>
						<?php foreach ( $result->details as $line ) : ?>
							<li><?php echo esc_html( $line ); ?></li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>

				<h3><?php esc_html_e( 'Why it matters', 'wprevops-health-check' ); ?></h3>
				<p><?php echo esc_html( $check->why() ); ?></p>

				<p class="wprhc-actions">
					<?php if ( isset( $result->data['reason'] ) && 'optin' === $result->data['reason'] ) : ?>
						<a class="button" href="<?php echo esc_url( Links::settings_page() ); ?>"><?php esc_html_e( 'Turn on the WordPress.org check', 'wprevops-health-check' ); ?></a>
					<?php endif; ?>
					<a class="button" href="<?php echo esc_url( $check->guide_url() ); ?>" target="_blank" rel="noopener">
						<?php esc_html_e( 'Fix it yourself: free guide', 'wprevops-health-check' ); ?><span class="screen-reader-text"> <?php esc_html_e( '(opens in a new tab)', 'wprevops-health-check' ); ?></span>
					</a>
					<?php if ( $result->is_issue() ) : ?>
						<a class="button button-primary" href="<?php echo esc_url( Links::fix( $report, $id ) ); ?>" target="_blank" rel="noopener">
							<?php esc_html_e( 'Fix it for me', 'wprevops-health-check' ); ?><span class="screen-reader-text"> <?php esc_html_e( '(opens wprevops.com in a new tab)', 'wprevops-health-check' ); ?></span>
						</a>
					<?php endif; ?>
				</p>
			</div>
		</details>
		<?php
	}

	/**
	 * Free expert review box.
	 *
	 * @param array $report Report.
	 */
	private static function render_expert_box( array $report ): void {
		?>
		<aside class="wprhc-card wprhc-expert">
			<div>
				<h2><?php esc_html_e( 'Want a second pair of eyes?', 'wprevops-health-check' ); ?></h2>
				<p><?php esc_html_e( 'Get a free 15-minute review of this report from a WordPress specialist. We’ll tell you what matters most for your site and what can wait.', 'wprevops-health-check' ); ?></p>
			</div>
			<a class="button button-secondary" href="<?php echo esc_url( Links::free_audit( $report ) ); ?>" target="_blank" rel="noopener">
				<?php esc_html_e( 'Get my free review', 'wprevops-health-check' ); ?><span class="screen-reader-text"> <?php esc_html_e( '(opens wprevops.com in a new tab)', 'wprevops-health-check' ); ?></span>
			</a>
		</aside>
		<?php
	}

	/**
	 * Settings tab.
	 */
	private static function render_settings(): void {
		$s    = Settings::all();
		$name = Settings::OPTION;
		?>
		<form method="post" action="options.php" class="wprhc-settings">
			<?php settings_fields( Settings::GROUP ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="wprhc-extra-page"><?php esc_html_e( 'Extra page to time', 'wprevops-health-check' ); ?></label></th>
					<td>
						<?php
						wp_dropdown_pages(
							array(
								'name'              => esc_attr( $name . '[extra_page_id]' ),
								'id'                => 'wprhc-extra-page',
								'selected'          => (int) $s['extra_page_id'],
								'show_option_none'  => esc_html__( 'Homepage only', 'wprevops-health-check' ),
								'option_none_value' => '0',
								'post_status'       => 'publish',
							)
						);
						?>
						<p class="description"><?php esc_html_e( 'The server response time check always times your homepage. Pick an important page (for example your shop or contact page) to time as well.', 'wprevops-health-check' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'WordPress.org plugin check', 'wprevops-health-check' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="<?php echo esc_attr( $name ); ?>[wporg_check]" value="1" <?php checked( $s['wporg_check'] ); ?>>
							<?php esc_html_e( 'Check my plugins against WordPress.org to find abandoned or closed plugins', 'wprevops-health-check' ); ?>
						</label>
						<p class="description"><?php esc_html_e( 'Sends the list of your active plugins’ names to api.wordpress.org. Nothing else is sent.', 'wprevops-health-check' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Weekly email', 'wprevops-health-check' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="<?php echo esc_attr( $name ); ?>[email_enabled]" value="1" <?php checked( $s['email_enabled'] ); ?>>
							<?php esc_html_e( 'Email me a weekly health summary', 'wprevops-health-check' ); ?>
						</label>
						<p>
							<label for="wprhc-email"><?php esc_html_e( 'Send to', 'wprevops-health-check' ); ?></label><br>
							<input type="email" id="wprhc-email" class="regular-text" name="<?php echo esc_attr( $name ); ?>[email_recipient]" value="<?php echo esc_attr( $s['email_recipient'] ); ?>" placeholder="<?php echo esc_attr( get_option( 'admin_email' ) ); ?>">
						</p>
						<p class="description"><?php esc_html_e( 'Sent by your own site using WordPress’s scheduled tasks. Leave empty to use the site admin email.', 'wprevops-health-check' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Dashboard widget', 'wprevops-health-check' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="<?php echo esc_attr( $name ); ?>[dashboard_widget]" value="1" <?php checked( $s['dashboard_widget'] ); ?>>
							<?php esc_html_e( 'Show the health score on the dashboard', 'wprevops-health-check' ); ?>
						</label>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Uninstall', 'wprevops-health-check' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="<?php echo esc_attr( $name ); ?>[delete_on_uninstall]" value="1" <?php checked( $s['delete_on_uninstall'] ); ?>>
							<?php esc_html_e( 'Delete all plugin data when the plugin is deleted', 'wprevops-health-check' ); ?>
						</label>
					</td>
				</tr>
			</table>
			<?php submit_button(); ?>
		</form>
		<?php
	}
}
