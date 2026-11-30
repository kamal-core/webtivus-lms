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
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<title>Certificate of Completion - <?php echo esc_html( $webtivus_student_name ); ?></title>
	<style>
		body {
			background: #f1f5f9;
			font-family: 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
			margin: 0;
			padding: 40px 20px;
			display: flex;
			flex-direction: column;
			align-items: center;
			justify-content: center;
			min-height: 100vh;
			box-sizing: border-box;
		}
		.cert-container {
			background: #fff;
			width: 900px;
			max-width: 100%;
			padding: 50px;
			box-shadow: 0 20px 40px rgba(0,0,0,0.08);
			border: 12px double #1e293b;
			border-radius: 8px;
			text-align: center;
			position: relative;
			box-sizing: border-box;
		}
		.cert-header {
			font-size: 14px;
			letter-spacing: 4px;
			text-transform: uppercase;
			color: #64748b;
			margin-bottom: 20px;
		}
		.cert-title {
			font-size: 38px;
			color: #0f172a;
			font-family: Georgia, serif;
			margin: 10px 0 20px;
		}
		.cert-subtitle {
			font-size: 16px;
			color: #64748b;
			font-style: italic;
		}
		.cert-recipient {
			font-size: 36px;
			font-weight: 700;
			color: #2563eb;
			border-bottom: 2px solid #e2e8f0;
			display: inline-block;
			padding: 5px 30px;
			margin: 20px 0;
			font-family: Georgia, serif;
		}
		.cert-body {
			font-size: 16px;
			color: #334155;
			line-height: 1.6;
			max-width: 650px;
			margin: 0 auto 30px;
		}
		.cert-footer {
			display: flex;
			justify-content: space-between;
			align-items: flex-end;
			margin-top: 40px;
			border-top: 1px solid #f1f5f9;
			padding-top: 25px;
		}
		.cert-signature {
			text-align: left;
		}
		.cert-sig-line {
			border-top: 1px solid #0f172a;
			width: 180px;
			margin-bottom: 5px;
		}
		.cert-verification {
			text-align: right;
			font-size: 12px;
			color: #64748b;
		}
		.cert-hash {
			font-family: monospace;
			font-size: 11px;
			background: #f8fafc;
			padding: 3px 6px;
			border-radius: 4px;
		}
		.print-btn {
			margin-top: 25px;
			padding: 12px 24px;
			background: #2563eb;
			color: #fff;
			border: none;
			border-radius: 6px;
			font-size: 15px;
			font-weight: 600;
			cursor: pointer;
		}
		@media print {
			body { background: #fff; padding: 0; }
			.cert-container { box-shadow: none; border-width: 8px; width: 100%; }
			.print-btn { display: none; }
		}
	</style>
</head>
<body>

<div class="cert-container">
	<div class="cert-header">Webtivus Verified Certificate</div>
	<h1 class="cert-title">Certificate of Completion</h1>
	<div class="cert-subtitle">This certificate is proudly awarded to</div>
	
	<div class="cert-recipient"><?php echo esc_html( $webtivus_student_name ); ?></div>
	
	<div class="cert-body">
		for successfully completing all curriculum modules, assessments, and examination requirements for
		<br><strong><?php echo esc_html( $webtivus_course_name ); ?></strong>.
	</div>

	<div class="cert-footer">
		<div class="cert-signature">
			<div class="cert-sig-line"></div>
			<strong><?php echo esc_html( $webtivus_instructor ); ?></strong><br>
			<small>Course Instructor</small>
		</div>

		<div class="cert-verification">
			<strong>Issue Date:</strong> <?php echo esc_html( $webtivus_issued_date ); ?><br>
			<strong>Verification ID:</strong><br>
			<span class="cert-hash"><?php echo esc_html( substr( $webtivus_cert->certificate_hash, 0, 16 ) ); ?>...</span>
		</div>
	</div>
</div>

<button type="button" class="print-btn" onclick="window.print()">🖨️ Print / Download PDF</button>

</body>
</html>
