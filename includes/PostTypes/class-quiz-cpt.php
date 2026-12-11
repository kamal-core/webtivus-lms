<?php
/**
 * Webtivus LMS Quiz Custom Post Type
 *
 * @package WebtivusLMS\PostTypes
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Webtivus_LMS_Quiz_CPT {

	const POST_TYPE = 'webtivus_quiz';

	public static function register() {
		$labels = array(
			'name'          => _x( 'Quizzes', 'Post type general name', 'webtivus-lms' ),
			'singular_name' => _x( 'Quiz', 'Post type singular name', 'webtivus-lms' ),
			'add_new'       => __( 'Add New Quiz', 'webtivus-lms' ),
			'add_new_item'  => __( 'Add New Quiz', 'webtivus-lms' ),
			'edit_item'     => __( 'Edit Quiz', 'webtivus-lms' ),
			'all_items'     => __( 'All Quizzes', 'webtivus-lms' ),
		);

		$args = array(
			'labels'             => $labels,
			'public'             => true,
			'publicly_queryable' => true,
			'show_ui'            => true,
			'show_in_menu'       => 'edit.php?post_type=webtivus_course',
			'query_var'          => true,
			'rewrite'            => array( 'slug' => 'quizzes', 'with_front' => false ),
			'capability_type'    => 'post',
			'hierarchical'       => false,
			'supports'           => array( 'title', 'editor' ),
			'show_in_rest'       => false,
		);

		register_post_type( self::POST_TYPE, $args );

		add_action( 'add_meta_boxes', array( __CLASS__, 'add_quiz_meta_boxes' ) );
		add_action( 'save_post_' . self::POST_TYPE, array( __CLASS__, 'save_quiz_meta' ) );
	}

	public static function add_quiz_meta_boxes() {
		add_meta_box(
			'webtivus_quiz_settings',
			__( '⚙️ Quiz Settings & Anti-Cheat Proctoring', 'webtivus-lms' ),
			array( __CLASS__, 'render_quiz_settings_box' ),
			self::POST_TYPE,
			'normal',
			'high'
		);

		add_meta_box(
			'webtivus_quiz_questions_builder',
			__( '❓ Quiz Questions Builder (10+ Question Types & AI Generator)', 'webtivus-lms' ),
			array( __CLASS__, 'render_questions_builder_box' ),
			self::POST_TYPE,
			'normal',
			'high'
		);

		add_meta_box(
			'webtivus_quiz_course_assignment',
			__( '📚 Assign to Course & Topic', 'webtivus-lms' ),
			array( 'Webtivus_LMS_Course_Builder', 'render_course_topic_assignment_metabox' ),
			self::POST_TYPE,
			'side',
			'default'
		);
	}

	public static function render_quiz_settings_box( $post ) {
		wp_nonce_field( 'webtivus_quiz_meta_nonce', 'webtivus_quiz_nonce' );

		$time_limit     = get_post_meta( $post->ID, '_webtivus_quiz_time_limit', true ) ?: '15';
		$passing_grade  = get_post_meta( $post->ID, '_webtivus_quiz_passing_grade', true ) ?: '80';
		$max_attempts   = get_post_meta( $post->ID, '_webtivus_quiz_max_attempts', true ) ?: '3';
		$shuffle        = get_post_meta( $post->ID, '_webtivus_quiz_shuffle', true ) ?: 'yes';
		$proctor_tab    = get_post_meta( $post->ID, '_webtivus_anti_cheat_tab_switch', true ) ?: 'yes';
		$proctor_fs     = get_post_meta( $post->ID, '_webtivus_anti_cheat_fullscreen', true ) ?: 'no';
		?>
		<div class="webtivus-meta-grid" style="display:grid; grid-template-columns: 1fr 1fr; gap: 20px;">
			<div>
				<h4>Standard Controls</h4>
				<p>
					<label for="webtivus_quiz_time_limit"><strong>Time Limit (Minutes, 0 for unlimited):</strong></label><br>
					<input type="number" name="webtivus_quiz_time_limit" id="webtivus_quiz_time_limit" value="<?php echo esc_attr( $time_limit ); ?>" class="regular-text">
				</p>
				<p>
					<label for="webtivus_quiz_passing_grade"><strong>Passing Grade (%):</strong></label><br>
					<input type="number" name="webtivus_quiz_passing_grade" id="webtivus_quiz_passing_grade" value="<?php echo esc_attr( $passing_grade ); ?>" class="regular-text">
				</p>
				<p>
					<label for="webtivus_quiz_max_attempts"><strong>Max Attempts Allowed (0 for unlimited):</strong></label><br>
					<input type="number" name="webtivus_quiz_max_attempts" id="webtivus_quiz_max_attempts" value="<?php echo esc_attr( $max_attempts ); ?>" class="regular-text">
				</p>
				<p>
					<label>
						<input type="checkbox" name="webtivus_quiz_shuffle" value="yes" <?php checked( $shuffle, 'yes' ); ?>>
						<strong>Randomize / Shuffle Questions order</strong>
					</label>
				</p>
			</div>

			<div style="background: #f8fafc; border: 1px solid #e2e8f0; padding: 15px; border-radius: 8px;">
				<h4 style="margin-top:0; color: #1e293b;">🛡️ Anti-Cheat & Proctoring (Next-Gen)</h4>
				<p>
					<label>
						<input type="checkbox" name="webtivus_anti_cheat_tab_switch" value="yes" <?php checked( $proctor_tab, 'yes' ); ?>>
						<strong>Detect & Log Tab Switching:</strong> Warns student and records if they leave the exam tab to Google answers.
					</label>
				</p>
				<p>
					<label>
						<input type="checkbox" name="webtivus_anti_cheat_fullscreen" value="yes" <?php checked( $proctor_fs, 'yes' ); ?>>
						<strong>Force Fullscreen Mode:</strong> Automatically submits or locks quiz if student exits fullscreen mode.
					</label>
				</p>
			</div>
		</div>
		<?php
	}

	public static function render_questions_builder_box( $post ) {
		$quiz_id   = $post->ID;
		$questions = get_post_meta( $quiz_id, '_webtivus_quiz_questions_data', true ) ?: array();
		?>
		<div id="webtivus-quiz-questions-app" data-quiz-id="<?php echo esc_attr( $quiz_id ); ?>">
			<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom: 15px; background: #fff; padding: 10px; border: 1px solid #ccd0d4; border-radius: 4px;">
				<div>
					<select id="webtivus-new-question-type">
						<option value="single_choice">🔘 Single Choice (One Answer)</option>
						<option value="multiple_choice">☑️ Multiple Choice (Many Answers)</option>
						<option value="true_false">⚖️ True / False</option>
						<option value="open_ended">✍️ Open Ended / Essay</option>
						<option value="fill_in_blank">📝 Fill in the Blanks</option>
						<option value="short_answer">💡 Short Answer</option>
						<option value="matching">🔄 Matching</option>
						<option value="image_matching">🖼️ Image Matching</option>
					</select>
					<button type="button" class="button button-primary" id="btn-add-question">➕ Add Question</button>
				</div>
				<div>
					<button type="button" class="button button-secondary" id="btn-ai-generate-questions">✨ AI Generate Questions</button>
				</div>
			</div>

			<input type="hidden" name="webtivus_quiz_questions_json" id="webtivus_quiz_questions_json" value="<?php echo esc_attr( wp_json_encode( $questions ) ); ?>">

			<div id="webtivus-questions-list" class="webtivus-questions-list">
				<!-- Rendered interactively by assets/js/quiz-builder.js -->
			</div>
		</div>
		<?php
	}

	public static function save_quiz_meta( $post_id ) {
		if ( ! isset( $_POST['webtivus_quiz_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['webtivus_quiz_nonce'] ) ), 'webtivus_quiz_meta_nonce' ) ) {
			return;
		}

		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$time_limit    = isset( $_POST['webtivus_quiz_time_limit'] ) ? absint( $_POST['webtivus_quiz_time_limit'] ) : 15;
		$passing_grade = isset( $_POST['webtivus_quiz_passing_grade'] ) ? floatval( sanitize_text_field( wp_unslash( $_POST['webtivus_quiz_passing_grade'] ) ) ) : 80;
		$max_attempts  = isset( $_POST['webtivus_quiz_max_attempts'] ) ? absint( $_POST['webtivus_quiz_max_attempts'] ) : 3;
		$shuffle       = isset( $_POST['webtivus_quiz_shuffle'] ) ? 'yes' : 'no';
		$proctor_tab   = isset( $_POST['webtivus_anti_cheat_tab_switch'] ) ? 'yes' : 'no';
		$proctor_fs    = isset( $_POST['webtivus_anti_cheat_fullscreen'] ) ? 'yes' : 'no';

		update_post_meta( $post_id, '_webtivus_quiz_time_limit', $time_limit );
		update_post_meta( $post_id, '_webtivus_quiz_passing_grade', $passing_grade );
		update_post_meta( $post_id, '_webtivus_quiz_max_attempts', $max_attempts );
		update_post_meta( $post_id, '_webtivus_quiz_shuffle', $shuffle );
		update_post_meta( $post_id, '_webtivus_anti_cheat_tab_switch', $proctor_tab );
		update_post_meta( $post_id, '_webtivus_anti_cheat_fullscreen', $proctor_fs );

		if ( isset( $_POST['webtivus_quiz_questions_json'] ) ) {
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- JSON payload decoded and recursively sanitized immediately below.
			$raw_json = wp_unslash( $_POST['webtivus_quiz_questions_json'] );
			$decoded  = is_string( $raw_json ) ? json_decode( $raw_json, true ) : null;
			if ( JSON_ERROR_NONE === json_last_error() && is_array( $decoded ) ) {
				$sanitized_questions = self::sanitize_questions_data( self::sanitize_recursive( $decoded ) );
				update_post_meta( $post_id, '_webtivus_quiz_questions_data', $sanitized_questions );
			}
		}

		if ( isset( $_POST['webtivus_assigned_course_id'] ) ) {
			$assigned_course_id = absint( $_POST['webtivus_assigned_course_id'] );
			if ( $assigned_course_id > 0 ) {
				update_post_meta( $post_id, '_webtivus_course_id', $assigned_course_id );
			} else {
				delete_post_meta( $post_id, '_webtivus_course_id' );
			}
		}

		if ( isset( $_POST['webtivus_assigned_topic_id'] ) ) {
			$assigned_topic_id = absint( $_POST['webtivus_assigned_topic_id'] );
			if ( $assigned_topic_id > 0 ) {
				update_post_meta( $post_id, '_webtivus_topic_id', $assigned_topic_id );
			} else {
				delete_post_meta( $post_id, '_webtivus_topic_id' );
			}
		}
	}

	/**
	 * Recursively sanitize decoded JSON values (keys and leaf values).
	 *
	 * @param mixed $value Decoded JSON data.
	 * @return mixed
	 */
	public static function sanitize_recursive( $value ) {
		if ( is_array( $value ) ) {
			$sanitized = array();
			foreach ( $value as $key => $item ) {
				$clean_key               = is_string( $key ) ? sanitize_key( $key ) : (int) $key;
				$sanitized[ $clean_key ] = self::sanitize_recursive( $item );
			}
			return $sanitized;
		}
		if ( is_bool( $value ) || is_int( $value ) || is_float( $value ) || is_null( $value ) ) {
			return $value;
		}
		return sanitize_textarea_field( (string) $value );
	}

	/**
	 * Normalize and sanitize structured quiz questions decoded from JSON.
	 *
	 * @param mixed $decoded Decoded array of quiz question entries.
	 * @return array
	 */
	public static function sanitize_questions_data( $decoded ) {
		if ( ! is_array( $decoded ) ) {
			return array();
		}

		$sanitized_questions = array();
		foreach ( $decoded as $q ) {
			if ( ! is_array( $q ) ) {
				continue;
			}
			$opts = array();
			if ( ! empty( $q['options'] ) && is_array( $q['options'] ) ) {
				foreach ( $q['options'] as $opt ) {
					if ( ! is_array( $opt ) ) {
						continue;
					}
					$opts[] = array(
						'text'       => sanitize_text_field( (string) ( $opt['text'] ?? '' ) ),
						'is_correct' => ! empty( $opt['is_correct'] ),
					);
				}
			}
			$sanitized_questions[] = array(
				'id'          => sanitize_key( (string) ( $q['id'] ?? uniqid( 'q_' ) ) ),
				'type'        => sanitize_key( (string) ( $q['type'] ?? 'single_choice' ) ),
				'title'       => sanitize_text_field( (string) ( $q['title'] ?? '' ) ),
				'mark'        => floatval( $q['mark'] ?? 10 ),
				'options'     => $opts,
				'explanation' => sanitize_textarea_field( (string) ( $q['explanation'] ?? '' ) ),
			);
		}

		return $sanitized_questions;
	}
}
