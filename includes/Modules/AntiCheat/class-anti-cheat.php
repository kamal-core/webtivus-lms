<?php
/**
 * Webtivus LMS Anti-Cheat & Video Security Module
 *
 * Implements dynamic floating video watermarks (piracy prevention)
 * and exam proctoring with tab-switch logging.
 *
 * @package WebtivusLMS\Modules\AntiCheat
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Webtivus_LMS_Anti_Cheat {

	public static function init() {
		add_action( 'wp_ajax_webtivus_log_tab_switch', array( __CLASS__, 'ajax_log_tab_switch' ) );
	}

	/**
	 * Generate Watermark Payload for lesson video players
	 */
	public static function get_watermark_data() {
		$enabled = get_option( 'webtivus_enable_watermark', 'yes' );
		if ( 'yes' !== $enabled ) {
			return array(
				'enabled' => false,
			);
		}

		$current_user = wp_get_current_user();
		$ip_address   = self::get_client_ip();

		// Default template
		$template = get_option( 'webtivus_watermark_text', '{username} | {email} | IP: {ip}' );
		if ( empty( trim( $template ) ) ) {
			$template = '{username} | {email} | IP: {ip}';
		}

		$username     = ( $current_user && $current_user->exists() ) ? $current_user->user_login : 'Guest';
		$email        = ( $current_user && $current_user->exists() ) ? $current_user->user_email : '';
		$display_name = ( $current_user && $current_user->exists() ) ? $current_user->display_name : 'Guest';
		$site_title   = get_bloginfo( 'name' );
		$date_str     = current_time( 'Y-m-d' );

		$replacements = array(
			'{username}'   => $username,
			'{email}'      => $email,
			'{name}'       => $display_name,
			'{ip}'         => $ip_address,
			'{site_title}' => $site_title,
			'{date}'       => $date_str,
		);

		$final_text = str_replace( array_keys( $replacements ), array_values( $replacements ), $template );

		// Clean up dangling pipes or empty separators if email was empty
		$final_text = trim( preg_replace( '/\s*\|\s*\|\s*/', ' | ', $final_text ) );
		$final_text = trim( $final_text, "|\t\n\r\0\x0B " );

		$opacity   = floatval( get_option( 'webtivus_watermark_opacity', '0.22' ) );
		$font_size = absint( get_option( 'webtivus_watermark_fontsize', '13' ) ) ?: 13;
		$speed     = get_option( 'webtivus_watermark_speed', 'normal' );
		$color     = get_option( 'webtivus_watermark_color', '#ffffff' );

		return array(
			'enabled'   => true,
			'text'      => $final_text,
			'opacity'   => $opacity,
			'fontSize'  => $font_size,
			'speed'     => $speed,
			'color'     => $color,
			'username'  => $username,
			'email'     => $email,
			'ip'        => $ip_address,
		);
	}

	/**
	 * Get Client IP securely
	 */
	public static function get_client_ip() {
		$ip = '';
		if ( ! empty( $_SERVER['REMOTE_ADDR'] ) ) {
			$raw_ip = sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) );
			if ( filter_var( $raw_ip, FILTER_VALIDATE_IP ) ) {
				$ip = $raw_ip;
			}
		}
		if ( empty( $ip ) && ! empty( $_SERVER['HTTP_X_FORWARDED_FOR'] ) ) {
			$forwarded = explode( ',', sanitize_text_field( wp_unslash( $_SERVER['HTTP_X_FORWARDED_FOR'] ) ) )[0];
			$raw_ip    = trim( $forwarded );
			if ( filter_var( $raw_ip, FILTER_VALIDATE_IP ) ) {
				$ip = $raw_ip;
			}
		}
		return $ip ?: '127.0.0.1';
	}

	/**
	 * Ajax: Log student switching tabs during a quiz
	 */
	public static function ajax_log_tab_switch() {
		check_ajax_referer( 'webtivus_frontend_nonce', 'nonce' );

		if ( ! is_user_logged_in() ) {
			wp_send_json_error();
		}

		$attempt_id = isset( $_POST['attempt_id'] ) ? absint( $_POST['attempt_id'] ) : 0;
		if ( ! $attempt_id ) {
			wp_send_json_error();
		}

		global $wpdb;
		$table_attempts = $wpdb->prefix . 'webtivus_quiz_attempts';

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter -- table prefix with hardcoded name
		$wpdb->query(
			$wpdb->prepare(
				// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table prefix with hardcoded name
				"UPDATE {$table_attempts} SET tab_switches_count = tab_switches_count + 1 WHERE attempt_id = %d AND user_id = %d",
				$attempt_id,
				get_current_user_id()
			)
		);

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter -- table prefix with hardcoded name
		$new_count = $wpdb->get_var(
			$wpdb->prepare(
				// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table prefix with hardcoded name
				"SELECT tab_switches_count FROM {$table_attempts} WHERE attempt_id = %d",
				$attempt_id
			)
		);

		wp_send_json_success( array( 'tab_switches' => intval( $new_count ) ) );
	}
}
