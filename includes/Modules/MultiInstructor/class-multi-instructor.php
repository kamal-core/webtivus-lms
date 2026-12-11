<?php
/**
 * Webtivus LMS Multi-Instructor & Marketplace Module
 *
 * Handles revenue distribution, commissions, and withdrawal requests.
 *
 * @package WebtivusLMS\Modules\MultiInstructor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Webtivus_LMS_Multi_Instructor {

	public static function init() {
		add_action( 'wp_ajax_webtivus_request_withdrawal', array( __CLASS__, 'ajax_request_withdrawal' ) );

		// Strict Multi-Instructor Isolation & Access Control
		add_action( 'pre_get_posts', array( __CLASS__, 'restrict_instructor_posts' ) );
		add_filter( 'ajax_query_attachments_args', array( __CLASS__, 'restrict_media_library_to_author' ) );
		add_filter( 'wp_count_posts', array( __CLASS__, 'filter_instructor_post_counts' ), 10, 3 );
	}

	/**
	 * Restrict admin post listings (courses, lessons, quizzes, media) to instructor's own items only.
	 */
	public static function restrict_instructor_posts( $query ) {
		if ( ! is_admin() || ! $query->is_main_query() ) {
			return;
		}

		// Full access for administrators
		if ( current_user_can( 'manage_options' ) ) {
			return;
		}

		// Restrict instructors to their own posts only
		if ( current_user_can( 'webtivus_manage_courses' ) || current_user_can( 'edit_posts' ) ) {
			$post_type = $query->get( 'post_type' );
			$lms_types = array( 'webtivus_course', 'webtivus_lesson', 'webtivus_quiz', 'webtivus_assignment', 'attachment' );

			if ( empty( $post_type ) || in_array( $post_type, $lms_types, true ) ) {
				$query->set( 'author', get_current_user_id() );
			}
		}
	}

	/**
	 * Restrict Media Library modal / AJAX queries to instructor's own uploaded media only.
	 */
	public static function restrict_media_library_to_author( $query ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			$query['author'] = get_current_user_id();
		}
		return $query;
	}

	/**
	 * Ensure instructors only see their own post count statistics in admin list tables.
	 */
	public static function filter_instructor_post_counts( $counts, $type, $perm ) {
		if ( ! is_admin() || current_user_can( 'manage_options' ) ) {
			return $counts;
		}

		$lms_types = array( 'webtivus_course', 'webtivus_lesson', 'webtivus_quiz', 'webtivus_assignment' );
		if ( in_array( $type, $lms_types, true ) ) {
			global $wpdb;
			$user_id = get_current_user_id();
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- status count for author
			$results = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT post_status, COUNT(*) AS num_posts FROM {$wpdb->posts} WHERE post_type = %s AND post_author = %d GROUP BY post_status",
					$type,
					$user_id
				)
			);

			$stats = new stdClass();
			foreach ( get_post_stati() as $st ) {
				$stats->$st = 0;
			}
			foreach ( $results as $r ) {
				$status = $r->post_status;
				$stats->$status = (int) $r->num_posts;
			}
			return $stats;
		}

		return $counts;
	}

	/**
	 * Record earning for course sale
	 */
	public static function record_course_earning( $course_id, $order_id, $price ) {
		$course = get_post( $course_id );
		if ( ! $course ) {
			return;
		}

		$instructor_id   = $course->post_author;
		// M-SEC-9 Fix: Clamp commission rate strictly between 0 and 100
		$commission_rate = min( 100, max( 0, floatval( get_option( 'webtivus_instructor_commission_rate', 70 ) ) ) );

		$instructor_amount = ( $price * $commission_rate ) / 100;
		$admin_amount      = max( 0, $price - $instructor_amount );

		global $wpdb;
		$table_earnings = $wpdb->prefix . 'webtivus_earnings';

		// H-SEC-3 Fix: Make earnings record idempotent to prevent duplicate payouts
		if ( $order_id ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter -- table prefix with hardcoded name
			$existing = $wpdb->get_var(
				$wpdb->prepare(
					// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table prefix with hardcoded name
					"SELECT id FROM {$table_earnings} WHERE order_id = %d AND course_id = %d LIMIT 1",
					$order_id,
					$course_id
				)
			);
			if ( $existing ) {
				return;
			}
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- custom LMS table insert
		$wpdb->insert(
			$table_earnings,
			array(
				'user_id'           => $instructor_id,
				'course_id'         => $course_id,
				'order_id'          => $order_id,
				'course_price'      => $price,
				'instructor_rate'   => $commission_rate,
				'instructor_amount' => $instructor_amount,
				'admin_amount'      => $admin_amount,
				'created_at'        => current_time( 'mysql' ),
			),
			array( '%d', '%d', '%d', '%f', '%f', '%f', '%f', '%s' )
		);
	}

	/**
	 * Get total available balance for instructor
	 */
	public static function get_instructor_balance( $user_id ) {
		global $wpdb;
		$table_earnings    = $wpdb->prefix . 'webtivus_earnings';
		$table_withdrawals = $wpdb->prefix . 'webtivus_withdrawals';

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter -- table prefix with hardcoded name
		$total_earned = $wpdb->get_var(
			$wpdb->prepare(
				// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table prefix with hardcoded name
				"SELECT SUM(instructor_amount) FROM {$table_earnings} WHERE user_id = %d",
				$user_id
			)
		) ?: 0;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter -- table prefix with hardcoded name
		$total_withdrawn = $wpdb->get_var(
			$wpdb->prepare(
				// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table prefix with hardcoded name
				"SELECT SUM(amount) FROM {$table_withdrawals} WHERE user_id = %d AND status IN ('approved', 'pending')",
				$user_id
			)
		) ?: 0;

		return max( 0, floatval( $total_earned ) - floatval( $total_withdrawn ) );
	}

	/**
	 * Ajax: Request withdrawal
	 */
	public static function ajax_request_withdrawal() {
		check_ajax_referer( 'webtivus_frontend_nonce', 'nonce' );

		if ( ! is_user_logged_in() ) {
			wp_send_json_error( array( 'message' => 'Please login.' ) );
		}

		$user_id = get_current_user_id();
		$amount  = isset( $_POST['amount'] ) ? floatval( sanitize_text_field( wp_unslash( $_POST['amount'] ) ) ) : 0;
		$method  = isset( $_POST['method'] ) ? sanitize_text_field( wp_unslash( $_POST['method'] ) ) : 'bank_transfer';
		$details = isset( $_POST['details'] ) ? sanitize_textarea_field( wp_unslash( $_POST['details'] ) ) : '';

		$current_balance = self::get_instructor_balance( $user_id );

		if ( $amount <= 0 || $amount > $current_balance ) {
			wp_send_json_error( array( 'message' => 'Invalid withdrawal amount or insufficient balance.' ) );
		}

		global $wpdb;
		$table_withdrawals = $wpdb->prefix . 'webtivus_withdrawals';

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- custom LMS table insert
		$wpdb->insert(
			$table_withdrawals,
			array(
				'user_id'         => $user_id,
				'amount'          => $amount,
				'method'          => $method,
				'account_details' => $details,
				'status'          => 'pending',
				'created_at'      => current_time( 'mysql' ),
			),
			array( '%d', '%f', '%s', '%s', '%s', '%s' )
		);

		wp_send_json_success( array( 'message' => 'Withdrawal request submitted successfully!' ) );
	}
}
