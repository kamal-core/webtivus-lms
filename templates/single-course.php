<?php
/**
 * Modern Single Course Template
 *
 * Premium, world-class LMS course landing page inspired by Udemy, MasterClass & Coursera.
 *
 * @package WebtivusLMS\Templates
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

call_user_func( function () {
$course_id        = get_the_ID();
$author_id        = get_the_author_meta( 'ID' );
$price_type       = get_post_meta( $course_id, '_webtivus_price_type', true ) ?: 'free';
$price            = get_post_meta( $course_id, '_webtivus_regular_price', true );
$sale_price       = get_post_meta( $course_id, '_webtivus_sale_price', true );
$duration         = get_post_meta( $course_id, '_webtivus_course_duration', true );
$enable_cert      = get_post_meta( $course_id, '_webtivus_enable_certificate', true );
if ( '' === $enable_cert ) {
	$enable_cert = 'yes';
}
$outcomes_raw     = get_post_meta( $course_id, '_webtivus_learning_outcomes', true );
$reqs_raw         = get_post_meta( $course_id, '_webtivus_requirements', true );
$target_aud_raw   = get_post_meta( $course_id, '_webtivus_target_audience', true );
$intro_video_url  = get_post_meta( $course_id, '_webtivus_intro_video_url', true );
$curriculum       = Webtivus_LMS_Course_Builder::get_course_curriculum( $course_id );
$currency         = class_exists( 'WooCommerce' ) && function_exists( 'get_woocommerce_currency_symbol' ) ? get_woocommerce_currency_symbol() : get_option( 'webtivus_currency_symbol', '$' );
$is_enrolled      = Webtivus_LMS_Course_Player::is_user_enrolled( $course_id );
$enrolment_status = Webtivus_LMS_Course_Player::get_user_enrolment_status( $course_id );
$is_pending       = ( 'pending' === $enrolment_status );
$progress         = $is_enrolled ? Webtivus_LMS_Course_Player::get_course_progress( $course_id ) : 0;
$thumb            = get_the_post_thumbnail_url( $course_id, 'large' ) ?: 'https://images.unsplash.com/photo-1516321318423-f06f85e504b3?w=1200';

// Calculate discount percentage
$discount_percent = 0;
if ( ! empty( $price ) && ! empty( $sale_price ) && floatval( $price ) > floatval( $sale_price ) ) {
	$discount_percent = round( ( ( floatval( $price ) - floatval( $sale_price ) ) / floatval( $price ) ) * 100 );
}

// Compute curriculum statistics
$total_sections = is_array( $curriculum ) ? count( $curriculum ) : 0;
$total_lectures = 0;
$first_preview_url = '';
if ( ! empty( $curriculum ) ) {
	foreach ( $curriculum as $topic ) {
		if ( ! empty( $topic['items'] ) ) {
			$total_lectures += count( $topic['items'] );
			if ( empty( $first_preview_url ) ) {
				foreach ( $topic['items'] as $item ) {
					if ( 'yes' === get_post_meta( $item['id'], '_webtivus_is_preview', true ) ) {
						$first_preview_url = get_permalink( $item['id'] );
						break;
					}
				}
			}
		}
	}
}

// First lesson url for enrolled continue learning
$first_lesson_url = get_permalink();
if ( ! empty( $curriculum[0]['items'][0]['id'] ) ) {
	$first_lesson_url = get_permalink( $curriculum[0]['items'][0]['id'] );
}

// Taxonomies
$categories = wp_get_post_terms( $course_id, 'course_category' );
$cat_name   = ! empty( $categories ) ? $categories[0]->name : 'Web Development';
$levels     = wp_get_post_terms( $course_id, 'course_level' );
$level_name = ! empty( $levels ) ? $levels[0]->name : 'All Levels';

// Author & Updates
$author_name   = get_the_author();
$author_avatar = get_avatar_url( $author_id, array( 'size' => 120 ) );
$author_bio    = get_the_author_meta( 'description' ) ?: 'Experienced web developer and professional instructor passionate about crafting interactive, high-impact learning experiences.';
$last_updated  = get_the_modified_date( 'F Y' );

// Payment configuration & Direct WooCommerce Checkout URL
$wc_enabled   = ( get_option( 'webtivus_woocommerce_enabled', 'yes' ) === 'yes' && class_exists( 'WooCommerce' ) );
$payment_mode = get_option( 'webtivus_payment_mode', 'both' );

$wc_direct_url = '';
if ( 'paid' === $price_type && $wc_enabled && 'offline_only' !== $payment_mode ) {
	$wc_product_id = Webtivus_LMS_Shortcodes::get_or_create_course_wc_product( $course_id );
	$wc_direct_url = $wc_product_id ? add_query_arg( 'add-to-cart', $wc_product_id, wc_get_checkout_url() ) : wc_get_checkout_url();
}
?>

<div class="webtivus-course-single-page">
	<!-- World-Class Hero Section -->
	<div class="webtivus-single-hero">
		<div class="elementor-element e-con-boxed e-con e-parent webtivus-hero-container-wrap">
			<div class="e-con-inner">
				<div class="webtivus-hero-breadcrumbs">
					<a href="<?php echo esc_url( home_url( '/' ) ); ?>">Home</a>
					<span class="sep">/</span>
					<a href="<?php echo esc_url( get_post_type_archive_link( 'webtivus_course' ) ?: home_url( '/courses/' ) ); ?>">Courses</a>
					<span class="sep">/</span>
					<span class="current"><?php echo esc_html( $cat_name ); ?></span>
				</div>

				<div class="webtivus-hero-inner-grid">
				<div class="webtivus-hero-main-content">
					<div class="webtivus-hero-pill-row">
						<span class="webtivus-hero-badge-cat">💻 <?php echo esc_html( $cat_name ); ?></span>
						<span class="webtivus-badge-bestseller">⭐ Bestseller</span>
						<span class="webtivus-badge-level">📊 <?php echo esc_html( $level_name ); ?></span>
					</div>

					<h1 class="webtivus-hero-title"><?php the_title(); ?></h1>

					<?php if ( has_excerpt() ) : ?>
						<p class="webtivus-hero-excerpt"><?php echo esc_html( get_the_excerpt() ); ?></p>
					<?php endif; ?>

					<div class="webtivus-hero-meta-strip">
						<div class="webtivus-students-count">
							<span class="icon">👥</span>
							<?php
							global $wpdb;
							// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom LMS table query
							$real_enrolled_count = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(DISTINCT user_id) FROM {$wpdb->prefix}webtivus_enrolments WHERE course_id = %d AND status = 'enrolled'", $course_id ) );
							?>
							<span><strong><?php echo esc_html( number_format_i18n( $real_enrolled_count ) ); ?></strong> <?php echo esc_html( _n( 'enrolled student', 'enrolled students', $real_enrolled_count, 'webtivus-lms' ) ); ?></span>
						</div>
					</div>

					<div class="webtivus-hero-details-row">
						<div class="webtivus-hero-instructor">
							<img src="<?php echo esc_url( $author_avatar ); ?>" alt="<?php echo esc_attr( $author_name ); ?>" class="instructor-avatar">
							<span>Created by <a href="#instructor-section" class="instructor-link"><?php echo esc_html( $author_name ); ?></a></span>
						</div>
						<div class="webtivus-hero-time">
							<span>📅 Last updated <?php echo esc_html( $last_updated ); ?></span>
						</div>
						<div class="webtivus-hero-lang">
							<span>🌐 English &amp; Bangla</span>
						</div>
					</div>
				</div>
			</div>
		</div>
	</div>
</div>

	<!-- Main Body Layout: Two-Column Responsive Grid -->
	<div class="webtivus-single-body">
		<div class="elementor-element e-con-boxed e-con e-parent webtivus-body-container-wrap">
			<div class="e-con-inner">
				<div class="webtivus-single-body-grid">
			<!-- Left Column: Rich Course Content Cards -->
			<div class="webtivus-content-column">
				
				<!-- 1. What You Will Learn Card -->
				<?php if ( ! empty( $outcomes_raw ) ) : 
					$outcomes = array_filter( array_map( 'trim', explode( "\n", $outcomes_raw ) ) );
				?>
					<div class="webtivus-section-card webtivus-card-outcomes">
						<div class="webtivus-card-head">
							<span class="card-icon">🎯</span>
							<h2 class="card-title">What you will learn</h2>
						</div>
						<div class="webtivus-outcomes-grid">
							<?php foreach ( $outcomes as $outcome ) : ?>
								<div class="webtivus-outcome-item">
									<span class="outcome-check-icon">
										<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
									</span>
									<span class="outcome-text"><?php echo esc_html( $outcome ); ?></span>
								</div>
							<?php endforeach; ?>
						</div>
					</div>
				<?php endif; ?>

				<!-- 2. Course Description Section -->
				<div class="webtivus-section-card webtivus-card-description">
					<div class="webtivus-card-head">
						<span class="card-icon">📖</span>
						<h2 class="card-title">Course Description</h2>
					</div>
					<div class="webtivus-desc-article">
						<?php the_content(); ?>
					</div>
				</div>

				<!-- 3. Course Curriculum & Modules Accordion -->
				<?php if ( ! empty( $curriculum ) ) : ?>
					<div class="webtivus-section-card webtivus-card-curriculum" id="curriculum-section">
						<div class="webtivus-curriculum-header-wrap">
							<div class="webtivus-card-head" style="margin-bottom:0;">
								<span class="card-icon">📚</span>
								<h2 class="card-title">Course Content</h2>
							</div>
							<div class="webtivus-curriculum-summary">
								<span><?php echo esc_html( $total_sections ); ?> sections</span> • 
								<span><?php echo esc_html( $total_lectures ); ?> lectures</span>
								<?php if ( $duration ) : ?>
									 • <span><?php echo esc_html( $duration ); ?> total length</span>
								<?php endif; ?>
							</div>
							<button type="button" class="webtivus-btn-toggle-all" id="btn-toggle-curriculum-all">Expand all sections</button>
						</div>

						<div class="webtivus-curriculum-accordion-list">
							<?php foreach ( $curriculum as $idx => $topic ) : 
								$topic_title = ! empty( $topic['title'] ) ? $topic['title'] : ( $topic['topic_name'] ?? ( 'Topic ' . ( $idx + 1 ) ) );
								$topic_items = ! empty( $topic['items'] ) ? $topic['items'] : array();
								$item_count  = count( $topic_items );
								$is_active   = ( 0 === $idx );
							?>
								<div class="webtivus-accordion-item <?php echo $is_active ? 'active' : ''; ?>">
									<div class="webtivus-accordion-title">
										<div class="accordion-left">
											<span class="webtivus-accordion-arrow">
												<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"></polyline></svg>
											</span>
											<span class="topic-name"><?php echo esc_html( $topic_title ); ?></span>
										</div>
										<div class="accordion-right">
											<span class="topic-meta"><?php echo esc_html( $item_count ); ?> lectures</span>
										</div>
									</div>
									<div class="webtivus-accordion-body" style="<?php echo $is_active ? 'display:block;' : 'display:none;'; ?>">
										<ul class="webtivus-curriculum-items">
											<?php foreach ( $topic_items as $item ) : 
												$is_preview = ( 'yes' === get_post_meta( $item['id'], '_webtivus_is_preview', true ) );
												$item_type  = $item['type'] ?? 'webtivus_lesson';
												$item_icon  = ( 'webtivus_quiz' === $item_type ) ? '❓' : ( ( 'webtivus_assignment' === $item_type ) ? '📝' : '🎥' );
											?>
												<li class="curriculum-item-row">
													<div class="item-info">
														<span class="type-icon"><?php echo esc_html( $item_icon ); ?></span>
														<span class="item-title"><?php echo esc_html( $item['title'] ); ?></span>
													</div>
													<div class="item-action">
														<?php if ( $is_preview ) : ?>
															<a href="<?php echo esc_url( get_permalink( $item['id'] ) ); ?>" class="preview-badge" target="_blank">
																<span>👁 Free Preview</span>
															</a>
														<?php elseif ( $is_enrolled ) : ?>
															<a href="<?php echo esc_url( get_permalink( $item['id'] ) ); ?>" class="start-badge">
																<span>▶ Start Lesson</span>
															</a>
														<?php else : ?>
															<span class="lock-badge" title="Enroll to unlock">
																<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
																<span>Locked</span>
															</span>
														<?php endif; ?>
													</div>
												</li>
											<?php endforeach; ?>
										</ul>
									</div>
								</div>
							<?php endforeach; ?>
						</div>
					</div>
				<?php endif; ?>

				<!-- 4. Requirements & Prerequisites -->
				<?php if ( ! empty( $reqs_raw ) ) : 
					$reqs = array_filter( array_map( 'trim', explode( "\n", $reqs_raw ) ) );
				?>
					<div class="webtivus-section-card webtivus-card-requirements">
						<div class="webtivus-card-head">
							<span class="card-icon">📋</span>
							<h2 class="card-title">Requirements &amp; Prerequisites</h2>
						</div>
						<ul class="webtivus-reqs-list">
							<?php foreach ( $reqs as $req ) : ?>
								<li>
									<span class="bullet">•</span>
									<span><?php echo esc_html( $req ); ?></span>
								</li>
							<?php endforeach; ?>
						</ul>
					</div>
				<?php endif; ?>

				<!-- 5. Target Audience -->
				<?php if ( ! empty( $target_aud_raw ) ) : 
					$auds = array_filter( array_map( 'trim', explode( "\n", $target_aud_raw ) ) );
				?>
					<div class="webtivus-section-card webtivus-card-audience">
						<div class="webtivus-card-head">
							<span class="card-icon">👥</span>
							<h2 class="card-title">Who this course is for</h2>
						</div>
						<ul class="webtivus-reqs-list">
							<?php foreach ( $auds as $aud ) : ?>
								<li>
									<span class="bullet">✓</span>
									<span><?php echo esc_html( $aud ); ?></span>
								</li>
							<?php endforeach; ?>
						</ul>
					</div>
				<?php endif; ?>

				<!-- 6. Instructor Profile Card -->
				<div class="webtivus-section-card webtivus-card-instructor" id="instructor-section">
					<div class="webtivus-card-head">
						<span class="card-icon">👨‍🏫</span>
						<h2 class="card-title">Instructor</h2>
					</div>
					<div class="instructor-profile-box">
						<div class="instructor-header">
							<img src="<?php echo esc_url( $author_avatar ); ?>" alt="<?php echo esc_attr( $author_name ); ?>" class="instructor-profile-img">
							<div class="instructor-meta">
								<h3 class="instructor-name"><?php echo esc_html( $author_name ); ?></h3>
								<div class="instructor-tagline"><?php esc_html_e( 'Course Instructor &amp; Content Creator', 'webtivus-lms' ); ?></div>
								<div class="instructor-stats-row">
									<span>📚 <strong><?php esc_html_e( 'Course Author', 'webtivus-lms' ); ?></strong></span>
								</div>
							</div>
						</div>
						<div class="instructor-bio">
							<p><?php echo esc_html( $author_bio ); ?></p>
						</div>
					</div>
				</div>

			</div>

			<!-- Right Column: Premium Sticky Checkout Sidebar Card -->
			<div class="webtivus-sidebar-column">
				<div class="webtivus-sticky-sidebar-card">
					<!-- Media Video / Thumbnail Preview -->
					<div class="webtivus-sidebar-media">
						<img src="<?php echo esc_url( $thumb ); ?>" alt="<?php the_title_attribute(); ?>">
						<?php if ( ! empty( $first_preview_url ) ) : ?>
							<a href="<?php echo esc_url( $first_preview_url ); ?>" class="webtivus-media-play-overlay" target="_blank">
								<span class="play-btn-circle">▶</span>
								<span class="play-btn-text">Preview this course</span>
							</a>
						<?php else : ?>
							<div class="webtivus-media-badge-overlay">
								<span>HD Quality Video</span>
							</div>
						<?php endif; ?>
					</div>

					<div class="webtivus-sidebar-details">
						<!-- Pricing Display / Enrolled Status -->
						<?php if ( ! $is_enrolled ) : ?>
							<div class="webtivus-price-section">
								<?php if ( 'free' === $price_type ) : ?>
									<div class="price-main-tag">
										<span class="price-val">Free</span>
									</div>
								<?php else : ?>
									<div class="price-main-tag">
										<span class="price-val"><?php echo esc_html( $currency . ( $sale_price ?: $price ) ); ?></span>
										<?php if ( ! empty( $sale_price ) && ! empty( $price ) ) : ?>
											<del class="price-old"><?php echo esc_html( $currency . $price ); ?></del>
											<?php if ( $discount_percent > 0 ) : ?>
												<span class="price-discount-pill"><?php echo esc_html( $discount_percent ); ?>% OFF</span>
											<?php endif; ?>
										<?php endif; ?>
									</div>
								<?php endif; ?>
							</div>
						<?php else : ?>
							<div class="webtivus-enrolled-status-header" style="background: #f0fdf4; border: 1px solid #86efac; border-radius: 10px; padding: 12px 16px; margin-bottom: 16px; display: flex; align-items: center; gap: 10px;">
								<span style="font-size: 20px;">🎓</span>
								<div>
									<strong style="color: #15803d; font-size: 14px; display: block;">Enrolled Student Access</strong>
									<span style="color: #475569; font-size: 12px;">Full access unlocked to all course materials</span>
								</div>
							</div>
						<?php endif; ?>

						<!-- Direct CTA Action -->
						<div class="webtivus-sidebar-action">
							<?php if ( $is_enrolled ) : ?>
								<div class="webtivus-enrolled-banner">
									<span class="enrolled-check">✓</span>
									<strong>You are enrolled in this course!</strong>
									<div class="webtivus-progress-bar-wrap">
										<div class="webtivus-progress-bar" style="width: <?php echo esc_attr( $progress ); ?>%;"></div>
									</div>
									<a href="<?php echo esc_url( $first_lesson_url ); ?>" class="webtivus-btn-cta-main" style="text-decoration:none; display:block; text-align:center; background:#10b981; border-color:#059669;"><?php esc_html_e( 'Continue Learning →', 'webtivus-lms' ); ?></a>
								</div>
							<?php elseif ( $is_pending ) : ?>
								<div class="webtivus-pending-banner">
									<span style="font-size:24px; display:block; margin-bottom:4px;">⏳</span>
									<strong>Enrollment Pending Verification</strong>
									<p style="margin:4px 0 0; font-size:12.5px; line-height:1.4;">Your payment details are being verified by our team. Access will be unlocked shortly!</p>
								</div>
							<?php else : ?>
								<?php if ( 'paid' === $price_type && $wc_enabled && 'woocommerce_only' === $payment_mode && $wc_direct_url ) : ?>
									<a href="<?php echo esc_url( $wc_direct_url ); ?>" class="webtivus-btn-cta-main" id="btn-enroll-now-direct">
										Enroll Now (<?php echo esc_html( $currency . ( $sale_price ?: $price ) ); ?>) →
									</a>
								<?php elseif ( 'free' === $price_type ) : ?>
									<?php if ( is_user_logged_in() ) : 
										$free_enroll_url = wp_nonce_url( add_query_arg( array( 'action' => 'webtivus_free_enroll', 'course_id' => $course_id ), get_permalink( $course_id ) ), 'webtivus_free_enroll_' . $course_id );
									?>
										<a href="<?php echo esc_url( $free_enroll_url ); ?>" class="webtivus-btn-cta-main" id="btn-free-enroll-direct">
											<?php esc_html_e( 'Enroll for Free →', 'webtivus-lms' ); ?>
										</a>
									<?php else : 
										$login_page_id      = get_option( 'webtivus_student_login_page_id' );
										$login_url          = $login_page_id ? get_permalink( $login_page_id ) : home_url( '/student-login/' );
										$redirect_login_url = add_query_arg( 'redirect_to', get_permalink( $course_id ), $login_url );
									?>
										<a href="<?php echo esc_url( $redirect_login_url ); ?>" class="webtivus-btn-cta-main" id="btn-free-enroll-login">
											<?php esc_html_e( 'Sign In to Enroll Free →', 'webtivus-lms' ); ?>
										</a>
									<?php endif; ?>
								<?php else : ?>
									<button type="button" class="webtivus-btn-cta-main" id="btn-enroll-now" data-course-id="<?php echo esc_attr( $course_id ); ?>" data-price-type="<?php echo esc_attr( $price_type ); ?>" data-payment-engine="modal" data-checkout-url="<?php echo esc_url( $wc_direct_url ); ?>">
										Enroll Now (<?php echo esc_html( $currency . ( $sale_price ?: $price ) ); ?>) →
									</button>
									<div id="enroll-notice" style="margin-top:10px; font-weight:600; display:none;"></div>
								<?php endif; ?>
							<?php endif; ?>
						</div>

						<div class="webtivus-reassurance-row">
							<?php if ( ! $is_enrolled ) : ?>
								<span>⚡ <?php esc_html_e( 'Instant Access', 'webtivus-lms' ); ?></span> • <span>🌐 <?php esc_html_e( 'Full Lifetime Access', 'webtivus-lms' ); ?></span>
							<?php else : ?>
								<span>⚡ <?php esc_html_e( 'Lifetime Access', 'webtivus-lms' ); ?></span>
								<?php if ( 'yes' === $enable_cert ) : ?>
									 • <span>🏆 <?php esc_html_e( 'Certificate Track Active', 'webtivus-lms' ); ?></span>
								<?php endif; ?>
							<?php endif; ?>
						</div>

						<!-- Course Includes List -->
						<div class="webtivus-includes-section">
							<h4 class="includes-title"><?php esc_html_e( 'This course includes:', 'webtivus-lms' ); ?></h4>
							<ul class="includes-checklist">
								<?php if ( ! empty( $duration ) ) : ?>
								<li>
									<span class="inc-icon">🎥</span>
									<span><?php echo esc_html( $duration ); ?> <?php esc_html_e( 'on-demand content', 'webtivus-lms' ); ?></span>
								</li>
								<?php endif; ?>
								<li>
									<span class="inc-icon">📱</span>
									<span><?php esc_html_e( 'Access on Mobile and Desktop', 'webtivus-lms' ); ?></span>
								</li>
								<li>
									<span class="inc-icon">📂</span>
									<span><?php esc_html_e( 'Downloadable resources & sandbox exercises', 'webtivus-lms' ); ?></span>
								</li>
								<li>
									<span class="inc-icon">🤖</span>
									<span><?php esc_html_e( 'In-Player AI Learning Assistant', 'webtivus-lms' ); ?></span>
								</li>
								<?php if ( 'yes' === $enable_cert ) : ?>
								<li>
									<span class="inc-icon">🏆</span>
									<span><?php esc_html_e( 'Certificate of Completion', 'webtivus-lms' ); ?></span>
								</li>
								<?php endif; ?>
								<li>
									<span class="inc-icon">♾️</span>
									<span><?php esc_html_e( 'Full lifetime access', 'webtivus-lms' ); ?></span>
								</li>
							</ul>
						</div>

						<!-- Social Share Bar -->
						<div class="webtivus-share-section">
							<button type="button" class="btn-share-course" onclick="navigator.clipboard.writeText(window.location.href); alert('Course link copied to clipboard!');">
								🔗 Copy Shareable Course Link
							</button>
						</div>

					</div>
				</div>
			</div>
		</div>
	</div>
</div>
</div>
</div>

<?php if ( ! is_user_logged_in() ) : ?>
<!-- Student Auth Modal for Free Courses -->
<div class="webtivus-modal-overlay" id="webtivus-auth-modal" style="display:none;">
	<div class="webtivus-modal-card">
		<button type="button" class="webtivus-modal-close" id="btn-close-auth-modal">&times;</button>
		
		<div class="webtivus-modal-header">
			<h3>🎓 Start Learning Now</h3>
			<p>Sign in or create a student account to enroll in <strong><?php the_title(); ?></strong></p>
		</div>

		<div class="webtivus-modal-tabs">
			<button type="button" class="webtivus-modal-tab active" data-tab="tab-login">Sign In</button>
			<button type="button" class="webtivus-modal-tab" data-tab="tab-register">Create Account</button>
		</div>

		<!-- Sign In Form -->
		<form id="webtivus-form-modal-login" class="webtivus-modal-form active" data-course-id="<?php echo esc_attr( $course_id ); ?>">
			<div class="webtivus-form-group">
				<label>Username or Email Address</label>
				<input type="text" name="log" required placeholder="name@example.com" class="webtivus-input">
			</div>
			<div class="webtivus-form-group">
				<label>Password</label>
				<input type="password" name="pwd" required placeholder="••••••••" class="webtivus-input">
			</div>
			<button type="submit" class="webtivus-btn webtivus-btn-primary webtivus-btn-block" id="btn-submit-modal-login">
				Sign In &amp; Enroll →
			</button>
		</form>

		<!-- Register Form -->
		<form id="webtivus-form-modal-register" class="webtivus-modal-form" data-course-id="<?php echo esc_attr( $course_id ); ?>" style="display:none;">
			<div class="webtivus-form-group">
				<label>Full Name</label>
				<input type="text" name="name" required placeholder="Your Name" class="webtivus-input">
			</div>
			<div class="webtivus-form-group">
				<label>Email Address</label>
				<input type="email" name="email" required placeholder="name@example.com" class="webtivus-input">
			</div>
			<div class="webtivus-form-group">
				<label>Password</label>
				<input type="password" name="password" required placeholder="Minimum 6 characters" class="webtivus-input">
			</div>
			<button type="submit" class="webtivus-btn webtivus-btn-primary webtivus-btn-block" id="btn-submit-modal-register">
				Create Free Account →
			</button>
		</form>

		<div id="webtivus-auth-modal-msg" class="webtivus-modal-msg"></div>
	</div>
</div>
<?php endif; ?>

<!-- Webtivus Dual Checkout Modal (bKash/Nagad/Rocket TrxID & WooCommerce) -->
<div class="webtivus-modal-overlay" id="webtivus-checkout-modal" style="display:none;">
	<div class="webtivus-modal-card webtivus-checkout-card" style="max-width: 520px;">
		<button type="button" class="webtivus-modal-close" id="btn-close-checkout-modal">&times;</button>
		
		<div class="webtivus-checkout-header" style="border-bottom: 1px solid #f1f5f9; padding-bottom: 16px; margin-bottom: 20px;">
			<div class="checkout-course-meta" style="display:flex; gap:16px; align-items:center;">
				<img src="<?php echo esc_url( $thumb ); ?>" class="checkout-thumb" alt="<?php the_title_attribute(); ?>" style="width: 64px; height: 64px; border-radius: 8px; object-fit: cover; flex-shrink: 0;">
				<div>
					<span class="checkout-badge" style="background:rgba(var(--webtivus-primary-rgb), 0.12); color:var(--webtivus-primary-hover); font-size:11px; font-weight:700; padding:2px 8px; border-radius:12px;">🎓 COURSE ENROLLMENT</span>
					<h3 class="checkout-course-title" style="margin: 4px 0 6px; font-size: 16px; color: #0f172a; line-height: 1.3;"><?php the_title(); ?></h3>
					<div class="checkout-price-tag" style="display:flex; align-items:center; gap:8px;">
						<span style="color:#64748b; font-size:13px;">Course Fee:</span>
						<strong style="color:var(--webtivus-primary, #10b981); font-size:18px;"><?php echo esc_html( $currency . ( $sale_price ?: $price ) ); ?></strong>
						<?php if ( ! empty( $sale_price ) ) : ?>
							<del style="color:#94a3b8; font-size:13px;"><?php echo esc_html( $currency . $price ); ?></del>
						<?php endif; ?>
					</div>
				</div>
			</div>
		</div>

		<?php
		$bkash_enabled  = get_option( 'webtivus_bkash_enabled', 'yes' );
		$nagad_enabled  = get_option( 'webtivus_nagad_enabled', 'yes' );
		$rocket_enabled = get_option( 'webtivus_rocket_enabled', 'no' );

		$bkash_num      = get_option( 'webtivus_bkash_number', '' );
		$bkash_type     = get_option( 'webtivus_bkash_type', 'Personal' );
		$nagad_num      = get_option( 'webtivus_nagad_number', '' );
		$nagad_type     = get_option( 'webtivus_nagad_type', 'Merchant' );
		$rocket_num     = get_option( 'webtivus_rocket_number', '' );
		$instructions   = get_option( 'webtivus_payment_instructions', '' );
		$is_dual_mode   = ( 'both' === $payment_mode && $wc_enabled );
		?>

		<?php if ( $is_dual_mode ) : ?>
			<div class="webtivus-modal-tabs" style="margin-bottom: 20px;">
				<button type="button" class="webtivus-m-tab active" data-tab="tab-pay-mobile" style="flex:1;">
					📱 Mobile Banking (TrxID)
				</button>
				<button type="button" class="webtivus-m-tab" data-tab="tab-pay-wc" style="flex:1;">
					💳 Card / Online Pay
				</button>
			</div>
		<?php else : ?>
			<div style="margin-bottom: 16px;">
				<h4 style="margin:0 0 4px; font-size: 15px; color: #0f172a; font-weight: 700;">📱 Direct Mobile Banking Payment</h4>
				<p style="margin:0; font-size: 12.5px; color: #64748b;">Send the course fee to any designated account below and submit your TrxID.</p>
			</div>
		<?php endif; ?>

		<!-- TAB 1: Mobile Banking (bKash/Nagad/Rocket TrxID) -->
		<div class="webtivus-m-form active" id="tab-pay-mobile">
			<!-- Account Numbers Display Cards -->
			<div class="webtivus-accounts-row" style="display:grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap:12px; margin-bottom: 18px;">
				<?php if ( 'yes' === $bkash_enabled && ! empty( $bkash_num ) ) : ?>
					<div class="acc-box" style="background: #fdf2f8; border: 1.5px solid #fbcfe8; border-radius: 8px; padding: 10px 12px;">
						<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:4px;">
							<strong style="color: #db2777; font-size: 13px;">bKash (<?php echo esc_html( $bkash_type ); ?>)</strong>
							<button type="button" class="btn-copy-acc" data-copy="<?php echo esc_attr( $bkash_num ); ?>" style="font-size:11px; padding:2px 8px; cursor:pointer;">Copy</button>
						</div>
						<div style="font-size: 15px; font-weight: 800; color: #831843; font-family: monospace;"><?php echo esc_html( $bkash_num ); ?></div>
					</div>
				<?php endif; ?>

				<?php if ( 'yes' === $nagad_enabled && ! empty( $nagad_num ) ) : ?>
					<div class="acc-box" style="background: #fff7ed; border: 1.5px solid #fed7aa; border-radius: 8px; padding: 10px 12px;">
						<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:4px;">
							<strong style="color: #ea580c; font-size: 13px;">Nagad (<?php echo esc_html( $nagad_type ); ?>)</strong>
							<button type="button" class="btn-copy-acc" data-copy="<?php echo esc_attr( $nagad_num ); ?>" style="font-size:11px; padding:2px 8px; cursor:pointer;">Copy</button>
						</div>
						<div style="font-size: 15px; font-weight: 800; color: #9a3412; font-family: monospace;"><?php echo esc_html( $nagad_num ); ?></div>
					</div>
				<?php endif; ?>

				<?php if ( 'yes' === $rocket_enabled && ! empty( $rocket_num ) ) : ?>
					<div class="acc-box" style="background: #faf5ff; border: 1.5px solid #e9d5ff; border-radius: 8px; padding: 10px 12px;">
						<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:4px;">
							<strong style="color: #9333ea; font-size: 13px;">Rocket</strong>
							<button type="button" class="btn-copy-acc" data-copy="<?php echo esc_attr( $rocket_num ); ?>" style="font-size:11px; padding:2px 8px; cursor:pointer;">Copy</button>
						</div>
						<div style="font-size: 15px; font-weight: 800; color: #581c87; font-family: monospace;"><?php echo esc_html( $rocket_num ); ?></div>
					</div>
				<?php endif; ?>
			</div>

			<?php if ( ! empty( $instructions ) ) : ?>
				<div class="webtivus-instructions-box" style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:12px; font-size:12.5px; line-height:1.6; color:#475569; margin-bottom:18px;">
					<?php echo nl2br( esc_html( $instructions ) ); ?>
				</div>
			<?php endif; ?>

			<!-- TrxID Submission Form -->
			<form id="webtivus-manual-payment-form" data-course-id="<?php echo esc_attr( $course_id ); ?>">
				<?php if ( ! is_user_logged_in() ) : ?>
					<div style="display:grid; grid-template-columns: 1fr 1fr; gap:12px; margin-bottom:12px;">
						<div class="webtivus-form-group" style="margin-bottom:0;">
							<label style="font-size:13px; font-weight:600; color:#334155; display:block; margin-bottom:4px;">Full Name <span style="color:#ef4444;">*</span></label>
							<input type="text" name="guest_name" required placeholder="Your Name" style="width:100%; padding:9px 12px; border-radius:8px; border:1.5px solid #cbd5e1; font-size:13.5px; box-sizing:border-box;">
						</div>
						<div class="webtivus-form-group" style="margin-bottom:0;">
							<label style="font-size:13px; font-weight:600; color:#334155; display:block; margin-bottom:4px;">Email Address <span style="color:#ef4444;">*</span></label>
							<input type="email" name="guest_email" required placeholder="student@example.com" style="width:100%; padding:9px 12px; border-radius:8px; border:1.5px solid #cbd5e1; font-size:13.5px; box-sizing:border-box;">
						</div>
					</div>
				<?php endif; ?>

				<div style="display:grid; grid-template-columns: 1fr 1fr; gap:12px; margin-bottom:12px;">
					<div class="webtivus-form-group" style="margin-bottom:0;">
						<label style="font-size:13px; font-weight:600; color:#334155; display:block; margin-bottom:4px;">Payment Method <span style="color:#ef4444;">*</span></label>
						<select name="payment_method" required style="width:100%; padding:9px 12px; border-radius:8px; border:1.5px solid #cbd5e1; font-size:13.5px;">
							<?php if ( 'yes' === $bkash_enabled ) : ?><option value="bkash">bKash</option><?php endif; ?>
							<?php if ( 'yes' === $nagad_enabled ) : ?><option value="nagad">Nagad</option><?php endif; ?>
							<?php if ( 'yes' === $rocket_enabled ) : ?><option value="rocket">Rocket</option><?php endif; ?>
							<option value="bank">Bank Transfer</option>
						</select>
					</div>
					<div class="webtivus-form-group" style="margin-bottom:0;">
						<label style="font-size:13px; font-weight:600; color:#334155; display:block; margin-bottom:4px;">Sender Phone Number <span style="color:#ef4444;">*</span></label>
						<input type="text" name="payment_sender_no" required placeholder="017XXXXXXXX" style="width:100%; padding:9px 12px; border-radius:8px; border:1.5px solid #cbd5e1; font-size:13.5px; box-sizing:border-box;">
					</div>
				</div>

				<div class="webtivus-form-group" style="margin-bottom:18px;">
					<label style="font-size:13px; font-weight:600; color:#334155; display:block; margin-bottom:4px;">Transaction ID (TrxID) <span style="color:#ef4444;">*</span></label>
					<input type="text" name="payment_trx_id" required placeholder="e.g. 9JH761XA2B" style="width:100%; padding:10px 12px; border-radius:8px; border:1.5px solid #cbd5e1; font-size:14px; text-transform:uppercase; font-family:monospace; font-weight:700; box-sizing:border-box;">
				</div>

				<button type="submit" class="webtivus-btn webtivus-btn-primary webtivus-btn-block" id="btn-submit-manual-trx" style="padding:12px; font-size:14.5px; font-weight:700; width:100%;">
					Submit Enrollment &amp; TrxID →
				</button>
			</form>
			<div id="webtivus-manual-payment-msg" class="webtivus-modal-msg" style="margin-top:12px;"></div>
		</div>

		<?php if ( $is_dual_mode ) : ?>
			<!-- TAB 2: WooCommerce Automated Checkout -->
			<div class="webtivus-m-form" id="tab-pay-wc" style="display:none;">
				<div style="text-align:center; padding: 25px 15px;">
					<div style="font-size: 42px; margin-bottom: 12px;">💳</div>
					<h4 style="margin: 0 0 8px; font-size: 18px; color:#0f172a;">Instant Card &amp; Online Payment</h4>
					<p style="color:#64748b; font-size:13.5px; max-width:380px; margin: 0 auto 20px; line-height: 1.5;">
						Pay securely using Credit/Debit Card or supported online gateways via WooCommerce. Your access will be unlocked instantly!
					</p>
					<a href="<?php echo esc_url( $wc_direct_url ); ?>" class="webtivus-btn webtivus-btn-primary" id="btn-wc-direct-checkout" style="display:inline-block; padding:12px 24px; font-size:14px; font-weight:700; text-decoration:none;">
						Proceed to WooCommerce Checkout →
					</a>
				</div>
			</div>
		<?php endif; ?>
	</div>
</div>
<?php
} );
get_footer();
