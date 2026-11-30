<?php
/**
 * Webtivus LMS Course & Curriculum Builder
 *
 * Handles topics, lesson sorting, and curriculum hierarchy.
 *
 * @package WebtivusLMS\Modules\CourseBuilder
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Custom LMS tables (wp_webtivus_*) require direct SQL queries with table prefixes.

class Webtivus_LMS_Course_Builder {

	/**
	 * Initialize hooks
	 */
	public static function init() {
		add_action( 'wp_ajax_webtivus_add_topic', array( __CLASS__, 'ajax_add_topic' ) );
		add_action( 'wp_ajax_webtivus_delete_topic', array( __CLASS__, 'ajax_delete_topic' ) );
		add_action( 'wp_ajax_webtivus_save_curriculum_order', array( __CLASS__, 'ajax_save_curriculum_order' ) );
		add_action( 'wp_ajax_webtivus_create_curriculum_item', array( __CLASS__, 'ajax_create_curriculum_item' ) );
		add_action( 'wp_ajax_webtivus_get_available_items', array( __CLASS__, 'ajax_get_available_items' ) );
		add_action( 'wp_ajax_webtivus_attach_existing_item', array( __CLASS__, 'ajax_attach_existing_item' ) );
		add_action( 'wp_ajax_webtivus_unlink_curriculum_item', array( __CLASS__, 'ajax_unlink_curriculum_item' ) );
		add_action( 'wp_ajax_webtivus_get_course_topics', array( __CLASS__, 'ajax_get_course_topics' ) );
	}

	/**
	 * Retrieve all topics and their items (lessons, quizzes, assignments) for a course
	 */
	public static function get_course_curriculum( $course_id ) {
		global $wpdb;
		$table_topics = $wpdb->prefix . 'webtivus_topics';

		$topics = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$table_topics} WHERE course_id = %d ORDER BY topic_order ASC, id ASC",
				$course_id
			),
			ARRAY_A
		);

		if ( empty( $topics ) ) {
			// Fallback: Query all items assigned directly to this course via post meta
			$assigned_items = self::get_course_all_assigned_items( $course_id );
			if ( ! empty( $assigned_items ) ) {
				return array(
					array(
						'id'          => 0,
						'course_id'   => $course_id,
						'topic_name'  => __( 'Course Curriculum', 'webtivus-lms' ),
						'topic_order' => 1,
						'items'       => $assigned_items,
					),
				);
			}
			return array();
		}

		$item_ids_in_topics = array();
		foreach ( $topics as &$topic ) {
			$topic['items'] = self::get_topic_items( $course_id, $topic['id'] );
			if ( ! empty( $topic['items'] ) ) {
				foreach ( $topic['items'] as $ti ) {
					$item_ids_in_topics[] = $ti['id'];
				}
			}
		}
		unset( $topic );

		// Check if there are any orphaned items assigned to this course without a topic
		$all_course_items = self::get_course_all_assigned_items( $course_id );
		$orphans = array();
		foreach ( $all_course_items as $ci ) {
			if ( ! in_array( $ci['id'], $item_ids_in_topics, true ) ) {
				$orphans[] = $ci;
			}
		}

		if ( ! empty( $orphans ) ) {
			$topics[] = array(
				'id'          => 0,
				'course_id'   => $course_id,
				'topic_name'  => __( 'Additional Lectures & Assessments', 'webtivus-lms' ),
				'topic_order' => 999,
				'items'       => $orphans,
			);
		}

		return $topics;
	}

	/**
	 * Retrieve all items assigned to a course regardless of topic
	 */
	public static function get_course_all_assigned_items( $course_id ) {
		$args = array(
			'post_type'      => array( 'webtivus_lesson', 'webtivus_quiz', 'webtivus_assignment' ),
			'post_status'    => array( 'publish', 'draft' ),
			'posts_per_page' => -1,
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- query course assigned items by course ID
			'meta_query'     => array(
				array(
					'key'   => '_webtivus_course_id',
					'value' => $course_id,
				),
			),
			'orderby'        => 'menu_order',
			'order'          => 'ASC',
		);

		$query = new WP_Query( $args );
		$items = array();

		if ( $query->have_posts() ) {
			while ( $query->have_posts() ) {
				$query->the_post();
				$post_id   = get_the_ID();
				$post_type = get_post_type();

				$type_label = 'Lesson';
				$icon       = 'dashicons-media-video';
				if ( 'webtivus_quiz' === $post_type ) {
					$type_label = 'Quiz';
					$icon       = 'dashicons-forms';
				} elseif ( 'webtivus_assignment' === $post_type ) {
					$type_label = 'Assignment';
					$icon       = 'dashicons-clipboard';
				}

				$items[] = array(
					'id'         => $post_id,
					'title'      => get_the_title(),
					'type'       => $post_type,
					'type_label' => $type_label,
					'icon'       => $icon,
					'duration'   => get_post_meta( $post_id, '_webtivus_lesson_duration', true ) ?: '',
					'is_preview' => ( 'yes' === get_post_meta( $post_id, '_webtivus_is_preview', true ) ),
					'edit_link'  => get_edit_post_link( $post_id, 'raw' ),
				);
			}
			wp_reset_postdata();
		}

		return $items;
	}

	/**
	 * Retrieve items (lessons, quizzes, assignments) belonging to a topic
	 */
	public static function get_topic_items( $course_id, $topic_id ) {
		$args = array(
			'post_type'      => array( 'webtivus_lesson', 'webtivus_quiz', 'webtivus_assignment' ),
			'post_status'    => array( 'publish', 'draft' ),
			'posts_per_page' => -1,
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- query course assigned items by course ID
			'meta_query'     => array(
				'relation' => 'AND',
				array(
					'key'   => '_webtivus_course_id',
					'value' => $course_id,
				),
				array(
					'key'   => '_webtivus_topic_id',
					'value' => $topic_id,
				),
			),
			'orderby'        => 'menu_order',
			'order'          => 'ASC',
		);

		$query = new WP_Query( $args );
		$items = array();

		if ( $query->have_posts() ) {
			while ( $query->have_posts() ) {
				$query->the_post();
				$post_id   = get_the_ID();
				$post_type = get_post_type();

				$type_label = 'Lesson';
				$icon       = 'dashicons-media-video';
				if ( 'webtivus_quiz' === $post_type ) {
					$type_label = 'Quiz';
					$icon       = 'dashicons-forms';
				} elseif ( 'webtivus_assignment' === $post_type ) {
					$type_label = 'Assignment';
					$icon       = 'dashicons-clipboard';
				}

				$items[] = array(
					'id'         => $post_id,
					'title'      => get_the_title(),
					'type'       => $post_type,
					'type_label' => $type_label,
					'icon'       => $icon,
					'duration'   => get_post_meta( $post_id, '_webtivus_lesson_duration', true ) ?: '',
					'is_preview' => ( 'yes' === get_post_meta( $post_id, '_webtivus_is_preview', true ) ),
					'edit_link'  => get_edit_post_link( $post_id, 'raw' ),
				);
			}
			wp_reset_postdata();
		}

		return $items;
	}

	/**
	 * Render single topic HTML for admin metabox
	 */
	public static function render_single_topic_html( $topic ) {
		$topic_id = $topic['id'];
		$items    = isset( $topic['items'] ) ? $topic['items'] : array();
		?>
		<div class="webtivus-topic-item" data-topic-id="<?php echo esc_attr( $topic_id ); ?>">
			<div class="webtivus-topic-header">
				<div class="webtivus-topic-title">
					<span class="dashicons dashicons-menu drag-handle"></span>
					<strong><?php echo esc_html( $topic['topic_name'] ); ?></strong>
				</div>
				<div class="webtivus-topic-actions">
					<button type="button" class="button button-small btn-add-item" data-topic-id="<?php echo esc_attr( $topic_id ); ?>" data-type="webtivus_lesson">+ Lesson</button>
					<button type="button" class="button button-small btn-add-item" data-topic-id="<?php echo esc_attr( $topic_id ); ?>" data-type="webtivus_quiz">+ Quiz</button>
					<button type="button" class="button button-small btn-attach-existing" data-topic-id="<?php echo esc_attr( $topic_id ); ?>" data-type="webtivus_quiz" title="Attach an already published quiz">📎 Attach Quiz</button>
					<button type="button" class="button button-small btn-add-item" data-topic-id="<?php echo esc_attr( $topic_id ); ?>" data-type="webtivus_assignment">+ Assignment</button>
					<button type="button" class="button-link-delete btn-delete-topic" data-topic-id="<?php echo esc_attr( $topic_id ); ?>"><span class="dashicons dashicons-trash"></span></button>
				</div>
			</div>
			<div class="webtivus-topic-body">
				<ul class="webtivus-items-list" data-topic-id="<?php echo esc_attr( $topic_id ); ?>">
					<?php foreach ( $items as $item ) : ?>
						<li class="webtivus-item-row" data-item-id="<?php echo esc_attr( $item['id'] ); ?>">
							<span class="dashicons <?php echo esc_attr( $item['icon'] ); ?>"></span>
							<span class="item-title"><?php echo esc_html( $item['title'] ); ?></span>
							<span class="item-badge"><?php echo esc_html( $item['type_label'] ); ?></span>
							<a href="<?php echo esc_url( $item['edit_link'] ); ?>" target="_blank" class="button button-small">Edit</a>
							<button type="button" class="btn-unlink-item" data-item-id="<?php echo esc_attr( $item['id'] ); ?>" title="Detach from this topic" style="color:#94a3b8; border:none; background:none; cursor:pointer; font-size:15px; padding:0 4px; line-height:1;"><span class="dashicons dashicons-dismiss" style="font-size:16px; width:16px; height:16px;"></span></button>
						</li>
					<?php endforeach; ?>
				</ul>
			</div>
		</div>
		<?php
	}

	/**
	 * Ajax: Add new topic
	 */
	public static function ajax_add_topic() {
		check_ajax_referer( 'webtivus_admin_nonce', 'nonce' );

		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_send_json_error( array( 'message' => 'Unauthorized' ) );
		}

		$course_id = isset( $_POST['course_id'] ) ? absint( $_POST['course_id'] ) : 0;
		$name      = isset( $_POST['topic_name'] ) ? sanitize_text_field( wp_unslash( $_POST['topic_name'] ) ) : '';

		if ( ! $course_id || empty( $name ) ) {
			wp_send_json_error( array( 'message' => 'Invalid parameters' ) );
		}

		$course = get_post( $course_id );
		if ( ! $course || ( (int) $course->post_author !== get_current_user_id() && ! current_user_can( 'manage_options' ) ) ) {
			wp_send_json_error( array( 'message' => 'Unauthorized course access' ) );
		}

		global $wpdb;
		$table_topics = $wpdb->prefix . 'webtivus_topics';

		$wpdb->insert(
			$table_topics,
			array(
				'course_id'   => $course_id,
				'topic_name'  => $name,
				'topic_order' => 999,
				'created_at'  => current_time( 'mysql' ),
			),
			array( '%d', '%s', '%d', '%s' )
		);

		$new_id = $wpdb->insert_id;

		ob_start();
		self::render_single_topic_html(
			array(
				'id'         => $new_id,
				'topic_name' => $name,
				'items'      => array(),
			)
		);
		$html = ob_get_clean();

		wp_send_json_success( array( 'html' => $html, 'topic_id' => $new_id ) );
	}

	/**
	 * Ajax: Delete topic
	 */
	public static function ajax_delete_topic() {
		check_ajax_referer( 'webtivus_admin_nonce', 'nonce' );

		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_send_json_error( array( 'message' => 'Unauthorized' ) );
		}

		$topic_id = isset( $_POST['topic_id'] ) ? absint( $_POST['topic_id'] ) : 0;

		global $wpdb;
		$table_topics = $wpdb->prefix . 'webtivus_topics';
		$topic = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table_topics} WHERE id = %d", $topic_id ) );
		if ( ! $topic ) {
			wp_send_json_error( array( 'message' => 'Topic not found' ) );
		}

		$course = get_post( $topic->course_id );
		if ( ! $course || ( (int) $course->post_author !== get_current_user_id() && ! current_user_can( 'manage_options' ) ) ) {
			wp_send_json_error( array( 'message' => 'Unauthorized course access' ) );
		}

		$wpdb->delete( $table_topics, array( 'id' => $topic_id ), array( '%d' ) );

		wp_send_json_success();
	}

	/**
	 * Ajax: Create new curriculum item under topic
	 */
	public static function ajax_create_curriculum_item() {
		check_ajax_referer( 'webtivus_admin_nonce', 'nonce' );

		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_send_json_error( array( 'message' => 'Unauthorized' ) );
		}

		$course_id = isset( $_POST['course_id'] ) ? absint( $_POST['course_id'] ) : 0;
		$topic_id  = isset( $_POST['topic_id'] ) ? absint( $_POST['topic_id'] ) : 0;
		$type      = isset( $_POST['type'] ) ? sanitize_text_field( wp_unslash( $_POST['type'] ) ) : 'webtivus_lesson';
		$title     = isset( $_POST['title'] ) ? sanitize_text_field( wp_unslash( $_POST['title'] ) ) : 'New Item';

		if ( ! in_array( $type, array( 'webtivus_lesson', 'webtivus_quiz', 'webtivus_assignment' ), true ) ) {
			wp_send_json_error( array( 'message' => 'Invalid item type' ) );
		}

		$course = get_post( $course_id );
		if ( ! $course || ( (int) $course->post_author !== get_current_user_id() && ! current_user_can( 'manage_options' ) ) ) {
			wp_send_json_error( array( 'message' => 'Unauthorized course access' ) );
		}

		$post_id = wp_insert_post(
			array(
				'post_title'  => $title,
				'post_type'   => $type,
				'post_status' => 'publish',
				'post_author' => get_current_user_id(),
			)
		);

		if ( is_wp_error( $post_id ) ) {
			wp_send_json_error( array( 'message' => $post_id->get_error_message() ) );
		}

		update_post_meta( $post_id, '_webtivus_course_id', $course_id );
		update_post_meta( $post_id, '_webtivus_topic_id', $topic_id );

		$type_label = ( 'webtivus_quiz' === $type ) ? 'Quiz' : ( ( 'webtivus_assignment' === $type ) ? 'Assignment' : 'Lesson' );
		$icon       = ( 'webtivus_quiz' === $type ) ? 'dashicons-forms' : ( ( 'webtivus_assignment' === $type ) ? 'dashicons-clipboard' : 'dashicons-media-video' );

		wp_send_json_success(
			array(
				'item_id'    => $post_id,
				'title'      => $title,
				'type'       => $type,
				'type_label' => $type_label,
				'icon'       => $icon,
				'edit_link'  => get_edit_post_link( $post_id, 'raw' ),
			)
		);
	}

	/**
	 * Ajax: Save Curriculum order
	 */
	public static function ajax_save_curriculum_order() {
		check_ajax_referer( 'webtivus_admin_nonce', 'nonce' );

		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_send_json_error( array( 'message' => 'Unauthorized' ) );
		}

		$course_id = isset( $_POST['course_id'] ) ? absint( $_POST['course_id'] ) : 0;
		if ( $course_id ) {
			$course = get_post( $course_id );
			if ( ! $course || ( (int) $course->post_author !== get_current_user_id() && ! current_user_can( 'manage_options' ) ) ) {
				wp_send_json_error( array( 'message' => 'Unauthorized course access' ) );
			}
		}

		global $wpdb;
		$table_topics = $wpdb->prefix . 'webtivus_topics';

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Integer IDs sanitized with absint() in the loop below.
		$topics_order = isset( $_POST['topics'] ) ? (array) wp_unslash( $_POST['topics'] ) : array();
		foreach ( $topics_order as $order => $topic_id ) {
			$wpdb->update(
				$table_topics,
				array( 'topic_order' => absint( $order ) ),
				array( 'id' => absint( $topic_id ) ),
				array( '%d' ),
				array( '%d' )
			);
		}

		if ( isset( $_POST['items'] ) ) {
			$table_items = $wpdb->prefix . 'webtivus_topic_items';
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Integer IDs sanitized with absint() in the loop below.
			$items_order = (array) wp_unslash( $_POST['items'] );
			foreach ( $items_order as $item_order => $item_row_id ) {
				$wpdb->update(
					$table_items,
					array( 'item_order' => absint( $item_order ) ),
					array( 'id' => absint( $item_row_id ) ),
					array( '%d' ),
					array( '%d' )
				);
			}
		}

		wp_send_json_success();
	}

	/**
	 * Ajax: Get available items (quizzes or lessons) to attach
	 */
	public static function ajax_get_available_items() {
		check_ajax_referer( 'webtivus_admin_nonce', 'nonce' );

		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_send_json_error( array( 'message' => 'Unauthorized' ) );
		}

		$type      = isset( $_POST['type'] ) ? sanitize_text_field( wp_unslash( $_POST['type'] ) ) : 'webtivus_quiz';
		$course_id = isset( $_POST['course_id'] ) ? absint( $_POST['course_id'] ) : 0;

		if ( ! in_array( $type, array( 'webtivus_lesson', 'webtivus_quiz', 'webtivus_assignment' ), true ) ) {
			wp_send_json_error( array( 'message' => 'Invalid item type' ) );
		}

		$query_args = array(
			'post_type'      => $type,
			'post_status'    => array( 'publish', 'draft' ),
			'posts_per_page' => -1,
			'orderby'        => 'date',
			'order'          => 'DESC',
		);

		if ( ! current_user_can( 'manage_options' ) ) {
			$query_args['author'] = get_current_user_id();
		}

		$posts = get_posts( $query_args );

		$items = array();
		foreach ( $posts as $p ) {
			$assigned_course_id = get_post_meta( $p->ID, '_webtivus_course_id', true );
			$assigned_topic_id  = get_post_meta( $p->ID, '_webtivus_topic_id', true );
			$course_title       = $assigned_course_id ? get_the_title( $assigned_course_id ) : '';
			$questions_data     = ( 'webtivus_quiz' === $type ) ? get_post_meta( $p->ID, '_webtivus_quiz_questions_data', true ) : null;
			$q_count            = is_array( $questions_data ) ? count( $questions_data ) : 0;

			$items[] = array(
				'id'                   => $p->ID,
				'title'                => $p->post_title ? $p->post_title : '(Untitled #' . $p->ID . ')',
				'status'               => ucfirst( $p->post_status ),
				'assigned_course_id'   => $assigned_course_id ? absint( $assigned_course_id ) : 0,
				'assigned_course_name' => $course_title,
				'assigned_topic_id'    => $assigned_topic_id ? absint( $assigned_topic_id ) : 0,
				'questions_count'      => $q_count,
			);
		}

		wp_send_json_success( array( 'items' => $items ) );
	}

	/**
	 * Ajax: Attach existing item to topic
	 */
	public static function ajax_attach_existing_item() {
		check_ajax_referer( 'webtivus_admin_nonce', 'nonce' );

		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_send_json_error( array( 'message' => 'Unauthorized' ) );
		}

		$item_id   = isset( $_POST['item_id'] ) ? absint( $_POST['item_id'] ) : 0;
		$course_id = isset( $_POST['course_id'] ) ? absint( $_POST['course_id'] ) : 0;
		$topic_id  = isset( $_POST['topic_id'] ) ? absint( $_POST['topic_id'] ) : 0;

		if ( ! $item_id || ! $course_id || ! $topic_id ) {
			wp_send_json_error( array( 'message' => 'Missing required parameters' ) );
		}

		$course = get_post( $course_id );
		if ( ! $course || ( (int) $course->post_author !== get_current_user_id() && ! current_user_can( 'manage_options' ) ) ) {
			wp_send_json_error( array( 'message' => 'Unauthorized course access' ) );
		}

		$item = get_post( $item_id );
		if ( ! $item || ( (int) $item->post_author !== get_current_user_id() && ! current_user_can( 'manage_options' ) ) ) {
			wp_send_json_error( array( 'message' => 'Unauthorized item access' ) );
		}

		update_post_meta( $item_id, '_webtivus_course_id', $course_id );
		update_post_meta( $item_id, '_webtivus_topic_id', $topic_id );

		$type       = get_post_type( $item_id );
		$type_label = ( 'webtivus_quiz' === $type ) ? 'Quiz' : ( ( 'webtivus_assignment' === $type ) ? 'Assignment' : 'Lesson' );
		$icon       = ( 'webtivus_quiz' === $type ) ? 'dashicons-forms' : ( ( 'webtivus_assignment' === $type ) ? 'dashicons-clipboard' : 'dashicons-media-video' );

		wp_send_json_success(
			array(
				'item_id'    => $item_id,
				'title'      => get_the_title( $item_id ),
				'type'       => $type,
				'type_label' => $type_label,
				'icon'       => $icon,
				'edit_link'  => get_edit_post_link( $item_id, 'raw' ),
			)
		);
	}

	/**
	 * Ajax: Unlink item from topic (Detach without deleting)
	 */
	public static function ajax_unlink_curriculum_item() {
		check_ajax_referer( 'webtivus_admin_nonce', 'nonce' );

		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_send_json_error( array( 'message' => 'Unauthorized' ) );
		}

		$item_id = isset( $_POST['item_id'] ) ? absint( $_POST['item_id'] ) : 0;
		if ( ! $item_id ) {
			wp_send_json_error( array( 'message' => 'Invalid Item ID' ) );
		}

		$item = get_post( $item_id );
		if ( ! $item ) {
			wp_send_json_error( array( 'message' => 'Item not found' ) );
		}

		$course_id = get_post_meta( $item_id, '_webtivus_course_id', true );
		if ( $course_id ) {
			$course = get_post( $course_id );
			if ( ! $course || ( (int) $course->post_author !== get_current_user_id() && ! current_user_can( 'manage_options' ) ) ) {
				wp_send_json_error( array( 'message' => 'Unauthorized course access' ) );
			}
		} elseif ( (int) $item->post_author !== get_current_user_id() && ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => 'Unauthorized item access' ) );
		}

		delete_post_meta( $item_id, '_webtivus_course_id' );
		delete_post_meta( $item_id, '_webtivus_topic_id' );

		wp_send_json_success();
	}

	/**
	 * Ajax: Get topics for a given course ID
	 */
	public static function ajax_get_course_topics() {
		check_ajax_referer( 'webtivus_admin_nonce', 'nonce' );

		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_send_json_error( array( 'message' => 'Permission denied.' ) );
		}

		$course_id = isset( $_POST['course_id'] ) ? absint( $_POST['course_id'] ) : 0;
		if ( ! $course_id ) {
			wp_send_json_success( array( 'topics' => array() ) );
		}

		$course = get_post( $course_id );
		if ( ! $course || ( (int) $course->post_author !== get_current_user_id() && ! current_user_can( 'manage_options' ) ) ) {
			wp_send_json_error( array( 'message' => 'Unauthorized course access' ) );
		}

		global $wpdb;
		$table_topics = $wpdb->prefix . 'webtivus_topics';
		$topics = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT id, topic_name FROM {$table_topics} WHERE course_id = %d ORDER BY topic_order ASC, id ASC",
				$course_id
			),
			ARRAY_A
		);

		wp_send_json_success( array( 'topics' => $topics ?: array() ) );
	}

	/**
	 * Render Course & Topic Assignment Metabox (Used in Quiz, Lesson, Assignment sidebars)
	 */
	public static function render_course_topic_assignment_metabox( $post ) {
		$current_course_id = get_post_meta( $post->ID, '_webtivus_course_id', true );
		$current_topic_id  = get_post_meta( $post->ID, '_webtivus_topic_id', true );

		$courses = get_posts(
			array(
				'post_type'      => 'webtivus_course',
				'post_status'    => array( 'publish', 'draft' ),
				'posts_per_page' => -1,
				'orderby'        => 'title',
				'order'          => 'ASC',
			)
		);

		$topics = array();
		if ( $current_course_id ) {
			global $wpdb;
			$table_topics = $wpdb->prefix . 'webtivus_topics';
			$topics = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT id, topic_name FROM {$table_topics} WHERE course_id = %d ORDER BY topic_order ASC, id ASC",
					$current_course_id
				),
				ARRAY_A
			);
		}
		?>
		<div class="webtivus-meta-container">
			<p style="margin-top:0;">
				<label for="webtivus_assigned_course_id"><strong>Select Course:</strong></label><br>
				<select name="webtivus_assigned_course_id" id="webtivus_assigned_course_id" class="widefat" style="margin-top:4px;">
					<option value="0">-- None (Unassigned / Standalone) --</option>
					<?php foreach ( $courses as $c ) : ?>
						<option value="<?php echo esc_attr( $c->ID ); ?>" <?php selected( $current_course_id, $c->ID ); ?>>
							<?php echo esc_html( $c->post_title ); ?> (ID: <?php echo esc_html( $c->ID ); ?>)
						</option>
					<?php endforeach; ?>
				</select>
			</p>
			<p>
				<label for="webtivus_assigned_topic_id"><strong>Select Topic / Module:</strong></label><br>
				<select name="webtivus_assigned_topic_id" id="webtivus_assigned_topic_id" class="widefat" style="margin-top:4px;">
					<option value="0">-- None / Standalone --</option>
					<?php if ( ! empty( $topics ) ) : ?>
						<?php foreach ( $topics as $t ) : ?>
							<option value="<?php echo esc_attr( $t['id'] ); ?>" <?php selected( $current_topic_id, $t['id'] ); ?>>
								<?php echo esc_html( $t['topic_name'] ); ?>
							</option>
						<?php endforeach; ?>
					<?php endif; ?>
				</select>
			</p>
			<div style="font-size:12px; color:#64748b; line-height:1.4; margin-top:8px;">
				💡 <em>Choose which course and module this item will appear in for students.</em>
			</div>
		</div>
		<?php
	}
}

// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
