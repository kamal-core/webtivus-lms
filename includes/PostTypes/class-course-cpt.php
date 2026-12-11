<?php
/**
 * Webtivus LMS Course Custom Post Type
 *
 * @package WebtivusLMS\PostTypes
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Webtivus_LMS_Course_CPT {

	const POST_TYPE = 'webtivus_course';

	/**
	 * Register Course Post Type & Taxonomies.
	 */
	public static function register() {
		// Register Taxonomies first
		self::register_taxonomies();

		$labels = array(
			'name'                  => _x( 'Courses', 'Post type general name', 'webtivus-lms' ),
			'singular_name'         => _x( 'Course', 'Post type singular name', 'webtivus-lms' ),
			'menu_name'             => _x( 'Webtivus LMS', 'Admin Menu text', 'webtivus-lms' ),
			'name_admin_bar'        => _x( 'Course', 'Add New on Toolbar', 'webtivus-lms' ),
			'add_new'               => __( 'Add New Course', 'webtivus-lms' ),
			'add_new_item'          => __( 'Add New Course', 'webtivus-lms' ),
			'new_item'              => __( 'New Course', 'webtivus-lms' ),
			'edit_item'             => __( 'Edit Course', 'webtivus-lms' ),
			'view_item'             => __( 'View Course', 'webtivus-lms' ),
			'all_items'             => __( 'All Courses', 'webtivus-lms' ),
			'search_items'          => __( 'Search Courses', 'webtivus-lms' ),
			'parent_item_colon'     => __( 'Parent Courses:', 'webtivus-lms' ),
			'not_found'             => __( 'No courses found.', 'webtivus-lms' ),
			'not_found_in_trash'    => __( 'No courses found in Trash.', 'webtivus-lms' ),
		);

		$args = array(
			'labels'             => $labels,
			'public'             => true,
			'publicly_queryable' => true,
			'show_ui'            => true,
			'show_in_menu'       => true,
			'query_var'          => true,
			'rewrite'            => array( 'slug' => 'courses', 'with_front' => false ),
			'capability_type'    => 'post',
			'has_archive'        => 'courses',
			'hierarchical'       => false,
			'menu_position'      => 5,
			'menu_icon'          => 'dashicons-welcome-learn-more',
			'supports'           => array( 'title', 'editor', 'author', 'thumbnail', 'excerpt', 'comments' ),
			'show_in_rest'       => false,
		);

		register_post_type( self::POST_TYPE, $args );

		// Register Meta Boxes
		add_action( 'add_meta_boxes', array( __CLASS__, 'add_course_meta_boxes' ) );
		add_action( 'save_post_' . self::POST_TYPE, array( __CLASS__, 'save_course_meta' ) );
	}

	/**
	 * Register Course Categories and Tags
	 */
	private static function register_taxonomies() {
		// Course Category
		register_taxonomy(
			'webtivus_course_category',
			self::POST_TYPE,
			array(
				'labels' => array(
					'name'          => __( 'Course Categories', 'webtivus-lms' ),
					'singular_name' => __( 'Course Category', 'webtivus-lms' ),
				),
				'hierarchical'      => true,
				'show_ui'           => true,
				'show_admin_column' => true,
				'query_var'         => true,
				'rewrite'           => array( 'slug' => 'course-category' ),
				'show_in_rest'      => false,
			)
		);

		// Course Difficulty Level
		register_taxonomy(
			'webtivus_course_level',
			self::POST_TYPE,
			array(
				'labels' => array(
					'name'          => __( 'Course Levels', 'webtivus-lms' ),
					'singular_name' => __( 'Course Level', 'webtivus-lms' ),
				),
				'hierarchical'      => false,
				'show_ui'           => true,
				'show_admin_column' => true,
				'query_var'         => true,
				'rewrite'           => array( 'slug' => 'course-level' ),
				'show_in_rest'      => false,
			)
		);
	}

	/**
	 * Add Course Configuration Meta Box.
	 */
	public static function add_course_meta_boxes() {
		add_meta_box(
			'webtivus_course_settings',
			__( '🎓 Webtivus Course Settings & Configuration', 'webtivus-lms' ),
			array( __CLASS__, 'render_course_settings_box' ),
			self::POST_TYPE,
			'normal',
			'high'
		);

		add_meta_box(
			'webtivus_course_curriculum_box',
			__( '📚 Course Curriculum Builder (Topics & Lessons)', 'webtivus-lms' ),
			array( __CLASS__, 'render_curriculum_box' ),
			self::POST_TYPE,
			'normal',
			'high'
		);
	}

	/**
	 * Render Course Settings Tabs
	 */
	public static function render_course_settings_box( $post ) {
		wp_nonce_field( 'webtivus_course_meta_nonce', 'webtivus_course_nonce' );

		$price_type    = get_post_meta( $post->ID, '_webtivus_price_type', true ) ?: 'free';
		$regular_price = get_post_meta( $post->ID, '_webtivus_regular_price', true );
		$sale_price    = get_post_meta( $post->ID, '_webtivus_sale_price', true );
		$duration      = get_post_meta( $post->ID, '_webtivus_course_duration', true ) ?: '';
		$max_students  = get_post_meta( $post->ID, '_webtivus_max_students', true ) ?: '0';
		$video_source  = get_post_meta( $post->ID, '_webtivus_intro_video_source', true ) ?: 'youtube';
		$video_url     = get_post_meta( $post->ID, '_webtivus_intro_video_url', true ) ?: '';
		$outcomes      = get_post_meta( $post->ID, '_webtivus_learning_outcomes', true ) ?: '';
		$requirements  = get_post_meta( $post->ID, '_webtivus_requirements', true ) ?: '';
		$target_aud    = get_post_meta( $post->ID, '_webtivus_target_audience', true ) ?: '';
		$drip_enabled  = get_post_meta( $post->ID, '_webtivus_drip_enabled', true ) ?: 'no';
		$enable_cert   = get_post_meta( $post->ID, '_webtivus_enable_certificate', true );
		if ( '' === $enable_cert ) {
			$enable_cert = 'yes';
		}
		?>
		<div class="webtivus-meta-container">
			<div class="webtivus-tabs-nav">
				<button type="button" class="webtivus-tab-btn active" data-tab="tab-pricing">💰 Pricing & Access</button>
				<button type="button" class="webtivus-tab-btn" data-tab="tab-video">🎥 Intro Video</button>
				<button type="button" class="webtivus-tab-btn" data-tab="tab-details">📝 Course Details</button>
				<button type="button" class="webtivus-tab-btn" data-tab="tab-drip">⏳ Content Drip</button>
			</div>

			<div class="webtivus-tab-content active" id="tab-pricing">
				<p>
					<label><strong>Course Access Type:</strong></label><br>
					<label><input type="radio" name="webtivus_price_type" value="free" <?php checked( $price_type, 'free' ); ?>> Free</label> &nbsp;&nbsp;
					<label><input type="radio" name="webtivus_price_type" value="paid" <?php checked( $price_type, 'paid' ); ?>> Paid</label>
				</p>
				<div id="pricing-fields" style="<?php echo ( 'paid' === $price_type ) ? '' : 'display:none;'; ?>">
					<p>
						<label for="webtivus_regular_price"><strong>Regular Price ($):</strong></label><br>
						<input type="number" step="0.01" class="widefat" name="webtivus_regular_price" id="webtivus_regular_price" value="<?php echo esc_attr( $regular_price ); ?>">
					</p>
					<p>
						<label for="webtivus_sale_price"><strong>Sale Price ($):</strong></label><br>
						<input type="number" step="0.01" class="widefat" name="webtivus_sale_price" id="webtivus_sale_price" value="<?php echo esc_attr( $sale_price ); ?>">
					</p>
				</div>
				<p>
					<label for="webtivus_max_students"><strong>Max Students Limit (0 for unlimited):</strong></label><br>
					<input type="number" name="webtivus_max_students" id="webtivus_max_students" value="<?php echo esc_attr( $max_students ); ?>" class="small-text">
				</p>
				<p style="margin-top:20px; padding-top:15px; border-top:1px solid #e2e8f0;">
					<label for="webtivus_enable_certificate">
						<input type="checkbox" name="webtivus_enable_certificate" id="webtivus_enable_certificate" value="yes" <?php checked( $enable_cert, 'yes' ); ?>>
						<strong><?php esc_html_e( 'Enable Certificate of Completion for this course', 'webtivus-lms' ); ?></strong>
					</label><br>
					<span class="description"><?php esc_html_e( 'When enabled, students who complete 100% of this course earn a verifiable certificate.', 'webtivus-lms' ); ?></span>
				</p>
			</div>

			<div class="webtivus-tab-content" id="tab-video" style="display:none;">
				<p>
					<label for="webtivus_intro_video_source"><strong>Video Source:</strong></label><br>
					<select name="webtivus_intro_video_source" id="webtivus_intro_video_source" class="widefat">
						<option value="youtube" <?php selected( $video_source, 'youtube' ); ?>>YouTube</option>
						<option value="vimeo" <?php selected( $video_source, 'vimeo' ); ?>>Vimeo</option>
						<option value="external_url" <?php selected( $video_source, 'external_url' ); ?>>Direct MP4 / HLS Link</option>
						<option value="bunny_net" <?php selected( $video_source, 'bunny_net' ); ?>>Bunny.net Stream</option>
						<option value="cloudflare" <?php selected( $video_source, 'cloudflare' ); ?>>Cloudflare Stream</option>
					</select>
				</p>
				<p>
					<label for="webtivus_intro_video_url"><strong>Intro Video URL / Stream ID:</strong></label><br>
					<input type="text" class="widefat" name="webtivus_intro_video_url" id="webtivus_intro_video_url" value="<?php echo esc_attr( $video_url ); ?>" placeholder="https://youtube.com/watch?v=...">
				</p>
			</div>

			<div class="webtivus-tab-content" id="tab-details" style="display:none;">
				<p>
					<label for="webtivus_course_duration"><strong>Total Course Duration (e.g. '12 hours 30 mins'):</strong></label><br>
					<input type="text" class="widefat" name="webtivus_course_duration" id="webtivus_course_duration" value="<?php echo esc_attr( $duration ); ?>">
				</p>
				<p>
					<label for="webtivus_learning_outcomes"><strong>What Will Students Learn? (One per line):</strong></label><br>
					<textarea class="widefat" rows="4" name="webtivus_learning_outcomes" id="webtivus_learning_outcomes"><?php echo esc_textarea( $outcomes ); ?></textarea>
				</p>
				<p>
					<label for="webtivus_requirements"><strong>Requirements / Prerequisites (One per line):</strong></label><br>
					<textarea class="widefat" rows="3" name="webtivus_requirements" id="webtivus_requirements"><?php echo esc_textarea( $requirements ); ?></textarea>
				</p>
				<p>
					<label for="webtivus_target_audience"><strong>Target Audience:</strong></label><br>
					<textarea class="widefat" rows="2" name="webtivus_target_audience" id="webtivus_target_audience"><?php echo esc_textarea( $target_aud ); ?></textarea>
				</p>
			</div>

			<div class="webtivus-tab-content" id="tab-drip" style="display:none;">
				<p>
					<label>
						<input type="checkbox" name="webtivus_drip_enabled" value="yes" <?php checked( $drip_enabled, 'yes' ); ?>>
						<strong>Enable Content Drip for this Course</strong>
					</label>
				</p>
				<p class="description">Control when lessons unlock (e.g., sequentially after completing the previous lesson, or X days after student enrollment).</p>
			</div>
		</div>
		<?php
	}

	/**
	 * Render Curriculum Box
	 */
	public static function render_curriculum_box( $post ) {
		$course_id = $post->ID;
		$topics    = Webtivus_LMS_Course_Builder::get_course_curriculum( $course_id );
		?>
		<div id="webtivus-curriculum-app" data-course-id="<?php echo esc_attr( $course_id ); ?>">
			<div class="webtivus-curriculum-header">
				<button type="button" class="button button-primary" id="btn-add-topic">➕ Add New Topic</button>
				<button type="button" class="button button-secondary" id="btn-ai-generate-curriculum">✨ AI Auto-Generate Curriculum</button>
			</div>
			<div class="webtivus-topics-wrapper" id="webtivus-topics-list">
				<?php if ( empty( $topics ) ) : ?>
					<div class="webtivus-empty-topics" id="no-topics-placeholder">
						<p>No topics created yet. Click <strong>"Add New Topic"</strong> or use <strong>"AI Auto-Generate Curriculum"</strong> to instantly build your course structure!</p>
					</div>
				<?php else : ?>
					<?php foreach ( $topics as $topic ) : ?>
						<?php Webtivus_LMS_Course_Builder::render_single_topic_html( $topic ); ?>
					<?php endforeach; ?>
				<?php endif; ?>
			</div>

			<!-- Attach Existing Published Quiz Modal -->
			<div id="webtivus-attach-modal" class="webtivus-modal-overlay" style="display:none;">
				<div class="webtivus-modal-dialog">
					<div class="webtivus-modal-header">
						<h3>📎 Attach Existing Published Quiz</h3>
						<button type="button" class="webtivus-modal-close-btn">&times;</button>
					</div>
					<div class="webtivus-modal-body">
						<p style="margin-top:0; color:#64748b; font-size:13px;">
							Select an existing quiz that was published previously. It will be assigned to this topic in your course.
						</p>
						<div id="webtivus-attach-loading" style="text-align:center; padding:20px; color:#64748b;">
							<span class="spinner is-active" style="float:none; margin:0 6px 0 0;"></span> Loading available quizzes...
						</div>
						<div id="webtivus-attach-form" style="display:none;">
							<p>
								<label for="webtivus-select-existing-item" style="font-weight:600; font-size:13px; display:block; margin-bottom:6px;">Choose Quiz:</label>
								<select id="webtivus-select-existing-item" class="widefat" style="height:38px; font-size:13px;"></select>
							</p>
							<div style="display:flex; justify-content:flex-end; gap:8px; margin-top:20px;">
								<button type="button" class="button webtivus-modal-close-btn">Cancel</button>
								<button type="button" class="button button-primary" id="btn-confirm-attach-item">📎 Attach to Topic</button>
							</div>
						</div>
						<div id="webtivus-attach-empty" style="display:none; text-align:center; padding:20px; color:#64748b;">
							<p style="font-size:14px; margin-bottom:12px;">No quizzes found to attach.</p>
							<a href="<?php echo esc_url( admin_url( 'post-new.php?post_type=webtivus_quiz' ) ); ?>" target="_blank" class="button button-secondary">➕ Create a New Quiz First</a>
						</div>
					</div>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Save Course Meta
	 */
	public static function save_course_meta( $post_id ) {
		if ( ! isset( $_POST['webtivus_course_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['webtivus_course_nonce'] ) ), 'webtivus_course_meta_nonce' ) ) {
			return;
		}

		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$fields = array(
			'webtivus_price_type'          => 'sanitize_text_field',
			'webtivus_regular_price'       => 'sanitize_text_field',
			'webtivus_sale_price'          => 'sanitize_text_field',
			'webtivus_course_duration'     => 'sanitize_text_field',
			'webtivus_max_students'        => 'absint',
			'webtivus_intro_video_source'  => 'sanitize_text_field',
			'webtivus_intro_video_url'     => 'esc_url_raw',
			'webtivus_learning_outcomes'   => 'sanitize_textarea_field',
			'webtivus_requirements'        => 'sanitize_textarea_field',
			'webtivus_target_audience'     => 'sanitize_textarea_field',
			'webtivus_drip_enabled'        => 'sanitize_text_field',
		);

		foreach ( $fields as $field => $sanitizer ) {
			if ( isset( $_POST[ $field ] ) ) {
				if ( 'esc_url_raw' === $sanitizer ) {
					$val = esc_url_raw( wp_unslash( $_POST[ $field ] ) );
				} elseif ( 'sanitize_textarea_field' === $sanitizer ) {
					$val = sanitize_textarea_field( wp_unslash( $_POST[ $field ] ) );
				} elseif ( 'absint' === $sanitizer ) {
					$val = absint( wp_unslash( $_POST[ $field ] ) );
				} else {
					$val = sanitize_text_field( wp_unslash( $_POST[ $field ] ) );
				}
				update_post_meta( $post_id, '_' . $field, $val );
			} else {
				if ( 'webtivus_drip_enabled' === $field ) {
					update_post_meta( $post_id, '_' . $field, 'no' );
				}
			}
		}

		$enable_cert_val = isset( $_POST['webtivus_enable_certificate'] ) ? 'yes' : 'no';
		update_post_meta( $post_id, '_webtivus_enable_certificate', $enable_cert_val );
	}
}
