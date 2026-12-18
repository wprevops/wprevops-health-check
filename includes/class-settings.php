<?php
/**
 * Plugin settings.
 *
 * @package WPRevOps\HealthCheck
 */

namespace WPRevOps\HealthCheck;

defined( 'ABSPATH' ) || exit;

/**
 * Reads, writes and sanitises the single settings option.
 */
final class Settings {

	const OPTION = 'wprhc_settings';
	const GROUP  = 'wprhc_settings_group';

	/**
	 * Hooks.
	 */
	public static function init(): void {
		add_action( 'init', array( __CLASS__, 'register' ) );
		add_action( 'add_option_' . self::OPTION, array( Email::class, 'sync' ) );
		add_action( 'update_option_' . self::OPTION, array( Email::class, 'sync' ) );
	}

	/**
	 * Default values. Everything that contacts an outside server or sends
	 * email is off until the user turns it on.
	 */
	public static function defaults(): array {
		return array(
			'wporg_check'         => false,
			'email_enabled'       => false,
			'email_recipient'     => '',
			'dashboard_widget'    => true,
			'delete_on_uninstall' => true,
			'extra_page_id'       => 0,
		);
	}

	/**
	 * Register with the Settings API (on init, so sanitising also applies to REST and cron writes).
	 */
	public static function register(): void {
		register_setting(
			self::GROUP,
			self::OPTION,
			array(
				'type'              => 'array',
				'default'           => self::defaults(),
				'sanitize_callback' => array( __CLASS__, 'sanitize' ),
				'show_in_rest'      => false,
			)
		);
	}

	/**
	 * All settings merged with defaults.
	 */
	public static function all(): array {
		$saved = get_option( self::OPTION, array() );
		return array_merge( self::defaults(), is_array( $saved ) ? $saved : array() );
	}

	/**
	 * One setting.
	 *
	 * @param string $key Setting key.
	 * @return mixed
	 */
	public static function get( string $key ) {
		$all = self::all();
		return $all[ $key ] ?? null;
	}

	/**
	 * Change some settings, keeping the rest.
	 *
	 * @param array $changes Key => value.
	 */
	public static function update( array $changes ): void {
		update_option( self::OPTION, array_merge( self::all(), $changes ), false );
	}

	/**
	 * Recipient of the weekly email.
	 */
	public static function email_recipient(): string {
		$email = (string) self::get( 'email_recipient' );
		return is_email( $email ) ? $email : (string) get_option( 'admin_email' );
	}

	/**
	 * Sanitise the whole settings array.
	 *
	 * @param mixed $input Raw input.
	 */
	public static function sanitize( $input ): array {
		$input = is_array( $input ) ? $input : array();

		$email = isset( $input['email_recipient'] ) ? sanitize_email( (string) $input['email_recipient'] ) : '';
		if ( isset( $input['email_recipient'] ) && '' !== trim( (string) $input['email_recipient'] ) && ! is_email( $email ) ) {
			add_settings_error( self::OPTION, 'wprhc_invalid_email', __( 'That email address doesn’t look right, so the weekly summary will go to the site admin email.', 'wprevops-health-check' ) );
			$email = '';
		}

		$page_id = isset( $input['extra_page_id'] ) ? absint( $input['extra_page_id'] ) : 0;
		if ( $page_id && 'page' !== get_post_type( $page_id ) ) {
			$page_id = 0;
		}

		return array(
			'wporg_check'         => ! empty( $input['wporg_check'] ),
			'email_enabled'       => ! empty( $input['email_enabled'] ),
			'email_recipient'     => $email,
			'dashboard_widget'    => ! empty( $input['dashboard_widget'] ),
			'delete_on_uninstall' => ! empty( $input['delete_on_uninstall'] ),
			'extra_page_id'       => $page_id,
		);
	}
}
