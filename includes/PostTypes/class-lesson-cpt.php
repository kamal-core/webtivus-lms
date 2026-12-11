<?php
/**
 * Webtivus LMS Lesson Custom Post Type
 *
 * @package WebtivusLMS\PostTypes
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Webtivus_LMS_Lesson_CPT {

	const POST_TYPE = 'webtivus_lesson';

	public static function register() {
		$labels = array(
			'name'          => _x( 'Lessons', 'Post type general name', 'webtivus-lms' ),
			'singular_name' => _x( 'Lesson', 'Post type singular name', 'webtivus-lms' ),
			'add_new'       => __( 'Add New Lesson', 'webtivus-lms' ),
			'add_new_item'  => __( 'Add New Lesson', 'webtivus-lms' ),
			'edit_item'     => __( 'Edit Lesson', 'webtivus-lms' ),
			'all_items'     => __( 'All Lessons', 'webtivus-lms' ),
		);

		$args = array(
			'labels'             => $labels,
			'public'             => true,
			'publicly_queryable' => true,
			'show_ui'            => true,
			'show_in_menu'       => 'edit.php?post_type=webtivus_course',
			'query_var'          => true,
			'rewrite'            => array( 'slug' => 'lessons', 'with_front' => false ),
			'capability_type'    => 'post',
			'hierarchical'       => false,
			'supports'           => array( 'title', 'editor', 'thumbnail', 'comments' ),
			'show_in_rest'       => false,
		);

		register_post_type( self::POST_TYPE, $args );

		add_action( 'add_meta_boxes', array( __CLASS__, 'add_lesson_meta_boxes' ) );
		add_action( 'save_post_' . self::POST_TYPE, array( __CLASS__, 'save_lesson_meta' ) );
	}

	public static function add_lesson_meta_boxes() {
		add_meta_box(
			'webtivus_lesson_details',
			__( '🎬 Lesson Media, Sandbox & Resources', 'webtivus-lms' ),
			array( __CLASS__, 'render_lesson_meta_box' ),
			self::POST_TYPE,
			'normal',
			'high'
		);

		add_meta_box(
			'webtivus_lesson_course_assignment',
			__( '📚 Assign to Course & Topic', 'webtivus-lms' ),
			array( 'Webtivus_LMS_Course_Builder', 'render_course_topic_assignment_metabox' ),
			self::POST_TYPE,
			'side',
			'default'
		);
	}

	public static function render_lesson_meta_box( $post ) {
		wp_nonce_field( 'webtivus_lesson_meta_nonce', 'webtivus_lesson_nonce' );

		$course_id     = get_post_meta( $post->ID, '_webtivus_course_id', true );
		$topic_id      = get_post_meta( $post->ID, '_webtivus_topic_id', true );
		$video_source  = get_post_meta( $post->ID, '_webtivus_lesson_video_source', true ) ?: 'youtube';
		$video_url     = get_post_meta( $post->ID, '_webtivus_lesson_video_url', true ) ?: '';
		$duration      = get_post_meta( $post->ID, '_webtivus_lesson_duration', true ) ?: '';
		$is_preview    = get_post_meta( $post->ID, '_webtivus_is_preview', true ) ?: 'no';
		$has_sandbox   = get_post_meta( $post->ID, '_webtivus_enable_code_playground', true ) ?: 'no';
		$sandbox_lang  = get_post_meta( $post->ID, '_webtivus_playground_lang', true ) ?: 'web';
		$init_code     = get_post_meta( $post->ID, '_webtivus_playground_init_code', true ) ?: '';
		?>
		<div class="webtivus-meta-container">
			<p>
				<label for="webtivus_lesson_video_source"><strong>Video Source:</strong></label><br>
				<select name="webtivus_lesson_video_source" id="webtivus_lesson_video_source" class="widefat">
					<option value="youtube" <?php selected( $video_source, 'youtube' ); ?>>YouTube</option>
					<option value="vimeo" <?php selected( $video_source, 'vimeo' ); ?>>Vimeo</option>
					<option value="external_url" <?php selected( $video_source, 'external_url' ); ?>>Direct MP4 / HLS Link</option>
					<option value="bunny_net" <?php selected( $video_source, 'bunny_net' ); ?>>Bunny.net Stream</option>
					<option value="cloudflare" <?php selected( $video_source, 'cloudflare' ); ?>>Cloudflare Stream</option>
					<option value="none" <?php selected( $video_source, 'none' ); ?>>No Video (Text / Reading Lesson)</option>
				</select>
			</p>
			<p>
				<label for="webtivus_lesson_video_url"><strong>Video URL / Video ID:</strong></label><br>
				<input type="text" class="widefat" name="webtivus_lesson_video_url" id="webtivus_lesson_video_url" value="<?php echo esc_attr( $video_url ); ?>" placeholder="https://youtube.com/watch?v=...">
			</p>
			<p>
				<label for="webtivus_lesson_duration"><strong>Lesson Duration (e.g., '14:20'):</strong></label><br>
				<input type="text" class="widefat" name="webtivus_lesson_duration" id="webtivus_lesson_duration" value="<?php echo esc_attr( $duration ); ?>">
			</p>
			<hr>
			<p>
				<label>
					<input type="checkbox" name="webtivus_is_preview" value="yes" <?php checked( $is_preview, 'yes' ); ?>>
					<strong>Enable Free Preview</strong> (Anyone can watch this lesson without enrolling)
				</label>
			</p>
			<hr>
			<p>
				<label>
					<input type="checkbox" name="webtivus_enable_code_playground" id="webtivus_enable_code_playground" value="yes" <?php checked( $has_sandbox, 'yes' ); ?>>
					<strong>✨ Enable Interactive Code Playground (Advanced Next-Gen Feature)</strong>
				</label>
			</p>
			<div id="sandbox-fields" style="<?php echo ( 'yes' === $has_sandbox ) ? '' : 'display:none;'; ?>">
				<p>
					<label for="webtivus_playground_lang"><strong>Sandbox Environment:</strong></label><br>
					<select name="webtivus_playground_lang" id="webtivus_playground_lang">
						<option value="web" <?php selected( $sandbox_lang, 'web' ); ?>>HTML / CSS / JavaScript</option>
						<option value="python" <?php selected( $sandbox_lang, 'python' ); ?>>Python (Client-side Pyodide)</option>
					</select>
				</p>
				<p>
					<label for="webtivus_playground_init_code"><strong>Initial Starter Code:</strong></label><br>
					<textarea name="webtivus_playground_init_code" id="webtivus_playground_init_code" rows="5" class="widefat" style="font-family: monospace;"><?php echo esc_textarea( $init_code ); ?></textarea>
				</p>
			</div>
		</div>
		<?php
	}

	public static function save_lesson_meta( $post_id ) {
		if ( ! isset( $_POST['webtivus_lesson_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['webtivus_lesson_nonce'] ) ), 'webtivus_lesson_meta_nonce' ) ) {
			return;
		}

		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$video_source = isset( $_POST['webtivus_lesson_video_source'] ) ? sanitize_text_field( wp_unslash( $_POST['webtivus_lesson_video_source'] ) ) : 'youtube';
		$video_url    = isset( $_POST['webtivus_lesson_video_url'] ) ? sanitize_text_field( wp_unslash( $_POST['webtivus_lesson_video_url'] ) ) : '';
		$duration     = isset( $_POST['webtivus_lesson_duration'] ) ? sanitize_text_field( wp_unslash( $_POST['webtivus_lesson_duration'] ) ) : '';
		$is_preview   = isset( $_POST['webtivus_is_preview'] ) ? 'yes' : 'no';
		$sandbox      = isset( $_POST['webtivus_enable_code_playground'] ) ? 'yes' : 'no';
		$sand_lang    = isset( $_POST['webtivus_playground_lang'] ) ? sanitize_key( wp_unslash( $_POST['webtivus_playground_lang'] ) ) : 'web';
		if ( ! in_array( $sand_lang, array( 'web', 'python' ), true ) ) {
			$sand_lang = 'web';
		}
		if ( isset( $_POST['webtivus_playground_init_code'] ) ) {
			$sand_code = ( 'python' === $sand_lang )
				? sanitize_textarea_field( wp_unslash( $_POST['webtivus_playground_init_code'] ) )
				: wp_kses( wp_unslash( $_POST['webtivus_playground_init_code'] ), self::get_playground_allowed_html() );
		} else {
			$sand_code = '';
		}

		update_post_meta( $post_id, '_webtivus_lesson_video_source', $video_source );
		update_post_meta( $post_id, '_webtivus_lesson_video_url', $video_url );
		update_post_meta( $post_id, '_webtivus_lesson_duration', $duration );
		update_post_meta( $post_id, '_webtivus_is_preview', $is_preview );
		update_post_meta( $post_id, '_webtivus_enable_code_playground', $sandbox );
		update_post_meta( $post_id, '_webtivus_playground_lang', $sand_lang );
		update_post_meta( $post_id, '_webtivus_playground_init_code', $sand_code );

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
	 * Allowed safe HTML tags and attributes for saved Code Playground starter snippets.
	 * Scripts, iframes, and inline event handlers are stripped on save; learners write
	 * runtime JS only inside the browser session's sandboxed iframe.
	 *
	 * @return array
	 */
	public static function get_playground_allowed_html() {
		$common = array(
			'id'    => true,
			'class' => true,
			'style' => true,
			'title' => true,
		);

		return array(
			'div'        => $common,
			'span'       => $common,
			'p'          => $common,
			'section'    => $common,
			'header'     => $common,
			'footer'     => $common,
			'main'       => $common,
			'article'    => $common,
			'aside'      => $common,
			'nav'        => $common,
			'h1'         => $common,
			'h2'         => $common,
			'h3'         => $common,
			'h4'         => $common,
			'h5'         => $common,
			'h6'         => $common,
			'ul'         => $common,
			'ol'         => $common,
			'li'         => $common,
			'pre'        => $common,
			'code'       => $common,
			'blockquote' => $common,
			'strong'     => $common,
			'em'         => $common,
			'b'          => $common,
			'i'          => $common,
			'u'          => $common,
			'br'         => array(),
			'hr'         => $common,
			'style'      => array( 'type' => true ),
			'a'          => array_merge(
				$common,
				array(
					'href'   => true,
					'target' => true,
					'rel'    => true,
				)
			),
			'img'        => array_merge(
				$common,
				array(
					'src'    => true,
					'alt'    => true,
					'width'  => true,
					'height' => true,
				)
			),
			'button'     => array_merge( $common, array( 'type' => true ) ),
			'input'      => array_merge(
				$common,
				array(
					'type'        => true,
					'name'        => true,
					'value'       => true,
					'placeholder' => true,
				)
			),
			'label'      => array_merge( $common, array( 'for' => true ) ),
			'form'       => $common,
			'table'      => $common,
			'thead'      => $common,
			'tbody'      => $common,
			'tr'         => $common,
			'th'         => $common,
			'td'         => $common,
		);
	}
}
