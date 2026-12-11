<?php
/**
 * Public Certificate Verification View
 *
 * @package WebtivusLMS\Templates
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public certificate verification hash lookup.
$webtivus_hash = isset( $_GET['webtivus_cert_hash'] ) ? sanitize_text_field( wp_unslash( $_GET['webtivus_cert_hash'] ) ) : '';
$webtivus_cert = Webtivus_LMS_Certificate_Engine::get_certificate_by_hash( $webtivus_hash );

if ( ! $webtivus_cert ) {
	wp_die( 'Invalid or unverified certificate ID.', 'Certificate Verification Error', array( 'response' => 404 ) );
}

$webtivus_user         = get_userdata( $webtivus_cert->user_id );
$webtivus_student_name = $webtivus_user ? $webtivus_user->display_name : 'Valued Student';
$webtivus_course       = get_post( $webtivus_cert->course_id );
$webtivus_course_name  = $webtivus_course ? $webtivus_course->post_title : 'Online Course';
$webtivus_issued_date  = date_i18n( get_option( 'date_format' ), strtotime( $webtivus_cert->issued_at ) );
$webtivus_instructor   = $webtivus_course ? get_the_author_meta( 'display_name', $webtivus_course->post_author ) : 'Lead Instructor';
$webtivus_cert_css_v = file_exists( WEBTIVUS_LMS_PATH . 'assets/css/certificate.css' ) ? filemtime( WEBTIVUS_LMS_PATH . 'assets/css/certificate.css' ) : WEBTIVUS_LMS_VERSION;
$webtivus_cert_js_v  = file_exists( WEBTIVUS_LMS_PATH . 'assets/js/certificate.js' ) ? filemtime( WEBTIVUS_LMS_PATH . 'assets/js/certificate.js' ) : WEBTIVUS_LMS_VERSION;

wp_enqueue_style( 'webtivus-certificate', WEBTIVUS_LMS_URL . 'assets/css/certificate.css', array(), $webtivus_cert_css_v );
wp_enqueue_script( 'webtivus-certificate', WEBTIVUS_LMS_URL . 'assets/js/certificate.js', array(), $webtivus_cert_js_v, true );
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<title><?php echo esc_html( sprintf( /* translators: %s: student name */ __( 'Certificate of Completion - %s', 'webtivus-lms' ), $webtivus_student_name ) ); ?></title>
	<?php wp_print_styles( 'webtivus-certificate' ); ?>
</head>
<body>

<div class="webtivus-cert-container">
	<div class="webtivus-cert-header"><?php esc_html_e( 'Webtivus Verified Certificate', 'webtivus-lms' ); ?></div>
	<h1 class="webtivus-cert-title"><?php esc_html_e( 'Certificate of Completion', 'webtivus-lms' ); ?></h1>
	<div class="webtivus-cert-subtitle"><?php esc_html_e( 'This certificate is proudly awarded to', 'webtivus-lms' ); ?></div>
	
	<div class="webtivus-cert-recipient"><?php echo esc_html( $webtivus_student_name ); ?></div>
	
	<div class="webtivus-cert-body">
		<?php esc_html_e( 'for successfully completing all curriculum modules, assessments, and examination requirements for', 'webtivus-lms' ); ?>
		<br><strong><?php echo esc_html( $webtivus_course_name ); ?></strong>.
	</div>

	<div class="webtivus-cert-footer">
		<div class="webtivus-cert-signature">
			<div class="webtivus-cert-sig-line"></div>
			<strong><?php echo esc_html( $webtivus_instructor ); ?></strong><br>
			<small><?php esc_html_e( 'Course Instructor', 'webtivus-lms' ); ?></small>
		</div>

		<div class="webtivus-cert-verification">
			<strong><?php esc_html_e( 'Issue Date:', 'webtivus-lms' ); ?></strong> <?php echo esc_html( $webtivus_issued_date ); ?><br>
			<strong><?php esc_html_e( 'Verification ID:', 'webtivus-lms' ); ?></strong><br>
			<span class="webtivus-cert-hash"><?php echo esc_html( substr( $webtivus_cert->certificate_hash, 0, 16 ) ); ?>...</span>
		</div>
	</div>
</div>

<button type="button" class="webtivus-cert-print-btn"><?php esc_html_e( 'Print / Download PDF', 'webtivus-lms' ); ?></button>

<?php wp_print_scripts( 'webtivus-certificate' ); ?>
</body>
</html>
