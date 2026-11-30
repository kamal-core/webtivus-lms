<?php
/**
 * Webtivus LMS AI Assistant Engine
 *
 * Provides real-time Google Gemini AI Course Outline generation,
 * AI Quiz generation, and contextual In-Player AI Tutor chatbot.
 *
 * @package WebtivusLMS\Modules\AiAssistant
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Webtivus_LMS_Ai_Assistant {

	public static $last_error = '';

	public static function init() {
		add_action( 'wp_ajax_webtivus_ai_generate_curriculum', array( __CLASS__, 'ajax_generate_curriculum' ) );
		add_action( 'wp_ajax_webtivus_ai_generate_quiz', array( __CLASS__, 'ajax_generate_quiz' ) );
		add_action( 'wp_ajax_webtivus_ai_tutor_chat', array( __CLASS__, 'ajax_ai_tutor_chat' ) );
	}

	/**
	 * Call Google Gemini API
	 *
	 * @param string $prompt User prompt.
	 * @param string $system_instruction System role instruction.
	 * @param bool   $json_mode Whether to enforce JSON response.
	 * @return string|false
	 */
	public static function call_gemini( $prompt, $system_instruction = '', $json_mode = false ) {
		$api_key = get_option( 'webtivus_gemini_api_key' );
		if ( empty( $api_key ) ) {
			self::$last_error = 'Google Gemini API key is missing. Please configure it in Webtivus LMS Settings.';
			return false;
		}

		// List of reliable Gemini models with automatic fallback (C7 Fix: dropped deprecated gemini-3.5-flash)
		$models = array( 'gemini-3.8-flash', 'gemini-3.5-flash-lite' );

		foreach ( $models as $model ) {
			// C7 / M-COMP-2 Fix: Send API key via header, not URL query string
			// phpcs:ignore PluginCheck.CodeAnalysis.AIProvider.DirectIntegration -- plugin supports WP 6.2+; direct Gemini integration is disclosed in readme and required for backwards compatibility
			$url = 'https://generativelanguage.googleapis.com/v1beta/models/' . $model . ':generateContent';

			$payload = array(
				'contents' => array(
					array(
						'role'  => 'user',
						'parts' => array(
							array( 'text' => $prompt ),
						),
					),
				),
				'generationConfig' => array(
					'temperature'     => 0.7,
					'maxOutputTokens' => 2048,
				),
			);

			if ( $json_mode ) {
				$payload['generationConfig']['responseMimeType'] = 'application/json';
			}

			if ( ! empty( $system_instruction ) ) {
				$payload['systemInstruction'] = array(
					'parts' => array(
						array( 'text' => $system_instruction ),
					),
				);
			}

			$response = wp_remote_post(
				$url,
				array(
					'body'        => wp_json_encode( $payload ),
					'headers'     => array(
						'Content-Type'   => 'application/json',
						'x-goog-api-key' => $api_key,
					),
					'timeout'     => 25,
					'data_format' => 'body',
				)
			);

			if ( is_wp_error( $response ) ) {
				self::$last_error = $response->get_error_message();
				continue;
			}

			$code = wp_remote_retrieve_response_code( $response );
			$body = wp_remote_retrieve_body( $response );
			$data = json_decode( $body, true );

			if ( 200 === $code && ! empty( $data['candidates'][0]['content']['parts'][0]['text'] ) ) {
				return trim( $data['candidates'][0]['content']['parts'][0]['text'] );
			}

			if ( ! empty( $data['error']['message'] ) ) {
				self::$last_error = sanitize_text_field( $data['error']['message'] );
			} else {
				self::$last_error = 'HTTP ' . $code;
			}
		}

		return false;
	}

	/**
	 * Ajax: In-Player AI Tutor Chatbot (C7 & H-SEC-2 Fixes)
	 */
	public static function ajax_ai_tutor_chat() {
		check_ajax_referer( 'webtivus_frontend_nonce', 'nonce' );

		if ( ! is_user_logged_in() ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Please sign in to chat with the AI Tutor.', 'webtivus-lms' ) ) );
		}

		$user_question = isset( $_POST['question'] ) ? sanitize_text_field( wp_unslash( $_POST['question'] ) ) : '';
		$lesson_id     = isset( $_POST['lesson_id'] ) ? absint( $_POST['lesson_id'] ) : 0;

		if ( empty( $user_question ) ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Please ask a valid question.', 'webtivus-lms' ) ) );
		}

		if ( ! $lesson_id ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Invalid lesson specified.', 'webtivus-lms' ) ) );
		}

		$lesson_post = get_post( $lesson_id );
		if ( ! $lesson_post || 'publish' !== $lesson_post->post_status || ! in_array( $lesson_post->post_type, array( 'webtivus_lesson', 'webtivus_assignment' ), true ) ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Lesson is not published or unavailable.', 'webtivus-lms' ) ) );
		}

		$course_id = absint( get_post_meta( $lesson_id, '_webtivus_course_id', true ) );
		if ( ! $course_id || ! Webtivus_LMS_Course_Player::is_user_enrolled( $course_id, get_current_user_id(), true ) ) {
			wp_send_json_error( array( 'message' => esc_html__( 'You must be actively enrolled in this course to consult the AI Tutor.', 'webtivus-lms' ) ) );
		}

		// Rate limit: max 10 queries per minute per user
		$rate_key  = 'webtivus_ai_rl_' . get_current_user_id();
		$req_count = (int) get_transient( $rate_key );
		if ( $req_count >= 10 ) {
			wp_send_json_error( array( 'message' => esc_html__( 'You are asking questions too fast. Please wait a minute before asking again.', 'webtivus-lms' ) ) );
		}
		set_transient( $rate_key, $req_count + 1, 60 );

		$lesson_title = $lesson_post->post_title;
		$course_title = $course_id ? get_the_title( $course_id ) : 'Online Course';
		$lesson_body  = wp_strip_all_tags( $lesson_post->post_content );
		if ( strlen( $lesson_body ) > 1000 ) {
			$lesson_body = substr( $lesson_body, 0, 1000 ) . '...';
		}

		$system_instruction = "You are an intelligent, encouraging, and friendly personal AI Teaching Assistant (Tutor) assisting a student inside an online learning platform (Webtivus LMS).\n"
			. "Course Title: \"{$course_title}\"\n"
			. "Current Lesson: \"{$lesson_title}\"\n"
			. "Lesson Overview: {$lesson_body}\n\n"
			. "Instructions:\n"
			. "1. Provide direct, helpful, and concise answers tailored to the student's question.\n"
			. "2. Use clear formatting, bullet points, or bold text to make concepts easy to digest.\n"
			. "3. If the student writes in Bengali, reply in natural Bengali. If they write in English, reply in English.\n"
			. "4. Keep responses encouraging, pedagogical, and under 3-4 paragraphs.";

		$prompt = "Student asked: \"{$user_question}\"";

		$api_key = get_option( 'webtivus_gemini_api_key' );
		if ( empty( $api_key ) ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Google Gemini API key is not configured in Webtivus LMS Settings.', 'webtivus-lms' ) ) );
		}

		$ai_reply = self::call_gemini( $prompt, $system_instruction );

		if ( ! empty( $ai_reply ) ) {
			wp_send_json_success( array( 'reply' => $ai_reply ) );
		}

		$err = self::$last_error ?: __( 'AI Tutor is temporarily unavailable. Please try again shortly.', 'webtivus-lms' );
		wp_send_json_error( array( 'message' => esc_html( $err ) ) );
	}

	/**
	 * Ajax: Auto-generate curriculum outline
	 */
	public static function ajax_generate_curriculum() {
		check_ajax_referer( 'webtivus_admin_nonce', 'nonce' );

		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Unauthorized', 'webtivus-lms' ) ) );
		}

		$course_id = isset( $_POST['course_id'] ) ? absint( $_POST['course_id'] ) : 0;
		if ( ! $course_id ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Invalid course ID.', 'webtivus-lms' ) ) );
		}

		// Per-object author check (H-SEC-2)
		if ( ! current_user_can( 'manage_options' ) && intval( get_post_field( 'post_author', $course_id ) ) !== get_current_user_id() ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Permission denied.', 'webtivus-lms' ) ) );
		}

		$title = get_the_title( $course_id );
		if ( empty( $title ) ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Please provide a course title first.', 'webtivus-lms' ) ) );
		}

		// Try dynamic AI generation with Gemini
		$outline = self::generate_dynamic_outline( $title );
		if ( empty( $outline ) ) {
			wp_send_json_error( array( 'message' => esc_html( self::$last_error ?: __( 'AI curriculum generation failed. Please check your Gemini API key.', 'webtivus-lms' ) ) ) );
		}

		// Insert topics & lessons into database
		global $wpdb;
		$table_topics = $wpdb->prefix . 'webtivus_topics';

		foreach ( $outline as $order => $topic_data ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- custom LMS table insert
			$wpdb->insert(
				$table_topics,
				array(
					'course_id'   => $course_id,
					'topic_name'  => $topic_data['topic_title'],
					'topic_order' => $order,
					'created_at'  => current_time( 'mysql' ),
				),
				array( '%d', '%s', '%d', '%s' )
			);

			$topic_id = $wpdb->insert_id;

			// Insert lessons under this topic
			if ( ! empty( $topic_data['lessons'] ) ) {
				foreach ( $topic_data['lessons'] as $lesson_title ) {
					$lesson_id = wp_insert_post(
						array(
							'post_title'  => $lesson_title,
							'post_type'   => 'webtivus_lesson',
							'post_status' => 'publish',
							'post_author' => get_current_user_id(),
						)
					);
					if ( ! is_wp_error( $lesson_id ) ) {
						update_post_meta( $lesson_id, '_webtivus_course_id', $course_id );
						update_post_meta( $lesson_id, '_webtivus_topic_id', $topic_id );
						update_post_meta( $lesson_id, '_webtivus_lesson_video_source', 'youtube' );
					}
				}
			}

			// Add a quiz at the end of each topic
			$quiz_id = wp_insert_post(
				array(
					'post_title'  => $topic_data['topic_title'] . ' - Knowledge Check Quiz',
					'post_type'   => 'webtivus_quiz',
					'post_status' => 'publish',
					'post_author' => get_current_user_id(),
				)
			);
			if ( ! is_wp_error( $quiz_id ) ) {
				update_post_meta( $quiz_id, '_webtivus_course_id', $course_id );
				update_post_meta( $quiz_id, '_webtivus_topic_id', $topic_id );
				update_post_meta( $quiz_id, '_webtivus_quiz_time_limit', 10 );
				update_post_meta( $quiz_id, '_webtivus_quiz_passing_grade', 80 );
			}
		}

		wp_send_json_success( array( 'message' => esc_html__( 'Curriculum generated successfully!', 'webtivus-lms' ) ) );
	}

	/**
	 * Generate Dynamic Outline using Gemini API
	 */
	private static function generate_dynamic_outline( $title ) {
		$system = 'You are a master curriculum designer. Generate a structured 3-module course syllabus in valid JSON format matching this schema: [{"topic_title": "Module Name", "lessons": ["Lesson 1 Title", "Lesson 2 Title", "Lesson 3 Title"]}]';
		$prompt = 'Create a comprehensive syllabus for the course: "' . $title . '". Output only the JSON array with 3 modules and 3 lessons each.';

		$json_str = self::call_gemini( $prompt, $system, true );

		if ( ! empty( $json_str ) ) {
			$clean_json = preg_replace( '/^```(?:json)?\s*|\s*```$/i', '', trim( $json_str ) );
			$parsed = json_decode( $clean_json, true );
			if ( is_array( $parsed ) && ! empty( $parsed[0]['topic_title'] ) ) {
				return $parsed;
			}
		}

		return false;
	}

	/**
	 * Ajax: AI Quiz Generation
	 */
	public static function ajax_generate_quiz() {
		check_ajax_referer( 'webtivus_admin_nonce', 'nonce' );

		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Unauthorized', 'webtivus-lms' ) ) );
		}

		$quiz_id = isset( $_POST['quiz_id'] ) ? absint( $_POST['quiz_id'] ) : 0;
		if ( ! $quiz_id ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Invalid quiz ID.', 'webtivus-lms' ) ) );
		}

		// Per-object author check (H-SEC-2)
		if ( ! current_user_can( 'manage_options' ) && intval( get_post_field( 'post_author', $quiz_id ) ) !== get_current_user_id() ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Permission denied.', 'webtivus-lms' ) ) );
		}

		$title = ! empty( $_POST['quiz_title'] ) ? sanitize_text_field( wp_unslash( $_POST['quiz_title'] ) ) : get_the_title( $quiz_id );
		if ( empty( $title ) || 'Auto Draft' === $title ) {
			$title = 'Knowledge Check & Skills Assessment';
		}

		$course_id = absint( get_post_meta( $quiz_id, '_webtivus_course_id', true ) );
		$c_title   = $course_id ? get_the_title( $course_id ) : 'Course Content';

		$system = 'You are an educational assessment expert. Generate 3 high-quality quiz questions in JSON format: [{"id": "q_1", "type": "single_choice", "title": "Question text?", "mark": 10, "options": [{"text": "Option A", "is_correct": true}, {"text": "Option B", "is_correct": false}, {"text": "Option C", "is_correct": false}, {"text": "Option D", "is_correct": false}], "explanation": "Why correct"}]';
		$prompt = 'Generate 3 high-quality quiz questions for quiz "' . $title . '" in course "' . $c_title . '". Output only JSON array.';

		$json_str = self::call_gemini( $prompt, $system, true );

		if ( ! empty( $json_str ) ) {
			$clean_json = preg_replace( '/^```(?:json)?\s*|\s*```$/i', '', trim( $json_str ) );
			$parsed = json_decode( $clean_json, true );
			if ( is_array( $parsed ) && ! empty( $parsed[0]['title'] ) ) {
				// Sanitize generated questions data before storing (H-SEC-5)
				$sanitized_questions = array();
				foreach ( $parsed as $q ) {
					$opts = array();
					if ( ! empty( $q['options'] ) && is_array( $q['options'] ) ) {
						foreach ( $q['options'] as $opt ) {
							$opts[] = array(
								'text'       => sanitize_text_field( $opt['text'] ?? '' ),
								'is_correct' => ! empty( $opt['is_correct'] ),
							);
						}
					}
					$sanitized_questions[] = array(
						'id'          => sanitize_key( $q['id'] ?? uniqid( 'q_' ) ),
						'type'        => sanitize_key( $q['type'] ?? 'single_choice' ),
						'title'       => sanitize_text_field( $q['title'] ?? '' ),
						'mark'        => floatval( $q['mark'] ?? 10 ),
						'options'     => $opts,
						'explanation' => sanitize_textarea_field( $q['explanation'] ?? '' ),
					);
				}
				update_post_meta( $quiz_id, '_webtivus_quiz_questions_data', $sanitized_questions );
				wp_send_json_success( array( 'questions' => $sanitized_questions ) );
				return;
			}
		}

		wp_send_json_error( array( 'message' => esc_html( self::$last_error ?: __( 'AI Quiz generation failed. Please verify your Gemini API key.', 'webtivus-lms' ) ) ) );
	}
}
