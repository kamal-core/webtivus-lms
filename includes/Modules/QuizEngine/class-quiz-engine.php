<?php
/**
 * Webtivus LMS Quiz Evaluation Engine
 *
 * Handles quiz attempts, instant auto-grading for multiple question types,
 * pass/fail evaluation, and results storage.
 *
 * @package WebtivusLMS\Modules\QuizEngine
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Custom LMS tables (wp_webtivus_*) require direct SQL queries with table prefixes.

class Webtivus_LMS_Quiz_Engine {

	public static function init() {
		add_action( 'wp_ajax_webtivus_start_quiz', array( __CLASS__, 'ajax_start_quiz' ) );
		add_action( 'wp_ajax_webtivus_submit_quiz', array( __CLASS__, 'ajax_submit_quiz' ) );
	}

	/**
	 * Ajax: Start Quiz Attempt
	 */
	public static function ajax_start_quiz() {
		check_ajax_referer( 'webtivus_frontend_nonce', 'nonce' );

		if ( ! is_user_logged_in() ) {
			wp_send_json_error( array( 'message' => 'Please login to start quiz.' ) );
		}

		$quiz_id   = isset( $_POST['quiz_id'] ) ? absint( $_POST['quiz_id'] ) : 0;
		$course_id = isset( $_POST['course_id'] ) ? absint( $_POST['course_id'] ) : 0;
		$user_id   = get_current_user_id();

		if ( ! $quiz_id || ! $course_id ) {
			wp_send_json_error( array( 'message' => 'Invalid quiz or course.' ) );
		}

		// Enrolment check
		if ( ! Webtivus_LMS_Course_Player::is_user_enrolled( $course_id, $user_id, true ) ) {
			wp_send_json_error( array( 'message' => 'You must be enrolled in this course to take the quiz.' ) );
		}

		// Quiz belongs to course check
		$quiz_course_id = get_post_meta( $quiz_id, '_webtivus_course_id', true );
		if ( ! $quiz_course_id || absint( $quiz_course_id ) !== $course_id ) {
			// Fallback: check curriculum topic items table
			global $wpdb;
			$table_items = $wpdb->prefix . 'webtivus_topic_items';
			$table_top   = $wpdb->prefix . 'webtivus_topics';
			$found       = $wpdb->get_var(
				$wpdb->prepare(
					"SELECT i.id FROM {$table_items} i JOIN {$table_top} t ON i.topic_id = t.id WHERE i.item_id = %d AND t.course_id = %d", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table prefix with hardcoded name
					$quiz_id,
					$course_id
				)
			);
			if ( $found ) {
				$quiz_course_id = $course_id;
				update_post_meta( $quiz_id, '_webtivus_course_id', $course_id );
			}
		}
		if ( absint( $quiz_course_id ) !== $course_id ) {
			wp_send_json_error( array( 'message' => 'This quiz does not belong to the selected course.' ) );
		}

		// Check attempts limit
		$max_attempts = get_post_meta( $quiz_id, '_webtivus_quiz_max_attempts', true ) ?: 3;
		$passing_grade= get_post_meta( $quiz_id, '_webtivus_quiz_passing_grade', true ) ?: 80;

		global $wpdb;
		$table_attempts = $wpdb->prefix . 'webtivus_quiz_attempts';

		if ( intval( $max_attempts ) > 0 ) {
			$past_attempts = $wpdb->get_var(
				$wpdb->prepare(
					"SELECT COUNT(attempt_id) FROM {$table_attempts} WHERE user_id = %d AND quiz_id = %d AND attempt_status != 'in_progress'",
					$user_id,
					$quiz_id
				)
			);
			if ( intval( $past_attempts ) >= intval( $max_attempts ) ) {
				wp_send_json_error( array( 'message' => 'You have reached the maximum number of attempts for this quiz.' ) );
			}
		}

		$questions = get_post_meta( $quiz_id, '_webtivus_quiz_questions_data', true ) ?: array();
		$total_q   = count( $questions );
		$total_m   = 0;
		foreach ( $questions as $q ) {
			$total_m += isset( $q['mark'] ) ? floatval( $q['mark'] ) : 10;
		}

		$wpdb->insert(
			$table_attempts,
			array(
				'user_id'         => $user_id,
				'course_id'       => $course_id,
				'quiz_id'         => $quiz_id,
				'total_questions' => $total_q,
				'total_marks'     => $total_m,
				'passing_grade'   => $passing_grade,
				'attempt_status'  => 'in_progress',
				'started_at'      => current_time( 'mysql' ),
			),
			array( '%d', '%d', '%d', '%d', '%f', '%f', '%s', '%s' )
		);

		$attempt_id = $wpdb->insert_id;

		// H-SEC-1: Strip is_correct from questions before returning to frontend
		$safe_questions = array();
		foreach ( $questions as $q ) {
			$safe_q = $q;
			if ( ! empty( $safe_q['options'] ) && is_array( $safe_q['options'] ) ) {
				$safe_opts = array();
				foreach ( $safe_q['options'] as $opt ) {
					$safe_opt = $opt;
					unset( $safe_opt['is_correct'] );
					$safe_opts[] = $safe_opt;
				}
				$safe_q['options'] = $safe_opts;
			}
			$safe_questions[] = $safe_q;
		}

		wp_send_json_success(
			array(
				'attempt_id' => $attempt_id,
				'questions'  => $safe_questions,
			)
		);
	}

	/**
	 * Ajax: Submit Quiz and Evaluate
	 */
	public static function ajax_submit_quiz() {
		check_ajax_referer( 'webtivus_frontend_nonce', 'nonce' );

		if ( ! is_user_logged_in() ) {
			wp_send_json_error( array( 'message' => 'Please login.' ) );
		}

		$attempt_id = isset( $_POST['attempt_id'] ) ? absint( $_POST['attempt_id'] ) : 0;
		$quiz_id    = isset( $_POST['quiz_id'] ) ? absint( $_POST['quiz_id'] ) : 0;
		$course_id  = isset( $_POST['course_id'] ) ? absint( $_POST['course_id'] ) : 0;
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Answers array recursively sanitized per key/value below.
		$raw_answers = isset( $_POST['answers'] ) ? (array) wp_unslash( $_POST['answers'] ) : array();
		$answers     = array();
		foreach ( $raw_answers as $ans_k => $ans_v ) {
			$sanitized_k = sanitize_key( $ans_k );
			if ( is_array( $ans_v ) ) {
				$answers[ $sanitized_k ] = array_map( 'sanitize_text_field', $ans_v );
			} else {
				$answers[ $sanitized_k ] = sanitize_text_field( (string) $ans_v );
			}
		}
		$user_id    = get_current_user_id();

		if ( ! $attempt_id || ! $quiz_id || ! $course_id ) {
			wp_send_json_error( array( 'message' => 'Invalid attempt or quiz parameters.' ) );
		}

		// Enrolment check
		if ( ! Webtivus_LMS_Course_Player::is_user_enrolled( $course_id, $user_id, true ) ) {
			wp_send_json_error( array( 'message' => 'You must be enrolled in this course.' ) );
		}

		// Quiz belongs to course check
		$quiz_course_id = get_post_meta( $quiz_id, '_webtivus_course_id', true );
		if ( ! $quiz_course_id || absint( $quiz_course_id ) !== $course_id ) {
			// Fallback: check curriculum topic items table
			global $wpdb;
			$table_items = $wpdb->prefix . 'webtivus_topic_items';
			$table_top   = $wpdb->prefix . 'webtivus_topics';
			$found       = $wpdb->get_var(
				$wpdb->prepare(
					"SELECT i.id FROM {$table_items} i JOIN {$table_top} t ON i.topic_id = t.id WHERE i.item_id = %d AND t.course_id = %d", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table prefix with hardcoded name
					$quiz_id,
					$course_id
				)
			);
			if ( $found ) {
				$quiz_course_id = $course_id;
				update_post_meta( $quiz_id, '_webtivus_course_id', $course_id );
			}
		}
		if ( absint( $quiz_course_id ) !== $course_id ) {
			wp_send_json_error( array( 'message' => 'This quiz does not belong to the selected course.' ) );
		}

		global $wpdb;
		$table_attempts = $wpdb->prefix . 'webtivus_quiz_attempts';
		$table_answers  = $wpdb->prefix . 'webtivus_quiz_answers';

		// Verify attempt belongs to user and is currently in_progress
		$attempt = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT * FROM {$table_attempts} WHERE attempt_id = %d AND user_id = %d AND quiz_id = %d AND attempt_status = 'in_progress'",
				$attempt_id,
				$user_id,
				$quiz_id
			)
		);

		if ( ! $attempt ) {
			wp_send_json_error( array( 'message' => 'Invalid attempt or quiz already submitted.' ) );
		}

		// Enforce server-side time limit check (with 60-second network buffer)
		$time_limit = absint( get_post_meta( $quiz_id, '_webtivus_quiz_time_limit', true ) );
		if ( $time_limit > 0 && ! empty( $attempt->started_at ) ) {
			$start_ts = strtotime( $attempt->started_at );
			if ( $start_ts > 0 && ( time() - $start_ts ) > ( ( $time_limit * 60 ) + 60 ) ) {
				$wpdb->update(
					$table_attempts, // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table prefix with hardcoded name
					array(
						'attempt_status' => 'failed',
						'percentage'     => 0,
					),
					array( 'attempt_id' => $attempt_id ),
					array( '%s', '%d' ),
					array( '%d' )
				);
				wp_send_json_error( array( 'message' => __( 'Time limit expired. This quiz attempt has been marked as expired.', 'webtivus-lms' ) ) );
			}
		}

		$questions = get_post_meta( $quiz_id, '_webtivus_quiz_questions_data', true ) ?: array();
		$passing   = floatval( get_post_meta( $quiz_id, '_webtivus_quiz_passing_grade', true ) ?: 80 );

		$total_score  = 0;
		$earned_score = 0;
		$has_manual   = false;

		foreach ( $questions as $idx => $question ) {
			$q_id      = isset( $question['id'] ) ? $question['id'] : $idx;
			$q_type    = isset( $question['type'] ) ? $question['type'] : 'single_choice';
			$q_mark    = isset( $question['mark'] ) ? floatval( $question['mark'] ) : 10;
			$user_ans  = isset( $answers[ $q_id ] ) ? $answers[ $q_id ] : null;
			$is_correct= 0;
			$achieved  = 0;

			$total_score += $q_mark;

			if ( 'single_choice' === $q_type || 'true_false' === $q_type ) {
				$correct_option = '';
				if ( ! empty( $question['options'] ) ) {
					foreach ( $question['options'] as $opt_idx => $opt ) {
						if ( ! empty( $opt['is_correct'] ) ) {
							$correct_option = (string) $opt_idx;
							break;
						}
					}
				}
				if ( (string) $user_ans === (string) $correct_option ) {
					$is_correct = 1;
					$achieved   = $q_mark;
				}
			} elseif ( 'multiple_choice' === $q_type ) {
				// Multiple choice array
				$user_sel = is_array( $user_ans ) ? $user_ans : array();
				$all_correct = true;
				if ( ! empty( $question['options'] ) ) {
					foreach ( $question['options'] as $opt_idx => $opt ) {
						$should_be = ! empty( $opt['is_correct'] );
						$was_selected = in_array( (string) $opt_idx, $user_sel, true );
						if ( $should_be !== $was_selected ) {
							$all_correct = false;
							break;
						}
					}
				}
				if ( $all_correct ) {
					$is_correct = 1;
					$achieved   = $q_mark;
				}
			} elseif ( 'open_ended' === $q_type ) {
				$has_manual = true;
			}

			$earned_score += $achieved;

			$wpdb->insert(
				$table_answers,
				array(
					'attempt_id'    => $attempt_id,
					'question_id'   => absint( $idx ),
					'given_answer'  => is_array( $user_ans ) ? wp_json_encode( $user_ans ) : sanitize_text_field( $user_ans ),
					'question_mark' => $q_mark,
					'achieved_mark' => $achieved,
					'is_correct'    => $is_correct,
				),
				array( '%d', '%d', '%s', '%f', '%f', '%d' )
			);
		}

		$percentage = $total_score > 0 ? ( ( $earned_score / $total_score ) * 100 ) : 0;
		$status     = $has_manual ? 'pending_review' : ( $percentage >= $passing ? 'pass' : 'fail' );

		$wpdb->update(
			$table_attempts,
			array(
				'earned_marks'   => $earned_score,
				'attempt_status' => $status,
				'ended_at'       => current_time( 'mysql' ),
			),
			array(
				'attempt_id'     => $attempt_id,
				'user_id'        => $user_id,
				'attempt_status' => 'in_progress',
			),
			array( '%f', '%s', '%s' ),
			array( '%d', '%d', '%s' )
		);

		// If passed, mark as complete in progress table
		if ( 'pass' === $status ) {
			$table_progress = $wpdb->prefix . 'webtivus_progress';
			$exists = $wpdb->get_var(
				$wpdb->prepare(
					"SELECT id FROM {$table_progress} WHERE user_id = %d AND item_id = %d",
					$user_id,
					$quiz_id
				)
			);
			if ( $exists ) {
				$wpdb->update(
					$table_progress,
					array( 'is_completed' => 1, 'completed_at' => current_time( 'mysql' ) ),
					array( 'id' => $exists ),
					array( '%d', '%s' ),
					array( '%d' )
				);
			} else {
				$wpdb->insert(
					$table_progress,
					array(
						'user_id'      => $user_id,
						'course_id'    => $course_id,
						'item_id'      => $quiz_id,
						'item_type'    => 'quiz',
						'is_completed' => 1,
						'completed_at' => current_time( 'mysql' ),
					),
					array( '%d', '%d', '%d', '%s', '%d', '%s' )
				);
			}

			// Auto-issue certificate if course has reached 100% completion
			$new_progress = Webtivus_LMS_Course_Player::get_course_progress( $course_id, $user_id );
			if ( 100 === intval( $new_progress ) ) {
				Webtivus_LMS_Certificate_Engine::issue_certificate( $course_id, $user_id );
			}
		}

		wp_send_json_success(
			array(
				'status'       => $status,
				'earned_marks' => $earned_score,
				'total_marks'  => $total_score,
				'percentage'   => round( $percentage, 1 ),
				'passed'       => ( 'pass' === $status ),
			)
		);
	}
}

// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
