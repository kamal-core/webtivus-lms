<?php
/**
 * Webtivus LMS Certificate Engine
 *
 * Issues dynamic verifiable certificates with unique SHA-256 verification hashes.
 *
 * @package WebtivusLMS\Modules\CertificateEngine
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Webtivus_LMS_Certificate_Engine {

	public static function init() {
		add_action( 'template_redirect', array( __CLASS__, 'handle_public_verification' ) );
	}

	/**
	 * Issue a certificate to a student upon verified course completion (C4 Fix)
	 */
	public static function issue_certificate( $course_id, $user_id ) {
		$course_id = absint( $course_id );
		$user_id   = absint( $user_id );

		if ( ! $course_id || ! $user_id ) {
			return false;
		}

		// C4 Fix: Verify student is actively enrolled
		if ( ! Webtivus_LMS_Course_Player::is_user_enrolled( $course_id, $user_id, true ) ) {
			return false;
		}

		// C4 Fix: Re-calculate progress to verify 100% completion before issuing
		$progress = Webtivus_LMS_Course_Player::get_course_progress( $course_id, $user_id );
		if ( intval( $progress ) < 100 ) {
			return false;
		}

		global $wpdb;
		$table_certs = $wpdb->prefix . 'webtivus_issued_certificates';

		// Check if already issued
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter -- table prefix with hardcoded name
		$existing = $wpdb->get_row(
			$wpdb->prepare(
				// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table prefix with hardcoded name
				"SELECT * FROM {$table_certs} WHERE user_id = %d AND course_id = %d",
				$user_id,
				$course_id
			)
		);

		if ( $existing ) {
			return $existing->certificate_hash;
		}

		$hash = hash( 'sha256', $user_id . '_' . $course_id . '_' . time() . wp_generate_password( 12, false ) );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom LMS table insert
		$wpdb->insert(
			$table_certs,
			array(
				'certificate_hash' => $hash,
				'course_id'        => $course_id,
				'user_id'          => $user_id,
				'issued_at'        => current_time( 'mysql' ),
			),
			array( '%s', '%d', '%d', '%s' )
		);

		return $hash;
	}

	/**
	 * Get certificate by hash
	 */
	public static function get_certificate_by_hash( $hash ) {
		global $wpdb;
		$table_certs = $wpdb->prefix . 'webtivus_issued_certificates';

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter -- table prefix with hardcoded name
		return $wpdb->get_row(
			$wpdb->prepare(
				// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table prefix with hardcoded name
				"SELECT * FROM {$table_certs} WHERE certificate_hash = %s",
				$hash
			)
		);
	}

	/**
	 * Handle public certificate verification query parameter
	 */
	public static function handle_public_verification() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public certificate verification lookup.
		if ( isset( $_GET['webtivus_cert_hash'] ) ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public certificate verification lookup.
			$hash = sanitize_text_field( wp_unslash( $_GET['webtivus_cert_hash'] ) );
			$cert = self::get_certificate_by_hash( $hash );

			$template = WEBTIVUS_LMS_TEMPLATES_PATH . 'certificate-view.php';
			if ( file_exists( $template ) ) {
				include $template;
				exit;
			}
		}
	}
}
