<?php
/**
 * Webtivus LMS Assignment Custom Post Type
 *
 * @package WebtivusLMS\PostTypes
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Webtivus_LMS_Assignment_CPT {

	const POST_TYPE = 'webtivus_assignment';

	public static function register() {
		$labels = array(
			'name'          => _x( 'Assignments', 'Post type general name', 'webtivus-lms' ),
			'singular_name' => _x( 'Assignment', 'Post type singular name', 'webtivus-lms' ),
			'add_new'       => __( 'Add New Assignment', 'webtivus-lms' ),
			'add_new_item'  => __( 'Add New Assignment', 'webtivus-lms' ),
			'edit_item'     => __( 'Edit Assignment', 'webtivus-lms' ),
			'all_items'     => __( 'All Assignments', 'webtivus-lms' ),
		);

		$args = array(
			'labels'             => $labels,
			'public'             => true,
			'publicly_queryable' => true,
			'show_ui'            => true,
			'show_in_menu'       => 'edit.php?post_type=webtivus_course',
			'query_var'          => true,
			'rewrite'            => array( 'slug' => 'assignments', 'with_front' => false ),
			'capability_type'    => 'post',
			'hierarchical'       => false,
			'supports'           => array( 'title', 'editor' ),
			'show_in_rest'       => false,
		);

		register_post_type( self::POST_TYPE, $args );

		add_action( 'add_meta_boxes', array( __CLASS__, 'add_assignment_meta_boxes' ) );
		add_action( 'save_post_' . self::POST_TYPE, array( __CLASS__, 'save_assignment_meta' ) );
	}

	public static function add_assignment_meta_boxes() {
		add_meta_box(
			'webtivus_assignment_settings',
			__( '📋 Assignment Settings & Criteria', 'webtivus-lms' ),
			array( __CLASS__, 'render_assignment_meta_box' ),
			self::POST_TYPE,
			'normal',
			'high'
		);

		add_meta_box(
			'webtivus_assignment_course_assignment',
			__( '📚 Assign to Course & Topic', 'webtivus-lms' ),
			array( 'Webtivus_LMS_Course_Builder', 'render_course_topic_assignment_metabox' ),
			self::POST_TYPE,
			'side',
			'default'
		);
	}

	public static function render_assignment_meta_box( $post ) {
		wp_nonce_field( 'webtivus_assignment_meta_nonce', 'webtivus_assignment_nonce' );

		$total_points   = get_post_meta( $post->ID, '_webtivus_assignment_total_points', true ) ?: '100';
		$pass_points    = get_post_meta( $post->ID, '_webtivus_assignment_pass_points', true ) ?: '50';
		$time_duration  = get_post_meta( $post->ID, '_webtivus_assignment_duration_days', true ) ?: '7';
		$allowed_files  = get_post_meta( $post->ID, '_webtivus_assignment_allowed_files', true ) ?: 'pdf, zip, docx, png, jpg';
		$max_size_mb    = get_post_meta( $post->ID, '_webtivus_assignment_max_size_mb', true ) ?: '10';
		?>
		<div class="webtivus-meta-container">
			<p>
				<label for="webtivus_assignment_total_points"><strong>Total Available Points:</strong></label><br>
				<input type="number" name="webtivus_assignment_total_points" id="webtivus_assignment_total_points" value="<?php echo esc_attr( $total_points ); ?>" class="regular-text">
			</p>
			<p>
				<label for="webtivus_assignment_pass_points"><strong>Minimum Passing Points:</strong></label><br>
				<input type="number" name="webtivus_assignment_pass_points" id="webtivus_assignment_pass_points" value="<?php echo esc_attr( $pass_points ); ?>" class="regular-text">
			</p>
			<p>
				<label for="webtivus_assignment_duration_days"><strong>Deadline Duration (in Days, 0 for no deadline):</strong></label><br>
				<input type="number" name="webtivus_assignment_duration_days" id="webtivus_assignment_duration_days" value="<?php echo esc_attr( $time_duration ); ?>" class="regular-text">
			</p>
			<p>
				<label for="webtivus_assignment_allowed_files"><strong>Allowed File Extensions (Comma separated):</strong></label><br>
				<input type="text" name="webtivus_assignment_allowed_files" id="webtivus_assignment_allowed_files" value="<?php echo esc_attr( $allowed_files ); ?>" class="widefat">
			</p>
			<p>
				<label for="webtivus_assignment_max_size_mb"><strong>Max File Upload Size (in MB):</strong></label><br>
				<input type="number" name="webtivus_assignment_max_size_mb" id="webtivus_assignment_max_size_mb" value="<?php echo esc_attr( $max_size_mb ); ?>" class="small-text">
			</p>
		</div>
		<?php
	}

	public static function save_assignment_meta( $post_id ) {
		if ( ! isset( $_POST['webtivus_assignment_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['webtivus_assignment_nonce'] ) ), 'webtivus_assignment_meta_nonce' ) ) {
			return;
		}

		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$total_points  = isset( $_POST['webtivus_assignment_total_points'] ) ? floatval( sanitize_text_field( wp_unslash( $_POST['webtivus_assignment_total_points'] ) ) ) : 100;
		$pass_points   = isset( $_POST['webtivus_assignment_pass_points'] ) ? floatval( sanitize_text_field( wp_unslash( $_POST['webtivus_assignment_pass_points'] ) ) ) : 50;
		$duration_days = isset( $_POST['webtivus_assignment_duration_days'] ) ? absint( wp_unslash( $_POST['webtivus_assignment_duration_days'] ) ) : 7;
		$allowed_files = isset( $_POST['webtivus_assignment_allowed_files'] ) ? sanitize_text_field( wp_unslash( $_POST['webtivus_assignment_allowed_files'] ) ) : 'pdf, zip';
		$max_size_mb   = isset( $_POST['webtivus_assignment_max_size_mb'] ) ? absint( $_POST['webtivus_assignment_max_size_mb'] ) : 10;

		update_post_meta( $post_id, '_webtivus_assignment_total_points', $total_points );
		update_post_meta( $post_id, '_webtivus_assignment_pass_points', $pass_points );
		update_post_meta( $post_id, '_webtivus_assignment_duration_days', $duration_days );
		update_post_meta( $post_id, '_webtivus_assignment_allowed_files', $allowed_files );
		update_post_meta( $post_id, '_webtivus_assignment_max_size_mb', $max_size_mb );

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
}
