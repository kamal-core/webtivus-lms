<?php
/**
 * Webtivus LMS Certificate Custom Post Type & Template Designer
 *
 * @package WebtivusLMS\PostTypes
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Webtivus_LMS_Certificate_CPT {

	const POST_TYPE = 'webtivus_cert';

	public static function register() {
		$labels = array(
			'name'          => _x( 'Certificates', 'Post type general name', 'webtivus-lms' ),
			'singular_name' => _x( 'Certificate Template', 'Post type singular name', 'webtivus-lms' ),
			'add_new'       => __( 'Add Certificate Template', 'webtivus-lms' ),
			'add_new_item'  => __( 'Add New Certificate Template', 'webtivus-lms' ),
			'edit_item'     => __( 'Edit Certificate Template', 'webtivus-lms' ),
			'all_items'     => __( 'Certificate Templates', 'webtivus-lms' ),
		);

		$args = array(
			'labels'             => $labels,
			'public'             => false,
			'publicly_queryable' => false,
			'show_ui'            => true,
			'show_in_menu'       => 'edit.php?post_type=webtivus_course',
			'query_var'          => false,
			'capability_type'    => 'post',
			'hierarchical'       => false,
			'supports'           => array( 'title' ),
			'show_in_rest'       => false,
		);

		register_post_type( self::POST_TYPE, $args );

		add_action( 'add_meta_boxes', array( __CLASS__, 'add_certificate_meta_boxes' ) );
		add_action( 'save_post_' . self::POST_TYPE, array( __CLASS__, 'save_certificate_meta' ) );
	}

	public static function add_certificate_meta_boxes() {
		add_meta_box(
			'webtivus_cert_designer',
			__( '🎨 Certificate Layout & Dynamic Tokens', 'webtivus-lms' ),
			array( __CLASS__, 'render_certificate_meta_box' ),
			self::POST_TYPE,
			'normal',
			'high'
		);
	}

	public static function render_certificate_meta_box( $post ) {
		wp_nonce_field( 'webtivus_cert_meta_nonce', 'webtivus_cert_nonce' );

		$title_text    = get_post_meta( $post->ID, '_webtivus_cert_title', true ) ?: 'Certificate of Completion';
		$subtitle_text = get_post_meta( $post->ID, '_webtivus_cert_subtitle', true ) ?: 'This is proudly presented to';
		$body_text     = get_post_meta( $post->ID, '_webtivus_cert_body', true ) ?: 'for successfully completing the comprehensive course requirements for {course_title} on {completion_date}.';
		$sig_title     = get_post_meta( $post->ID, '_webtivus_cert_sig_title', true ) ?: 'Lead Instructor';
		$sig_name      = get_post_meta( $post->ID, '_webtivus_cert_sig_name', true ) ?: '{instructor_name}';
		$show_qr       = get_post_meta( $post->ID, '_webtivus_cert_show_qr', true ) ?: 'yes';
		?>
		<div class="webtivus-meta-container">
			<div style="background: #eff6ff; border: 1px solid #bfdbfe; padding: 12px; border-radius: 6px; margin-bottom: 20px;">
				<strong>💡 Dynamic Tokens Available:</strong><br>
				<code>{student_name}</code>, <code>{course_title}</code>, <code>{completion_date}</code>, <code>{instructor_name}</code>, <code>{certificate_id}</code>
			</div>

			<p>
				<label for="webtivus_cert_title"><strong>Main Certificate Heading:</strong></label><br>
				<input type="text" name="webtivus_cert_title" id="webtivus_cert_title" value="<?php echo esc_attr( $title_text ); ?>" class="widefat">
			</p>
			<p>
				<label for="webtivus_cert_subtitle"><strong>Sub-heading Text:</strong></label><br>
				<input type="text" name="webtivus_cert_subtitle" id="webtivus_cert_subtitle" value="<?php echo esc_attr( $subtitle_text ); ?>" class="widefat">
			</p>
			<p>
				<label for="webtivus_cert_body"><strong>Certificate Body Description:</strong></label><br>
				<textarea name="webtivus_cert_body" id="webtivus_cert_body" rows="3" class="widefat"><?php echo esc_textarea( $body_text ); ?></textarea>
			</p>
			<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
				<p>
					<label for="webtivus_cert_sig_name"><strong>Signatory Name:</strong></label><br>
					<input type="text" name="webtivus_cert_sig_name" id="webtivus_cert_sig_name" value="<?php echo esc_attr( $sig_name ); ?>" class="widefat">
				</p>
				<p>
					<label for="webtivus_cert_sig_title"><strong>Signatory Title:</strong></label><br>
					<input type="text" name="webtivus_cert_sig_title" id="webtivus_cert_sig_title" value="<?php echo esc_attr( $sig_title ); ?>" class="widefat">
				</p>
			</div>
			<p>
				<label>
					<input type="checkbox" name="webtivus_cert_show_qr" value="yes" <?php checked( $show_qr, 'yes' ); ?>>
					<strong><?php esc_html_e( 'Include Public Verification Hash', 'webtivus-lms' ); ?></strong> (<?php esc_html_e( 'Displays a unique verification ID and public link to verify certificate authenticity online', 'webtivus-lms' ); ?>)
				</label>
			</p>
		</div>
		<?php
	}

	public static function save_certificate_meta( $post_id ) {
		if ( ! isset( $_POST['webtivus_cert_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['webtivus_cert_nonce'] ) ), 'webtivus_cert_meta_nonce' ) ) {
			return;
		}

		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$title    = isset( $_POST['webtivus_cert_title'] ) ? sanitize_text_field( wp_unslash( $_POST['webtivus_cert_title'] ) ) : '';
		$sub      = isset( $_POST['webtivus_cert_subtitle'] ) ? sanitize_text_field( wp_unslash( $_POST['webtivus_cert_subtitle'] ) ) : '';
		$body     = isset( $_POST['webtivus_cert_body'] ) ? sanitize_textarea_field( wp_unslash( $_POST['webtivus_cert_body'] ) ) : '';
		$sig_name = isset( $_POST['webtivus_cert_sig_name'] ) ? sanitize_text_field( wp_unslash( $_POST['webtivus_cert_sig_name'] ) ) : '';
		$sig_title= isset( $_POST['webtivus_cert_sig_title'] ) ? sanitize_text_field( wp_unslash( $_POST['webtivus_cert_sig_title'] ) ) : '';
		$show_qr  = isset( $_POST['webtivus_cert_show_qr'] ) ? 'yes' : 'no';

		update_post_meta( $post_id, '_webtivus_cert_title', $title );
		update_post_meta( $post_id, '_webtivus_cert_subtitle', $sub );
		update_post_meta( $post_id, '_webtivus_cert_body', $body );
		update_post_meta( $post_id, '_webtivus_cert_sig_name', $sig_name );
		update_post_meta( $post_id, '_webtivus_cert_sig_title', $sig_title );
		update_post_meta( $post_id, '_webtivus_cert_show_qr', $show_qr );
	}
}
