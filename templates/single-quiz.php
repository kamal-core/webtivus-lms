<?php
/**
 * Single Quiz Examination Template
 *
 * @package WebtivusLMS\Templates
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$webtivus_quiz_id     = get_the_ID();
$webtivus_course_id   = get_post_meta( $webtivus_quiz_id, '_webtivus_course_id', true );
$webtivus_is_enrolled = current_user_can( 'manage_options' ) || Webtivus_LMS_Course_Player::is_user_enrolled( $webtivus_course_id );

// Check access
if ( ! $webtivus_is_enrolled ) {
	wp_safe_redirect( get_permalink( $webtivus_course_id ) );
	exit;
}

$webtivus_time_limit  = get_post_meta( $webtivus_quiz_id, '_webtivus_quiz_time_limit', true ) ?: 15;
$webtivus_passing     = get_post_meta( $webtivus_quiz_id, '_webtivus_quiz_passing_grade', true ) ?: 80;
$webtivus_tab_monitor = get_post_meta( $webtivus_quiz_id, '_webtivus_anti_cheat_tab_switch', true ) ?: 'yes';
$webtivus_questions   = get_post_meta( $webtivus_quiz_id, '_webtivus_quiz_questions_data', true ) ?: array();
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title><?php the_title(); ?> - Quiz</title>
	<?php wp_head(); ?>
</head>
<body class="webtivus-quiz-body">

<div class="webtivus-quiz-runner-app" id="webtivus-quiz-app" data-quiz-id="<?php echo esc_attr( $webtivus_quiz_id ); ?>" data-course-id="<?php echo esc_attr( $webtivus_course_id ); ?>" data-time-limit="<?php echo esc_attr( $webtivus_time_limit ); ?>" data-tab-monitor="<?php echo esc_attr( $webtivus_tab_monitor ); ?>">
	<!-- Top Bar -->
	<header class="webtivus-quiz-header">
		<div class="header-left">
			<a href="<?php echo esc_url( get_permalink( $webtivus_course_id ) ); ?>" class="back-link">✕ Exit Quiz</a>
			<h2><?php the_title(); ?></h2>
		</div>
		<div class="header-right">
			<div class="quiz-timer" id="quiz-timer-display">
				⏱️ Time Left: <span id="timer-countdown">--:--</span>
			</div>
		</div>
	</header>

	<div class="webtivus-quiz-container">
		<!-- Start Screen -->
		<div class="webtivus-quiz-screen" id="quiz-start-screen">
			<div class="quiz-card-start">
				<h2><?php the_title(); ?></h2>
				<div class="quiz-instructions">
					<?php the_content(); ?>
				</div>
				<ul class="quiz-spec-list">
					<li><strong>Total Questions:</strong> <?php echo absint( count( $webtivus_questions ) ); ?></li>
					<li><strong>Time Limit:</strong> <?php echo intval( $webtivus_time_limit ) > 0 ? esc_html( $webtivus_time_limit ) . ' Minutes' : 'No Limit'; ?></li>
					<li><strong>Passing Grade:</strong> <?php echo esc_html( $webtivus_passing ); ?>%</li>
					<?php if ( 'yes' === $webtivus_tab_monitor ) : ?>
						<li style="color:#e11d48;"><strong>🛡️ Proctoring Active:</strong> Tab switching is monitored and recorded during this exam.</li>
					<?php endif; ?>
				</ul>
				<button type="button" class="webtivus-btn webtivus-btn-primary webtivus-btn-large" id="btn-start-quiz">Start Quiz Now</button>
			</div>
		</div>

		<!-- Question Runner Screen -->
		<div class="webtivus-quiz-screen" id="quiz-running-screen" style="display: none;">
			<div id="quiz-questions-wrapper">
				<!-- Injected by quiz.js -->
			</div>
			<div class="quiz-runner-nav">
				<button type="button" class="webtivus-btn" id="btn-prev-question" style="display:none;">Previous</button>
				<button type="button" class="webtivus-btn webtivus-btn-primary" id="btn-next-question">Next Question</button>
				<button type="button" class="webtivus-btn webtivus-btn-submit" id="btn-finish-quiz" style="display:none;">Submit Quiz</button>
			</div>
		</div>

		<!-- Results Screen -->
		<div class="webtivus-quiz-screen" id="quiz-result-screen" style="display: none;">
			<div class="quiz-result-card" id="quiz-result-card">
				<!-- Injected upon submission -->
			</div>
		</div>
	</div>
</div>

<?php wp_footer(); ?>
</body>
</html>
