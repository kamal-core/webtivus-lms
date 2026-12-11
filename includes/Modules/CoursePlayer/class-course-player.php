<?php
/**
 * Webtivus LMS Modern Course Player
 *
 * Implements a distraction-free, high-speed learning interface
 * with video streaming, code playground, and progress tracking.
 *
 * @package WebtivusLMS\Modules\CoursePlayer
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Webtivus_LMS_Course_Player {

	public static function init() {
		add_filter( 'template_include', array( __CLASS__, 'override_lesson_template' ) );
		add_action( 'wp_ajax_webtivus_complete_lesson', array( __CLASS__, 'ajax_complete_lesson' ) );
		add_action( 'wp_ajax_webtivus_save_watch_time', array( __CLASS__, 'ajax_save_watch_time' ) );
		add_action( 'wp_ajax_webtivus_submit_assignment', array( __CLASS__, 'ajax_submit_assignment' ) );
	}

	/**
	 * Override template for single lesson to load modern distraction-free player
	 */
	public static function override_lesson_template( $template ) {
		if ( is_singular( 'webtivus_lesson' ) ) {
			$custom_template = WEBTIVUS_LMS_TEMPLATES_PATH . 'single-lesson.php';
			if ( file_exists( $custom_template ) ) {
				return $custom_template;
			}
		} elseif ( is_singular( 'webtivus_course' ) ) {
			$custom_template = WEBTIVUS_LMS_TEMPLATES_PATH . 'single-course.php';
			if ( file_exists( $custom_template ) ) {
				return $custom_template;
			}
		} elseif ( is_singular( 'webtivus_quiz' ) ) {
			$custom_template = WEBTIVUS_LMS_TEMPLATES_PATH . 'single-quiz.php';
			if ( file_exists( $custom_template ) ) {
				return $custom_template;
			}
		} elseif ( is_singular( 'webtivus_assignment' ) ) {
			$custom_template = WEBTIVUS_LMS_TEMPLATES_PATH . 'single-assignment.php';
			if ( file_exists( $custom_template ) ) {
				return $custom_template;
			}
		} elseif ( is_post_type_archive( 'webtivus_course' ) || is_tax( 'webtivus_course_category' ) || is_tax( 'webtivus_course_level' ) ) {
			$custom_template = WEBTIVUS_LMS_TEMPLATES_PATH . 'archive-course.php';
			if ( file_exists( $custom_template ) ) {
				return $custom_template;
			}
		}

		return $template;
	}

	/**
	 * Check if current user is enrolled in course
	 */
	public static function is_user_enrolled( $course_id, $user_id = 0, $allow_admin_bypass = false ) {
		if ( ! $user_id ) {
			$user_id = get_current_user_id();
		}

		if ( ! $user_id ) {
			return false;
		}

		// If admin bypass is explicitly requested (e.g. inside lesson player / quiz)
		if ( $allow_admin_bypass && current_user_can( 'manage_options' ) ) {
			return true;
		}

		$course = get_post( $course_id );
		if ( $allow_admin_bypass && $course && intval( $course->post_author ) === intval( $user_id ) ) {
			return true;
		}

		global $wpdb;
		$table_enrolments = $wpdb->prefix . 'webtivus_enrolments';

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter -- custom LMS table query
		$enrolled = $wpdb->get_var(
			$wpdb->prepare(
				// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table prefix with hardcoded name
				"SELECT enrolment_id FROM {$table_enrolments} WHERE user_id = %d AND course_id = %d AND status = 'enrolled' LIMIT 1",
				$user_id,
				$course_id
			)
		);

		return ! empty( $enrolled );
	}

	/**
	 * Get the current student's enrolment status for a course (e.g. 'enrolled', 'pending', 'cancelled', or false)
	 */
	public static function get_user_enrolment_status( $course_id, $user_id = 0, $allow_admin_bypass = false ) {
		if ( ! $user_id ) {
			$user_id = get_current_user_id();
		}
		if ( ! $user_id ) {
			return false;
		}

		if ( $allow_admin_bypass && current_user_can( 'manage_options' ) ) {
			return 'enrolled';
		}

		$course = get_post( $course_id );
		if ( $allow_admin_bypass && $course && intval( $course->post_author ) === intval( $user_id ) ) {
			return 'enrolled';
		}

		global $wpdb;
		$table_enrolments = $wpdb->prefix . 'webtivus_enrolments';

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter -- custom LMS table query
		return $wpdb->get_var(
			$wpdb->prepare(
				// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table prefix with hardcoded name
				"SELECT status FROM {$table_enrolments} WHERE user_id = %d AND course_id = %d LIMIT 1",
				$user_id,
				$course_id
			)
		);
	}

	/**
	 * Enroll user to course
	 */
	public static function enroll_user( $course_id, $user_id = 0, $order_id = null, $payment_data = array() ) {
		if ( ! $user_id ) {
			$user_id = get_current_user_id();
		}

		if ( ! $user_id || ! $course_id ) {
			return false;
		}

		global $wpdb;
		$table_enrolments = $wpdb->prefix . 'webtivus_enrolments';

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter -- custom LMS table query
		$existing = $wpdb->get_var(
			$wpdb->prepare(
				// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table prefix with hardcoded name
				"SELECT enrolment_id FROM {$table_enrolments} WHERE user_id = %d AND course_id = %d",
				$user_id,
				$course_id
			)
		);

		$status         = isset( $payment_data['status'] ) ? sanitize_text_field( $payment_data['status'] ) : 'enrolled';
		$payment_method = isset( $payment_data['payment_method'] ) ? sanitize_text_field( $payment_data['payment_method'] ) : 'free';
		$payment_amount = isset( $payment_data['payment_amount'] ) ? floatval( $payment_data['payment_amount'] ) : 0.00;
		$payment_sender = isset( $payment_data['payment_sender_no'] ) ? sanitize_text_field( $payment_data['payment_sender_no'] ) : null;
		$payment_trx    = isset( $payment_data['payment_trx_id'] ) ? sanitize_text_field( $payment_data['payment_trx_id'] ) : null;

		$data = array(
			'status'            => $status,
			'order_id'          => $order_id,
			'payment_method'    => $payment_method,
			'payment_amount'    => $payment_amount,
			'payment_sender_no' => $payment_sender,
			'payment_trx_id'    => $payment_trx,
			'enrolled_at'       => current_time( 'mysql' ),
		);

		if ( $existing ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom LMS table update
			$wpdb->update(
				$table_enrolments,
				$data,
				array( 'enrolment_id' => $existing )
			);
			return $existing;
		}

		$data['user_id']   = $user_id;
		$data['course_id'] = $course_id;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- custom LMS table insert
			$wpdb->insert(
			$table_enrolments,
			$data
		);

		return $wpdb->insert_id;
	}

	/**
	 * Calculate course progress percentage for user
	 */
	public static function get_course_progress( $course_id, $user_id = 0 ) {
		if ( ! $user_id ) {
			$user_id = get_current_user_id();
		}

		if ( ! $user_id ) {
			return 0;
		}

		global $wpdb;
		$table_progress = $wpdb->prefix . 'webtivus_progress';

		// Get all lessons, quizzes & assignments under this course
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom post query
		$total_items = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(p.ID) FROM {$wpdb->posts} p
				INNER JOIN {$wpdb->postmeta} pm ON (p.ID = pm.post_id AND pm.meta_key = '_webtivus_course_id')
				WHERE pm.meta_value = %d AND p.post_status = 'publish' AND p.post_type IN ('webtivus_lesson', 'webtivus_quiz', 'webtivus_assignment')",
				$course_id
			)
		);

		if ( ! $total_items || 0 === intval( $total_items ) ) {
			return 0;
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter -- custom LMS table query
		$completed_items = $wpdb->get_var(
			$wpdb->prepare(
				// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table prefix with hardcoded name
				"SELECT COUNT(id) FROM {$table_progress} WHERE user_id = %d AND course_id = %d AND is_completed = 1",
				$user_id,
				$course_id
			)
		);

		$percentage = round( ( $completed_items / $total_items ) * 100 );
		return min( 100, max( 0, $percentage ) );
	}

	/**
	 * Check if item is completed
	 */
	public static function is_item_completed( $item_id, $user_id = 0 ) {
		if ( ! $user_id ) {
			$user_id = get_current_user_id();
		}

		if ( ! $user_id ) {
			return false;
		}

		global $wpdb;
		$table_progress = $wpdb->prefix . 'webtivus_progress';

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter -- custom LMS table query
		$completed = $wpdb->get_var(
			$wpdb->prepare(
				// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table prefix with hardcoded name
				"SELECT is_completed FROM {$table_progress} WHERE user_id = %d AND item_id = %d",
				$user_id,
				$item_id
			)
		);

		return intval( $completed ) === 1;
	}

	/**
	 * Ajax: Complete lesson
	 */
	public static function ajax_complete_lesson() {
		check_ajax_referer( 'webtivus_frontend_nonce', 'nonce' );

		if ( ! is_user_logged_in() ) {
			wp_send_json_error( array( 'message' => 'Please login' ) );
		}

		$lesson_id = isset( $_POST['lesson_id'] ) ? absint( $_POST['lesson_id'] ) : 0;
		$course_id = isset( $_POST['course_id'] ) ? absint( $_POST['course_id'] ) : 0;
		$user_id   = get_current_user_id();

		if ( ! $lesson_id || ! $course_id ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Invalid lesson or course', 'webtivus-lms' ) ) );
		}

		// C4 Fix: Enrolment verification
		if ( ! self::is_user_enrolled( $course_id, $user_id, true ) ) {
			wp_send_json_error( array( 'message' => esc_html__( 'You are not enrolled in this course.', 'webtivus-lms' ) ) );
		}

		// C4 Fix: Verify lesson exists, is published, and belongs to this course
		$lesson = get_post( $lesson_id );
		if ( ! $lesson || 'webtivus_lesson' !== $lesson->post_type || 'publish' !== $lesson->post_status ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Invalid or unpublished lesson.', 'webtivus-lms' ) ) );
		}

		$assigned_course_id = absint( get_post_meta( $lesson_id, '_webtivus_course_id', true ) );
		if ( $assigned_course_id !== $course_id ) {
			$curriculum_items = Webtivus_LMS_Course_Builder::get_course_all_assigned_items( $course_id );
			$item_found = false;
			foreach ( $curriculum_items as $item ) {
				if ( absint( $item['id'] ) === $lesson_id ) {
					$item_found = true;
					break;
				}
			}
			if ( ! $item_found ) {
				wp_send_json_error( array( 'message' => esc_html__( 'This lesson does not belong to the specified course.', 'webtivus-lms' ) ) );
			}
		}

		global $wpdb;
		$table_progress = $wpdb->prefix . 'webtivus_progress';

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter -- custom LMS table query
		$exists = $wpdb->get_var(
			$wpdb->prepare(
				// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table prefix with hardcoded name
				"SELECT id FROM {$table_progress} WHERE user_id = %d AND item_id = %d",
				$user_id,
				$lesson_id
			)
		);

		if ( $exists ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom LMS table update
			$wpdb->update(
				$table_progress,
				array(
					'is_completed' => 1,
					'completed_at' => current_time( 'mysql' ),
				),
				array( 'id' => $exists ),
				array( '%d', '%s' ),
				array( '%d' )
			);
		} else {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- custom LMS table insert
			$wpdb->insert(
				$table_progress,
				array(
					'user_id'      => $user_id,
					'course_id'    => $course_id,
					'item_id'      => $lesson_id,
					'item_type'    => 'lesson',
					'is_completed' => 1,
					'completed_at' => current_time( 'mysql' ),
				),
				array( '%d', '%d', '%d', '%s', '%d', '%s' )
			);
		}

		$new_progress = self::get_course_progress( $course_id, $user_id );

		// Check if course 100% completed, auto-issue certificate if template attached!
		if ( 100 === intval( $new_progress ) ) {
			Webtivus_LMS_Certificate_Engine::issue_certificate( $course_id, $user_id );
		}

		wp_send_json_success( array( 'progress' => $new_progress ) );
	}

	/**
	 * Ajax: Save video watch time
	 */
	public static function ajax_save_watch_time() {
		check_ajax_referer( 'webtivus_frontend_nonce', 'nonce' );

		if ( ! is_user_logged_in() ) {
			wp_send_json_error();
		}

		$lesson_id = isset( $_POST['lesson_id'] ) ? absint( $_POST['lesson_id'] ) : 0;
		$course_id = isset( $_POST['course_id'] ) ? absint( $_POST['course_id'] ) : 0;
		$seconds   = isset( $_POST['seconds'] ) ? absint( $_POST['seconds'] ) : 0;
		$user_id   = get_current_user_id();

		if ( ! $lesson_id || ! $course_id ) {
			wp_send_json_error();
		}

		if ( ! self::is_user_enrolled( $course_id, $user_id, true ) ) {
			wp_send_json_error();
		}

		global $wpdb;
		$table_progress = $wpdb->prefix . 'webtivus_progress';

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter -- custom LMS table query
		$exists = $wpdb->get_var(
			$wpdb->prepare(
				// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table prefix with hardcoded name
				"SELECT id FROM {$table_progress} WHERE user_id = %d AND item_id = %d",
				$user_id,
				$lesson_id
			)
		);

		if ( $exists ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom LMS table update
			$wpdb->update(
				$table_progress,
				array( 'watch_time_seconds' => $seconds ),
				array( 'id' => $exists ),
				array( '%d' ),
				array( '%d' )
			);
		} else {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- custom LMS table insert
			$wpdb->insert(
				$table_progress,
				array(
					'user_id'            => $user_id,
					'course_id'          => $course_id,
					'item_id'            => $lesson_id,
					'item_type'          => 'lesson',
					'watch_time_seconds' => $seconds,
				),
				array( '%d', '%d', '%d', '%s', '%d' )
			);
		}

		wp_send_json_success();
	}

	/**
	 * Ajax: Submit assignment
	 */
	public static function ajax_submit_assignment() {
		check_ajax_referer( 'webtivus_frontend_nonce', 'nonce' );

		if ( ! is_user_logged_in() ) {
			wp_send_json_error( array( 'message' => 'Please log in to submit your assignment.' ) );
		}

		$assignment_id = isset( $_POST['assignment_id'] ) ? absint( $_POST['assignment_id'] ) : 0;
		$course_id     = isset( $_POST['course_id'] ) ? absint( $_POST['course_id'] ) : 0;
		$submission    = isset( $_POST['submission_content'] ) ? sanitize_textarea_field( wp_unslash( $_POST['submission_content'] ) ) : '';
		$user_id       = get_current_user_id();

		if ( ! $assignment_id || ! $course_id || empty( $submission ) ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Please provide your assignment submission details or project link.', 'webtivus-lms' ) ) );
		}

		// C4 Fix: Enrolment verification
		if ( ! self::is_user_enrolled( $course_id, $user_id, true ) ) {
			wp_send_json_error( array( 'message' => esc_html__( 'You are not enrolled in this course.', 'webtivus-lms' ) ) );
		}

		// C4 Fix: Verify assignment exists, is published, and belongs to this course
		$assignment = get_post( $assignment_id );
		if ( ! $assignment || 'webtivus_assignment' !== $assignment->post_type || 'publish' !== $assignment->post_status ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Invalid or unpublished assignment.', 'webtivus-lms' ) ) );
		}

		$assigned_course_id = absint( get_post_meta( $assignment_id, '_webtivus_course_id', true ) );
		if ( $assigned_course_id !== $course_id ) {
			$curriculum_items = Webtivus_LMS_Course_Builder::get_course_all_assigned_items( $course_id );
			$item_found = false;
			foreach ( $curriculum_items as $item ) {
				if ( absint( $item['id'] ) === $assignment_id ) {
					$item_found = true;
					break;
				}
			}
			if ( ! $item_found ) {
				wp_send_json_error( array( 'message' => esc_html__( 'This assignment does not belong to the specified course.', 'webtivus-lms' ) ) );
			}
		}

		global $wpdb;
		$table_submissions = $wpdb->prefix . 'webtivus_assignment_submissions';
		$table_progress    = $wpdb->prefix . 'webtivus_progress';

		$total_points = floatval( get_post_meta( $assignment_id, '_webtivus_assignment_total_points', true ) ?: 100 );

		// Check if already submitted
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter -- custom LMS table query
		$existing_sub = $wpdb->get_var(
			$wpdb->prepare(
				// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table prefix with hardcoded name
				"SELECT submission_id FROM {$table_submissions} WHERE user_id = %d AND assignment_id = %d",
				$user_id,
				$assignment_id
			)
		);

		if ( $existing_sub ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom LMS table update
			$wpdb->update(
				$table_submissions,
				array(
					'submission_content' => $submission,
					'submitted_at'       => current_time( 'mysql' ),
				),
				array( 'submission_id' => $existing_sub ),
				array( '%s', '%s' ),
				array( '%d' )
			);
		} else {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- custom LMS table insert
			$wpdb->insert(
				$table_submissions,
				array(
					'assignment_id'      => $assignment_id,
					'course_id'          => $course_id,
					'user_id'            => $user_id,
					'submission_content' => $submission,
					'total_marks'        => $total_points,
					'status'             => 'submitted',
					'submitted_at'       => current_time( 'mysql' ),
				),
				array( '%d', '%d', '%d', '%s', '%f', '%s', '%s' )
			);
		}

		// Also mark in progress table as completed
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter -- custom LMS table query
		$exists_prog = $wpdb->get_var(
			$wpdb->prepare(
				// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table prefix with hardcoded name
				"SELECT id FROM {$table_progress} WHERE user_id = %d AND item_id = %d",
				$user_id,
				$assignment_id
			)
		);

		if ( $exists_prog ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom LMS table update
			$wpdb->update(
				$table_progress,
				array(
					'is_completed' => 1,
					'completed_at' => current_time( 'mysql' ),
				),
				array( 'id' => $exists_prog ),
				array( '%d', '%s' ),
				array( '%d' )
			);
		} else {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- custom LMS table insert
			$wpdb->insert(
				$table_progress,
				array(
					'user_id'      => $user_id,
					'course_id'    => $course_id,
					'item_id'      => $assignment_id,
					'item_type'    => 'assignment',
					'is_completed' => 1,
					'completed_at' => current_time( 'mysql' ),
				),
				array( '%d', '%d', '%d', '%s', '%d', '%s' )
			);
		}

		$new_progress = self::get_course_progress( $course_id, $user_id );

		if ( 100 === intval( $new_progress ) ) {
			Webtivus_LMS_Certificate_Engine::issue_certificate( $course_id, $user_id );
		}

		wp_send_json_success( array(
			'message'  => 'Assignment successfully submitted!',
			'progress' => $new_progress,
		) );
	}
}
