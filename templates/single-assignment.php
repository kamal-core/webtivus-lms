<?php
/**
 * Modern Distraction-Free Assignment Template
 *
 * @package WebtivusLMS\Templates
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

call_user_func( function () {
$assignment_id = get_the_ID();
$course_id     = get_post_meta( $assignment_id, '_webtivus_course_id', true );
$is_enrolled   = current_user_can( 'manage_options' ) || Webtivus_LMS_Course_Player::is_user_enrolled( $course_id );

// Check access
if ( ! $is_enrolled ) {
	wp_safe_redirect( get_permalink( $course_id ) );
	exit;
}

$curriculum   = Webtivus_LMS_Course_Builder::get_course_curriculum( $course_id );
$progress     = Webtivus_LMS_Course_Player::get_course_progress( $course_id );
$is_completed = Webtivus_LMS_Course_Player::is_item_completed( $assignment_id );

$total_points   = get_post_meta( $assignment_id, '_webtivus_assignment_total_points', true ) ?: '100';
$pass_points    = get_post_meta( $assignment_id, '_webtivus_assignment_pass_points', true ) ?: '50';
$duration_days  = get_post_meta( $assignment_id, '_webtivus_assignment_duration_days', true ) ?: '7';
$allowed_files  = get_post_meta( $assignment_id, '_webtivus_assignment_allowed_files', true ) ?: 'zip, css, html, pdf, link';

// Check existing submission
global $wpdb;
$table_subs = $wpdb->prefix . 'webtivus_assignment_submissions';
$submission = null;
if ( is_user_logged_in() ) {
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom LMS table query
	$submission = $wpdb->get_row(
		$wpdb->prepare(
			"SELECT * FROM %i WHERE user_id = %d AND assignment_id = %d ORDER BY submission_id DESC LIMIT 1",
			$table_subs,
			get_current_user_id(),
			$assignment_id
		),
		ARRAY_A
	);
}

// Flatten curriculum for pagination
$flat_items = array();
if ( ! empty( $curriculum ) ) {
	foreach ( $curriculum as $topic ) {
		if ( ! empty( $topic['items'] ) ) {
			foreach ( $topic['items'] as $item ) {
				$flat_items[] = $item;
			}
		}
	}
}

$current_idx = -1;
foreach ( $flat_items as $idx => $it ) {
	if ( intval( $it['id'] ) === intval( $assignment_id ) ) {
		$current_idx = $idx;
		break;
	}
}

$prev_item = ( $current_idx > 0 ) ? $flat_items[ $current_idx - 1 ] : null;
$next_item = ( $current_idx >= 0 && $current_idx < count( $flat_items ) - 1 ) ? $flat_items[ $current_idx + 1 ] : null;
$next_url  = $next_item ? get_permalink( $next_item['id'] ) : '';
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title><?php the_title(); ?> - Assignment - <?php echo esc_html( get_the_title( $course_id ) ); ?></title>
	<?php wp_head(); ?>
</head>
<body class="webtivus-player-body">

<div class="webtivus-player-app" id="webtivus-player-app" data-lesson-id="<?php echo esc_attr( $assignment_id ); ?>" data-course-id="<?php echo esc_attr( $course_id ); ?>">
	<!-- Top Navigation Bar -->
	<header class="webtivus-player-topbar">
		<div class="topbar-left">
			<button type="button" class="webtivus-btn webtivus-btn-playlist-toggle" id="btn-toggle-playlist" title="Toggle Curriculum Sidebar">
				☰ Curriculum
			</button>
			<a href="<?php echo esc_url( get_permalink( $course_id ) ); ?>" class="back-link">
				<span class="dashicons dashicons-arrow-left-alt"></span>
				<span class="course-name"><?php echo esc_html( get_the_title( $course_id ) ); ?></span>
			</a>
		</div>

		<div class="topbar-center">
			<div class="progress-info">
				<span>Course Progress: <?php echo esc_html( $progress ); ?>%</span>
			</div>
			<div class="webtivus-progress-bar-wrap">
				<div class="webtivus-progress-bar" style="width: <?php echo esc_attr( $progress ); ?>%;"></div>
			</div>
			<div class="topbar-pagination">
				<?php if ( $prev_item ) : ?>
					<a href="<?php echo esc_url( get_permalink( $prev_item['id'] ) ); ?>" class="top-nav-btn prev" title="Previous: <?php echo esc_attr( $prev_item['title'] ); ?>">
						<span class="nav-arrow">&#9664;</span> Prev
					</a>
				<?php else : ?>
					<span class="top-nav-btn disabled"><span class="nav-arrow">&#9664;</span> Prev</span>
				<?php endif; ?>

				<span class="top-nav-counter"><?php echo absint( $current_idx + 1 ); ?> / <?php echo absint( count( $flat_items ) ); ?></span>

				<?php if ( $next_item ) : ?>
					<a href="<?php echo esc_url( get_permalink( $next_item['id'] ) ); ?>" class="top-nav-btn next" title="Next: <?php echo esc_attr( $next_item['title'] ); ?>">
						Next <span class="nav-arrow">&#9654;</span>
					</a>
				<?php else : ?>
					<span class="top-nav-btn disabled">Next <span class="nav-arrow">&#9654;</span></span>
				<?php endif; ?>
			</div>
		</div>

		<div class="topbar-right">
			<!-- Theme Mode Switcher -->
			<button type="button" class="webtivus-theme-toggle" id="btn-toggle-theme" title="Toggle Dark/Light Mode">
				<span class="theme-icon-dark">🌙 Dark</span>
				<span class="theme-icon-light" style="display:none;">☀️ Light</span>
			</button>

			<button type="button" class="webtivus-btn webtivus-btn-complete <?php echo $is_completed ? 'completed' : ''; ?>" id="btn-mark-complete" data-item-id="<?php echo esc_attr( $assignment_id ); ?>" data-course-id="<?php echo esc_attr( $course_id ); ?>" data-next-url="<?php echo esc_url( $next_url ); ?>">
				<?php echo $is_completed ? '✓ Completed' : 'Mark Complete & Next &rarr;'; ?>
			</button>

			<button type="button" class="webtivus-btn webtivus-btn-ai-toggle" id="btn-toggle-ai-tutor">
				✨ AI Tutor
			</button>
		</div>
	</header>

	<div class="webtivus-player-body-wrap">
		<!-- Curriculum Sidebar -->
		<aside class="webtivus-player-sidebar" id="player-curriculum-sidebar">
			<div class="sidebar-header">
				<h3>📚 Course Curriculum</h3>
				<span class="curriculum-count"><?php echo count( $flat_items ); ?> Items</span>
			</div>
			<div class="sidebar-body">
				<?php foreach ( $curriculum as $topic ) : ?>
					<div class="topic-group">
						<div class="topic-heading"><?php echo esc_html( $topic['topic_name'] ); ?></div>
						<ul class="topic-items">
							<?php foreach ( $topic['items'] as $item ) :
								$active = ( intval( $item['id'] ) === intval( $assignment_id ) ) ? 'current-playing' : '';
								$done   = Webtivus_LMS_Course_Player::is_item_completed( $item['id'] );
							?>
								<li class="<?php echo esc_attr( $active ); ?> <?php echo $done ? 'is-done' : ''; ?>">
									<a href="<?php echo esc_url( get_permalink( $item['id'] ) ); ?>">
										<span class="icon dashicons <?php echo $done ? 'dashicons-yes' : esc_attr( $item['icon'] ); ?>"></span>
										<span class="text"><?php echo esc_html( $item['title'] ); ?></span>
									</a>
								</li>
							<?php endforeach; ?>
						</ul>
					</div>
				<?php endforeach; ?>
			</div>
		</aside>

		<!-- Main Center Content Area -->
		<main class="webtivus-player-main" style="max-width: 960px; margin: 0 auto; padding: 40px 30px;">
			<!-- Assignment Header Card -->
			<div style="background: rgba(255,255,255,0.03); border: 1px solid rgba(255,255,255,0.1); border-radius: 16px; padding: 30px; margin-bottom: 30px;">
				<div style="display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:15px; margin-bottom: 20px;">
					<div>
						<span style="display:inline-block; background:rgba(16,185,129,0.18); color:#34d399; font-size:12px; font-weight:700; text-transform:uppercase; padding:4px 12px; border-radius:20px; margin-bottom:12px;">
							📋 Practical Assignment
						</span>
						<h1 style="font-size:26px; margin:0 0 10px; color:#f8fafc; font-weight:700;">
							<?php the_title(); ?>
						</h1>
					</div>

					<?php if ( $submission ) : ?>
						<span style="background:#065f46; color:#a7f3d0; padding:6px 16px; border-radius:20px; font-size:13px; font-weight:700;">
							✅ Submitted on <?php echo esc_html( date_i18n( get_option( 'date_format' ), strtotime( $submission['submitted_at'] ) ) ); ?>
						</span>
					<?php endif; ?>
				</div>

				<!-- Assignment Specs Grid -->
				<div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap: 15px; padding-top: 15px; border-top: 1px solid rgba(255,255,255,0.08);">
					<div style="background: rgba(255,255,255,0.04); padding: 12px 16px; border-radius: 10px;">
						<small style="color: #94a3b8; display:block; font-size: 11px;">TOTAL POINTS</small>
						<strong style="color: #f8fafc; font-size: 18px;"><?php echo esc_html( $total_points ); ?> pts</strong>
					</div>
					<div style="background: rgba(255,255,255,0.04); padding: 12px 16px; border-radius: 10px;">
						<small style="color: #94a3b8; display:block; font-size: 11px;">PASSING SCORE</small>
						<strong style="color: #34d399; font-size: 18px;"><?php echo esc_html( $pass_points ); ?> pts</strong>
					</div>
					<div style="background: rgba(255,255,255,0.04); padding: 12px 16px; border-radius: 10px;">
						<small style="color: #94a3b8; display:block; font-size: 11px;">DEADLINE DURATION</small>
						<strong style="color: #f8fafc; font-size: 18px;"><?php echo intval( $duration_days ) > 0 ? esc_html( $duration_days ) . ' Days' : 'No Limit'; ?></strong>
					</div>
					<div style="background: rgba(255,255,255,0.04); padding: 12px 16px; border-radius: 10px;">
						<small style="color: #94a3b8; display:block; font-size: 11px;">ALLOWED FORMATS</small>
						<strong style="color: #f8fafc; font-size: 14px; word-break:break-all;"><?php echo esc_html( $allowed_files ); ?></strong>
					</div>
				</div>
			</div>

			<!-- Assignment Instructions & Brief -->
			<div class="lesson-content" style="color: #e2e8f0; font-size: 15px; line-height: 1.7; margin-bottom: 35px;">
				<h2 style="color:#f8fafc; font-size: 20px; margin-bottom: 15px;">📝 Assignment Brief & Instructions</h2>
				<?php the_content(); ?>
			</div>

			<!-- Student Submission Box -->
			<div id="webtivus-assignment-submission-card" style="background: rgba(255,255,255,0.04); border: 1px solid rgba(255,255,255,0.12); border-radius: 16px; padding: 30px; margin-bottom: 40px;">
				<h3 style="color:#f8fafc; font-size:19px; margin:0 0 10px;">🚀 Submit Your Assignment</h3>
				<p style="color:#94a3b8; font-size:13px; margin:0 0 20px;">
					Provide your project live preview URL, GitHub repository link, or paste your solution code/notes below.
				</p>

				<form id="webtivus-assignment-form">
					<div style="margin-bottom: 20px;">
						<label style="display:block; color:#f8fafc; font-weight:600; font-size:13px; margin-bottom:8px;">
							Project Link or Live Demo (GitHub, CodePen, Live URL):
						</label>
						<input type="url" id="assignment_project_url" placeholder="https://github.com/username/project or https://codepen.io/..." style="width:100%; box-sizing:border-box; padding:12px 15px; background:rgba(0,0,0,0.3); border:1px solid rgba(255,255,255,0.15); border-radius:8px; color:#fff; font-size:14px;">
					</div>

					<div style="margin-bottom: 20px;">
						<label style="display:block; color:#f8fafc; font-weight:600; font-size:13px; margin-bottom:8px;">
							Submission Notes, Documentation & Code Highlights:
						</label>
						<textarea id="assignment_submission_content" rows="6" placeholder="Describe how you built this, key CSS techniques utilized (Flexbox/Grid/Animations), and any special features..." style="width:100%; box-sizing:border-box; padding:12px 15px; background:rgba(0,0,0,0.3); border:1px solid rgba(255,255,255,0.15); border-radius:8px; color:#fff; font-size:14px; font-family:inherit;"><?php echo $submission ? esc_textarea( $submission['submission_content'] ) : ''; ?></textarea>
					</div>

					<div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px;">
						<button type="submit" class="webtivus-btn webtivus-btn-primary" id="btn-submit-assignment" style="padding:12px 28px; font-size:14px; font-weight:700; border-radius:8px; cursor:pointer;">
							<?php echo $submission ? '🔄 Re-Submit Assignment' : '🚀 Submit Assignment'; ?>
						</button>
						<div id="assignment-feedback-msg" style="font-size:13px; font-weight:600;"></div>
					</div>
				</form>
			</div>

			<!-- Bottom Lesson Navigation Bar -->
			<div class="webtivus-lesson-nav-bar" style="margin-top: 40px;">
				<div class="nav-col nav-col-prev">
					<?php if ( $prev_item ) : ?>
						<a href="<?php echo esc_url( get_permalink( $prev_item['id'] ) ); ?>" class="webtivus-nav-btn prev">
							<span class="dashicons dashicons-arrow-left-alt2"></span>
							<div>
								<small>PREVIOUS ITEM</small>
								<div class="nav-title"><?php echo esc_html( wp_trim_words( $prev_item['title'], 4 ) ); ?></div>
							</div>
						</a>
					<?php endif; ?>
				</div>

				<div class="nav-col nav-col-center">
					<button type="button" class="webtivus-btn webtivus-btn-complete-bottom <?php echo $is_completed ? 'completed' : ''; ?>" id="btn-mark-complete-bottom" data-item-id="<?php echo esc_attr( $assignment_id ); ?>" data-course-id="<?php echo esc_attr( $course_id ); ?>" data-next-url="<?php echo esc_url( $next_url ); ?>">
						<?php echo $is_completed ? '✓ Completed (Click to Proceed)' : '✓ Mark Complete & Next Item &rarr;'; ?>
					</button>
				</div>

				<div class="nav-col nav-col-next">
					<?php if ( $next_item ) : ?>
						<a href="<?php echo esc_url( get_permalink( $next_item['id'] ) ); ?>" class="webtivus-nav-btn next">
							<div>
								<small>NEXT ITEM</small>
								<div class="nav-title"><?php echo esc_html( wp_trim_words( $next_item['title'], 4 ) ); ?></div>
							</div>
							<span class="dashicons dashicons-arrow-right-alt2"></span>
						</a>
					<?php endif; ?>
				</div>
			</div>
		</main>

		<!-- In-Player AI Tutor Drawer -->
		<aside class="webtivus-ai-drawer" id="webtivus-ai-drawer">
			<div class="ai-drawer-header">
				<span>✨ AI Learning Tutor</span>
				<button type="button" class="close-btn" id="btn-close-ai-drawer">&times;</button>
			</div>
			<div class="ai-drawer-body" id="ai-chat-messages">
				<div class="ai-msg bot">
					Hello! I am your AI Learning Tutor for <strong><?php the_title(); ?></strong>. If you need hints, best practices, or guidance for this assignment, feel free to ask!
				</div>
			</div>
			<div class="ai-drawer-input">
				<input type="text" id="ai-chat-input" placeholder="Ask AI for hints or guidance on this assignment...">
				<button type="button" class="webtivus-btn webtivus-btn-primary" id="btn-send-ai-question">Ask</button>
			</div>
		</aside>
	</div>
</div>

<script>
jQuery(document).ready(function($) {
	// Assignment AJAX Submission Handler
	$('#webtivus-assignment-form').on('submit', function(e) {
		e.preventDefault();
		var url = $('#assignment_project_url').val().trim();
		var notes = $('#assignment_submission_content').val().trim();
		var fullContent = (url ? 'Project URL: ' + url + "\n\n" : '') + notes;

		if (!fullContent) {
			$('#assignment-feedback-msg').html('<span style="color:#f87171;">⚠️ Please enter a project URL or submission notes.</span>');
			return;
		}

		var $btn = $('#btn-submit-assignment');
		$btn.prop('disabled', true).text('Submitting...');

		$.post(webtivus_ajax.ajax_url, {
			action: 'webtivus_submit_assignment',
			nonce: webtivus_ajax.nonce,
			assignment_id: <?php echo intval( $assignment_id ); ?>,
			course_id: <?php echo intval( $course_id ); ?>,
			submission_content: fullContent
		}, function(res) {
			$btn.prop('disabled', false).text('🔄 Re-Submit Assignment');
			if (res.success) {
				$('#assignment-feedback-msg').html('<span style="color:#34d399;">' + res.data.message + '</span>');
				$('#btn-mark-complete, #btn-mark-complete-bottom').addClass('completed').text('✓ Completed');
				$('.webtivus-progress-bar').css('width', res.data.progress + '%');
				$('.progress-info span').text('Course Progress: ' + res.data.progress + '%');
			} else {
				$('#assignment-feedback-msg').html('<span style="color:#f87171;">' + (res.data ? res.data.message : 'Error') + '</span>');
			}
		}).fail(function() {
			$btn.prop('disabled', false).text('🚀 Submit Assignment');
			$('#assignment-feedback-msg').html('<span style="color:#f87171;">Server error occurred. Please try again.</span>');
		});
	});
});
</script>

<?php
wp_footer();
?>
</body>
</html>
<?php
} );
