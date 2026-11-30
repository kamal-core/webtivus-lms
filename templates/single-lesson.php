<?php
/**
 * Distraction-Free Lesson Player Template
 *
 * @package WebtivusLMS\Templates
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

call_user_func( function () {
$lesson_id   = get_the_ID();
$course_id   = get_post_meta( $lesson_id, '_webtivus_course_id', true );
$video_src   = get_post_meta( $lesson_id, '_webtivus_lesson_video_source', true ) ?: 'youtube';
$video_url   = get_post_meta( $lesson_id, '_webtivus_lesson_video_url', true );
$is_preview  = get_post_meta( $lesson_id, '_webtivus_is_preview', true );
$is_enrolled = current_user_can( 'manage_options' ) || Webtivus_LMS_Course_Player::is_user_enrolled( $course_id );

// Check access
if ( ! $is_enrolled && 'yes' !== $is_preview ) {
	wp_safe_redirect( get_permalink( $course_id ) );
	exit;
}

$curriculum   = Webtivus_LMS_Course_Builder::get_course_curriculum( $course_id );
$progress     = Webtivus_LMS_Course_Player::get_course_progress( $course_id );
$is_completed = Webtivus_LMS_Course_Player::is_item_completed( $lesson_id );

// Flatten curriculum to calculate previous and next items (pagination)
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
	if ( intval( $it['id'] ) === intval( $lesson_id ) ) {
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
	<title><?php the_title(); ?> - <?php echo esc_html( get_the_title( $course_id ) ); ?></title>
	<?php wp_head(); ?>
</head>
<body class="webtivus-player-body">

<div class="webtivus-player-app" id="webtivus-player-app" data-lesson-id="<?php echo esc_attr( $lesson_id ); ?>" data-course-id="<?php echo esc_attr( $course_id ); ?>">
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
				<span class="progress-label">Course Progress: <strong id="player-progress-num"><?php echo esc_html( $progress ); ?>%</strong></span>
				<div class="webtivus-progress-bar-wrap">
					<div class="webtivus-progress-bar" id="player-progress-fill" style="width: <?php echo esc_attr( $progress ); ?>%;"></div>
				</div>
			</div>

			<!-- Quick Top Pagination Controls -->
			<div class="topbar-pagination">
				<?php if ( $prev_item ) : ?>
					<a href="<?php echo esc_url( get_permalink( $prev_item['id'] ) ); ?>" class="top-nav-btn" title="Previous: <?php echo esc_attr( $prev_item['title'] ); ?>">
						◀ Prev
					</a>
				<?php else : ?>
					<span class="top-nav-btn disabled">◀ Prev</span>
				<?php endif; ?>

				<span class="top-nav-counter">
					<?php echo esc_html( absint( $current_idx + 1 ) . ' / ' . absint( count( $flat_items ) ) ); ?>
				</span>

				<?php if ( $next_item ) : ?>
					<a href="<?php echo esc_url( get_permalink( $next_item['id'] ) ); ?>" class="top-nav-btn" title="Next: <?php echo esc_attr( $next_item['title'] ); ?>">
						Next ▶
					</a>
				<?php else : ?>
					<span class="top-nav-btn disabled">Next ▶</span>
				<?php endif; ?>
			</div>
		</div>

		<div class="topbar-right">
			<button type="button" class="webtivus-btn webtivus-theme-toggle" id="btn-toggle-theme" title="Switch Theme (Dark / Light)">
				<span class="theme-icon-dark">🌙 Dark</span>
				<span class="theme-icon-light" style="display:none;">☀️ Light</span>
			</button>
			<button type="button" class="webtivus-btn webtivus-btn-complete <?php echo $is_completed ? 'completed' : ''; ?>" id="btn-complete-lesson" data-next-url="<?php echo esc_url( $next_url ); ?>">
				<?php echo $is_completed ? '✓ Completed' : 'Mark Complete & Next →'; ?>
			</button>
			<button type="button" class="webtivus-btn webtivus-btn-ai-toggle" id="btn-toggle-ai-tutor">
				✨ AI Tutor
			</button>
		</div>
	</header>

	<div class="webtivus-player-stage">
		<!-- Left Side / Curriculum Playlist (Moved to LEFT side) -->
		<aside class="webtivus-player-sidebar" id="player-curriculum-sidebar">
			<div class="sidebar-header">
				<h3>📚 Course Curriculum</h3>
				<span class="curriculum-count"><?php echo count( $flat_items ); ?> Lessons</span>
			</div>
			<div class="sidebar-body">
				<?php foreach ( $curriculum as $topic ) : ?>
					<div class="topic-group">
						<div class="topic-heading"><?php echo esc_html( $topic['topic_name'] ); ?></div>
						<ul class="topic-items">
							<?php foreach ( $topic['items'] as $item ) :
								$active = ( intval( $item['id'] ) === intval( $lesson_id ) ) ? 'current-playing' : '';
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

		<!-- Main Center / Right Content Area -->
		<main class="webtivus-player-main">
			<!-- Video Stage with Anti-Cheat Floating Watermark Canvas -->
			<div class="webtivus-video-wrapper">
				<?php if ( 'youtube' === $video_src && ! empty( $video_url ) ) :
					$yt_id = '';
					$trimmed_url = trim( $video_url );
					if ( preg_match( '/^[a-zA-Z0-9_-]{11}$/', $trimmed_url ) ) {
						$yt_id = $trimmed_url;
					} elseif ( preg_match( '/(?:youtube\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?|shorts|live)\/|.*[?&]v=)|youtu\.be\/)([^"&?\/\s]{11})/', $video_url, $match ) ) {
						$yt_id = isset( $match[1] ) ? $match[1] : '';
					}
					if ( ! empty( $yt_id ) ) :
				?>
					<iframe src="https://www.youtube.com/embed/<?php echo esc_attr( $yt_id ); ?>?rel=0&modestbranding=1" allowfullscreen></iframe>
					<?php else : ?>
					<div style="padding:40px; text-align:center; color:#94a3b8; background:#0f172a; border-radius:8px;">
						<p style="margin:0; font-size:14px;">⚠️ Invalid or missing YouTube Video URL / ID.</p>
					</div>
					<?php endif; ?>
				<?php elseif ( 'vimeo' === $video_src && ! empty( $video_url ) ) :
					preg_match( '/vimeo\.com\/(?:video\/)?(\d+)/', $video_url, $match );
					$vimeo_id = isset( $match[1] ) ? $match[1] : '';
					if ( ! empty( $vimeo_id ) ) :
				?>
					<iframe src="https://player.vimeo.com/video/<?php echo esc_attr( $vimeo_id ); ?>" allowfullscreen></iframe>
					<?php else : ?>
					<div style="padding:40px; text-align:center; color:#94a3b8; background:#0f172a; border-radius:8px;">
						<p style="margin:0; font-size:14px;">⚠️ Invalid or missing Vimeo Video URL.</p>
					</div>
					<?php endif; ?>
				<?php elseif ( ( 'bunny_net' === $video_src || 'cloudflare' === $video_src ) && ! empty( $video_url ) ) : ?>
					<iframe src="<?php echo esc_url( $video_url ); ?>" allowfullscreen></iframe>
				<?php elseif ( 'external_url' === $video_src && ! empty( $video_url ) ) : ?>
					<video id="webtivus-html5-player" controls preload="metadata">
						<source src="<?php echo esc_url( $video_url ); ?>" type="video/mp4">
						Your browser does not support the video tag.
					</video>
				<?php endif; ?>

				<!-- Dynamic Floating Watermark Canvas Overlay (Anti-Piracy) -->
				<?php if ( 'yes' === get_option( 'webtivus_enable_watermark', 'yes' ) ) : ?>
					<canvas id="webtivus-watermark-canvas"></canvas>
				<?php endif; ?>
			</div>

			<!-- Interactive Code Playground (If enabled for this lesson) -->
			<?php
			$webtivus_allowed_playground = array(
				'div'      => array(
					'class' => true,
					'id'    => true,
					'style' => true,
				),
				'button'   => array(
					'type'  => true,
					'class' => true,
					'id'    => true,
				),
				'textarea' => array(
					'id'         => true,
					'class'      => true,
					'spellcheck' => true,
					'rows'       => true,
					'cols'       => true,
					'style'      => true,
				),
				'iframe'   => array(
					'id'      => true,
					'class'   => true,
					'src'     => true,
					'srcdoc'  => true,
					'sandbox' => true,
					'title'   => true,
					'style'   => true,
				),
			);
			echo wp_kses( Webtivus_LMS_Code_Playground::render_playground( $lesson_id ), $webtivus_allowed_playground );
			?>

			<!-- Lesson Description / Content -->
			<div class="webtivus-lesson-details">
				<h1 class="lesson-title"><?php the_title(); ?></h1>
				<div class="lesson-content">
					<?php the_content(); ?>
				</div>

				<!-- ==========================================================
				     Lesson Pagination & Seamless Next Navigation Bar
				     ========================================================== -->
				<div class="webtivus-lesson-nav-bar">
					<div class="nav-bar-col prev-col">
						<?php if ( $prev_item ) : ?>
							<a href="<?php echo esc_url( get_permalink( $prev_item['id'] ) ); ?>" class="webtivus-nav-btn prev">
								<span class="nav-arrow">←</span>
								<div class="nav-text">
									<small>Previous Lesson</small>
									<span class="nav-title"><?php echo esc_html( $prev_item['title'] ); ?></span>
								</div>
							</a>
						<?php endif; ?>
					</div>

					<div class="nav-bar-col center-col">
						<button type="button" class="webtivus-btn webtivus-btn-complete-bottom <?php echo $is_completed ? 'completed' : ''; ?>" id="btn-complete-bottom" data-next-url="<?php echo esc_url( $next_url ); ?>">
							<?php echo $is_completed ? '✓ Lesson Completed (Click to Proceed)' : '✓ Mark Complete & Next Lesson →'; ?>
						</button>
					</div>

					<div class="nav-bar-col next-col">
						<?php if ( $next_item ) : ?>
							<a href="<?php echo esc_url( get_permalink( $next_item['id'] ) ); ?>" class="webtivus-nav-btn next">
								<div class="nav-text">
									<small>Next Lesson</small>
									<span class="nav-title"><?php echo esc_html( $next_item['title'] ); ?></span>
								</div>
								<span class="nav-arrow">→</span>
							</a>
						<?php else : ?>
							<a href="<?php echo esc_url( get_permalink( $course_id ) ); ?>" class="webtivus-nav-btn finished">
								<div class="nav-text">
									<small>Status</small>
									<span class="nav-title">🎉 Course Completed!</span>
								</div>
								<span class="nav-arrow">🏆</span>
							</a>
						<?php endif; ?>
					</div>
				</div>
			</div>
		</main>

		<!-- In-Player AI Tutor Floating Drawer -->
		<div class="webtivus-ai-drawer" id="webtivus-ai-drawer">
			<div class="ai-drawer-header">
				<span>✨ AI Learning Tutor</span>
				<button type="button" class="close-btn" id="btn-close-ai-drawer">✕</button>
			</div>
			<div class="ai-drawer-messages" id="ai-chat-messages">
				<div class="ai-msg bot">
					Hello! I am your personal AI Tutor for this lesson. If anything is unclear, ask me questions or ask for a summary!
				</div>
			</div>
			<div class="ai-drawer-input">
				<input type="text" id="ai-chat-input" placeholder="Ask AI about this lesson...">
				<button type="button" id="btn-send-ai-question">Ask</button>
			</div>
		</div>
	</div>
</div>

<?php
wp_footer();
?>
</body>
</html>
<?php
} );
