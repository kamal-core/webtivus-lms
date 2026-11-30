<?php
/**
 * Webtivus LMS Frontend Shortcodes & Dashboards
 *
 * @package WebtivusLMS\Frontend
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Custom LMS tables (wp_webtivus_*) require direct SQL queries with table prefixes.

class Webtivus_LMS_Shortcodes {

	public static function init() {
		add_shortcode( 'webtivus_courses', array( __CLASS__, 'render_courses_catalog' ) );
		add_shortcode( 'webtivus_featured_courses', array( __CLASS__, 'render_featured_courses' ) );
		add_shortcode( 'webtivus_course_card', array( __CLASS__, 'render_single_course_card' ) );
		add_shortcode( 'webtivus_student_dashboard', array( __CLASS__, 'render_student_dashboard' ) );
		add_shortcode( 'webtivus_instructor_dashboard', array( __CLASS__, 'render_instructor_dashboard' ) );
		add_shortcode( 'webtivus_become_instructor', array( __CLASS__, 'render_become_instructor' ) );
		add_shortcode( 'webtivus_instructor_register', array( __CLASS__, 'render_become_instructor' ) );
		add_shortcode( 'webtivus_header_auth', array( __CLASS__, 'render_header_auth' ) );
		add_shortcode( 'webtivus_student_auth', array( __CLASS__, 'render_student_auth' ) );

		add_action( 'wp_ajax_webtivus_student_login', array( __CLASS__, 'ajax_student_login' ) );
		add_action( 'wp_ajax_nopriv_webtivus_student_login', array( __CLASS__, 'ajax_student_login' ) );
		add_action( 'wp_ajax_webtivus_student_register', array( __CLASS__, 'ajax_student_register' ) );
		add_action( 'wp_ajax_nopriv_webtivus_student_register', array( __CLASS__, 'ajax_student_register' ) );

		// 1-Click Instructor Upgrade for logged-in users
		add_action( 'wp_ajax_webtivus_apply_instructor', array( __CLASS__, 'ajax_apply_instructor' ) );
		add_action( 'wp_ajax_webtivus_update_instructor_profile', array( __CLASS__, 'ajax_update_instructor_profile' ) );
		add_action( 'wp_ajax_webtivus_frontend_save_course', array( __CLASS__, 'ajax_frontend_save_course' ) );
		add_action( 'wp_ajax_webtivus_frontend_get_course_data', array( __CLASS__, 'ajax_frontend_get_course_data' ) );
		add_action( 'wp_ajax_webtivus_frontend_get_curriculum', array( __CLASS__, 'ajax_frontend_get_curriculum' ) );
		add_action( 'wp_ajax_webtivus_frontend_add_topic', array( __CLASS__, 'ajax_frontend_add_topic' ) );
		add_action( 'wp_ajax_webtivus_frontend_delete_topic', array( __CLASS__, 'ajax_frontend_delete_topic' ) );
		add_action( 'wp_ajax_webtivus_frontend_save_lesson', array( __CLASS__, 'ajax_frontend_save_lesson' ) );
		add_action( 'wp_ajax_webtivus_frontend_save_quiz', array( __CLASS__, 'ajax_frontend_save_quiz' ) );
		add_action( 'wp_ajax_webtivus_frontend_save_assignment', array( __CLASS__, 'ajax_frontend_save_assignment' ) );
		add_action( 'wp_ajax_webtivus_frontend_delete_item', array( __CLASS__, 'ajax_frontend_delete_item' ) );
		add_action( 'wp_ajax_webtivus_frontend_get_item_data', array( __CLASS__, 'ajax_frontend_get_item_data' ) );

		add_action( 'template_redirect', array( __CLASS__, 'handle_free_course_enrollment' ) );
		add_action( 'template_redirect', array( __CLASS__, 'maybe_redirect_instructor_from_student_dashboard' ) );

		add_action( 'wp_ajax_webtivus_enroll_course', array( __CLASS__, 'ajax_enroll_course' ) );
		add_action( 'wp_ajax_nopriv_webtivus_enroll_course', array( __CLASS__, 'ajax_enroll_course' ) );

		add_action( 'wp_ajax_webtivus_auth_and_enroll', array( __CLASS__, 'ajax_auth_and_enroll' ) );
		add_action( 'wp_ajax_nopriv_webtivus_auth_and_enroll', array( __CLASS__, 'ajax_auth_and_enroll' ) );

		add_action( 'wp_ajax_webtivus_update_student_profile', array( __CLASS__, 'ajax_update_student_profile' ) );

		// Mobile Banking (bKash/Nagad/Rocket) TrxID submission
		add_action( 'wp_ajax_webtivus_submit_manual_payment', array( __CLASS__, 'ajax_submit_manual_payment' ) );
		add_action( 'wp_ajax_nopriv_webtivus_submit_manual_payment', array( __CLASS__, 'ajax_submit_manual_payment' ) );

		// WooCommerce Instant Checkout Redirect (H-SEC-4: Requires Login)
		add_action( 'wp_ajax_webtivus_wc_checkout_redirect', array( __CLASS__, 'ajax_wc_checkout_redirect' ) );

		// WooCommerce Native Integration (WordPress.org Best Practice)
		add_filter( 'woocommerce_checkout_registration_required', array( __CLASS__, 'wc_require_registration_for_courses' ) );
		add_action( 'woocommerce_created_customer', array( __CLASS__, 'wc_customer_assigned_student_role' ), 10, 3 );
		add_filter( 'woocommerce_payment_complete_order_status', array( __CLASS__, 'wc_course_order_status_completed' ), 10, 3 );
		add_action( 'woocommerce_payment_complete', array( __CLASS__, 'wc_order_completed_enrol' ) );
		add_action( 'woocommerce_order_status_completed', array( __CLASS__, 'wc_order_completed_enrol' ) );
		add_action( 'woocommerce_order_status_processing', array( __CLASS__, 'wc_order_completed_enrol' ) );
		add_action( 'woocommerce_order_status_cancelled', array( __CLASS__, 'wc_order_cancelled_revoke' ) );
		add_action( 'woocommerce_order_status_refunded', array( __CLASS__, 'wc_order_cancelled_revoke' ) );
		add_action( 'woocommerce_thankyou', array( __CLASS__, 'wc_thankyou_course_access' ), 5 );

		// WooCommerce My Account & Dashboard integration
		add_filter( 'woocommerce_account_menu_items', array( __CLASS__, 'wc_account_add_lms_menu_item' ) );
		add_filter( 'woocommerce_get_endpoint_url', array( __CLASS__, 'wc_account_lms_endpoint_url' ), 10, 4 );
		add_action( 'woocommerce_account_dashboard', array( __CLASS__, 'wc_account_dashboard_lms_card' ), 5 );

		// Student & Instructor Protection & Redirections away from /wp-admin/
		add_action( 'admin_init', array( __CLASS__, 'prevent_student_admin_access' ) );
		add_filter( 'login_redirect', array( __CLASS__, 'student_login_redirect' ), 10, 3 );
		add_filter( 'show_admin_bar', array( __CLASS__, 'hide_admin_bar_for_students' ), 999 );
	}

	/**
	 * Prevent students & instructors from accessing /wp-admin/ default dashboard
	 * Only administrators (manage_options) have backend wp-admin access.
	 */
	public static function prevent_student_admin_access() {
		if ( wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
			return;
		}

		if ( is_user_logged_in() && ! current_user_can( 'manage_options' ) ) {
			$user  = wp_get_current_user();
			$roles = (array) $user->roles;

			if ( in_array( 'webtivus_instructor', $roles, true ) ) {
				$dashboard_id = get_option( 'webtivus_instructor_dashboard_page_id', 24 );
				$target_url   = $dashboard_id ? get_permalink( $dashboard_id ) : home_url( '/instructor-dashboard/' );
			} else {
				$dashboard_id = get_option( 'webtivus_student_dashboard_page_id', 23 );
				$target_url   = $dashboard_id ? get_permalink( $dashboard_id ) : home_url( '/student-dashboard/' );
			}

			wp_safe_redirect( $target_url );
			exit;
		}
	}

	/**
	 * Redirect students & instructors to their appropriate frontend dashboard upon login
	 */
	public static function student_login_redirect( $redirect_to, $request, $user ) {
		if ( isset( $user->roles ) && is_array( $user->roles ) ) {
			if ( in_array( 'webtivus_instructor', $user->roles, true ) ) {
				$dashboard_id = get_option( 'webtivus_instructor_dashboard_page_id', 24 );
				return $dashboard_id ? get_permalink( $dashboard_id ) : home_url( '/instructor-dashboard/' );
			}
			if ( in_array( 'webtivus_student', $user->roles, true ) || in_array( 'subscriber', $user->roles, true ) ) {
				$dashboard_id = get_option( 'webtivus_student_dashboard_page_id', 23 );
				return $dashboard_id ? get_permalink( $dashboard_id ) : home_url( '/student-dashboard/' );
			}
		}
		return $redirect_to;
	}

	/**
	 * Early safe redirect for instructors visiting student dashboard on template_redirect before headers are sent
	 */
	public static function maybe_redirect_instructor_from_student_dashboard() {
		if ( ! is_user_logged_in() || is_admin() || wp_doing_ajax() ) {
			return;
		}

		$student_dash_id = get_option( 'webtivus_student_dashboard_page_id', 23 );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only URL query flag.
		if ( is_page( $student_dash_id ) && ! isset( $_GET['student_view'] ) ) {
			$user = wp_get_current_user();
			$is_instructor = in_array( 'webtivus_instructor', (array) $user->roles, true ) && ! in_array( 'administrator', (array) $user->roles, true );
			if ( $is_instructor ) {
				global $wpdb;
				$enrolments_count = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->prefix}webtivus_enrolments WHERE user_id = %d AND status = 'enrolled'", $user->ID ) );
				if ( 0 === $enrolments_count ) {
					$instructor_dash_id  = get_option( 'webtivus_instructor_dashboard_page_id', 24 );
					$instructor_dash_url = $instructor_dash_id ? get_permalink( $instructor_dash_id ) : home_url( '/instructor-dashboard/' );
					wp_safe_redirect( $instructor_dash_url );
					exit;
				}
			}
		}
	}

	/**
	 * Hide the black WordPress admin bar for student & instructor users (non-admins)
	 */
	public static function hide_admin_bar_for_students( $show ) {
		if ( is_user_logged_in() && ! current_user_can( 'manage_options' ) ) {
			return false;
		}
		return $show;
	}

	/**
	 * Ajax: Update Student Profile from Frontend
	 */
	public static function ajax_update_student_profile() {
		check_ajax_referer( 'webtivus_frontend_nonce', 'nonce' );

		if ( ! is_user_logged_in() ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Please log in.', 'webtivus-lms' ) ) );
		}

		$user_id      = get_current_user_id();
		$current_user = wp_get_current_user();
		$name         = isset( $_POST['display_name'] ) ? sanitize_text_field( wp_unslash( $_POST['display_name'] ) ) : '';
		$email        = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- password fields must not be sanitized.
		$new_pass     = isset( $_POST['new_password'] ) ? (string) wp_unslash( $_POST['new_password'] ) : '';
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- password fields must not be sanitized.
		$cur_pass     = isset( $_POST['current_password'] ) ? (string) wp_unslash( $_POST['current_password'] ) : '';

		$is_email_change = ( ! empty( $email ) && $email !== $current_user->user_email );
		$is_pass_change  = ( ! empty( $new_pass ) );

		if ( $is_email_change || $is_pass_change ) {
			if ( empty( $cur_pass ) || ! wp_check_password( $cur_pass, $current_user->user_pass, $user_id ) ) {
				wp_send_json_error( array( 'message' => esc_html__( 'Current password is required and must be correct to change your email or password.', 'webtivus-lms' ) ) );
			}
		}

		$update_data = array( 'ID' => $user_id );

		if ( ! empty( $name ) ) {
			$update_data['display_name'] = $name;
		}

		if ( $is_email_change ) {
			if ( ! is_email( $email ) ) {
				wp_send_json_error( array( 'message' => esc_html__( 'Please enter a valid email address.', 'webtivus-lms' ) ) );
			}
			$existing = email_exists( $email );
			if ( $existing && intval( $existing ) !== intval( $user_id ) ) {
				wp_send_json_error( array( 'message' => esc_html__( 'This email is already in use by another account.', 'webtivus-lms' ) ) );
			}
			$update_data['user_email'] = $email;
		}

		if ( $is_pass_change ) {
			if ( strlen( $new_pass ) < 6 ) {
				wp_send_json_error( array( 'message' => esc_html__( 'Password must be at least 6 characters.', 'webtivus-lms' ) ) );
			}
			$update_data['user_pass'] = $new_pass;
		}

		$res = wp_update_user( $update_data );
		if ( is_wp_error( $res ) ) {
			wp_send_json_error( array( 'message' => $res->get_error_message() ) );
		}

		wp_send_json_success( array( 'message' => esc_html__( '✓ Profile updated successfully!', 'webtivus-lms' ) ) );
	}

	/**
	 * Shortcode: [webtivus_courses]
	 *
	 * Attributes:
	 * - count: Number of courses to show (default: 12)
	 * - columns: Grid columns (2, 3, 4; default: 3)
	 * - category: Filter by category slug (default: '')
	 * - level: Filter by difficulty level slug (default: '')
	 * - price: Filter by price type ('free', 'paid', default: '')
	 * - orderby: 'date', 'title', 'rand', 'menu_order' (default: 'date')
	 * - order: 'ASC', 'DESC' (default: 'DESC')
	 * - show_hero: 'yes' or 'no' (default: 'yes')
	 * - show_search: 'yes' or 'no' (default: 'yes')
	 * - show_filter: 'yes' or 'no' (default: 'yes')
	 * - show_sort: 'yes' or 'no' (default: 'yes')
	 * - hero_title: Custom hero headline
	 * - hero_subtitle: Custom hero subheading
	 */
	public static function render_courses_catalog( $atts = array() ) {
		// Read site-wide defaults from Admin Settings
		$opt_show_hero    = get_option( 'webtivus_catalog_show_hero', 'yes' );
		$opt_hero_badge   = get_option( 'webtivus_catalog_hero_badge', '🎓 WEBTIVUS LMS ACADEMY' );
		$opt_hero_title   = get_option( 'webtivus_catalog_hero_title', __( 'Explore Our Masterclass Courses', 'webtivus-lms' ) );
		$opt_hero_sub     = get_option( 'webtivus_catalog_hero_subtitle', __( 'Level up your skills with project-driven courses, interactive live code sandboxes, proctored quizzes, and verified certificates.', 'webtivus-lms' ) );
		$opt_hero_pill1   = get_option( 'webtivus_catalog_hero_pill1', 'Specialized Masterclasses' );
		$opt_hero_pill2   = get_option( 'webtivus_catalog_hero_pill2', '100% Project & Quiz Driven' );
		$opt_hero_pill3   = get_option( 'webtivus_catalog_hero_pill3', '24/7 In-Player AI Tutor' );
		$opt_show_card    = get_option( 'webtivus_catalog_show_hero_card', 'yes' );
		$opt_show_search  = get_option( 'webtivus_catalog_show_search', 'yes' );
		$opt_show_filter  = get_option( 'webtivus_catalog_show_filter', 'yes' );
		$opt_show_sort    = get_option( 'webtivus_catalog_show_sort', 'yes' );
		$opt_columns      = get_option( 'webtivus_catalog_columns', '3' );

		$atts = shortcode_atts(
			array(
				'count'         => 12,
				'columns'       => $opt_columns,
				'category'      => '',
				'level'         => '',
				'price'         => '',
				'orderby'       => 'date',
				'order'         => 'DESC',
				'show_hero'     => $opt_show_hero,
				'show_search'   => $opt_show_search,
				'show_filter'   => $opt_show_filter,
				'show_sort'     => $opt_show_sort,
				'hero_badge'    => $opt_hero_badge,
				'hero_title'    => $opt_hero_title,
				'hero_subtitle' => $opt_hero_sub,
			),
			$atts,
			'webtivus_courses'
		);

		$paged = ( get_query_var( 'paged' ) ) ? get_query_var( 'paged' ) : 1;

		$query_args = array(
			'post_type'      => 'webtivus_course',
			'post_status'    => 'publish',
			'posts_per_page' => intval( $atts['count'] ),
			'paged'          => $paged,
			'orderby'        => sanitize_key( $atts['orderby'] ),
			'order'          => sanitize_key( $atts['order'] ),
		);

		// Tax query for category / level
		$tax_query = array();
		if ( ! empty( $atts['category'] ) ) {
			$tax_query[] = array(
				'taxonomy' => 'course_category',
				'field'    => 'slug',
				'terms'    => array_map( 'trim', explode( ',', $atts['category'] ) ),
			);
		}
		if ( ! empty( $atts['level'] ) ) {
			$tax_query[] = array(
				'taxonomy' => 'course_level',
				'field'    => 'slug',
				'terms'    => array_map( 'trim', explode( ',', $atts['level'] ) ),
			);
		}
		if ( ! empty( $tax_query ) ) {
			$tax_query['relation']   = 'AND';
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- standard taxonomy filter for course catalog archive
			$query_args['tax_query'] = $tax_query;
		}

		// Meta query for price type
		if ( ! empty( $atts['price'] ) ) {
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- filtered course catalog lookup by price type
			$query_args['meta_query'] = array(
				array(
					'key'   => '_webtivus_price_type',
					'value' => sanitize_text_field( $atts['price'] ),
				),
			);
		}

		$courses    = new WP_Query( $query_args );
		$categories = get_terms( array( 'taxonomy' => 'course_category', 'hide_empty' => true ) );

		ob_start();
		?>
		<div class="webtivus-catalog-wrap">
			<?php if ( 'yes' === $atts['show_hero'] ) : ?>
				<!-- Hero Section with Responsive 2-Column Showcase -->
				<div class="webtivus-catalog-hero">
					<div class="webtivus-hero-grid <?php echo ( 'yes' === $opt_show_card ) ? 'has-card' : 'no-card'; ?>">
						<div class="webtivus-hero-inner">
							<?php if ( ! empty( $atts['hero_badge'] ) ) : ?>
								<span class="webtivus-hero-badge"><?php echo esc_html( $atts['hero_badge'] ); ?></span>
							<?php endif; ?>
							<h1 class="webtivus-hero-title"><?php echo esc_html( $atts['hero_title'] ); ?></h1>
							<p class="webtivus-hero-subtitle"><?php echo esc_html( $atts['hero_subtitle'] ); ?></p>
							<div class="webtivus-hero-stats">
								<div class="h-stat-pill"><strong><?php echo esc_html( $courses->found_posts ); ?>+</strong> <?php echo esc_html( $opt_hero_pill1 ); ?></div>
								<div class="h-stat-pill"><strong>100%</strong> <?php echo esc_html( $opt_hero_pill2 ); ?></div>
								<div class="h-stat-pill"><strong>AI</strong> <?php echo esc_html( $opt_hero_pill3 ); ?></div>
							</div>
						</div>

						<?php if ( 'yes' === $opt_show_card ) : ?>
							<div class="webtivus-hero-showcase-card">
								<div class="h-card-header">
									<span class="h-card-dot red"></span>
									<span class="h-card-dot yellow"></span>
									<span class="h-card-dot green"></span>
									<span class="h-card-title">🚀 Next-Gen LMS Academy</span>
								</div>
								<div class="h-card-body">
									<div class="h-showcase-item">
										<div class="h-item-icon">⚡</div>
										<div class="h-item-text">
											<strong>Live Code Playgrounds</strong>
											<span>HTML, CSS & JS interactive sandboxes</span>
										</div>
									</div>
									<div class="h-showcase-item">
										<div class="h-item-icon">🤖</div>
										<div class="h-item-text">
											<strong>In-Player AI Tutor</strong>
											<span>Context-aware assistance during lessons</span>
										</div>
									</div>
									<div class="h-showcase-item">
										<div class="h-item-icon">🛡️</div>
										<div class="h-item-text">
											<strong>Anti-Cheat Proctoring</strong>
											<span>Tab-switching logs & dynamic security</span>
										</div>
									</div>
									<div class="h-showcase-item">
										<div class="h-item-icon">📜</div>
										<div class="h-item-text">
											<strong>Verifiable QR Certificates</strong>
											<span>Industry recognized completion badges</span>
										</div>
									</div>
								</div>
								<div class="h-card-footer">
									<span class="pulse-live"></span>
									<span>100% Interactive Hands-On Learning</span>
								</div>
							</div>
						<?php endif; ?>
					</div>
				</div>
			<?php endif; ?>

			<!-- Search & Filter Toolbar with View Switcher & Collapsible Filter Toggle -->
			<?php if ( 'yes' === $atts['show_search'] || 'yes' === $atts['show_filter'] || 'yes' === $atts['show_sort'] ) : ?>
				<div class="webtivus-catalog-toolbar">
					<div class="webtivus-toolbar-main">
						<div class="toolbar-left-group">
							<?php if ( 'yes' === $atts['show_filter'] ) : ?>
								<button type="button" class="webtivus-btn-toggle-filters" id="btn-toggle-filters" aria-expanded="false">
									<span class="filter-toggle-icon">☰</span>
									<span class="filter-toggle-text"><?php esc_html_e( 'Show Filters +', 'webtivus-lms' ); ?></span>
								</button>
							<?php endif; ?>

							<?php if ( 'yes' === $atts['show_search'] ) : ?>
								<div class="webtivus-search-box">
									<input type="text" id="webtivus-course-search" placeholder="<?php esc_attr_e( 'Type to search courses...', 'webtivus-lms' ); ?>" autocomplete="off">
									<span class="search-icon dashicons dashicons-search"></span>
									<button type="button" id="webtivus-search-clear" style="display:none;" title="Clear search">&times;</button>
								</div>
							<?php endif; ?>
						</div>

						<div class="toolbar-right-group">
							<span id="webtivus-results-count" class="webtivus-results-count">
								<?php
								/* translators: %d: number of courses found */
								echo esc_html( sprintf( __( 'Showing %d results', 'webtivus-lms' ), absint( $courses->found_posts ) ) );
								?>
							</span>

							<!-- View Switcher (List vs Grid) -->
							<div class="webtivus-view-switcher">
								<button type="button" class="view-btn view-btn-list" id="btn-view-list" data-view="list" title="<?php esc_attr_e( 'List View', 'webtivus-lms' ); ?>">
									<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><line x1="8" y1="6" x2="21" y2="6"></line><line x1="8" y1="12" x2="21" y2="12"></line><line x1="8" y1="18" x2="21" y2="18"></line><line x1="3" y1="6" x2="3.01" y2="6"></line><line x1="3" y1="12" x2="3.01" y2="12"></line><line x1="3" y1="18" x2="3.01" y2="18"></line></svg>
								</button>
								<button type="button" class="view-btn view-btn-grid active" id="btn-view-grid" data-view="grid" title="<?php esc_attr_e( 'Grid View', 'webtivus-lms' ); ?>">
									<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><rect x="3" y="3" width="7" height="7"></rect><rect x="14" y="3" width="7" height="7"></rect><rect x="14" y="14" width="7" height="7"></rect><rect x="3" y="14" width="7" height="7"></rect></svg>
								</button>
							</div>

							<?php if ( 'yes' === $atts['show_sort'] ) : ?>
								<div class="webtivus-sort-wrap">
									<select id="webtivus-course-sort" class="webtivus-sort-select">
										<option value="newest"><?php esc_html_e( '✨ Newest First', 'webtivus-lms' ); ?></option>
										<option value="title"><?php esc_html_e( '🔤 Alphabetical (A-Z)', 'webtivus-lms' ); ?></option>
										<option value="price-low"><?php esc_html_e( '💵 Price: Low to High', 'webtivus-lms' ); ?></option>
										<option value="price-high"><?php esc_html_e( '💎 Price: High to Low', 'webtivus-lms' ); ?></option>
									</select>
								</div>
							<?php endif; ?>
						</div>
					</div>
				</div>
			<?php endif; ?>

			<!-- Main Layout: Collapsible Sidebar + Courses Grid/List Area -->
			<div class="webtivus-catalog-main-layout" id="webtivus-catalog-layout">
				<!-- Collapsible Filter Sidebar (Starts hidden by default) -->
				<aside class="webtivus-filter-sidebar" id="webtivus-filter-sidebar" style="display: none;">
					<div class="filter-sidebar-header">
						<h4><?php esc_html_e( 'Filters', 'webtivus-lms' ); ?></h4>
						<button type="button" class="filter-reset-link" id="webtivus-sidebar-reset"><?php esc_html_e( 'Reset All', 'webtivus-lms' ); ?></button>
					</div>

					<!-- Category Checklist -->
					<?php if ( ! empty( $categories ) && ! is_wp_error( $categories ) ) : ?>
						<div class="filter-widget">
							<h5 class="filter-widget-title"><?php esc_html_e( 'Category', 'webtivus-lms' ); ?></h5>
							<ul class="filter-checklist">
								<?php foreach ( $categories as $cat ) : ?>
									<li>
										<label>
											<input type="checkbox" class="webtivus-filter-cat-cb" value="<?php echo esc_attr( $cat->slug ); ?>">
											<span class="label-text"><?php echo esc_html( $cat->name ); ?></span>
											<span class="count"><?php echo esc_html( $cat->count ); ?></span>
										</label>
									</li>
								<?php endforeach; ?>
							</ul>
						</div>
					<?php endif; ?>

					<!-- Instructor Filter -->
					<?php
					$instructors = get_users( array( 'role__in' => array( 'administrator', 'editor', 'author', 'webtivus_instructor' ) ) );
					if ( ! empty( $instructors ) ) : ?>
						<div class="filter-widget">
							<h5 class="filter-widget-title"><?php esc_html_e( 'Instructor', 'webtivus-lms' ); ?></h5>
							<ul class="filter-checklist">
								<?php foreach ( $instructors as $inst ) :
									$inst_courses = count_user_posts( $inst->ID, 'webtivus_course', true );
									if ( $inst_courses < 1 ) continue;
								?>
									<li>
										<label>
											<input type="checkbox" class="webtivus-filter-inst-cb" value="<?php echo esc_attr( strtolower( $inst->display_name ) ); ?>">
											<span class="label-text"><?php echo esc_html( $inst->display_name ); ?></span>
											<span class="count"><?php echo esc_html( $inst_courses ); ?></span>
										</label>
									</li>
								<?php endforeach; ?>
							</ul>
						</div>
					<?php endif; ?>

					<!-- Price Filter Radios -->
					<div class="filter-widget">
						<h5 class="filter-widget-title"><?php esc_html_e( 'Price', 'webtivus-lms' ); ?></h5>
						<ul class="filter-radiolist">
							<li>
								<label>
									<input type="radio" name="webtivus_price_filter" value="all" checked>
									<span class="label-text"><?php esc_html_e( 'All Prices', 'webtivus-lms' ); ?></span>
								</label>
							</li>
							<li>
								<label>
									<input type="radio" name="webtivus_price_filter" value="free">
									<span class="label-text"><?php esc_html_e( 'Free Only', 'webtivus-lms' ); ?></span>
								</label>
							</li>
							<li>
								<label>
									<input type="radio" name="webtivus_price_filter" value="paid">
									<span class="label-text"><?php esc_html_e( 'Paid Courses', 'webtivus-lms' ); ?></span>
								</label>
							</li>
						</ul>
					</div>
				</aside>

				<!-- Courses Content Column (Full Width when Sidebar is closed) -->
				<div class="webtivus-catalog-content-col" id="webtivus-catalog-content-col">
					<!-- Courses Grid / List Container -->
					<div class="webtivus-courses-grid cols-<?php echo intval( $atts['columns'] ); ?>" id="webtivus-courses-grid">
						<?php if ( $courses->have_posts() ) : ?>
							<?php while ( $courses->have_posts() ) : $courses->the_post(); ?>
								<?php self::render_single_course_card_html( get_the_ID() ); ?>
							<?php endwhile; wp_reset_postdata(); ?>
						<?php else : ?>
							<div class="webtivus-empty-catalog">
								<div class="empty-icon">📚</div>
								<h3><?php esc_html_e( 'No Courses Found', 'webtivus-lms' ); ?></h3>
								<p><?php esc_html_e( 'No published courses matched your query. Check back soon for new releases!', 'webtivus-lms' ); ?></p>
							</div>
						<?php endif; ?>
					</div>

					<!-- Dynamic Empty Search Results State -->
					<div class="webtivus-no-courses" id="webtivus-no-courses" style="display: none;">
						<div class="empty-graphic">🔍</div>
						<h3><?php esc_html_e( 'No matching courses found', 'webtivus-lms' ); ?></h3>
						<p><?php esc_html_e( 'We could not find any courses matching your search keyword or selected filters.', 'webtivus-lms' ); ?></p>
						<button type="button" class="webtivus-btn webtivus-btn-primary" id="webtivus-btn-reset-filters">
							<?php esc_html_e( '🔄 Reset All Filters', 'webtivus-lms' ); ?>
						</button>
					</div>
				</div>
			</div>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * Shortcode: [webtivus_featured_courses]
	 * Clean, compact course listing without the large hero header, ideal for homepage/landing pages.
	 */
	public static function render_featured_courses( $atts = array() ) {
		$defaults = array(
			'count'         => 3,
			'columns'       => 3,
			'show_hero'     => 'no',
			'show_search'   => 'no',
			'show_filter'   => 'no',
			'show_sort'     => 'no',
		);
		$atts = wp_parse_args( $atts, $defaults );
		return self::render_courses_catalog( $atts );
	}

	/**
	 * Shortcode: [webtivus_course_card id="..."]
	 * Embed a single standalone course card anywhere.
	 */
	public static function render_single_course_card( $atts = array() ) {
		$atts = shortcode_atts(
			array(
				'id' => 0,
			),
			$atts,
			'webtivus_course_card'
		);

		$course_id = absint( $atts['id'] );
		if ( ! $course_id || 'webtivus_course' !== get_post_type( $course_id ) ) {
			return '';
		}

		ob_start();
		?>
		<div class="webtivus-single-card-embed" style="max-width: 380px; margin: 20px 0;">
			<?php self::render_single_course_card_html( $course_id ); ?>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * Reusable HTML renderer for a modern Course Card
	 */
	public static function render_single_course_card_html( $course_id ) {
		$post = get_post( $course_id );
		if ( ! $post ) {
			return;
		}

		$price_type    = get_post_meta( $course_id, '_webtivus_price_type', true ) ?: 'free';
		$price         = get_post_meta( $course_id, '_webtivus_regular_price', true );
		$sale_price    = get_post_meta( $course_id, '_webtivus_sale_price', true );
		$duration      = get_post_meta( $course_id, '_webtivus_course_duration', true );
		$thumb         = get_the_post_thumbnail_url( $course_id, 'large' ) ?: 'https://images.unsplash.com/photo-1516321318423-f06f85e504b3?w=800';
		$currency      = class_exists( 'WooCommerce' ) && function_exists( 'get_woocommerce_currency_symbol' ) ? get_woocommerce_currency_symbol() : get_option( 'webtivus_currency_symbol', '$' );
		$is_enrolled   = Webtivus_LMS_Course_Player::is_user_enrolled( $course_id );

		// Taxonomies
		$cats          = wp_get_post_terms( $course_id, 'course_category' );
		$cat_name      = ! empty( $cats ) && ! is_wp_error( $cats ) ? $cats[0]->name : 'Course';
		$cat_slugs     = ! empty( $cats ) && ! is_wp_error( $cats ) ? implode( ' ', wp_list_pluck( $cats, 'slug' ) ) : '';

		// Calculate Stats from Curriculum
		$curriculum    = Webtivus_LMS_Course_Builder::get_course_curriculum( $course_id );
		$lesson_count  = 0;
		$quiz_count    = 0;
		$assign_count  = 0;
		$first_item_url= get_permalink( $course_id );

		if ( ! empty( $curriculum ) ) {
			foreach ( $curriculum as $topic ) {
				if ( ! empty( $topic['items'] ) ) {
					foreach ( $topic['items'] as $item ) {
						if ( empty( $first_item_url ) || $first_item_url === get_permalink( $course_id ) ) {
							$first_item_url = get_permalink( $item['id'] );
						}
						if ( 'webtivus_lesson' === $item['type'] ) {
							$lesson_count++;
						} elseif ( 'webtivus_quiz' === $item['type'] ) {
							$quiz_count++;
						} elseif ( 'webtivus_assignment' === $item['type'] ) {
							$assign_count++;
						}
					}
				}
			}
		}

		// Numeric price for sorting
		$numeric_price = 0;
		if ( 'paid' === $price_type ) {
			$numeric_price = ! empty( $sale_price ) ? floatval( $sale_price ) : floatval( $price );
		}

		$author_id   = $post->post_author;
		$author_name = get_the_author_meta( 'display_name', $author_id ) ?: 'Instructor';
		$author_img  = get_avatar_url( $author_id, array( 'size' => 64 ) );
		?>
		<div class="webtivus-course-card" 
		     data-title="<?php echo esc_attr( strtolower( $post->post_title ) ); ?>" 
		     data-category="<?php echo esc_attr( strtolower( $cat_slugs ) ); ?>" 
		     data-instructor="<?php echo esc_attr( strtolower( $author_name ) ); ?>" 
		     data-price-type="<?php echo esc_attr( $price_type ); ?>" 
		     data-price="<?php echo esc_attr( $numeric_price ); ?>" 
		     data-date="<?php echo esc_attr( get_the_date( 'YmdHis', $post ) ); ?>">
			
			<!-- Card Thumbnail & Overlay Badges -->
			<div class="webtivus-card-thumb">
				<a href="<?php echo esc_url( get_permalink( $course_id ) ); ?>" class="thumb-link">
					<img src="<?php echo esc_url( $thumb ); ?>" alt="<?php echo esc_attr( $post->post_title ); ?>" loading="lazy">
				</a>

				<!-- Category Badge -->
				<span class="webtivus-badge-cat"><?php echo esc_html( $cat_name ); ?></span>

				<!-- Price Badge Top Right -->
				<?php if ( $is_enrolled ) : ?>
					<div class="webtivus-badge-price enrolled" style="background:#10b981; color:#ffffff; border-color:#059669;">
						<span>✓ Enrolled</span>
					</div>
				<?php else : ?>
					<div class="webtivus-badge-price <?php echo esc_attr( $price_type ); ?>">
						<?php if ( 'free' === $price_type ) : ?>
							<span>Free</span>
						<?php elseif ( ! empty( $sale_price ) ) : ?>
							<span class="sale"><?php echo esc_html( $currency . $sale_price ); ?></span>
							<del class="orig"><?php echo esc_html( $currency . $price ); ?></del>
						<?php else : ?>
							<span><?php echo esc_html( $currency . $price ); ?></span>
						<?php endif; ?>
					</div>
				<?php endif; ?>

				<!-- Duration Overlay Bottom Right -->
				<?php if ( ! empty( $duration ) ) : ?>
					<div class="webtivus-badge-duration">
						<span class="dashicons dashicons-clock"></span> <?php echo esc_html( $duration ); ?>
					</div>
				<?php endif; ?>
			</div>

			<!-- Card Body -->
			<div class="webtivus-card-body">
				<!-- Curriculum Micro Stats -->
				<div class="webtivus-card-stats">
					<?php if ( $lesson_count > 0 ) : ?>
						<span class="stat-item" title="<?php echo esc_attr( $lesson_count ); ?> Lessons">
							🎬 <?php echo esc_html( $lesson_count ); ?> Lessons
						</span>
					<?php endif; ?>
					<?php if ( $quiz_count > 0 ) : ?>
						<span class="stat-item" title="<?php echo esc_attr( $quiz_count ); ?> Quizzes">
							❓ <?php echo esc_html( $quiz_count ); ?> Quizzes
						</span>
					<?php endif; ?>
					<?php if ( $assign_count > 0 ) : ?>
						<span class="stat-item" title="<?php echo esc_attr( $assign_count ); ?> Project">
							📋 <?php echo esc_html( $assign_count ); ?> Project
						</span>
					<?php endif; ?>
				</div>

				<!-- Course Title -->
				<h3 class="webtivus-card-title">
					<a href="<?php echo esc_url( get_permalink( $course_id ) ); ?>" title="<?php echo esc_attr( $post->post_title ); ?>">
						<?php echo esc_html( $post->post_title ); ?>
					</a>
				</h3>

				<!-- Rating & Date (prominent in List View) -->
				<div class="webtivus-card-rating-meta">
					<span class="meta-date">
						<?php
						/* translators: %s: course last modified date */
						printf( esc_html__( 'Updated %s', 'webtivus-lms' ), esc_html( get_the_modified_date( 'F j, Y', $post ) ) );
						?>
					</span>
				</div>

				<!-- Course Short Excerpt -->
				<p class="webtivus-card-excerpt">
					<?php
					$excerpt = $post->post_excerpt ?: wp_strip_all_tags( $post->post_content );
					echo esc_html( wp_trim_words( $excerpt, 22 ) );
					?>
				</p>

				<!-- Instructor Row -->
				<div class="webtivus-card-instructor-row">
					<div class="inst-info">
						<img src="<?php echo esc_url( $author_img ); ?>" alt="<?php echo esc_attr( $author_name ); ?>" class="inst-avatar">
						<span class="inst-name"><?php echo esc_html( $author_name ); ?></span>
					</div>
				</div>

				<!-- Card Footer & Action Button -->
				<div class="webtivus-card-footer">
					<div class="card-price-display">
						<?php if ( $is_enrolled ) : ?>
							<span class="price-val enrolled" style="color: #10b981; font-weight: 700;">✓ Active Student</span>
						<?php elseif ( 'free' === $price_type ) : ?>
							<span class="price-val free">Free</span>
						<?php elseif ( ! empty( $sale_price ) ) : ?>
							<span class="price-val current"><?php echo esc_html( $currency . $sale_price ); ?></span>
							<del class="price-val old"><?php echo esc_html( $currency . $price ); ?></del>
						<?php else : ?>
							<span class="price-val current"><?php echo esc_html( $currency . $price ); ?></span>
						<?php endif; ?>
					</div>

					<div class="card-action">
						<?php if ( $is_enrolled ) : ?>
							<a href="<?php echo esc_url( $first_item_url ); ?>" class="webtivus-card-btn btn-enrolled" style="background: #10b981; color: #ffffff; border-color: #059669;">
								Continue Learning &rarr;
							</a>
						<?php else : ?>
							<a href="<?php echo esc_url( get_permalink( $course_id ) ); ?>" class="webtivus-card-btn btn-view">
								<?php echo ( 'free' === $price_type ) ? 'Enroll Free &rarr;' : 'Enroll Now &rarr;'; ?>
							</a>
						<?php endif; ?>
					</div>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Shortcode: [webtivus_student_dashboard]
	 */
	public static function render_student_dashboard() {
		if ( ! is_user_logged_in() ) {
			return '<div class="webtivus-notice">Please <a href="' . esc_url( wp_login_url( get_permalink() ) ) . '">log in</a> to access your student dashboard.</div>';
		}

		$user_id      = get_current_user_id();
		$current_user = wp_get_current_user();
		global $wpdb;
		$table_enrolments = $wpdb->prefix . 'webtivus_enrolments';
		$table_certs      = $wpdb->prefix . 'webtivus_issued_certificates';
		$table_attempts   = $wpdb->prefix . 'webtivus_quiz_attempts';

		$enrolments = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$table_enrolments} WHERE user_id = %d AND status = 'enrolled' ORDER BY enrolled_at DESC",
				$user_id
			)
		);

		$certs = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$table_certs} WHERE user_id = %d ORDER BY issued_at DESC",
				$user_id
			)
		);

		$quizzes = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT a.*, p.post_title as quiz_title, c.post_title as course_title 
				FROM {$table_attempts} a
				LEFT JOIN {$wpdb->posts} p ON a.quiz_id = p.ID
				LEFT JOIN {$wpdb->posts} c ON a.course_id = c.ID
				WHERE a.user_id = %d AND a.attempt_status != 'in_progress'
				ORDER BY a.started_at DESC",
				$user_id
			)
		);

		// Calculate statistics
		$total_courses = count( $enrolments );
		$completed_cnt = 0;
		$in_prog_cnt   = 0;

		$processed_courses = array();
		if ( ! empty( $enrolments ) ) {
			foreach ( $enrolments as $enr ) {
				$course_id = $enr->course_id;
				$course    = get_post( $course_id );
				if ( ! $course ) continue;
				$progress = Webtivus_LMS_Course_Player::get_course_progress( $course_id, $user_id );
				if ( 100 === intval( $progress ) ) {
					$completed_cnt++;
				} else {
					$in_prog_cnt++;
				}
				$processed_courses[] = array(
					'id'       => $course_id,
					'title'    => $course->post_title,
					'url'      => get_permalink( $course_id ),
					'thumb'    => get_the_post_thumbnail_url( $course_id, 'medium' ) ?: 'https://images.unsplash.com/photo-1516321318423-f06f85e504b3?w=500',
					'progress' => $progress,
				);
			}
		}

		$avatar_url = get_avatar_url( $user_id, array( 'size' => 120 ) );
		$logout_url = wp_logout_url( home_url( '/' ) );

		$is_instructor       = in_array( 'webtivus_instructor', (array) $current_user->roles, true ) && ! in_array( 'administrator', (array) $current_user->roles, true );
		$instructor_dash_id  = get_option( 'webtivus_instructor_dashboard_page_id', 24 );
		$instructor_dash_url = $instructor_dash_id ? get_permalink( $instructor_dash_id ) : home_url( '/instructor-dashboard/' );

		// If an instructor visits the student dashboard and has no enrolled courses
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only URL query flag.
		if ( $is_instructor && 0 === $total_courses && ! isset( $_GET['student_view'] ) ) {
			return '
			<div class="webtivus-student-dash-wrap webtivus-instructor-dash-wrap" style="text-align:center; padding:60px 20px;">
				<div style="font-size:48px; margin-bottom:12px;">👨‍🏫</div>
				<h2 style="font-size:24px; font-weight:800; color:#0f172a; margin:0 0 10px;">' . esc_html__( 'You are Signed In as an Instructor', 'webtivus-lms' ) . '</h2>
				<p style="color:#64748b; font-size:14.5px; max-width:500px; margin:0 auto 25px; line-height:1.6;">' . esc_html__( 'You do not have any enrolled student courses. Please manage your masterclasses, view student earnings, and request payouts from your Instructor Dashboard.', 'webtivus-lms' ) . '</p>
				<div style="display:flex; justify-content:center; gap:12px; flex-wrap:wrap;">
					<a href="' . esc_url( $instructor_dash_url ) . '" class="webtivus-btn webtivus-btn-primary" style="background:#2563eb !important; border-color:#1d4ed8 !important; padding:12px 26px !important; font-size:14px !important; font-weight:700 !important; text-decoration:none !important;">' . esc_html__( '👨‍🏫 Go to Instructor Dashboard →', 'webtivus-lms' ) . '</a>
					<a href="' . esc_url( get_permalink( get_option( 'webtivus_courses_page_id', 22 ) ) ?: home_url( '/courses/' ) ) . '" class="webtivus-btn" style="background:#ffffff; color:#334155; border:1px solid #cbd5e1; padding:12px 22px; font-weight:700; border-radius:8px; text-decoration:none !important;">' . esc_html__( '📚 Browse All Courses', 'webtivus-lms' ) . '</a>
				</div>
			</div>';
		}

		ob_start();
		?>
		<div class="webtivus-student-dash-wrap">
			<?php if ( $is_instructor ) : ?>
				<div style="background:#eff6ff; border:1.5px solid #bfdbfe; border-radius:12px; padding:14px 20px; margin-bottom:24px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px;">
					<div style="color:#1e40af; font-size:14px; font-weight:600; display:flex; align-items:center; gap:8px;">
						<span style="font-size:20px;">👨‍🏫</span>
						<span>You are signed in as an <strong>LMS Instructor</strong>. (Student View active)</span>
					</div>
					<a href="<?php echo esc_url( $instructor_dash_url ); ?>" class="webtivus-btn" style="background:#2563eb !important; color:#ffffff !important; font-size:13px !important; font-weight:700 !important; padding:8px 18px !important; border-radius:8px !important; text-decoration:none !important; box-shadow:0 2px 6px rgba(37,99,235,0.25) !important;">
						👨‍🏫 Switch to Instructor Dashboard &rarr;
					</a>
				</div>
			<?php endif; ?>

			<!-- Student Hero Banner -->
			<div class="webtivus-dash-hero">
				<div class="dash-hero-inner">
					<div class="dash-avatar-col">
						<img src="<?php echo esc_url( $avatar_url ); ?>" alt="<?php echo esc_attr( $current_user->display_name ); ?>" class="dash-avatar">
					</div>
					<div class="dash-info-col">
						<h1 class="dash-student-name"><?php echo esc_html( $current_user->display_name ); ?></h1>
						<div class="dash-student-meta">
							<span>✉️ <?php echo esc_html( $current_user->user_email ); ?></span>
							<span class="dash-badge-student">🎓 Webtivus Student</span>
						</div>
					</div>
				</div>

				<!-- Stats Counter Cards -->
				<div class="webtivus-dash-stats-row">
					<div class="dash-stat-card">
						<span class="stat-icon">📚</span>
						<div class="stat-meta">
							<span class="stat-val"><?php echo esc_html( $total_courses ); ?></span>
							<span class="stat-lbl">Enrolled Courses</span>
						</div>
					</div>
					<div class="dash-stat-card">
						<span class="stat-icon">⏳</span>
						<div class="stat-meta">
							<span class="stat-val"><?php echo esc_html( $in_prog_cnt ); ?></span>
							<span class="stat-lbl">Active In-Progress</span>
						</div>
					</div>
					<div class="dash-stat-card">
						<span class="stat-icon">✅</span>
						<div class="stat-meta">
							<span class="stat-val"><?php echo esc_html( $completed_cnt ); ?></span>
							<span class="stat-lbl">Completed</span>
						</div>
					</div>
					<div class="dash-stat-card">
						<span class="stat-icon">🏆</span>
						<div class="stat-meta">
							<span class="stat-val"><?php echo count( $certs ); ?></span>
							<span class="stat-lbl">Certificates</span>
						</div>
					</div>
				</div>
			</div>

			<!-- Main Navigation & Content Layout -->
			<div class="webtivus-dash-body-layout">
				<!-- Sidebar Navigation -->
				<aside class="webtivus-dash-sidebar">
					<ul class="webtivus-dash-nav">
						<li class="active" data-tab="tab-dash-courses">
							<a href="javascript:void(0);"><span>📚</span> My Enrolled Courses</a>
						</li>
						<li data-tab="tab-dash-quizzes">
							<a href="javascript:void(0);"><span>📝</span> Quiz Attempts & Scores</a>
						</li>
						<li data-tab="tab-dash-certs">
							<a href="javascript:void(0);"><span>🏆</span> My Certificates</a>
						</li>
						<li data-tab="tab-dash-settings">
							<a href="javascript:void(0);"><span>⚙️</span> Account Settings</a>
						</li>
						<li class="logout-item">
							<a href="<?php echo esc_url( $logout_url ); ?>"><span>🚪</span> Sign Out</a>
						</li>
					</ul>
				</aside>

				<!-- Tab Panes Area -->
				<main class="webtivus-dash-content">
					<!-- TAB 1: Enrolled Courses -->
					<div class="webtivus-dash-pane active" id="tab-dash-courses">
						<div class="dash-pane-header">
							<h2>📚 My Enrolled Courses (<?php echo esc_html( $total_courses ); ?>)</h2>
							<p>Continue where you left off or review completed materials.</p>
						</div>

						<?php if ( empty( $processed_courses ) ) : ?>
							<div class="dash-empty-box">
								<span class="empty-icon">📖</span>
								<h3>No courses enrolled yet</h3>
								<p>Discover exciting courses and start learning today!</p>
								<a href="<?php echo esc_url( get_post_type_archive_link( 'webtivus_course' ) ); ?>" class="webtivus-btn webtivus-btn-primary">Browse All Courses</a>
							</div>
						<?php else : ?>
							<div class="webtivus-courses-grid webtivus-dash-courses-grid cols-3">
								<?php foreach ( $processed_courses as $item ) : ?>
									<div class="webtivus-course-card">
										<div class="webtivus-card-thumb">
											<img src="<?php echo esc_url( $item['thumb'] ); ?>" alt="<?php echo esc_attr( $item['title'] ); ?>">
										</div>
										<div class="webtivus-card-body">
											<h3 class="webtivus-card-title"><a href="<?php echo esc_url( $item['url'] ); ?>"><?php echo esc_html( $item['title'] ); ?></a></h3>
											<div class="webtivus-progress-bar-wrap">
												<div class="webtivus-progress-bar" style="width: <?php echo esc_attr( $item['progress'] ); ?>%;"></div>
											</div>
											<div style="display:flex; justify-content:space-between; font-size:12px; color:#64748b; margin-bottom:15px;">
												<span>Progress</span>
												<strong><?php echo esc_html( $item['progress'] ); ?>% Completed</strong>
											</div>
											<div class="webtivus-card-footer">
												<a href="<?php echo esc_url( $item['url'] ); ?>" class="webtivus-btn webtivus-btn-primary webtivus-btn-block">
													<?php echo ( 100 === intval( $item['progress'] ) ) ? '✓ Review Course' : 'Continue Learning →'; ?>
												</a>
											</div>
										</div>
									</div>
								<?php endforeach; ?>
							</div>
						<?php endif; ?>
					</div>

					<!-- TAB 2: Quiz Attempts -->
					<div class="webtivus-dash-pane" id="tab-dash-quizzes" style="display:none;">
						<div class="dash-pane-header">
							<h2>📝 Quiz Attempts & Examination Results</h2>
							<p>Review your test scores, passing grades, and evaluation history.</p>
						</div>

						<?php if ( empty( $quizzes ) ) : ?>
							<div class="dash-empty-box">
								<span class="empty-icon">📝</span>
								<h3>No quiz attempts yet</h3>
								<p>Complete lesson quizzes to test and validate your knowledge!</p>
							</div>
						<?php else : ?>
							<div class="webtivus-table-responsive">
								<table class="webtivus-table">
									<thead>
										<tr>
											<th>Quiz Title</th>
											<th>Course</th>
											<th>Marks</th>
											<th>Result</th>
											<th>Date</th>
										</tr>
									</thead>
									<tbody>
										<?php foreach ( $quizzes as $q ) :
											$percentage = $q->total_marks > 0 ? round( ( $q->earned_marks / $q->total_marks ) * 100 ) : 0;
											$is_pass    = ( 'pass' === $q->attempt_status );
										?>
											<tr>
												<td><strong><?php echo esc_html( $q->quiz_title ?: 'Knowledge Check' ); ?></strong></td>
												<td><?php echo esc_html( $q->course_title ?: 'Online Course' ); ?></td>
												<td><strong><?php echo esc_html( $q->earned_marks . ' / ' . $q->total_marks ); ?></strong> (<?php echo esc_html( $percentage ); ?>%)</td>
												<td>
													<span class="dash-badge-status <?php echo $is_pass ? 'pass' : 'fail'; ?>">
														<?php echo $is_pass ? '✓ Passed' : '✕ Not Passed'; ?>
													</span>
												</td>
												<td><?php echo esc_html( date_i18n( get_option( 'date_format' ), strtotime( $q->started_at ) ) ); ?></td>
											</tr>
										<?php endforeach; ?>
									</tbody>
								</table>
							</div>
						<?php endif; ?>
					</div>

					<!-- TAB 3: Certificates -->
					<div class="webtivus-dash-pane" id="tab-dash-certs" style="display:none;">
						<div class="dash-pane-header">
							<h2>🏆 Earned Certificates of Completion</h2>
							<p>View, share, and print your officially verified completion certificates.</p>
						</div>

						<?php if ( empty( $certs ) ) : ?>
							<div class="dash-empty-box">
								<span class="empty-icon">🏆</span>
								<h3>No certificates earned yet</h3>
								<p>Complete 100% of any enrolled course to unlock your verified certificate!</p>
							</div>
						<?php else : ?>
							<div class="webtivus-certs-grid">
								<?php foreach ( $certs as $c ) :
									$course = get_post( $c->course_id );
									$cert_url = add_query_arg( 'webtivus_cert_hash', $c->certificate_hash, home_url( '/' ) );
								?>
									<div class="webtivus-cert-card">
										<div class="cert-gold-ribbon">🏆 VERIFIED</div>
										<h3 class="cert-card-title"><?php echo esc_html( $course ? $course->post_title : 'Course' ); ?></h3>
										<p class="cert-card-date">Issued on: <strong><?php echo esc_html( date_i18n( get_option( 'date_format' ), strtotime( $c->issued_at ) ) ); ?></strong></p>
										<div class="cert-card-hash">ID: <code><?php echo esc_html( substr( $c->certificate_hash, 0, 16 ) ); ?>...</code></div>
										<a href="<?php echo esc_url( $cert_url ); ?>" target="_blank" class="webtivus-btn webtivus-btn-primary webtivus-btn-block">View & Print Certificate 🖨️</a>
									</div>
								<?php endforeach; ?>
							</div>
						<?php endif; ?>
					</div>

					<!-- TAB 4: Account Settings -->
					<div class="webtivus-dash-pane" id="tab-dash-settings" style="display:none;">
						<div class="dash-pane-header">
							<h2>⚙️ Student Account Settings</h2>
							<p>Manage your profile name, email, and password directly from this dashboard.</p>
						</div>

						<form id="webtivus-student-profile-form" class="webtivus-settings-form">
							<div class="webtivus-form-group">
								<label>Full Display Name</label>
								<input type="text" name="display_name" value="<?php echo esc_attr( $current_user->display_name ); ?>" required>
							</div>

							<div class="webtivus-form-group">
								<label><?php esc_html_e( 'Email Address', 'webtivus-lms' ); ?></label>
								<input type="email" name="email" value="<?php echo esc_attr( $current_user->user_email ); ?>" required>
							</div>

							<div class="webtivus-form-group">
								<label><?php esc_html_e( 'Current Password (Required only to change email or password)', 'webtivus-lms' ); ?></label>
								<input type="password" name="current_password" placeholder="••••••••">
							</div>

							<div class="webtivus-form-group">
								<label><?php esc_html_e( 'New Password (Leave blank to keep current password)', 'webtivus-lms' ); ?></label>
								<input type="password" name="new_password" placeholder="••••••••">
							</div>

							<button type="submit" class="webtivus-btn webtivus-btn-primary" id="btn-save-student-profile">Save Profile Changes</button>
							<span id="student-profile-msg" style="margin-left:15px; font-weight:600;"></span>
						</form>
					</div>
				</main>
			</div>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * Shortcode: [webtivus_instructor_dashboard]
	 *
	 * World-Class Instructor Management Dashboard (White Theme, Full-Width, Complete Course & Media Control)
	 */
	public static function render_instructor_dashboard() {
		$dashboard_url = get_permalink() ?: home_url( '/instructor-dashboard/' );

		if ( ! is_user_logged_in() ) {
			$login_url = get_permalink( get_option( 'webtivus_student_login_page_id', 179 ) ) ?: wp_login_url( $dashboard_url );
			return '
			<div class="webtivus-student-dash-wrap webtivus-instructor-dash-wrap" style="text-align:center; padding:60px 20px;">
				<div style="font-size:48px; margin-bottom:15px;">👨‍🏫</div>
				<h2 style="font-size:24px; font-weight:800; color:#0f172a; margin:0 0 10px;">Instructor Control Center</h2>
				<p style="color:#64748b; font-size:14px; max-width:480px; margin:0 auto 25px;">Please sign in to access your instructor dashboard, manage your courses, view enrolled students, and withdraw revenue.</p>
				<div style="display:flex; justify-content:center; gap:12px; flex-wrap:wrap;">
					<a href="' . esc_url( $login_url ) . '" class="webtivus-btn webtivus-btn-primary" style="padding:10px 22px;">Sign In to Dashboard →</a>
					<a href="' . esc_url( add_query_arg( 'account_type', 'instructor', $login_url ) ) . '" class="webtivus-btn" style="background:#ffffff; color:#2563eb; border:1.5px solid #bfdbfe; font-weight:700; padding:10px 22px; border-radius:8px;">Become an Instructor</a>
				</div>
			</div>';
		}

		$user_id      = get_current_user_id();
		$current_user = wp_get_current_user();
		$currency        = class_exists( 'WooCommerce' ) && function_exists( 'get_woocommerce_currency_symbol' ) ? get_woocommerce_currency_symbol() : get_option( 'webtivus_currency_symbol', '$' );
		$commission_rate = get_option( 'webtivus_instructor_commission_rate', '70' );
		$approval_mode   = get_option( 'webtivus_instructor_course_approval', 'review' );
		$is_admin        = current_user_can( 'manage_options' );
		$logout_url      = wp_logout_url( home_url( '/' ) );
		$avatar_url   = get_avatar_url( $user_id, array( 'size' => 120 ) );

		// Check if user has Instructor or Administrator capabilities
		$is_instructor = current_user_can( 'webtivus_manage_courses' ) || current_user_can( 'manage_options' ) || in_array( 'webtivus_instructor', (array) $current_user->roles, true );

		ob_start();

		// If user is logged in as a student but not yet an instructor
		if ( ! $is_instructor ) : ?>
			<div class="webtivus-student-dash-wrap webtivus-instructor-dash-wrap">
				<div class="webtivus-dash-hero" style="text-align:center; padding:50px 30px;">
					<div style="font-size:48px; margin-bottom:12px;">👨‍🏫</div>
					<span class="dash-badge-instructor" style="margin-bottom:12px;">Instructor Application</span>
					<h1 style="font-size:26px; font-weight:800; color:#0f172a; margin:8px 0 10px;">
						Welcome, <?php echo esc_html( $current_user->display_name ); ?>!
					</h1>
					<p style="color:#64748b; font-size:14.5px; max-width:540px; margin:0 auto 25px; line-height:1.6;">
						You are currently signed in as a Student. Would you like to become an instructor, publish your own interactive masterclass courses, and earn <strong><?php echo esc_html( $commission_rate ); ?>% revenue share</strong> with automated payouts?
					</p>
					<button type="button" class="webtivus-btn webtivus-btn-primary" id="btn-activate-instructor-role" style="background:#2563eb !important; border-color:#1d4ed8 !important; padding:12px 28px !important; font-size:14px !important; font-weight:700 !important;">
						🚀 Activate Instructor Privileges Now &rarr;
					</button>
					<div id="activate-instructor-msg" style="margin-top:15px; font-weight:600;"></div>
				</div>
			</div>
			<script>
			jQuery(document).ready(function($) {
				$('#btn-activate-instructor-role').on('click', function(e) {
					e.preventDefault();
					var $btn = $(this);
					$btn.prop('disabled', true).text('⏳ Activating...');
					$.post('<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>', {
						action: 'webtivus_apply_instructor',
						nonce: '<?php echo esc_js( wp_create_nonce( 'webtivus_frontend_nonce' ) ); ?>'
					}, function(res) {
						if (res && res.success) {
							$('#activate-instructor-msg').html('<span style="color:#10b981;">' + res.data.message + '</span>');
							setTimeout(function() { window.location.reload(); }, 1000);
						} else {
							$btn.prop('disabled', false).text('🚀 Activate Instructor Privileges Now →');
							$('#activate-instructor-msg').html('<span style="color:#ef4444;">' + (res.data ? res.data.message : 'Error') + '</span>');
						}
					});
				});
			});
			</script>
		<?php
			return ob_get_clean();
		endif;

		// ----------------------------------------------------
		// FULL INSTRUCTOR SAAS DASHBOARD
		// ----------------------------------------------------
		global $wpdb;
		$table_earnings    = $wpdb->prefix . 'webtivus_earnings';
		$table_withdrawals = $wpdb->prefix . 'webtivus_withdrawals';
		$table_enrolments  = $wpdb->prefix . 'webtivus_enrolments';

		// 1. Fetch Instructor Authored Courses (Strictly authored by current user)
		$courses_args = array(
			'post_type'      => 'webtivus_course',
			'post_status'    => array( 'publish', 'draft', 'pending' ),
			'author'         => $user_id,
			'posts_per_page' => -1,
			'orderby'        => 'date',
			'order'          => 'DESC',
		);
		$my_courses = get_posts( $courses_args );
		$courses_count = count( $my_courses );

		// 2. Fetch Lifetime Financials
		$total_earned = (float) $wpdb->get_var( $wpdb->prepare(
			"SELECT SUM(instructor_amount) FROM {$table_earnings} WHERE user_id = %d",
			$user_id
		) );
		$available_balance = Webtivus_LMS_Multi_Instructor::get_instructor_balance( $user_id );

		// 3. Count Total Enrolled Students across instructor's courses
		$total_students = 0;
		$course_ids = ! empty( $my_courses ) ? wp_list_pluck( $my_courses, 'ID' ) : array();
		if ( ! empty( $course_ids ) ) {
			$ids_in = implode( ',', array_map( 'absint', $course_ids ) );
			$total_students = (int) $wpdb->get_var( "SELECT COUNT(DISTINCT user_id) FROM {$table_enrolments} WHERE course_id IN ({$ids_in}) AND status = 'enrolled'" );
		}

		// 4. Fetch Recent Earnings records
		$recent_sales = $wpdb->get_results( $wpdb->prepare(
			"SELECT e.*, p.post_title as course_title 
			 FROM {$table_earnings} e 
			 LEFT JOIN {$wpdb->posts} p ON e.course_id = p.ID 
			 WHERE e.user_id = %d 
			 ORDER BY e.created_at DESC 
			 LIMIT 10",
			$user_id
		) );

		// 5. Fetch Withdrawal Requests history
		$my_withdrawals = $wpdb->get_results( $wpdb->prepare(
			"SELECT * FROM {$table_withdrawals} WHERE user_id = %d ORDER BY created_at DESC LIMIT 20",
			$user_id
		) );
		?>
		<div class="webtivus-student-dash-wrap webtivus-instructor-dash-wrap">

			<!-- Hero Profile Banner (White SaaS Theme) -->
			<div class="webtivus-dash-hero">
				<div class="dash-hero-inner">
					<div class="dash-avatar-col">
						<img src="<?php echo esc_url( $avatar_url ); ?>" alt="<?php echo esc_attr( $current_user->display_name ); ?>" class="dash-avatar dash-avatar-instructor">
					</div>
					<div class="dash-info-col" style="flex-grow:1;">
						<h1 class="dash-student-name"><?php echo esc_html( $current_user->display_name ); ?></h1>
						<div class="dash-student-meta">
							<span>✉️ <?php echo esc_html( $current_user->user_email ); ?></span>
							<span class="dash-badge-instructor">👨‍🏫 LMS Certified Instructor</span>
							<span style="font-size:12px; color:#10b981; font-weight:700;">★ <?php echo esc_html( $commission_rate ); ?>% Net Revenue Share</span>
						</div>
					</div>
					<div class="dash-hero-action" style="display:flex; gap:10px;">
						<button type="button" class="webtivus-btn webtivus-btn-primary" onclick="webtivusResetCourseForm(); jQuery('.webtivus-dash-nav li[data-tab=\'tab-inst-create\']').click();" style="display:inline-flex; align-items:center; gap:6px; font-weight:700; padding:10px 18px; cursor:pointer;">
							<span>➕</span> Create New Course
						</button>
					</div>
				</div>

				<!-- 4-Stat Cards Row -->
				<div class="webtivus-dash-stats-row">
					<div class="dash-stat-card">
						<span class="stat-icon" style="color:#10b981;">💰</span>
						<div class="stat-meta">
							<span class="stat-val"><?php echo esc_html( $currency . number_format( $total_earned, 2 ) ); ?></span>
							<span class="stat-lbl">Lifetime Earnings</span>
						</div>
					</div>

					<div class="dash-stat-card" style="border-color:#fed7aa; background:linear-gradient(135deg, #ffffff 0%, #fff7ed 100%);">
						<span class="stat-icon" style="color:#ea580c;">⏳</span>
						<div class="stat-meta">
							<span class="stat-val" style="color:#ea580c;"><?php echo esc_html( $currency . number_format( $available_balance, 2 ) ); ?></span>
							<span class="stat-lbl">Available to Withdraw</span>
						</div>
					</div>

					<div class="dash-stat-card">
						<span class="stat-icon" style="color:#2563eb;">📚</span>
						<div class="stat-meta">
							<span class="stat-val"><?php echo esc_html( $courses_count ); ?></span>
							<span class="stat-lbl">Authored Courses</span>
						</div>
					</div>

					<div class="dash-stat-card">
						<span class="stat-icon" style="color:#8b5cf6;">👥</span>
						<div class="stat-meta">
							<span class="stat-val"><?php echo esc_html( $total_students ); ?></span>
							<span class="stat-lbl">Enrolled Students</span>
						</div>
					</div>
				</div>
			</div>

			<!-- Main Navigation & Dashboard Body -->
			<div class="webtivus-dash-body-layout">

				<!-- Sidebar Navigation -->
				<aside class="webtivus-dash-sidebar">
					<ul class="webtivus-dash-nav">
						<li class="active" data-tab="tab-inst-overview">
							<a href="javascript:void(0);"><span>📊</span> Overview</a>
						</li>
						<li data-tab="tab-inst-courses">
							<a href="javascript:void(0);"><span>📚</span> My Courses (<?php echo esc_html( $courses_count ); ?>)</a>
						</li>
						<li data-tab="tab-inst-create">
							<a href="javascript:void(0);" onclick="webtivusResetCourseForm();"><span>➕</span> Create New Course</a>
						</li>
						<li data-tab="tab-inst-payouts">
							<a href="javascript:void(0);"><span>💸</span> Earnings &amp; Payouts</a>
						</li>
						<li data-tab="tab-inst-media">
							<a href="javascript:void(0);"><span>🖼️</span> My Course Media</a>
						</li>
						<li data-tab="tab-inst-profile">
							<a href="javascript:void(0);"><span>👤</span> Instructor Profile</a>
						</li>
						<li class="logout-item">
							<a href="<?php echo esc_url( $logout_url ); ?>"><span>🚪</span> Sign Out</a>
						</li>
					</ul>
				</aside>

				<!-- Tab Panes Content -->
				<main class="webtivus-dash-content">

					<!-- TAB 1: Overview -->
					<div class="webtivus-dash-pane active" id="tab-inst-overview">
						<div class="dash-pane-header">
							<h2>📊 Instructor Overview &amp; Analytics</h2>
							<p>Real-time performance summary of your authored courses, student enrollments, and revenue share.</p>
						</div>

						<!-- Quick Actions Grid -->
						<div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(220px, 1fr)); gap:16px; margin-bottom:30px;">
							<a href="javascript:void(0);" onclick="webtivusResetCourseForm(); jQuery('.webtivus-dash-nav li[data-tab=\'tab-inst-create\']').click();" style="display:flex; align-items:center; gap:12px; padding:16px 20px; background:#eff6ff; border:1px solid #bfdbfe; border-radius:12px; text-decoration:none; color:#1e40af; font-weight:700; transition:all 0.2s; cursor:pointer;">
								<span style="font-size:24px;">➕</span>
								<div>
									<div style="font-size:14px;">Create New Course</div>
									<small style="color:#3b82f6; font-size:11.5px; font-weight:500;">Add lessons, quizzes &amp; videos</small>
								</div>
							</a>

							<a href="javascript:void(0);" onclick="jQuery('.webtivus-dash-nav li[data-tab=\'tab-inst-payouts\']').click();" style="display:flex; align-items:center; gap:12px; padding:16px 20px; background:#f0fdf4; border:1px solid #bbf7d0; border-radius:12px; text-decoration:none; color:#166534; font-weight:700; transition:all 0.2s; cursor:pointer;">
								<span style="font-size:24px;">💸</span>
								<div>
									<div style="font-size:14px;">Request Payout</div>
									<small style="color:#16a34a; font-size:11.5px; font-weight:500;">Withdraw available funds</small>
								</div>
							</a>

							<a href="javascript:void(0);" onclick="jQuery('.webtivus-dash-nav li[data-tab=\'tab-inst-media\']').click();" style="display:flex; align-items:center; gap:12px; padding:16px 20px; background:#faf5ff; border:1px solid #e9d5ff; border-radius:12px; text-decoration:none; color:#6b21a8; font-weight:700; transition:all 0.2s; cursor:pointer;">
								<span style="font-size:24px;">🖼️</span>
								<div>
									<div style="font-size:14px;">Manage Media</div>
									<small style="color:#9333ea; font-size:11.5px; font-weight:500;">Upload videos, PDFs &amp; images</small>
								</div>
							</a>
						</div>

						<!-- Recent Course Sales -->
						<h3 style="font-size:16px; font-weight:700; color:#0f172a; margin:0 0 14px;">📈 Recent Course Sales &amp; Student Earnings</h3>
						<?php if ( empty( $recent_sales ) ) : ?>
							<div class="dash-empty-box" style="padding:35px 20px; background:#f8fafc; border:1px dashed #cbd5e1; border-radius:10px;">
								<span class="empty-icon" style="font-size:32px;">💰</span>
								<h4 style="margin:0 0 4px; color:#0f172a;">No course sales recorded yet</h4>
								<p style="margin:0; font-size:13px; color:#64748b;">When students enroll in your courses, your 70% commission earnings will appear here.</p>
							</div>
						<?php else : ?>
							<div class="webtivus-table-responsive">
								<table class="webtivus-table">
									<thead>
										<tr>
											<th>Course</th>
											<th>Order #</th>
											<th>Course Price</th>
											<th>Your Share (<?php echo esc_html( $commission_rate ); ?>%)</th>
											<th>Date</th>
										</tr>
									</thead>
									<tbody>
										<?php foreach ( $recent_sales as $sale ) : ?>
											<tr>
												<td><strong><?php echo esc_html( $sale->course_title ?: 'Course #' . $sale->course_id ); ?></strong></td>
												<td><span style="font-family:monospace; background:#f1f5f9; padding:2px 6px; border-radius:4px;">#<?php echo esc_html( $sale->order_id ?: 'Manual' ); ?></span></td>
												<td><?php echo esc_html( $currency . number_format( (float) $sale->course_price, 2 ) ); ?></td>
												<td><strong style="color:#10b981;"><?php echo esc_html( $currency . number_format( (float) $sale->instructor_amount, 2 ) ); ?></strong></td>
												<td style="color:#64748b; font-size:12.5px;"><?php echo esc_html( date_i18n( 'M j, Y', strtotime( $sale->created_at ) ) ); ?></td>
											</tr>
										<?php endforeach; ?>
									</tbody>
								</table>
							</div>
						<?php endif; ?>
					</div>

					<!-- TAB 2: My Courses -->
					<div class="webtivus-dash-pane" id="tab-inst-courses" style="display:none;">
						<div class="dash-pane-header" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
							<div>
								<h2>📚 My Authored Courses (<?php echo esc_html( $courses_count ); ?>)</h2>
								<p>Manage curriculum, update video lessons, assignments, and publish course content.</p>
							</div>
							<a href="javascript:void(0);" onclick="webtivusResetCourseForm(); jQuery('.webtivus-dash-nav li[data-tab=\'tab-inst-create\']').click();" class="webtivus-btn webtivus-btn-primary" style="font-weight:700;">
								➕ Create New Course
							</a>
						</div>

						<?php if ( empty( $my_courses ) ) : ?>
							<div class="dash-empty-box">
								<span class="empty-icon">📖</span>
								<h3>You haven't authored any courses yet</h3>
								<p>Start sharing your knowledge by building and publishing your first course today!</p>
								<a href="javascript:void(0);" onclick="webtivusResetCourseForm(); jQuery('.webtivus-dash-nav li[data-tab=\'tab-inst-create\']').click();" class="webtivus-btn webtivus-btn-primary">➕ Create Your First Course</a>
							</div>
						<?php else : ?>
							<div class="webtivus-courses-grid webtivus-dash-courses-grid cols-3">
								<?php foreach ( $my_courses as $c ) :
									$thumb_url = get_the_post_thumbnail_url( $c->ID, 'medium' ) ?: 'https://images.unsplash.com/photo-1516321318423-f06f85e504b3?w=500';
									$price     = get_post_meta( $c->ID, '_webtivus_course_price', true );
									$is_free   = get_post_meta( $c->ID, '_webtivus_is_free', true );
									$c_enrolled= (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table_enrolments} WHERE course_id = %d AND status = 'enrolled'", $c->ID ) );
									$view_url  = get_permalink( $c->ID );
									if ( 'publish' === $c->post_status ) {
										$status_lbl = '✓ Published';
										$status_cls = 'pass';
									} elseif ( 'pending' === $c->post_status ) {
										$status_lbl = '⏳ Pending Review';
										$status_cls = 'wait';
									} else {
										$status_lbl = 'Draft';
										$status_cls = 'draft';
									}
								?>
									<div class="webtivus-course-card">
										<div class="webtivus-card-thumb">
											<a href="<?php echo esc_url( $view_url ); ?>">
												<img src="<?php echo esc_url( $thumb_url ); ?>" alt="<?php echo esc_attr( $c->post_title ); ?>">
											</a>
											<span class="dash-badge-status <?php echo esc_attr( $status_cls ); ?>" style="position:absolute; top:10px; right:10px; z-index:2;">
												<?php echo esc_html( $status_lbl ); ?>
											</span>
										</div>
										<div class="webtivus-card-body">
											<h3 class="webtivus-card-title">
												<a href="<?php echo esc_url( $view_url ); ?>"><?php echo esc_html( $c->post_title ); ?></a>
											</h3>
											<div style="display:flex; justify-content:space-between; align-items:center; font-size:12.5px; color:#64748b; margin-bottom:14px; padding-bottom:12px; border-bottom:1px solid #f1f5f9;">
												<span>👥 <strong><?php echo esc_html( $c_enrolled ); ?></strong> Students</span>
												<span>💰 <strong><?php echo ( 'yes' === $is_free || empty( $price ) ) ? 'Free' : esc_html( $currency . number_format( (float) $price, 2 ) ); ?></strong></span>
											</div>
											<div class="webtivus-card-footer" style="display:flex; gap:8px;">
												<a href="javascript:void(0);" onclick="webtivusEditCourse(<?php echo (int) $c->ID; ?>);" class="webtivus-btn webtivus-btn-primary" style="flex:1; text-align:center; font-size:12.5px; padding:8px 10px; cursor:pointer;">
													✏️ Edit Course
												</a>
												<a href="<?php echo esc_url( $view_url ); ?>" class="webtivus-btn" target="_blank" style="background:#f8fafc; color:#475569; border:1px solid #cbd5e1; font-weight:600; font-size:12.5px; padding:8px 12px; border-radius:8px;">
													👁️ View
												</a>
											</div>
										</div>
									</div>
								<?php endforeach; ?>
							</div>
						<?php endif; ?>
					</div>

					<!-- TAB 3: Payouts & Withdrawals -->
					<div class="webtivus-dash-pane" id="tab-inst-payouts" style="display:none;">
						<div class="dash-pane-header">
							<h2>💸 Revenue Withdrawals &amp; Payouts</h2>
							<p>Request payouts to your Bank Account, bKash, or Nagad wallet once your balance reaches the minimum threshold.</p>
						</div>

						<div style="display:grid; grid-template-columns:1fr 1fr; gap:16px; margin-bottom:24px;">
							<div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:12px; padding:20px;">
								<span style="font-size:12px; color:#64748b; text-transform:uppercase; font-weight:700; letter-spacing:0.04em;">Available to Withdraw</span>
								<div style="font-size:28px; font-weight:800; color:#0f172a; margin-top:4px;">
									<?php echo esc_html( $currency . number_format( $available_balance, 2 ) ); ?>
								</div>
							</div>
							<div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:12px; padding:20px;">
								<span style="font-size:12px; color:#64748b; text-transform:uppercase; font-weight:700; letter-spacing:0.04em;">Your Revenue Share Rate</span>
								<div style="font-size:28px; font-weight:800; color:#10b981; margin-top:4px;">
									<?php echo esc_html( $commission_rate ); ?>% Net Share
								</div>
							</div>
						</div>

						<!-- Withdrawal Request Form -->
						<div class="webtivus-dashboard-card" style="background:#ffffff; border:1px solid #e2e8f0; padding:25px; border-radius:12px; margin-bottom:30px; box-shadow:0 1px 3px rgba(0,0,0,0.03);">
							<h3 style="margin:0 0 16px; font-size:17px; color:#0f172a;">💸 Submit New Payout Request</h3>
							<form id="webtivus-withdrawal-form">
								<div style="display:grid; grid-template-columns:1fr 1fr; gap:16px; margin-bottom:14px;">
									<div class="form-group">
										<label style="display:block; font-size:13px; font-weight:600; color:#334155; margin-bottom:6px;">Amount to Withdraw (<?php echo esc_html( $currency ); ?>): <span style="color:#ef4444;">*</span></label>
										<input type="number" step="0.01" max="<?php echo esc_attr( $available_balance ); ?>" name="amount" id="withdrawal-amount" required class="regular-text" placeholder="e.g. 500.00" style="width:100%; height:40px; border-radius:8px; border:1.5px solid #cbd5e1; padding:0 12px;">
									</div>
									<div class="form-group">
										<label style="display:block; font-size:13px; font-weight:600; color:#334155; margin-bottom:6px;">Payout Method: <span style="color:#ef4444;">*</span></label>
										<select name="method" id="withdrawal-method" style="width:100%; height:40px; border-radius:8px; border:1.5px solid #cbd5e1; padding:0 12px; font-weight:600;">
											<option value="bank_transfer">🏦 Bank Transfer (Wire / BEFTN / NPSB)</option>
											<option value="bkash">📱 bKash (Personal / Merchant)</option>
											<option value="nagad">📱 Nagad (Personal / Merchant)</option>
											<option value="paypal">🌐 PayPal</option>
											<option value="stripe">💳 Stripe Connect</option>
										</select>
									</div>
								</div>

								<div class="form-group" style="margin-bottom:18px;">
									<label style="display:block; font-size:13px; font-weight:600; color:#334155; margin-bottom:6px;">Destination Account Details: <span style="color:#ef4444;">*</span></label>
									<textarea name="details" id="withdrawal-details" rows="3" class="widefat" required placeholder="Bank Name, Account Name, Account Number, Branch &amp; Routing... or bKash / Nagad wallet number" style="width:100%; border-radius:8px; border:1.5px solid #cbd5e1; padding:10px 12px;"></textarea>
								</div>

								<button type="submit" class="webtivus-btn webtivus-btn-primary" id="btn-submit-withdrawal" style="padding:10px 22px; font-weight:700;">Submit Withdrawal Request</button>
								<span id="withdrawal-msg" style="margin-left: 15px; font-weight: 600;"></span>
							</form>
						</div>

						<!-- Withdrawal History Table -->
						<h3 style="font-size:16px; font-weight:700; color:#0f172a; margin:0 0 14px;">📋 Withdrawal History</h3>
						<?php if ( empty( $my_withdrawals ) ) : ?>
							<p style="color:#64748b; font-size:13.5px;">No withdrawal requests made yet.</p>
						<?php else : ?>
							<div class="webtivus-table-responsive">
								<table class="webtivus-table">
									<thead>
										<tr>
											<th>ID</th>
											<th>Amount</th>
											<th>Method</th>
											<th>Account</th>
											<th>Status</th>
											<th>Date</th>
										</tr>
									</thead>
									<tbody>
										<?php foreach ( $my_withdrawals as $w ) : ?>
											<tr>
												<td><span style="font-family:monospace; background:#f1f5f9; padding:2px 6px; border-radius:4px;">#<?php echo esc_html( $w->withdrawal_id ); ?></span></td>
												<td><strong><?php echo esc_html( $currency . number_format( (float) $w->amount, 2 ) ); ?></strong></td>
												<td><span style="text-transform:uppercase; font-weight:700; font-size:12px;"><?php echo esc_html( $w->method ); ?></span></td>
												<td style="font-size:12px; max-width:220px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;"><?php echo esc_html( $w->account_details ); ?></td>
												<td>
													<?php if ( 'approved' === $w->status ) : ?>
														<span class="dash-badge-status pass">✓ Paid &amp; Approved</span>
													<?php elseif ( 'rejected' === $w->status ) : ?>
														<span class="dash-badge-status fail">✕ Rejected</span>
													<?php else : ?>
														<span class="dash-badge-status" style="background:#fef3c7; color:#b45309;">⏳ Pending Approval</span>
													<?php endif; ?>
												</td>
												<td style="color:#64748b; font-size:12.5px;"><?php echo esc_html( date_i18n( 'M j, Y', strtotime( $w->created_at ) ) ); ?></td>
											</tr>
										<?php endforeach; ?>
									</tbody>
								</table>
							</div>
						<?php endif; ?>
					</div>

					<!-- TAB 4: Media Library & Course Assets -->
					<div class="webtivus-dash-pane" id="tab-inst-media" style="display:none;">
						<div class="dash-pane-header">
							<h2>🖼️ Course Media &amp; Uploaded Assets</h2>
							<p>Upload and organize lecture videos, presentation decks, PDFs, code sandboxes, and thumbnail artwork.</p>
						</div>

						<div style="background:#eff6ff; border:1.5px solid #bfdbfe; border-radius:12px; padding:24px; margin-bottom:24px;">
							<div style="display:flex; align-items:flex-start; gap:16px;">
								<span style="font-size:32px;">🔒</span>
								<div>
									<h3 style="margin:0 0 6px; font-size:16px; color:#1e40af; font-weight:700;">Strict Privacy &amp; Media Isolation</h3>
									<p style="margin:0; font-size:13.5px; color:#3b82f6; line-height:1.5;">
										Your course media files are strictly isolated. You have full permission to upload, edit, and organize files for your own courses. For complete security, you cannot see or access other instructors' or site staff's files, and they cannot access yours.
									</p>
								</div>
							</div>
						</div>

						<div style="text-align:center; padding:35px 20px; background:#f8fafc; border:1.5px dashed #cbd5e1; border-radius:12px; margin-bottom:30px;">
							<span style="font-size:42px; display:block; margin-bottom:12px;">📁</span>
							<h3 style="margin:0 0 8px; font-size:17px; color:#0f172a;">Private Course Media Repository</h3>
							<p style="margin:0 0 20px; font-size:13.5px; color:#64748b;">Upload MP4 lecture videos, ZIP exercise files, and artwork directly in your private media repository.</p>
							<button type="button" class="webtivus-btn webtivus-btn-primary" id="btn-open-frontend-media" style="display:inline-flex; align-items:center; gap:8px; padding:11px 24px; font-weight:700; cursor:pointer;">
								<span>🖼️</span> Open Private Media Manager &rarr;
							</button>
						</div>

						<!-- Recent Media Uploads Grid -->
						<h3 style="font-size:16px; font-weight:700; color:#0f172a; margin:0 0 14px;">📂 Your Uploaded Media Files</h3>
						<?php
						$media_args = array(
							'post_type'      => 'attachment',
							'post_status'    => 'inherit',
							'author'         => $user_id,
							'posts_per_page' => 12,
							'orderby'        => 'date',
							'order'          => 'DESC',
						);
						$my_media = get_posts( $media_args );
						if ( empty( $my_media ) ) :
						?>
							<p style="color:#64748b; font-size:13.5px;">No media files uploaded yet. Click "Open Private Media Manager" above to upload your first video, PDF or thumbnail.</p>
						<?php else : ?>
							<div style="display:grid; grid-template-columns:repeat(auto-fill, minmax(140px, 1fr)); gap:14px;">
								<?php foreach ( $my_media as $m ) :
									$m_url = wp_get_attachment_url( $m->ID );
									$is_img = wp_attachment_is_image( $m->ID );
									$m_thumb = $is_img ? wp_get_attachment_image_url( $m->ID, 'thumbnail' ) : '';
								?>
									<div style="background:#ffffff; border:1px solid #e2e8f0; border-radius:10px; padding:10px; text-align:center; box-shadow:0 1px 3px rgba(0,0,0,0.03);">
										<div style="width:100%; height:90px; border-radius:6px; overflow:hidden; background:#f1f5f9; display:flex; align-items:center; justify-content:center; margin-bottom:8px;">
											<?php if ( $is_img ) : ?>
												<img src="<?php echo esc_url( $m_thumb ); ?>" alt="<?php echo esc_attr( $m->post_title ); ?>" style="width:100%; height:100%; object-fit:cover;">
											<?php else : ?>
												<span style="font-size:32px;">📄</span>
											<?php endif; ?>
										</div>
										<div style="font-size:11.5px; font-weight:600; color:#0f172a; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;" title="<?php echo esc_attr( $m->post_title ); ?>">
											<?php echo esc_html( $m->post_title ?: 'Media #' . $m->ID ); ?>
										</div>
										<a href="<?php echo esc_url( $m_url ); ?>" target="_blank" style="display:inline-block; margin-top:4px; font-size:11px; color:var(--webtivus-primary, #10b981); text-decoration:none; font-weight:600;">View File &rarr;</a>
									</div>
								<?php endforeach; ?>
							</div>
						<?php endif; ?>
					</div>

					<!-- TAB: Create / Edit Course -->
					<div class="webtivus-dash-pane" id="tab-inst-create" style="display:none;">
						<div class="dash-pane-header" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px;">
							<div>
								<h2 id="inst-course-form-heading">➕ Create &amp; Publish New Course</h2>
								<p id="inst-course-form-subheading">Build interactive masterclasses with videos, curriculum, pricing, and outcomes directly from your instructor control center.</p>
							</div>
							<button type="button" class="webtivus-btn" onclick="jQuery('.webtivus-dash-nav li[data-tab=\'tab-inst-courses\']').click();" style="background:#f1f5f9; color:#475569; border:1px solid #cbd5e1; font-weight:600; padding:8px 16px; border-radius:8px; cursor:pointer;">
								&larr; Back to My Courses
							</button>
						</div>

						<form id="webtivus-instructor-course-form" style="display:flex; flex-direction:column; gap:24px;">
							<input type="hidden" name="course_id" id="course_id" value="0">

							<!-- 1. Basic Details Card -->
							<div class="webtivus-dashboard-card" style="background:#ffffff; border:1.5px solid #e2e8f0; border-radius:12px; padding:24px;">
								<h3 style="margin:0 0 16px; font-size:16px; font-weight:700; color:#0f172a; display:flex; align-items:center; gap:8px;">
									<span>📝</span> Course Basics &amp; Content
								</h3>

								<div class="form-group" style="margin-bottom:16px;">
									<label style="display:block; font-size:13px; font-weight:700; color:#334155; margin-bottom:6px;">Course Title <span style="color:#ef4444;">*</span></label>
									<input type="text" name="course_title" id="course_title" required placeholder="e.g. Complete Full-Stack Web Development Masterclass 2026" class="webtivus-input" style="width:100%; height:44px; border-radius:8px; border:1.5px solid #cbd5e1; padding:0 14px; font-size:14.5px; font-weight:600;">
								</div>

								<div class="form-group" style="margin-bottom:16px;">
									<label style="display:block; font-size:13px; font-weight:700; color:#334155; margin-bottom:6px;">Course Short Tagline / Excerpt</label>
									<input type="text" name="course_excerpt" id="course_excerpt" placeholder="A brief one-line compelling summary of what students will achieve." class="webtivus-input" style="width:100%; height:42px; border-radius:8px; border:1.5px solid #cbd5e1; padding:0 14px; font-size:13.5px;">
								</div>

								<div class="form-group" style="margin-bottom:16px;">
									<label style="display:block; font-size:13px; font-weight:700; color:#334155; margin-bottom:6px;">Full Course Description &amp; Syllabus</label>
									<textarea name="course_content" id="course_content" rows="6" placeholder="Describe your course curriculum, teaching methodology, real-world projects, and target student goals in detail..." class="webtivus-input" style="width:100%; border-radius:8px; border:1.5px solid #cbd5e1; padding:12px 14px; font-size:14px; line-height:1.6;"></textarea>
								</div>

								<div style="display:grid; grid-template-columns:1fr 1fr; gap:16px;">
									<div class="form-group">
										<label style="display:block; font-size:13px; font-weight:700; color:#334155; margin-bottom:6px;">Category</label>
										<select name="course_category" id="course_category" class="webtivus-input" style="width:100%; height:42px; border-radius:8px; border:1.5px solid #cbd5e1; padding:0 12px; font-weight:600;">
											<?php
											$cat_terms = get_terms( array( 'taxonomy' => 'course_category', 'hide_empty' => false ) );
											if ( ! empty( $cat_terms ) && ! is_wp_error( $cat_terms ) ) :
												foreach ( $cat_terms as $ct ) :
													echo '<option value="' . esc_attr( $ct->term_id ) . '">' . esc_html( $ct->name ) . '</option>';
												endforeach;
											else :
												echo '<option value="0">General</option>';
											endif;
											?>
										</select>
									</div>

									<div class="form-group">
										<label style="display:block; font-size:13px; font-weight:700; color:#334155; margin-bottom:6px;">Difficulty Level</label>
										<select name="course_level" id="course_level" class="webtivus-input" style="width:100%; height:42px; border-radius:8px; border:1.5px solid #cbd5e1; padding:0 12px; font-weight:600;">
											<option value="All Levels">All Levels (Beginner to Pro)</option>
											<option value="Beginner">Beginner Friendly</option>
											<option value="Intermediate">Intermediate</option>
											<option value="Advanced">Advanced / Expert</option>
										</select>
									</div>
								</div>
							</div>

							<!-- 2. Pricing & Duration Card -->
							<div class="webtivus-dashboard-card" style="background:#ffffff; border:1.5px solid #e2e8f0; border-radius:12px; padding:24px;">
								<h3 style="margin:0 0 16px; font-size:16px; font-weight:700; color:#0f172a; display:flex; align-items:center; gap:8px;">
									<span>💰</span> Pricing, Access &amp; Duration
								</h3>

								<div class="form-group" style="margin-bottom:16px;">
									<label style="display:block; font-size:13px; font-weight:700; color:#334155; margin-bottom:8px;">Enrollment Access Model</label>
									<div style="display:flex; gap:20px; align-items:center;">
										<label style="display:flex; align-items:center; gap:6px; cursor:pointer; font-weight:600; font-size:14px; color:#0f172a;">
											<input type="radio" name="course_price_type" value="free" checked style="accent-color:var(--webtivus-primary, #10b981);"> 🎁 100% Free Course
										</label>
										<label style="display:flex; align-items:center; gap:6px; cursor:pointer; font-weight:600; font-size:14px; color:#0f172a;">
											<input type="radio" name="course_price_type" value="paid" style="accent-color:var(--webtivus-primary, #10b981);"> 💳 Paid Masterclass (Earn <?php echo esc_html( $commission_rate ); ?>% Revenue)
										</label>
									</div>
								</div>

								<div id="course-pricing-inputs" style="display:none; grid-template-columns:1fr 1fr; gap:16px; margin-bottom:16px; padding:16px; background:#f8fafc; border-radius:10px; border:1px solid #e2e8f0;">
									<div class="form-group">
										<label style="display:block; font-size:13px; font-weight:700; color:#334155; margin-bottom:6px;">Regular Price (<?php echo esc_html( $currency ); ?>)</label>
										<input type="number" step="0.01" name="course_regular_price" id="course_regular_price" placeholder="49.00" class="webtivus-input" style="width:100%; height:40px; border-radius:8px; border:1.5px solid #cbd5e1; padding:0 12px;">
									</div>
									<div class="form-group">
										<label style="display:block; font-size:13px; font-weight:700; color:#334155; margin-bottom:6px;">Discounted Sale Price (Optional)</label>
										<input type="number" step="0.01" name="course_sale_price" id="course_sale_price" placeholder="29.00" class="webtivus-input" style="width:100%; height:40px; border-radius:8px; border:1.5px solid #cbd5e1; padding:0 12px;">
									</div>
								</div>

								<div class="form-group">
									<label style="display:block; font-size:13px; font-weight:700; color:#334155; margin-bottom:6px;">Total Course Duration</label>
									<input type="text" name="course_duration" id="course_duration" placeholder="e.g. 8 Hours 30 Mins or 6 Weeks" class="webtivus-input" style="width:100%; height:42px; border-radius:8px; border:1.5px solid #cbd5e1; padding:0 14px; font-size:13.5px;">
								</div>
							</div>

							<!-- 3. Media & Preview Video Card -->
							<div class="webtivus-dashboard-card" style="background:#ffffff; border:1.5px solid #e2e8f0; border-radius:12px; padding:24px;">
								<h3 style="margin:0 0 16px; font-size:16px; font-weight:700; color:#0f172a; display:flex; align-items:center; gap:8px;">
									<span>🖼️</span> Thumbnail Cover &amp; Video Preview
								</h3>

								<!-- Featured Image / Thumbnail Picker -->
								<div class="form-group" style="margin-bottom:20px;">
									<label style="display:block; font-size:13px; font-weight:700; color:#334155; margin-bottom:6px;">Course Cover Artwork / Thumbnail</label>
									<input type="hidden" name="course_thumbnail_id" id="course_thumbnail_id" value="0">
									<input type="hidden" name="course_thumbnail_removed" id="course_thumbnail_removed" value="0">
									<div style="display:flex; align-items:center; gap:16px; flex-wrap:wrap;">
										<div id="course-thumbnail-preview-wrap" style="width:140px; height:85px; border-radius:8px; border:1.5px dashed #cbd5e1; display:flex; align-items:center; justify-content:center; background:#f8fafc; overflow:hidden;">
											<img id="course-thumbnail-preview" src="" alt="Thumbnail Preview" style="display:none; width:100%; height:100%; object-fit:cover;">
											<span id="course-thumbnail-placeholder" style="color:#94a3b8; font-size:12px; font-weight:600;">No Image Selected</span>
										</div>
										<div style="display:flex; gap:8px;">
											<button type="button" class="webtivus-btn" id="btn-select-course-thumbnail" style="background:#f1f5f9; color:#0f172a; border:1.5px solid #cbd5e1; padding:9px 16px; font-size:13px; font-weight:700; border-radius:8px; cursor:pointer;">
												📷 Choose from Media Library
											</button>
											<button type="button" class="webtivus-btn" id="btn-remove-course-thumbnail" style="display:none; background:#fee2e2; color:#ef4444; border:1px solid #fca5a5; padding:9px 12px; font-size:13px; font-weight:600; border-radius:8px; cursor:pointer;">
												Remove
											</button>
										</div>
									</div>
								</div>

								<div style="display:grid; grid-template-columns:1fr 2fr; gap:16px;">
									<div class="form-group">
										<label style="display:block; font-size:13px; font-weight:700; color:#334155; margin-bottom:6px;">Intro Video Source</label>
										<select name="course_intro_video_source" id="course_intro_video_source" class="webtivus-input" style="width:100%; height:42px; border-radius:8px; border:1.5px solid #cbd5e1; padding:0 12px; font-weight:600;">
											<option value="youtube">YouTube</option>
											<option value="vimeo">Vimeo</option>
											<option value="external_url">Direct MP4 Link</option>
										</select>
									</div>
									<div class="form-group">
										<label style="display:block; font-size:13px; font-weight:700; color:#334155; margin-bottom:6px;">Intro Video URL</label>
										<input type="url" name="course_intro_video_url" id="course_intro_video_url" placeholder="https://www.youtube.com/watch?v=..." class="webtivus-input" style="width:100%; height:42px; border-radius:8px; border:1.5px solid #cbd5e1; padding:0 14px; font-size:13.5px;">
									</div>
								</div>
							</div>

							<!-- 4. Learning Outcomes & Requirements Card -->
							<div class="webtivus-dashboard-card" style="background:#ffffff; border:1.5px solid #e2e8f0; border-radius:12px; padding:24px;">
								<h3 style="margin:0 0 16px; font-size:16px; font-weight:700; color:#0f172a; display:flex; align-items:center; gap:8px;">
									<span>🎯</span> Learning Objectives &amp; Requirements
								</h3>

								<div class="form-group" style="margin-bottom:16px;">
									<label style="display:block; font-size:13px; font-weight:700; color:#334155; margin-bottom:6px;">What Will Students Learn? (One point per line)</label>
									<textarea name="course_learning_outcomes" id="course_learning_outcomes" rows="3" placeholder="Key skills and practical outcomes students will gain..." class="webtivus-input" style="width:100%; border-radius:8px; border:1.5px solid #cbd5e1; padding:10px 14px; font-size:13.5px;"></textarea>
								</div>

								<div style="display:grid; grid-template-columns:1fr 1fr; gap:16px;">
									<div class="form-group">
										<label style="display:block; font-size:13px; font-weight:700; color:#334155; margin-bottom:6px;">Prerequisites / Requirements (One per line)</label>
										<textarea name="course_requirements" id="course_requirements" rows="2" placeholder="Tools, equipment, or prerequisite knowledge required..." class="webtivus-input" style="width:100%; border-radius:8px; border:1.5px solid #cbd5e1; padding:10px 14px; font-size:13.5px;"></textarea>
									</div>

									<div class="form-group">
										<label style="display:block; font-size:13px; font-weight:700; color:#334155; margin-bottom:6px;">Target Audience (One per line)</label>
										<textarea name="course_target_audience" id="course_target_audience" rows="2" placeholder="Who will benefit most from taking this course..." class="webtivus-input" style="width:100%; border-radius:8px; border:1.5px solid #cbd5e1; padding:10px 14px; font-size:13.5px;"></textarea>
									</div>
								</div>
							</div>

							<!-- 5. Course Curriculum & Modules Card -->
							<div class="webtivus-dashboard-card" style="background:#ffffff; border:1.5px solid #e2e8f0; border-radius:12px; padding:24px;">
								<div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px; margin-bottom:16px;">
									<div>
										<h3 style="margin:0 0 4px; font-size:16px; font-weight:700; color:#0f172a; display:flex; align-items:center; gap:8px;">
											<span>📚</span> Course Curriculum &amp; Learning Modules
										</h3>
										<p style="margin:0; font-size:13px; color:#64748b;">
											Build your course syllabus with sections/topics, video lectures, interactive quizzes, and homework assignments.
										</p>
									</div>
									<button type="button" class="webtivus-btn" id="btn-add-section-curriculum" onclick="webtivusPromptAddTopic();" style="background:#f0fdf4; color:#16a34a; border:1.5px solid #86efac; font-weight:700; font-size:13px; padding:8px 16px; border-radius:8px; cursor:pointer;">
										➕ Add New Section / Topic
									</button>
								</div>

								<!-- Curriculum Container -->
								<div id="webtivus-curriculum-container">
									<div id="webtivus-curriculum-loading" style="display:none; text-align:center; padding:25px; color:#64748b;">
										⏳ Loading course curriculum modules...
									</div>
									<div id="webtivus-curriculum-empty" style="text-align:center; padding:32px 20px; background:#f8fafc; border:1.5px dashed #cbd5e1; border-radius:10px; color:#64748b;">
										<span style="font-size:36px; display:block; margin-bottom:8px;">📖</span>
										<p style="margin:0 0 6px; font-weight:700; font-size:14.5px; color:#1e293b;">No Course Sections or Lectures Yet</p>
										<p style="margin:0 0 16px; font-size:13px; color:#64748b; max-width:440px; margin-left:auto; margin-right:auto;">
											Add your first course section (e.g. <em>Section 1: Introduction &amp; Setup</em>) to begin adding video lectures, quizzes, and assignments.
										</p>
										<button type="button" class="webtivus-btn webtivus-btn-primary" onclick="webtivusPromptAddTopic();" style="font-size:13px; padding:9px 18px; font-weight:700;">
											➕ Add Section / Topic
										</button>
									</div>
									<div id="webtivus-curriculum-topics-list" style="display:flex; flex-direction:column; gap:16px;">
										<!-- Topics & Items Rendered Here via AJAX -->
									</div>
								</div>
							</div>

							<!-- 6. Publishing Status & Submit Actions -->
							<div class="webtivus-dashboard-card" style="background:#ffffff; border:1.5px solid #e2e8f0; border-radius:12px; padding:24px;">
								<div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:16px;">
									<div style="flex:1; min-width:260px;">
										<label style="font-size:13.5px; font-weight:700; color:#334155; display:block; margin-bottom:6px;">Publication Status:</label>
										<select name="course_status" id="course_status" class="webtivus-input" style="height:42px; border-radius:8px; border:1.5px solid #cbd5e1; padding:0 12px; font-weight:700; color:#0f172a; min-width:240px;">
											<?php if ( 'review' === $approval_mode && ! $is_admin ) : ?>
												<option value="pending" selected>📤 Submit Course for Admin Review</option>
												<option value="draft">💾 Save as Private Draft</option>
											<?php else : ?>
												<option value="publish" selected>🚀 Publish Live Immediately</option>
												<option value="draft">💾 Save as Private Draft</option>
											<?php endif; ?>
										</select>
										<?php if ( 'review' === $approval_mode && ! $is_admin ) : ?>
											<p style="margin:8px 0 0; font-size:12.5px; color:#b45309; line-height:1.4;">
												⏳ <strong>Admin Quality Review Required:</strong> Courses submitted by instructors are verified by administrators before appearing in the public catalog.
											</p>
										<?php else : ?>
											<p style="margin:8px 0 0; font-size:12.5px; color:#16a34a; line-height:1.4;">
												⚡ <strong>Direct Publishing Allowed:</strong> Your course will be published live immediately upon clicking Save.
											</p>
										<?php endif; ?>
									</div>

									<div>
										<button type="submit" class="webtivus-btn webtivus-btn-primary" id="btn-create-course-submit" style="padding:12px 28px; font-size:14px; font-weight:700; border-radius:9px; cursor:pointer;">
											<?php echo ( 'review' === $approval_mode && ! $is_admin ) ? '📤 Submit Course for Review' : '🚀 Save &amp; Publish Course'; ?>
										</button>
									</div>
								</div>
							</div>

							<div id="inst-course-msg" style="font-weight:600; font-size:14px;"></div>
						</form>

						<!-- MODAL: Add / Edit Lesson -->
						<div id="modal-webtivus-lesson" class="webtivus-modal-overlay" style="display:none;">
							<div class="webtivus-modal-card">
								<div class="webtivus-modal-header">
									<h3 id="modal-lesson-title" style="margin:0; font-size:16px; font-weight:700; color:#0f172a;">📹 Add New Lesson</h3>
									<button type="button" onclick="webtivusCloseModals();" style="background:none; border:none; font-size:22px; cursor:pointer; color:#64748b; line-height:1;">&times;</button>
								</div>
								<div class="webtivus-modal-body">
									<input type="hidden" id="lesson_modal_item_id" value="0">
									<input type="hidden" id="lesson_modal_topic_id" value="0">

									<div class="form-group">
										<label style="display:block; font-size:13px; font-weight:700; color:#334155; margin-bottom:6px;">Lesson Title <span style="color:#ef4444;">*</span></label>
										<input type="text" id="lesson_modal_title" placeholder="e.g. Lesson 1: Introduction to Components &amp; State" class="webtivus-input" style="width:100%; height:40px; border-radius:8px; border:1.5px solid #cbd5e1; padding:0 12px; font-weight:600;">
									</div>

									<div style="display:grid; grid-template-columns:1fr 2fr; gap:14px;">
										<div class="form-group">
											<label style="display:block; font-size:13px; font-weight:700; color:#334155; margin-bottom:6px;">Video Source</label>
											<select id="lesson_modal_video_source" class="webtivus-input" style="width:100%; height:40px; border-radius:8px; border:1.5px solid #cbd5e1; padding:0 10px;">
												<option value="youtube">YouTube</option>
												<option value="vimeo">Vimeo</option>
												<option value="external_url">Direct MP4 URL</option>
												<option value="none">Text / Article Only (No Video)</option>
											</select>
										</div>
										<div class="form-group">
											<label style="display:block; font-size:13px; font-weight:700; color:#334155; margin-bottom:6px;">Video URL</label>
											<input type="url" id="lesson_modal_video_url" placeholder="https://www.youtube.com/watch?v=..." class="webtivus-input" style="width:100%; height:40px; border-radius:8px; border:1.5px solid #cbd5e1; padding:0 12px;">
										</div>
									</div>

									<div style="display:grid; grid-template-columns:1fr 1fr; gap:14px; align-items:center;">
										<div class="form-group">
											<label style="display:block; font-size:13px; font-weight:700; color:#334155; margin-bottom:6px;">Lesson Duration</label>
											<input type="text" id="lesson_modal_duration" placeholder="e.g. 15 Mins" class="webtivus-input" style="width:100%; height:40px; border-radius:8px; border:1.5px solid #cbd5e1; padding:0 12px;">
										</div>
										<div class="form-group" style="padding-top:18px;">
											<label style="display:flex; align-items:center; gap:8px; cursor:pointer; font-weight:600; font-size:13px; color:#0f172a;">
												<input type="checkbox" id="lesson_modal_is_preview" value="yes" style="accent-color:var(--webtivus-primary, #10b981); width:18px; height:18px;">
												🎁 Free Preview (Watch without enrolling)
											</label>
										</div>
									</div>

									<div class="form-group">
										<label style="display:block; font-size:13px; font-weight:700; color:#334155; margin-bottom:6px;">Lesson Notes &amp; Learning Materials</label>
										<textarea id="lesson_modal_content" rows="4" placeholder="Detailed explanation, code snippets, download links, or step-by-step notes..." class="webtivus-input" style="width:100%; border-radius:8px; border:1.5px solid #cbd5e1; padding:10px 12px; font-size:13.5px;"></textarea>
									</div>

									<div id="modal-lesson-msg" style="font-size:13px; font-weight:600;"></div>
								</div>
								<div class="webtivus-modal-footer">
									<button type="button" class="webtivus-btn" onclick="webtivusCloseModals();" style="background:#f1f5f9; color:#475569; border:1px solid #cbd5e1; padding:9px 18px; border-radius:8px; font-weight:600; cursor:pointer;">Cancel</button>
									<button type="button" class="webtivus-btn webtivus-btn-primary" id="btn-save-lesson-modal" onclick="webtivusSubmitLessonModal();" style="padding:9px 22px; border-radius:8px; font-weight:700; cursor:pointer;">💾 Save Lesson</button>
								</div>
							</div>
						</div>

						<!-- MODAL: Add / Edit Quiz -->
						<div id="modal-webtivus-quiz" class="webtivus-modal-overlay" style="display:none;">
							<div class="webtivus-modal-card" style="max-width:700px;">
								<div class="webtivus-modal-header">
									<h3 id="modal-quiz-title" style="margin:0; font-size:16px; font-weight:700; color:#0f172a;">📝 Add New Interactive Quiz</h3>
									<button type="button" onclick="webtivusCloseModals();" style="background:none; border:none; font-size:22px; cursor:pointer; color:#64748b; line-height:1;">&times;</button>
								</div>
								<div class="webtivus-modal-body">
									<input type="hidden" id="quiz_modal_item_id" value="0">
									<input type="hidden" id="quiz_modal_topic_id" value="0">

									<div class="form-group">
										<label style="display:block; font-size:13px; font-weight:700; color:#334155; margin-bottom:6px;">Quiz Title <span style="color:#ef4444;">*</span></label>
										<input type="text" id="quiz_modal_title" placeholder="e.g. Assessment Quiz" class="webtivus-input" style="width:100%; height:40px; border-radius:8px; border:1.5px solid #cbd5e1; padding:0 12px; font-weight:600;">
									</div>

									<div style="display:grid; grid-template-columns:1fr 1fr 1fr; gap:12px;">
										<div class="form-group">
											<label style="display:block; font-size:12.5px; font-weight:700; color:#334155; margin-bottom:6px;">Time Limit (Mins)</label>
											<input type="number" id="quiz_modal_time_limit" value="15" min="0" class="webtivus-input" style="width:100%; height:38px; border-radius:8px; border:1.5px solid #cbd5e1; padding:0 10px;">
										</div>
										<div class="form-group">
											<label style="display:block; font-size:12.5px; font-weight:700; color:#334155; margin-bottom:6px;">Passing Grade (%)</label>
											<input type="number" id="quiz_modal_passing_grade" value="80" min="1" max="100" class="webtivus-input" style="width:100%; height:38px; border-radius:8px; border:1.5px solid #cbd5e1; padding:0 10px;">
										</div>
										<div class="form-group">
											<label style="display:block; font-size:12.5px; font-weight:700; color:#334155; margin-bottom:6px;">Max Attempts</label>
											<input type="number" id="quiz_modal_max_attempts" value="3" min="0" class="webtivus-input" style="width:100%; height:38px; border-radius:8px; border:1.5px solid #cbd5e1; padding:0 10px;">
										</div>
									</div>

									<div class="form-group">
										<label style="display:block; font-size:13px; font-weight:700; color:#334155; margin-bottom:6px;">Instructions / Description</label>
										<textarea id="quiz_modal_content" rows="2" placeholder="Brief rules for students before starting this quiz..." class="webtivus-input" style="width:100%; border-radius:8px; border:1.5px solid #cbd5e1; padding:8px 12px; font-size:13px;"></textarea>
									</div>

									<!-- Dynamic Questions Builder -->
									<div style="border-top:1px solid #e2e8f0; padding-top:14px;">
										<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
											<label style="font-size:13.5px; font-weight:700; color:#0f172a;">Quiz Questions</label>
											<button type="button" onclick="webtivusAddQuizQuestionRow();" class="webtivus-btn" style="background:#eff6ff; color:#1d4ed8; border:1px solid #bfdbfe; font-size:12px; font-weight:700; padding:6px 14px; border-radius:6px; cursor:pointer;">
												➕ Add Question
											</button>
										</div>
										<div id="quiz-questions-container" style="display:flex; flex-direction:column; gap:12px; max-height:280px; overflow-y:auto; padding-right:4px;">
											<!-- Dynamic questions rows -->
										</div>
									</div>

									<div id="modal-quiz-msg" style="font-size:13px; font-weight:600;"></div>
								</div>
								<div class="webtivus-modal-footer">
									<button type="button" class="webtivus-btn" onclick="webtivusCloseModals();" style="background:#f1f5f9; color:#475569; border:1px solid #cbd5e1; padding:9px 18px; border-radius:8px; font-weight:600; cursor:pointer;">Cancel</button>
									<button type="button" class="webtivus-btn webtivus-btn-primary" id="btn-save-quiz-modal" onclick="webtivusSubmitQuizModal();" style="padding:9px 22px; border-radius:8px; font-weight:700; cursor:pointer;">💾 Save Quiz</button>
								</div>
							</div>
						</div>

						<!-- MODAL: Add / Edit Assignment -->
						<div id="modal-webtivus-assignment" class="webtivus-modal-overlay" style="display:none;">
							<div class="webtivus-modal-card">
								<div class="webtivus-modal-header">
									<h3 id="modal-assignment-title" style="margin:0; font-size:16px; font-weight:700; color:#0f172a;">📋 Add Homework Assignment</h3>
									<button type="button" onclick="webtivusCloseModals();" style="background:none; border:none; font-size:22px; cursor:pointer; color:#64748b; line-height:1;">&times;</button>
								</div>
								<div class="webtivus-modal-body">
									<input type="hidden" id="assignment_modal_item_id" value="0">
									<input type="hidden" id="assignment_modal_topic_id" value="0">

									<div class="form-group">
										<label style="display:block; font-size:13px; font-weight:700; color:#334155; margin-bottom:6px;">Assignment Title <span style="color:#ef4444;">*</span></label>
										<input type="text" id="assignment_modal_title" placeholder="e.g. Build an Interactive E-Commerce Cart UI" class="webtivus-input" style="width:100%; height:40px; border-radius:8px; border:1.5px solid #cbd5e1; padding:0 12px; font-weight:600;">
									</div>

									<div style="display:grid; grid-template-columns:1fr 1fr; gap:14px;">
										<div class="form-group">
											<label style="display:block; font-size:13px; font-weight:700; color:#334155; margin-bottom:6px;">Total Max Points</label>
											<input type="number" id="assignment_modal_total_points" value="100" min="1" class="webtivus-input" style="width:100%; height:40px; border-radius:8px; border:1.5px solid #cbd5e1; padding:0 12px;">
										</div>
										<div class="form-group">
											<label style="display:block; font-size:13px; font-weight:700; color:#334155; margin-bottom:6px;">Passing Points Required</label>
											<input type="number" id="assignment_modal_pass_points" value="60" min="1" class="webtivus-input" style="width:100%; height:40px; border-radius:8px; border:1.5px solid #cbd5e1; padding:0 12px;">
										</div>
									</div>

									<div class="form-group">
										<label style="display:block; font-size:13px; font-weight:700; color:#334155; margin-bottom:6px;">Assignment Brief &amp; Submission Instructions</label>
										<textarea id="assignment_modal_content" rows="5" placeholder="Detail the requirements, deliverables (e.g. GitHub link, live preview URL, or ZIP archive), and grading rubric..." class="webtivus-input" style="width:100%; border-radius:8px; border:1.5px solid #cbd5e1; padding:10px 12px; font-size:13.5px;"></textarea>
									</div>

									<div id="modal-assignment-msg" style="font-size:13px; font-weight:600;"></div>
								</div>
								<div class="webtivus-modal-footer">
									<button type="button" class="webtivus-btn" onclick="webtivusCloseModals();" style="background:#f1f5f9; color:#475569; border:1px solid #cbd5e1; padding:9px 18px; border-radius:8px; font-weight:600; cursor:pointer;">Cancel</button>
									<button type="button" class="webtivus-btn webtivus-btn-primary" id="btn-save-assignment-modal" onclick="webtivusSubmitAssignmentModal();" style="padding:9px 22px; border-radius:8px; font-weight:700; cursor:pointer;">💾 Save Assignment</button>
								</div>
							</div>
						</div>
					</div>

					<!-- TAB 5: Profile Settings -->
					<div class="webtivus-dash-pane" id="tab-inst-profile" style="display:none;">
						<div class="dash-pane-header">
							<h2>👤 Instructor Profile &amp; Bio</h2>
							<p>Update your public instructor profile, bio, tagline, and account password.</p>
						</div>

						<form id="webtivus-instructor-profile-form" class="webtivus-settings-form">
							<div class="form-group" style="margin-bottom:15px;">
								<label style="display:block; font-size:13px; font-weight:600; color:#334155; margin-bottom:6px;">Display Name (Public): <span style="color:#ef4444;">*</span></label>
								<input type="text" name="display_name" value="<?php echo esc_attr( $current_user->display_name ); ?>" required class="webtivus-input" style="width:100%; height:40px; border-radius:8px; border:1.5px solid #cbd5e1; padding:0 12px;">
							</div>

							<div class="form-group" style="margin-bottom:15px;">
								<label style="display:block; font-size:13px; font-weight:600; color:#334155; margin-bottom:6px;">Email Address: <span style="color:#ef4444;">*</span></label>
								<input type="email" name="email" value="<?php echo esc_attr( $current_user->user_email ); ?>" required class="webtivus-input" style="width:100%; height:40px; border-radius:8px; border:1.5px solid #cbd5e1; padding:0 12px;">
							</div>

							<div class="form-group" style="margin-bottom:15px;">
								<label style="display:block; font-size:13px; font-weight:600; color:#334155; margin-bottom:6px;">Instructor Bio / Expertise:</label>
								<textarea name="bio" rows="4" class="webtivus-input" style="width:100%; border-radius:8px; border:1.5px solid #cbd5e1; padding:10px 12px;" placeholder="Share your experience, professional achievements, and teaching philosophy. This shows on your course landing pages."><?php echo esc_textarea( get_the_author_meta( 'description', $user_id ) ); ?></textarea>
							</div>

							<div class="form-group" style="margin-bottom:15px;">
								<label style="display:block; font-size:13px; font-weight:600; color:#334155; margin-bottom:6px;"><?php esc_html_e( 'Current Password (Required only to change email or password):', 'webtivus-lms' ); ?></label>
								<input type="password" name="current_password" placeholder="••••••••" class="webtivus-input" style="width:100%; height:40px; border-radius:8px; border:1.5px solid #cbd5e1; padding:0 12px;">
							</div>

							<div class="form-group" style="margin-bottom:20px;">
								<label style="display:block; font-size:13px; font-weight:600; color:#334155; margin-bottom:6px;"><?php esc_html_e( 'New Password (Optional):', 'webtivus-lms' ); ?></label>
								<input type="password" name="new_password" placeholder="Leave blank to keep current password" class="webtivus-input" style="width:100%; height:40px; border-radius:8px; border:1.5px solid #cbd5e1; padding:0 12px;">
							</div>

							<button type="submit" class="webtivus-btn webtivus-btn-primary" id="btn-save-instructor-profile" style="padding:10px 22px; font-weight:700;">Save Profile Changes</button>
							<span id="instructor-profile-msg" style="margin-left: 15px; font-weight: 600;"></span>
						</form>
					</div>

				</main>
			</div>

		</div>
		<script>
		// Global helpers for Instructor Course Creation, Editing & Curriculum Builder
		var webtivusAjaxUrl = '<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>';
		var webtivusNonce   = '<?php echo esc_js( wp_create_nonce( 'webtivus_frontend_nonce' ) ); ?>';

		function webtivusCloseModals() {
			jQuery('.webtivus-modal-overlay').fadeOut(120);
		}

		function webtivusCleanTitle(str) {
			if (!str) return '';
			var d = document.createElement('div');
			d.innerHTML = str;
			var decoded = d.textContent || d.innerText || str;
			d.textContent = decoded;
			return d.innerHTML;
		}

		function webtivusResetCourseForm() {
			var $ = jQuery;
			var $form = $('#webtivus-instructor-course-form');
			if ($form.length) {
				$form[0].reset();
				$('#course_id').val('0');
				$('#course_thumbnail_id').val('0');
				$('#course_thumbnail_removed').val('0');
				$('#course-thumbnail-preview').attr('src', '').hide();
				$('#course-thumbnail-placeholder').show();
				$('#btn-remove-course-thumbnail').hide();
				$('#inst-course-form-heading').html('➕ Create &amp; Publish New Course');
				$('#inst-course-form-subheading').text('Build interactive masterclasses with videos, curriculum, pricing, and outcomes directly from your instructor control center.');
				$('#btn-create-course-submit').text('<?php echo ( 'review' === $approval_mode && ! $is_admin ) ? '📤 Submit Course for Review' : '🚀 Save &amp; Publish Course'; ?>');
				$('#inst-course-msg').html('');
				$('#course-pricing-inputs').hide();
				$('#webtivus-curriculum-topics-list').empty();
				$('#webtivus-curriculum-empty').show();
				$('#webtivus-curriculum-loading').hide();
			}
		}

		function loadCourseCurriculum(courseId) {
			var $ = jQuery;
			if (!courseId || parseInt(courseId, 10) <= 0) {
				$('#webtivus-curriculum-empty').show();
				$('#webtivus-curriculum-loading').hide();
				$('#webtivus-curriculum-topics-list').empty();
				return;
			}

			$('#webtivus-curriculum-loading').show();
			$('#webtivus-curriculum-empty').hide();
			$('#webtivus-curriculum-topics-list').empty();

			$.post(webtivusAjaxUrl, {
				action: 'webtivus_frontend_get_curriculum',
				nonce: webtivusNonce,
				course_id: courseId
			}, function(res) {
				$('#webtivus-curriculum-loading').hide();
				if (res && res.success && res.data.curriculum) {
					var list = res.data.curriculum;
					if (list.length === 0) {
						$('#webtivus-curriculum-empty').show();
						return;
					}

					var html = '';
					list.forEach(function(topic, index) {
						var itemsCount = topic.items ? topic.items.length : 0;
						html += '<div class="webtivus-curriculum-topic" data-topic-id="' + topic.id + '">';
						html += '  <div class="webtivus-curriculum-topic-header">';
						html += '    <div class="webtivus-curriculum-topic-title">';
						html += '      <span style="font-size:16px;">📂</span>';
						html += '      <span>' + webtivusCleanTitle(topic.topic_name) + '</span>';
						html += '      <span style="font-size:12px; font-weight:600; color:#64748b; background:#e2e8f0; padding:2px 8px; border-radius:12px; margin-left:6px;">' + itemsCount + ' items</span>';
						html += '    </div>';
						html += '    <div class="webtivus-curriculum-topic-actions">';
						html += '      <button type="button" class="webtivus-btn" onclick="webtivusOpenLessonModal(' + topic.id + ', 0);" style="background:#eff6ff; color:#2563eb; border:1px solid #bfdbfe; font-size:12px; font-weight:700; padding:5px 11px; border-radius:6px; cursor:pointer;">+ Lesson</button>';
						html += '      <button type="button" class="webtivus-btn" onclick="webtivusOpenQuizModal(' + topic.id + ', 0);" style="background:#fef3c7; color:#b45309; border:1px solid #fde68a; font-size:12px; font-weight:700; padding:5px 11px; border-radius:6px; cursor:pointer;">+ Quiz</button>';
						html += '      <button type="button" class="webtivus-btn" onclick="webtivusOpenAssignmentModal(' + topic.id + ', 0);" style="background:#f3e8ff; color:#7e22ce; border:1px solid #d8b4fe; font-size:12px; font-weight:700; padding:5px 11px; border-radius:6px; cursor:pointer;">+ Assignment</button>';
						html += '      <button type="button" class="webtivus-btn" onclick="webtivusDeleteTopic(' + topic.id + ');" style="background:#fee2e2; color:#dc2626; border:1px solid #fca5a5; font-size:12px; font-weight:700; padding:5px 8px; border-radius:6px; cursor:pointer;" title="Delete Section">🗑️</button>';
						html += '    </div>';
						html += '  </div>';

						html += '  <div class="webtivus-curriculum-items">';
						if (!topic.items || topic.items.length === 0) {
							html += '    <div style="padding:14px; text-align:center; color:#94a3b8; font-size:12.5px; background:#f8fafc; border-radius:6px; border:1px dashed #e2e8f0;">';
							html += '      No learning modules in this section yet. Click <strong>+ Lesson</strong>, <strong>+ Quiz</strong>, or <strong>+ Assignment</strong> above to add content.';
							html += '    </div>';
						} else {
							topic.items.forEach(function(item) {
								var icon = '📹';
								var badgeBg = '#dbeafe';
								var badgeColor = '#1d4ed8';
								if (item.type === 'webtivus_quiz') {
									icon = '📝';
									badgeBg = '#fef3c7';
									badgeColor = '#b45309';
								} else if (item.type === 'webtivus_assignment') {
									icon = '📋';
									badgeBg = '#f3e8ff';
									badgeColor = '#7e22ce';
								}

								html += '    <div class="webtivus-curriculum-item-row" data-item-id="' + item.id + '">';
								html += '      <div class="webtivus-curriculum-item-info">';
								html += '        <span style="font-size:16px;">' + icon + '</span>';
								html += '        <span style="font-weight:600; font-size:13.5px; color:#1e293b;">' + webtivusCleanTitle(item.title) + '</span>';
								html += '        <span style="font-size:11.5px; font-weight:700; padding:2px 8px; border-radius:10px; background:' + badgeBg + '; color:' + badgeColor + ';">' + item.type_label + '</span>';
								if (item.duration) {
									html += '      <span style="font-size:11.5px; color:#64748b; background:#f1f5f9; padding:2px 6px; border-radius:4px;">⏱️ ' + webtivusCleanTitle(item.duration) + '</span>';
								}
								if (item.is_preview) {
									html += '      <span style="font-size:11.5px; font-weight:700; color:#15803d; background:#dcfce7; padding:2px 8px; border-radius:10px;">🎁 Free Preview</span>';
								}
								html += '      </div>';
								html += '      <div class="webtivus-curriculum-item-actions">';
								html += '        <button type="button" class="webtivus-btn" onclick="webtivusEditItem(' + topic.id + ', ' + item.id + ', \'' + item.type + '\');" style="background:#ffffff; color:#334155; border:1px solid #cbd5e1; font-size:12px; font-weight:600; padding:4px 10px; border-radius:6px; cursor:pointer;">✏️ Edit</button>';
								html += '        <button type="button" class="webtivus-btn" onclick="webtivusDeleteItem(' + item.id + ');" style="background:#fee2e2; color:#ef4444; border:1px solid #fecaca; font-size:12px; font-weight:600; padding:4px 8px; border-radius:6px; cursor:pointer;" title="Delete Item">🗑️</button>';
								html += '      </div>';
								html += '    </div>';
							});
						}
						html += '  </div>';
						html += '</div>';
					});

					$('#webtivus-curriculum-topics-list').html(html);
				} else {
					$('#webtivus-curriculum-empty').show();
				}
			}).fail(function() {
				$('#webtivus-curriculum-loading').hide();
				$('#webtivus-curriculum-empty').show();
			});
		}

		function webtivusPromptAddTopic() {
			var $ = jQuery;
			var courseId = parseInt($('#course_id').val(), 10);

			if (!courseId || courseId <= 0) {
				var title = $('#course_title').val().trim();
				if (!title) {
					alert('Please enter a Course Title first before adding sections.');
					$('#course_title').focus();
					return;
				}

				// Silently save draft first to obtain course_id
				var $btn = $('#btn-add-section-curriculum');
				var orig = $btn.text();
				$btn.prop('disabled', true).text('⏳ Initializing Course Draft...');

				$.post(webtivusAjaxUrl, {
					action: 'webtivus_frontend_save_course',
					nonce: webtivusNonce,
					course_id: 0,
					course_title: title,
					course_status: 'draft'
				}, function(res) {
					$btn.prop('disabled', false).text(orig);
					if (res && res.success && res.data.course_id) {
						$('#course_id').val(res.data.course_id);
						webtivusShowInlineFrontendTopic();
					} else {
						alert(res.data ? res.data.message : 'Failed to initialize course draft.');
					}
				}).fail(function() {
					$btn.prop('disabled', false).text(orig);
					alert('Network error while initializing course.');
				});
				return;
			}

			webtivusShowInlineFrontendTopic();
		}

		function webtivusShowInlineFrontendTopic() {
			var $ = jQuery;
			if ($('#webtivus-inline-fe-topic').length) {
				$('#inline-fe-topic-name').focus();
				return;
			}

			var html = '<div id="webtivus-inline-fe-topic" style="background:#f8fafc; border:2px dashed #10b981; border-radius:10px; padding:16px; margin-bottom:16px; display:flex; gap:10px; align-items:center;">' +
				'<input type="text" id="inline-fe-topic-name" placeholder="Enter Section / Topic Title (e.g. Section 1: Introduction & Overview)" style="flex:1; height:40px; border-radius:8px; border:1px solid #cbd5e1; padding:0 12px; font-weight:600; font-size:13.5px;">' +
				'<button type="button" class="webtivus-btn webtivus-btn-primary" id="btn-save-fe-inline-topic" style="height:40px; padding:0 18px; font-weight:700;">Save Section</button>' +
				'<button type="button" class="webtivus-btn" id="btn-cancel-fe-inline-topic" style="height:40px; padding:0 14px; background:#e2e8f0; color:#475569; font-weight:600;">Cancel</button>' +
			'</div>';

			$('#webtivus-curriculum-empty').hide();
			$('#webtivus-curriculum-topics-list').prepend(html);
			$('#inline-fe-topic-name').focus();
		}

		jQuery(document).on('click', '#btn-cancel-fe-inline-topic', function() {
			var $ = jQuery;
			$('#webtivus-inline-fe-topic').remove();
			if ($('#webtivus-curriculum-topics-list').children().length === 0) {
				$('#webtivus-curriculum-empty').show();
			}
		});

		jQuery(document).on('click', '#btn-save-fe-inline-topic', function() {
			submitFrontendInlineTopic();
		});

		jQuery(document).on('keydown', '#inline-fe-topic-name', function(e) {
			if (e.which === 13) {
				e.preventDefault();
				submitFrontendInlineTopic();
			} else if (e.which === 27) {
				jQuery('#btn-cancel-fe-inline-topic').click();
			}
		});

		function submitFrontendInlineTopic() {
			var $ = jQuery;
			var courseId = parseInt($('#course_id').val(), 10);
			var topicName = $('#inline-fe-topic-name').val();

			if (!topicName || !topicName.trim()) {
				alert('Please enter a section name.');
				$('#inline-fe-topic-name').focus();
				return;
			}

			var $btn = $('#btn-save-fe-inline-topic');
			$btn.prop('disabled', true).text('Saving...');

			$.post(webtivusAjaxUrl, {
				action: 'webtivus_frontend_add_topic',
				nonce: webtivusNonce,
				course_id: courseId,
				topic_name: topicName.trim()
			}, function(res) {
				if (res && res.success) {
					$('#webtivus-inline-fe-topic').remove();
					loadCourseCurriculum(courseId);
				} else {
					alert(res.data ? res.data.message : 'Error adding section.');
					$btn.prop('disabled', false).text('Save Section');
				}
			}).fail(function() {
				alert('Network error while saving section.');
				$btn.prop('disabled', false).text('Save Section');
			});
		}

		function webtivusDeleteTopic(topicId) {
			if (!confirm('Are you sure you want to delete this section and all lessons, quizzes and assignments inside it?')) {
				return;
			}
			var $ = jQuery;
			var courseId = $('#course_id').val();
			$.post(webtivusAjaxUrl, {
				action: 'webtivus_frontend_delete_topic',
				nonce: webtivusNonce,
				topic_id: topicId
			}, function(res) {
				if (res && res.success) {
					loadCourseCurriculum(courseId);
				} else {
					alert(res.data ? res.data.message : 'Error deleting section.');
				}
			});
		}

		function webtivusOpenLessonModal(topicId, itemId) {
			var $ = jQuery;
			var courseId = parseInt($('#course_id').val(), 10);
			if (!courseId || courseId <= 0) {
				alert('Please create and save your course first before adding lessons.');
				return;
			}
			$('#lesson_modal_topic_id').val(topicId);
			$('#lesson_modal_item_id').val(itemId);
			$('#modal-lesson-msg').html('');

			if (itemId > 0) {
				$('#modal-lesson-title').text('✏️ Edit Video Lesson #' + itemId);
				$('#btn-save-lesson-modal').text('💾 Update Lesson');
				$.post(webtivusAjaxUrl, {
					action: 'webtivus_frontend_get_item_data',
					nonce: webtivusNonce,
					item_id: itemId
				}, function(res) {
					if (res && res.success) {
						var d = res.data;
						$('#lesson_modal_title').val(d.title);
						$('#lesson_modal_video_source').val(d.video_source || 'youtube');
						$('#lesson_modal_video_url').val(d.video_url || '');
						$('#lesson_modal_duration').val(d.duration || '');
						$('#lesson_modal_is_preview').prop('checked', d.is_preview === 'yes');
						$('#lesson_modal_content').val(d.content || '');
					}
				});
			} else {
				$('#modal-lesson-title').text('📹 Add New Video Lesson');
				$('#btn-save-lesson-modal').text('💾 Save Lesson');
				$('#lesson_modal_title').val('');
				$('#lesson_modal_video_source').val('youtube');
				$('#lesson_modal_video_url').val('');
				$('#lesson_modal_duration').val('');
				$('#lesson_modal_is_preview').prop('checked', false);
				$('#lesson_modal_content').val('');
			}

			$('#modal-webtivus-lesson').fadeIn(150);
		}

		function webtivusSubmitLessonModal() {
			var $ = jQuery;
			var title = $('#lesson_modal_title').val().trim();
			if (!title) {
				alert('Please enter a Lesson Title.');
				$('#lesson_modal_title').focus();
				return;
			}

			var $btn = $('#btn-save-lesson-modal');
			var orig = $btn.text();
			$btn.prop('disabled', true).text('⏳ Saving...');
			$('#modal-lesson-msg').html('');

			$.post(webtivusAjaxUrl, {
				action: 'webtivus_frontend_save_lesson',
				nonce: webtivusNonce,
				item_id: $('#lesson_modal_item_id').val(),
				course_id: $('#course_id').val(),
				topic_id: $('#lesson_modal_topic_id').val(),
				title: title,
				video_source: $('#lesson_modal_video_source').val(),
				video_url: $('#lesson_modal_video_url').val(),
				duration: $('#lesson_modal_duration').val(),
				is_preview: $('#lesson_modal_is_preview').is(':checked') ? 'yes' : 'no',
				content: $('#lesson_modal_content').val()
			}, function(res) {
				$btn.prop('disabled', false).text(orig);
				if (res && res.success) {
					webtivusCloseModals();
					loadCourseCurriculum($('#course_id').val());
				} else {
					$('#modal-lesson-msg').html('<span style="color:#ef4444;">' + (res.data ? res.data.message : 'Error saving lesson.') + '</span>');
				}
			}).fail(function() {
				$btn.prop('disabled', false).text(orig);
				$('#modal-lesson-msg').html('<span style="color:#ef4444;">Network error while saving lesson.</span>');
			});
		}

		function webtivusAddQuizQuestionRow(q) {
			var $ = jQuery;
			var qIdx = $('#quiz-questions-container .quiz-question-card').length;
			var qTitle = q && q.title ? q.title : '';
			var qType = q && q.type ? q.type : 'single_choice';
			var qMark = q && q.mark ? q.mark : 10;
			var options = q && q.options && q.options.length ? q.options : [
				{ text: 'Option 1', is_correct: 1 },
				{ text: 'Option 2', is_correct: 0 }
			];

			var html = '<div class="quiz-question-card" style="background:#f8fafc; border:1px solid #cbd5e1; border-radius:8px; padding:12px; margin-bottom:8px;">';
			html += '  <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">';
			html += '    <strong style="font-size:12.5px; color:#0f172a;">Question #' + (qIdx + 1) + '</strong>';
			html += '    <button type="button" onclick="jQuery(this).closest(\'.quiz-question-card\').remove();" style="background:none; border:none; color:#ef4444; font-size:12px; cursor:pointer; font-weight:700;">✕ Delete Question</button>';
			html += '  </div>';
			html += '  <div style="margin-bottom:8px;">';
			html += '    <input type="text" class="q-title webtivus-input" placeholder="Question text..." value="' + $('<div>').text(qTitle).html() + '" style="width:100%; height:36px; border-radius:6px; border:1px solid #cbd5e1; padding:0 10px; font-size:13px; font-weight:600;">';
			html += '  </div>';
			html += '  <div style="display:flex; gap:10px; align-items:center; margin-bottom:10px;">';
			html += '    <select class="q-type webtivus-input" style="height:34px; border-radius:6px; border:1px solid #cbd5e1; padding:0 8px; font-size:12.5px;">';
			html += '      <option value="single_choice"' + (qType === 'single_choice' ? ' selected' : '') + '>🔘 Single Choice (1 Correct)</option>';
			html += '      <option value="multiple_choice"' + (qType === 'multiple_choice' ? ' selected' : '') + '>☑️ Multiple Choice (Multi Correct)</option>';
			html += '      <option value="true_false"' + (qType === 'true_false' ? ' selected' : '') + '>⚖️ True / False</option>';
			html += '    </select>';
			html += '    <input type="number" class="q-mark webtivus-input" value="' + qMark + '" min="1" style="width:80px; height:34px; border-radius:6px; border:1px solid #cbd5e1; padding:0 8px; font-size:12.5px;" title="Points for this question">';
			html += '    <span style="font-size:12px; color:#64748b;">Points</span>';
			html += '  </div>';

			html += '  <div class="q-options-wrap">';
			html += '    <label style="font-size:12px; font-weight:700; color:#475569; display:block; margin-bottom:4px;">Answer Choices (Check correct answer):</label>';
			html += '    <div class="q-options-list" style="display:flex; flex-direction:column; gap:6px;">';
			options.forEach(function(opt, oIdx) {
				var checked = opt.is_correct ? ' checked' : '';
				html += '      <div class="q-option-row" style="display:flex; align-items:center; gap:8px;">';
				html += '        <input type="checkbox" class="opt-correct" value="1"' + checked + ' style="width:16px; height:16px; accent-color:#10b981;" title="Mark as correct answer">';
				html += '        <input type="text" class="opt-text webtivus-input" value="' + $('<div>').text(opt.text).html() + '" placeholder="Answer option text..." style="flex:1; height:32px; border-radius:6px; border:1px solid #cbd5e1; padding:0 8px; font-size:12.5px;">';
				html += '        <button type="button" onclick="jQuery(this).closest(\'.q-option-row\').remove();" style="background:none; border:none; color:#94a3b8; font-size:14px; cursor:pointer;">&times;</button>';
				html += '      </div>';
			});
			html += '    </div>';
			html += '    <button type="button" onclick="webtivusAddQuizOptionRow(this);" style="background:none; border:none; color:#2563eb; font-size:12px; font-weight:700; cursor:pointer; margin-top:6px; padding:0;">+ Add Choice Option</button>';
			html += '  </div>';
			html += '</div>';

			$('#quiz-questions-container').append(html);
		}

		function webtivusAddQuizOptionRow(btn) {
			var $ = jQuery;
			var $list = $(btn).siblings('.q-options-list');
			var html = '<div class="q-option-row" style="display:flex; align-items:center; gap:8px;">' +
				'<input type="checkbox" class="opt-correct" value="1" style="width:16px; height:16px; accent-color:#10b981;" title="Mark as correct answer">' +
				'<input type="text" class="opt-text webtivus-input" placeholder="New answer option..." style="flex:1; height:32px; border-radius:6px; border:1px solid #cbd5e1; padding:0 8px; font-size:12.5px;">' +
				'<button type="button" onclick="jQuery(this).closest(\'.q-option-row\').remove();" style="background:none; border:none; color:#94a3b8; font-size:14px; cursor:pointer;">&times;</button>' +
				'</div>';
			$list.append(html);
		}

		function webtivusOpenQuizModal(topicId, itemId) {
			var $ = jQuery;
			var courseId = parseInt($('#course_id').val(), 10);
			if (!courseId || courseId <= 0) {
				alert('Please create and save your course first before adding quizzes.');
				return;
			}
			$('#quiz_modal_topic_id').val(topicId);
			$('#quiz_modal_item_id').val(itemId);
			$('#quiz-questions-container').empty();
			$('#modal-quiz-msg').html('');

			if (itemId > 0) {
				$('#modal-quiz-title').text('✏️ Edit Interactive Quiz #' + itemId);
				$('#btn-save-quiz-modal').text('💾 Update Quiz');
				$.post(webtivusAjaxUrl, {
					action: 'webtivus_frontend_get_item_data',
					nonce: webtivusNonce,
					item_id: itemId
				}, function(res) {
					if (res && res.success) {
						var d = res.data;
						$('#quiz_modal_title').val(d.title);
						$('#quiz_modal_time_limit').val(d.time_limit || 15);
						$('#quiz_modal_passing_grade').val(d.passing_grade || 80);
						$('#quiz_modal_max_attempts').val(d.max_attempts || 3);
						$('#quiz_modal_content').val(d.content || '');
						if (d.questions && Array.isArray(d.questions) && d.questions.length) {
							d.questions.forEach(function(q) {
								webtivusAddQuizQuestionRow(q);
							});
						} else {
							webtivusAddQuizQuestionRow();
						}
					}
				});
			} else {
				$('#modal-quiz-title').text('📝 Add New Interactive Quiz');
				$('#btn-save-quiz-modal').text('💾 Save Quiz');
				$('#quiz_modal_title').val('');
				$('#quiz_modal_time_limit').val(15);
				$('#quiz_modal_passing_grade').val(80);
				$('#quiz_modal_max_attempts').val(3);
				$('#quiz_modal_content').val('');
				webtivusAddQuizQuestionRow();
			}

			$('#modal-webtivus-quiz').fadeIn(150);
		}

		function webtivusSubmitQuizModal() {
			var $ = jQuery;
			var title = $('#quiz_modal_title').val().trim();
			if (!title) {
				alert('Please enter a Quiz Title.');
				$('#quiz_modal_title').focus();
				return;
			}

			// Gather questions
			var questions = [];
			$('#quiz-questions-container .quiz-question-card').each(function(idx) {
				var $card = $(this);
				var qTitle = $card.find('.q-title').val().trim();
				if (!qTitle) return;

				var qType = $card.find('.q-type').val();
				var qMark = parseFloat($card.find('.q-mark').val()) || 10;
				var options = [];

				$card.find('.q-option-row').each(function() {
					var optText = $(this).find('.opt-text').val().trim();
					if (optText) {
						options.push({
							text: optText,
							is_correct: $(this).find('.opt-correct').is(':checked') ? 1 : 0
						});
					}
				});

				questions.push({
					id: idx,
					title: qTitle,
					type: qType,
					mark: qMark,
					options: options
				});
			});

			var $btn = $('#btn-save-quiz-modal');
			var orig = $btn.text();
			$btn.prop('disabled', true).text('⏳ Saving...');
			$('#modal-quiz-msg').html('');

			$.post(webtivusAjaxUrl, {
				action: 'webtivus_frontend_save_quiz',
				nonce: webtivusNonce,
				item_id: $('#quiz_modal_item_id').val(),
				course_id: $('#course_id').val(),
				topic_id: $('#quiz_modal_topic_id').val(),
				title: title,
				content: $('#quiz_modal_content').val(),
				time_limit: $('#quiz_modal_time_limit').val(),
				passing_grade: $('#quiz_modal_passing_grade').val(),
				max_attempts: $('#quiz_modal_max_attempts').val(),
				questions_json: JSON.stringify(questions)
			}, function(res) {
				$btn.prop('disabled', false).text(orig);
				if (res && res.success) {
					webtivusCloseModals();
					loadCourseCurriculum($('#course_id').val());
				} else {
					$('#modal-quiz-msg').html('<span style="color:#ef4444;">' + (res.data ? res.data.message : 'Error saving quiz.') + '</span>');
				}
			}).fail(function() {
				$btn.prop('disabled', false).text(orig);
				$('#modal-quiz-msg').html('<span style="color:#ef4444;">Network error while saving quiz.</span>');
			});
		}

		function webtivusOpenAssignmentModal(topicId, itemId) {
			var $ = jQuery;
			var courseId = parseInt($('#course_id').val(), 10);
			if (!courseId || courseId <= 0) {
				alert('Please create and save your course first before adding assignments.');
				return;
			}
			$('#assignment_modal_topic_id').val(topicId);
			$('#assignment_modal_item_id').val(itemId);
			$('#modal-assignment-msg').html('');

			if (itemId > 0) {
				$('#modal-assignment-title').text('✏️ Edit Homework Assignment #' + itemId);
				$('#btn-save-assignment-modal').text('💾 Update Assignment');
				$.post(webtivusAjaxUrl, {
					action: 'webtivus_frontend_get_item_data',
					nonce: webtivusNonce,
					item_id: itemId
				}, function(res) {
					if (res && res.success) {
						var d = res.data;
						$('#assignment_modal_title').val(d.title);
						$('#assignment_modal_total_points').val(d.total_points || 100);
						$('#assignment_modal_pass_points').val(d.pass_points || 60);
						$('#assignment_modal_content').val(d.content || '');
					}
				});
			} else {
				$('#modal-assignment-title').text('📋 Add Homework Assignment');
				$('#btn-save-assignment-modal').text('💾 Save Assignment');
				$('#assignment_modal_title').val('');
				$('#assignment_modal_total_points').val(100);
				$('#assignment_modal_pass_points').val(60);
				$('#assignment_modal_content').val('');
			}

			$('#modal-webtivus-assignment').fadeIn(150);
		}

		function webtivusSubmitAssignmentModal() {
			var $ = jQuery;
			var title = $('#assignment_modal_title').val().trim();
			if (!title) {
				alert('Please enter an Assignment Title.');
				$('#assignment_modal_title').focus();
				return;
			}

			var $btn = $('#btn-save-assignment-modal');
			var orig = $btn.text();
			$btn.prop('disabled', true).text('⏳ Saving...');
			$('#modal-assignment-msg').html('');

			$.post(webtivusAjaxUrl, {
				action: 'webtivus_frontend_save_assignment',
				nonce: webtivusNonce,
				item_id: $('#assignment_modal_item_id').val(),
				course_id: $('#course_id').val(),
				topic_id: $('#assignment_modal_topic_id').val(),
				title: title,
				total_points: $('#assignment_modal_total_points').val(),
				pass_points: $('#assignment_modal_pass_points').val(),
				content: $('#assignment_modal_content').val()
			}, function(res) {
				$btn.prop('disabled', false).text(orig);
				if (res && res.success) {
					webtivusCloseModals();
					loadCourseCurriculum($('#course_id').val());
				} else {
					$('#modal-assignment-msg').html('<span style="color:#ef4444;">' + (res.data ? res.data.message : 'Error saving assignment.') + '</span>');
				}
			}).fail(function() {
				$btn.prop('disabled', false).text(orig);
				$('#modal-assignment-msg').html('<span style="color:#ef4444;">Network error while saving assignment.</span>');
			});
		}

		function webtivusEditItem(topicId, itemId, type) {
			if (type === 'webtivus_lesson') {
				webtivusOpenLessonModal(topicId, itemId);
			} else if (type === 'webtivus_quiz') {
				webtivusOpenQuizModal(topicId, itemId);
			} else if (type === 'webtivus_assignment') {
				webtivusOpenAssignmentModal(topicId, itemId);
			}
		}

		function webtivusDeleteItem(itemId) {
			if (!confirm('Are you sure you want to delete this lecture / quiz?')) {
				return;
			}
			var $ = jQuery;
			var courseId = $('#course_id').val();
			$.post(webtivusAjaxUrl, {
				action: 'webtivus_frontend_delete_item',
				nonce: webtivusNonce,
				item_id: itemId
			}, function(res) {
				if (res && res.success) {
					loadCourseCurriculum(courseId);
				} else {
					alert(res.data ? res.data.message : 'Error deleting item.');
				}
			});
		}

		function webtivusEditCourse(courseId) {
			var $ = jQuery;
			webtivusResetCourseForm();
			$('.webtivus-dash-nav li[data-tab="tab-inst-create"]').click();
			$('#inst-course-form-heading').html('✏️ Edit Course #' + courseId);
			$('#inst-course-msg').html('<span style="color:#64748b;">⏳ Loading course details...</span>');

			$.post(webtivusAjaxUrl, {
				action: 'webtivus_frontend_get_course_data',
				nonce: webtivusNonce,
				course_id: courseId
			}, function(res) {
				if (res && res.success) {
					var d = res.data;
					$('#course_id').val(d.course_id);
					$('#course_title').val(d.title);
					$('#course_excerpt').val(d.excerpt);
					$('#course_content').val(d.content);
					$('#course_duration').val(d.duration);
					$('#course_status').val(d.status);
					$('#course_intro_video_source').val(d.intro_video_source || 'youtube');
					$('#course_intro_video_url').val(d.intro_video_url || '');
					$('#course_learning_outcomes').val(d.learning_outcomes || '');
					$('#course_requirements').val(d.requirements || '');
					$('#course_target_audience').val(d.target_audience || '');

					if (d.category_id) {
						$('#course_category').val(d.category_id);
					}
					if (d.level) {
						$('#course_level').val(d.level);
					}

					// Price type
					$('input[name="course_price_type"][value="' + d.price_type + '"]').prop('checked', true);
					if (d.price_type === 'paid') {
						$('#course-pricing-inputs').show();
						$('#course_regular_price').val(d.regular_price);
						$('#course_sale_price').val(d.sale_price);
					} else {
						$('#course-pricing-inputs').hide();
					}

					// Thumbnail
					if (d.thumbnail_url) {
						$('#course_thumbnail_id').val(d.thumbnail_id);
						$('#course-thumbnail-preview').attr('src', d.thumbnail_url).show();
						$('#course-thumbnail-placeholder').hide();
						$('#btn-remove-course-thumbnail').show();
					}

					$('#btn-create-course-submit').text('💾 Update Course Changes');
					$('#inst-course-msg').html('');

					// Load course curriculum
					loadCourseCurriculum(d.course_id);
				} else {
					$('#inst-course-msg').html('<span style="color:#ef4444;">' + (res.data ? res.data.message : 'Failed to load course details.') + '</span>');
				}
			}).fail(function() {
				$('#inst-course-msg').html('<span style="color:#ef4444;">Network communication error while fetching course data.</span>');
			});
		}

		jQuery(document).ready(function($) {
			// Tab switching for all tabs in Instructor Dashboard
			$('.webtivus-dash-nav li').on('click', function(e) {
				var tabId = $(this).data('tab');
				if (!tabId) return;

				$('.webtivus-dash-nav li').removeClass('active');
				$(this).addClass('active');

				$('.webtivus-dash-pane').hide();
				$('#' + tabId).fadeIn(150);
			});

			// Check URL parameter for initial active tab (e.g. ?tab=tab-inst-courses)
			var urlParams = new URLSearchParams(window.location.search);
			var requestedTab = urlParams.get('tab');
			if (requestedTab && $('.webtivus-dash-nav li[data-tab="' + requestedTab + '"]').length) {
				$('.webtivus-dash-nav li[data-tab="' + requestedTab + '"]').click();
			}

			// Toggle Pricing inputs on radio change
			$('input[name="course_price_type"]').on('change', function() {
				if ($(this).val() === 'paid') {
					$('#course-pricing-inputs').css('display', 'grid');
				} else {
					$('#course-pricing-inputs').hide();
				}
			});

			// Thumbnail Media Picker using wp.media
			var courseThumbFrame;
			$('#btn-select-course-thumbnail').on('click', function(e) {
				e.preventDefault();
				if (typeof wp === 'undefined' || !wp.media) {
					alert('WordPress media uploader is not loaded. Please ensure you are logged in with media upload permissions.');
					return;
				}

				if (courseThumbFrame) {
					courseThumbFrame.open();
					return;
				}

				courseThumbFrame = wp.media({
					title: 'Select Course Thumbnail Artwork',
					button: { text: 'Use As Course Thumbnail' },
					multiple: false,
					library: { type: 'image' }
				});

				courseThumbFrame.on('select', function() {
					var attachment = courseThumbFrame.state().get('selection').first().toJSON();
					$('#course_thumbnail_id').val(attachment.id);
					$('#course_thumbnail_removed').val('0');
					var imgUrl = attachment.sizes && attachment.sizes.medium ? attachment.sizes.medium.url : attachment.url;
					$('#course-thumbnail-preview').attr('src', imgUrl).show();
					$('#course-thumbnail-placeholder').hide();
					$('#btn-remove-course-thumbnail').show();
				});

				courseThumbFrame.open();
			});

			$('#btn-remove-course-thumbnail').on('click', function(e) {
				e.preventDefault();
				$('#course_thumbnail_id').val('0');
				$('#course_thumbnail_removed').val('1');
				$('#course-thumbnail-preview').attr('src', '').hide();
				$('#course-thumbnail-placeholder').show();
				$(this).hide();
			});

			// Private Media Manager Launcher using wp.media
			var privateMediaFrame;
			$('#btn-open-frontend-media').on('click', function(e) {
				e.preventDefault();
				if (typeof wp === 'undefined' || !wp.media) {
					alert('WordPress media uploader is not loaded.');
					return;
				}

				if (privateMediaFrame) {
					privateMediaFrame.open();
					return;
				}

				privateMediaFrame = wp.media({
					title: 'Private Course Media Manager (Upload Videos, PDFs & Artwork)',
					button: { text: 'Select / View' },
					multiple: true
				});

				privateMediaFrame.on('close', function() {
					// Reload tab to reflect newly uploaded media
					window.location.reload();
				});

				privateMediaFrame.open();
			});

			// Course Creation & Update Form AJAX Submit
			$('#webtivus-instructor-course-form').on('submit', function(e) {
				e.preventDefault();
				var $form = $(this);
				var $btn = $('#btn-create-course-submit');
				var $msg = $('#inst-course-msg');
				var origText = $btn.text();

				$btn.prop('disabled', true).text('⏳ Processing Course...');
				$msg.html('');

				var formData = {
					action: 'webtivus_frontend_save_course',
					nonce: '<?php echo esc_js( wp_create_nonce( 'webtivus_frontend_nonce' ) ); ?>',
					course_id: $('#course_id').val(),
					course_title: $('#course_title').val(),
					course_excerpt: $('#course_excerpt').val(),
					course_content: $('#course_content').val(),
					course_category: $('#course_category').val(),
					course_level: $('#course_level').val(),
					course_price_type: $('input[name="course_price_type"]:checked').val(),
					course_regular_price: $('#course_regular_price').val(),
					course_sale_price: $('#course_sale_price').val(),
					course_duration: $('#course_duration').val(),
					course_thumbnail_id: $('#course_thumbnail_id').val(),
					course_thumbnail_removed: $('#course_thumbnail_removed').val(),
					course_intro_video_source: $('#course_intro_video_source').val(),
					course_intro_video_url: $('#course_intro_video_url').val(),
					course_learning_outcomes: $('#course_learning_outcomes').val(),
					course_requirements: $('#course_requirements').val(),
					course_target_audience: $('#course_target_audience').val(),
					course_status: $('#course_status').val()
				};

				$.post('<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>', formData, function(res) {
					$btn.prop('disabled', false).text(origText);
					if (res && res.success) {
						var viewLink = res.data.permalink ? ' <a href="' + res.data.permalink + '" target="_blank" style="color:var(--webtivus-primary, #10b981); text-decoration:underline; font-weight:700; margin-left:8px;">View Course Live &rarr;</a>' : '';
						$msg.html('<div style="padding:12px 16px; background:#ecfdf5; border:1px solid #a7f3d0; border-radius:8px; color:#065f46; margin-top:12px;">' + res.data.message + viewLink + '</div>');
						setTimeout(function() {
							var url = new URL(window.location.href);
							url.searchParams.set('tab', 'tab-inst-courses');
							window.location.href = url.toString();
						}, 1500);
					} else {
						$msg.html('<div style="padding:12px 16px; background:#fef2f2; border:1px solid #fecaca; border-radius:8px; color:#b91c1c; margin-top:12px;">' + (res.data ? res.data.message : 'Error saving course.') + '</div>');
					}
				}).fail(function() {
					$btn.prop('disabled', false).text(origText);
					$msg.html('<div style="padding:12px 16px; background:#fef2f2; border:1px solid #fecaca; border-radius:8px; color:#b91c1c; margin-top:12px;">Network communication error while saving course.</div>');
				});
			});

			// Withdrawal Form Submit
			$('#webtivus-withdrawal-form').on('submit', function(e) {
				e.preventDefault();
				var $btn = $('#btn-submit-withdrawal');
				var $msg = $('#withdrawal-msg');
				var orig = $btn.text();

				$btn.prop('disabled', true).text('⏳ Submitting...');
				$msg.html('');

				$.post('<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>', {
					action: 'webtivus_request_withdrawal',
					nonce: '<?php echo esc_js( wp_create_nonce( 'webtivus_frontend_nonce' ) ); ?>',
					amount: $('#withdrawal-amount').val(),
					method: $('#withdrawal-method').val(),
					details: $('#withdrawal-details').val()
				}, function(res) {
					$btn.prop('disabled', false).text(orig);
					if (res && res.success) {
						$msg.html('<span style="color:#10b981;">' + res.data.message + '</span>');
						setTimeout(function() { window.location.reload(); }, 1200);
					} else {
						$msg.html('<span style="color:#ef4444;">' + (res.data ? res.data.message : 'Error') + '</span>');
					}
				}).fail(function() {
					$btn.prop('disabled', false).text(orig);
					$msg.html('<span style="color:#ef4444;">Network error.</span>');
				});
			});

			// Profile Form Submit
			$('#webtivus-instructor-profile-form').on('submit', function(e) {
				e.preventDefault();
				var $form = $(this);
				var $btn = $('#btn-save-instructor-profile');
				var $msg = $('#instructor-profile-msg');
				var orig = $btn.text();

				$btn.prop('disabled', true).text('⏳ Saving...');
				$msg.html('');

				$.post('<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>', {
					action: 'webtivus_update_instructor_profile',
					nonce: '<?php echo esc_js( wp_create_nonce( 'webtivus_frontend_nonce' ) ); ?>',
					display_name: $form.find('input[name="display_name"]').val(),
					email: $form.find('input[name="email"]').val(),
					bio: $form.find('textarea[name="bio"]').val(),
					current_password: $form.find('input[name="current_password"]').val(),
					new_password: $form.find('input[name="new_password"]').val()
				}, function(res) {
					$btn.prop('disabled', false).text(orig);
					if (res && res.success) {
						$msg.html('<span style="color:#10b981;">' + res.data.message + '</span>');
						$form.find('input[name="new_password"]').val('');
						$form.find('input[name="current_password"]').val('');
					} else {
						$msg.html('<span style="color:#ef4444;">' + (res.data ? res.data.message : 'Error') + '</span>');
					}
				}).fail(function() {
					$btn.prop('disabled', false).text(orig);
					$msg.html('<span style="color:#ef4444;">Network communication error.</span>');
				});
			});
		});
		</script>
		<?php
		return ob_get_clean();
	}

	/**
	 * Ajax: Frontend Create / Edit Course for Instructors
	 */
	public static function ajax_frontend_save_course() {
		check_ajax_referer( 'webtivus_frontend_nonce', 'nonce' );

		if ( ! is_user_logged_in() || ( ! current_user_can( 'webtivus_manage_courses' ) && ! current_user_can( 'edit_posts' ) ) ) {
			wp_send_json_error( array( 'message' => __( 'You do not have permission to create or edit courses.', 'webtivus-lms' ) ) );
		}

		$current_user_id = get_current_user_id();
		$course_id       = isset( $_POST['course_id'] ) ? absint( $_POST['course_id'] ) : 0;
		$title           = isset( $_POST['course_title'] ) ? sanitize_text_field( wp_unslash( $_POST['course_title'] ) ) : '';

		if ( empty( $title ) ) {
			wp_send_json_error( array( 'message' => __( 'Course Title is required.', 'webtivus-lms' ) ) );
		}

		$excerpt       = isset( $_POST['course_excerpt'] ) ? sanitize_textarea_field( wp_unslash( $_POST['course_excerpt'] ) ) : '';
		$content       = isset( $_POST['course_content'] ) ? wp_kses_post( wp_unslash( $_POST['course_content'] ) ) : '';
		$approval_mode = get_option( 'webtivus_instructor_course_approval', 'review' );
		$is_admin      = current_user_can( 'manage_options' );
		$req_status    = ( isset( $_POST['course_status'] ) && 'draft' === $_POST['course_status'] ) ? 'draft' : 'publish';

		if ( 'draft' === $req_status ) {
			$status  = 'draft';
			$message = __( '💾 Course saved as private draft successfully.', 'webtivus-lms' );
		} else {
			if ( 'review' === $approval_mode && ! $is_admin ) {
				$status  = 'pending';
				$message = __( '🎉 Course submitted successfully! It is now pending admin review and will be published once approved.', 'webtivus-lms' );
			} else {
				$status  = 'publish';
				$message = ( $course_id > 0 ) ? __( '🎉 Course updated and published live successfully!', 'webtivus-lms' ) : __( '🚀 Awesome! Your course has been created and published live!', 'webtivus-lms' );
			}
		}

		$price_type   = ( isset( $_POST['course_price_type'] ) && 'paid' === $_POST['course_price_type'] ) ? 'paid' : 'free';
		$reg_price    = isset( $_POST['course_regular_price'] ) ? sanitize_text_field( wp_unslash( $_POST['course_regular_price'] ) ) : '';
		$sale_price   = isset( $_POST['course_sale_price'] ) ? sanitize_text_field( wp_unslash( $_POST['course_sale_price'] ) ) : '';
		$duration     = isset( $_POST['course_duration'] ) ? sanitize_text_field( wp_unslash( $_POST['course_duration'] ) ) : '';
		$vid_source   = isset( $_POST['course_intro_video_source'] ) ? sanitize_text_field( wp_unslash( $_POST['course_intro_video_source'] ) ) : 'youtube';
		$vid_url      = isset( $_POST['course_intro_video_url'] ) ? esc_url_raw( wp_unslash( $_POST['course_intro_video_url'] ) ) : '';
		$outcomes     = isset( $_POST['course_learning_outcomes'] ) ? sanitize_textarea_field( wp_unslash( $_POST['course_learning_outcomes'] ) ) : '';
		$reqs         = isset( $_POST['course_requirements'] ) ? sanitize_textarea_field( wp_unslash( $_POST['course_requirements'] ) ) : '';
		$target_aud   = isset( $_POST['course_target_audience'] ) ? sanitize_textarea_field( wp_unslash( $_POST['course_target_audience'] ) ) : '';
		$category_id  = isset( $_POST['course_category'] ) ? absint( $_POST['course_category'] ) : 0;
		$level        = isset( $_POST['course_level'] ) ? sanitize_text_field( wp_unslash( $_POST['course_level'] ) ) : 'All Levels';
		$thumbnail_id = isset( $_POST['course_thumbnail_id'] ) ? absint( $_POST['course_thumbnail_id'] ) : 0;

		if ( $course_id > 0 ) {
			// Update Existing Course
			$existing_post = get_post( $course_id );
			if ( ! $existing_post || 'webtivus_course' !== $existing_post->post_type ) {
				wp_send_json_error( array( 'message' => __( 'Course not found.', 'webtivus-lms' ) ) );
			}
			if ( (int) $existing_post->post_author !== $current_user_id && ! current_user_can( 'manage_options' ) ) {
				wp_send_json_error( array( 'message' => __( 'You can only edit your own authored courses.', 'webtivus-lms' ) ) );
			}

			wp_update_post( array(
				'ID'           => $course_id,
				'post_title'   => $title,
				'post_excerpt' => $excerpt,
				'post_content' => $content,
				'post_status'  => $status,
			) );
		} else {
			// Create New Course
			$course_id = wp_insert_post( array(
				'post_type'    => 'webtivus_course',
				'post_title'   => $title,
				'post_excerpt' => $excerpt,
				'post_content' => $content,
				'post_status'  => $status,
				'post_author'  => $current_user_id,
			) );

			if ( is_wp_error( $course_id ) ) {
				wp_send_json_error( array( 'message' => $course_id->get_error_message() ) );
			}

			// Automatically create an introductory topic for the curriculum in {$wpdb->prefix}webtivus_topics
			global $wpdb;
			$table_topics = $wpdb->prefix . 'webtivus_topics';
			$wpdb->insert(
				$table_topics,
				array(
					'course_id'   => $course_id,
					'topic_name'  => __( 'Section 1: Course Introduction & Overview', 'webtivus-lms' ),
					'topic_order' => 1,
					'created_at'  => current_time( 'mysql' ),
				),
				array( '%d', '%s', '%d', '%s' )
			);
		}

		// Save Meta
		update_post_meta( $course_id, '_webtivus_price_type', $price_type );
		update_post_meta( $course_id, '_webtivus_regular_price', $reg_price );
		update_post_meta( $course_id, '_webtivus_sale_price', $sale_price );
		update_post_meta( $course_id, '_webtivus_course_price', ( 'free' === $price_type ) ? '0' : ( $sale_price ?: $reg_price ) );
		update_post_meta( $course_id, '_webtivus_is_free', ( 'free' === $price_type ) ? 'yes' : 'no' );
		update_post_meta( $course_id, '_webtivus_course_duration', $duration );
		update_post_meta( $course_id, '_webtivus_intro_video_source', $vid_source );
		update_post_meta( $course_id, '_webtivus_intro_video_url', $vid_url );
		update_post_meta( $course_id, '_webtivus_learning_outcomes', $outcomes );
		update_post_meta( $course_id, '_webtivus_requirements', $reqs );
		update_post_meta( $course_id, '_webtivus_target_audience', $target_aud );

		if ( $thumbnail_id > 0 ) {
			set_post_thumbnail( $course_id, $thumbnail_id );
		} elseif ( 0 === $thumbnail_id && isset( $_POST['course_thumbnail_removed'] ) && '1' === $_POST['course_thumbnail_removed'] ) {
			delete_post_thumbnail( $course_id );
		}

		if ( $category_id > 0 ) {
			wp_set_object_terms( $course_id, (int) $category_id, 'course_category' );
		}
		if ( ! empty( $level ) ) {
			wp_set_object_terms( $course_id, $level, 'course_level' );
		}

		wp_send_json_success( array(
			'message'   => $message,
			'course_id' => $course_id,
			'permalink' => get_permalink( $course_id ),
		) );
	}

	/**
	 * Ajax: Fetch Course Data for Frontend Editing
	 */
	public static function ajax_frontend_get_course_data() {
		check_ajax_referer( 'webtivus_frontend_nonce', 'nonce' );

		if ( ! is_user_logged_in() ) {
			wp_send_json_error( array( 'message' => 'Unauthorized' ) );
		}

		$course_id = isset( $_POST['course_id'] ) ? absint( $_POST['course_id'] ) : 0;
		$post      = get_post( $course_id );

		if ( ! $post || 'webtivus_course' !== $post->post_type ) {
			wp_send_json_error( array( 'message' => 'Course not found' ) );
		}

		$current_user_id = get_current_user_id();
		if ( (int) $post->post_author !== $current_user_id && ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => 'Access denied.' ) );
		}

		$categories = wp_get_post_terms( $course_id, 'course_category' );
		$cat_id     = ! empty( $categories ) ? $categories[0]->term_id : 0;
		$levels     = wp_get_post_terms( $course_id, 'course_level' );
		$level_name = ! empty( $levels ) ? $levels[0]->name : 'All Levels';
		$thumb_id   = get_post_thumbnail_id( $course_id ) ?: 0;
		$thumb_url  = $thumb_id ? wp_get_attachment_image_url( $thumb_id, 'medium' ) : '';

		wp_send_json_success( array(
			'course_id'          => $post->ID,
			'title'              => $post->post_title,
			'excerpt'            => $post->post_excerpt,
			'content'            => $post->post_content,
			'status'             => $post->post_status,
			'price_type'         => get_post_meta( $course_id, '_webtivus_price_type', true ) ?: 'free',
			'regular_price'      => get_post_meta( $course_id, '_webtivus_regular_price', true ),
			'sale_price'         => get_post_meta( $course_id, '_webtivus_sale_price', true ),
			'duration'           => get_post_meta( $course_id, '_webtivus_course_duration', true ),
			'intro_video_source' => get_post_meta( $course_id, '_webtivus_intro_video_source', true ) ?: 'youtube',
			'intro_video_url'    => get_post_meta( $course_id, '_webtivus_intro_video_url', true ),
			'learning_outcomes'  => get_post_meta( $course_id, '_webtivus_learning_outcomes', true ),
			'requirements'       => get_post_meta( $course_id, '_webtivus_requirements', true ),
			'target_audience'    => get_post_meta( $course_id, '_webtivus_target_audience', true ),
			'category_id'        => $cat_id,
			'level'              => $level_name,
			'thumbnail_id'       => $thumb_id,
			'thumbnail_url'      => $thumb_url,
			'permalink'          => get_permalink( $course_id ),
		) );
	}

	/**
	 * Ajax: Get Course Curriculum (Topics & Items) for Frontend Builder
	 */
	public static function ajax_frontend_get_curriculum() {
		check_ajax_referer( 'webtivus_frontend_nonce', 'nonce' );

		if ( ! is_user_logged_in() ) {
			wp_send_json_error( array( 'message' => __( 'Please log in to manage curriculum.', 'webtivus-lms' ) ) );
		}

		$course_id = isset( $_POST['course_id'] ) ? absint( $_POST['course_id'] ) : 0;
		if ( ! $course_id ) {
			wp_send_json_error( array( 'message' => __( 'Invalid Course ID.', 'webtivus-lms' ) ) );
		}

		$post = get_post( $course_id );
		if ( ! $post || 'webtivus_course' !== $post->post_type ) {
			wp_send_json_error( array( 'message' => __( 'Course not found.', 'webtivus-lms' ) ) );
		}

		$current_user_id = get_current_user_id();
		if ( (int) $post->post_author !== $current_user_id && ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Access denied. You can only view curriculum of your own courses.', 'webtivus-lms' ) ) );
		}

		$curriculum = Webtivus_LMS_Course_Builder::get_course_curriculum( $course_id );

		wp_send_json_success( array(
			'course_id'  => $course_id,
			'curriculum' => $curriculum,
		) );
	}

	/**
	 * Ajax: Add New Section / Topic to Course Curriculum
	 */
	public static function ajax_frontend_add_topic() {
		check_ajax_referer( 'webtivus_frontend_nonce', 'nonce' );

		if ( ! is_user_logged_in() ) {
			wp_send_json_error( array( 'message' => __( 'Please log in.', 'webtivus-lms' ) ) );
		}

		$course_id  = isset( $_POST['course_id'] ) ? absint( $_POST['course_id'] ) : 0;
		$topic_name = isset( $_POST['topic_name'] ) ? sanitize_text_field( wp_unslash( $_POST['topic_name'] ) ) : '';

		if ( ! $course_id || empty( $topic_name ) ) {
			wp_send_json_error( array( 'message' => __( 'Both Course ID and Section Title are required.', 'webtivus-lms' ) ) );
		}

		$post = get_post( $course_id );
		if ( ! $post || ( (int) $post->post_author !== get_current_user_id() && ! current_user_can( 'manage_options' ) ) ) {
			wp_send_json_error( array( 'message' => __( 'Access denied.', 'webtivus-lms' ) ) );
		}

		global $wpdb;
		$table_topics = $wpdb->prefix . 'webtivus_topics';
		$max_order    = (int) $wpdb->get_var( $wpdb->prepare( "SELECT MAX(topic_order) FROM {$table_topics} WHERE course_id = %d", $course_id ) );

		$inserted = $wpdb->insert(
			$table_topics,
			array(
				'course_id'   => $course_id,
				'topic_name'  => $topic_name,
				'topic_order' => $max_order + 1,
				'created_at'  => current_time( 'mysql' ),
			),
			array( '%d', '%s', '%d', '%s' )
		);

		if ( false === $inserted ) {
			wp_send_json_error( array( 'message' => __( 'Failed to create section in database.', 'webtivus-lms' ) ) );
		}

		$new_topic_id = $wpdb->insert_id;

		wp_send_json_success( array(
			'message'    => __( 'Section created successfully!', 'webtivus-lms' ),
			'topic_id'   => $new_topic_id,
			'topic_name' => $topic_name,
		) );
	}

	/**
	 * Ajax: Delete Section / Topic and its Associated Items
	 */
	public static function ajax_frontend_delete_topic() {
		check_ajax_referer( 'webtivus_frontend_nonce', 'nonce' );

		if ( ! is_user_logged_in() ) {
			wp_send_json_error( array( 'message' => __( 'Please log in.', 'webtivus-lms' ) ) );
		}

		$topic_id = isset( $_POST['topic_id'] ) ? absint( $_POST['topic_id'] ) : 0;
		if ( ! $topic_id ) {
			wp_send_json_error( array( 'message' => __( 'Invalid section ID.', 'webtivus-lms' ) ) );
		}

		global $wpdb;
		$table_topics = $wpdb->prefix . 'webtivus_topics';
		$topic = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table_topics} WHERE id = %d", $topic_id ) );

		if ( ! $topic ) {
			wp_send_json_error( array( 'message' => __( 'Section not found.', 'webtivus-lms' ) ) );
		}

		$course = get_post( $topic->course_id );
		if ( ! $course || ( (int) $course->post_author !== get_current_user_id() && ! current_user_can( 'manage_options' ) ) ) {
			wp_send_json_error( array( 'message' => __( 'Access denied.', 'webtivus-lms' ) ) );
		}

		// Delete topic from database
		$wpdb->delete( $table_topics, array( 'id' => $topic_id ), array( '%d' ) );

		// Clean up posts attached to this topic
		$items = get_posts( array(
			'post_type'      => array( 'webtivus_lesson', 'webtivus_quiz', 'webtivus_assignment' ),
			'posts_per_page' => -1,
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- query items by assigned topic ID
			'meta_query'     => array(
				array(
					'key'   => '_webtivus_topic_id',
					'value' => $topic_id,
				),
			),
			'fields'         => 'ids',
		) );

		foreach ( $items as $it_id ) {
			wp_delete_post( $it_id, true );
		}

		wp_send_json_success( array( 'message' => __( 'Section and all lectures deleted successfully.', 'webtivus-lms' ) ) );
	}

	/**
	 * Ajax: Create or Update Lesson
	 */
	public static function ajax_frontend_save_lesson() {
		check_ajax_referer( 'webtivus_frontend_nonce', 'nonce' );

		if ( ! is_user_logged_in() ) {
			wp_send_json_error( array( 'message' => __( 'Please log in.', 'webtivus-lms' ) ) );
		}

		$item_id   = isset( $_POST['item_id'] ) ? absint( $_POST['item_id'] ) : 0;
		$course_id = isset( $_POST['course_id'] ) ? absint( $_POST['course_id'] ) : 0;
		$topic_id  = isset( $_POST['topic_id'] ) ? absint( $_POST['topic_id'] ) : 0;
		$title     = isset( $_POST['title'] ) ? sanitize_text_field( wp_unslash( $_POST['title'] ) ) : '';
		$content   = isset( $_POST['content'] ) ? wp_kses_post( wp_unslash( $_POST['content'] ) ) : '';
		$source    = isset( $_POST['video_source'] ) ? sanitize_text_field( wp_unslash( $_POST['video_source'] ) ) : 'youtube';
		$video_url = isset( $_POST['video_url'] ) ? esc_url_raw( wp_unslash( $_POST['video_url'] ) ) : '';
		$duration  = isset( $_POST['duration'] ) ? sanitize_text_field( wp_unslash( $_POST['duration'] ) ) : '';
		$is_prev   = ( isset( $_POST['is_preview'] ) && 'yes' === $_POST['is_preview'] ) ? 'yes' : 'no';

		if ( empty( $title ) ) {
			wp_send_json_error( array( 'message' => __( 'Lesson title is required.', 'webtivus-lms' ) ) );
		}

		$course = get_post( $course_id );
		if ( ! $course || ( (int) $course->post_author !== get_current_user_id() && ! current_user_can( 'manage_options' ) ) ) {
			wp_send_json_error( array( 'message' => __( 'Access denied on course.', 'webtivus-lms' ) ) );
		}

		if ( $item_id > 0 ) {
			$existing = get_post( $item_id );
			if ( ! $existing || ( (int) $existing->post_author !== get_current_user_id() && ! current_user_can( 'manage_options' ) ) ) {
				wp_send_json_error( array( 'message' => __( 'Access denied on lesson.', 'webtivus-lms' ) ) );
			}
			wp_update_post( array(
				'ID'           => $item_id,
				'post_title'   => $title,
				'post_content' => $content,
			) );
		} else {
			$item_id = wp_insert_post( array(
				'post_type'    => 'webtivus_lesson',
				'post_title'   => $title,
				'post_content' => $content,
				'post_status'  => 'publish',
				'post_author'  => get_current_user_id(),
				'menu_order'   => 999,
			) );
			if ( is_wp_error( $item_id ) ) {
				wp_send_json_error( array( 'message' => $item_id->get_error_message() ) );
			}
		}

		update_post_meta( $item_id, '_webtivus_course_id', $course_id );
		update_post_meta( $item_id, '_webtivus_topic_id', $topic_id );
		update_post_meta( $item_id, '_webtivus_lesson_video_source', $source );
		update_post_meta( $item_id, '_webtivus_lesson_video_url', $video_url );
		update_post_meta( $item_id, '_webtivus_lesson_duration', $duration );
		update_post_meta( $item_id, '_webtivus_is_preview', $is_prev );

		wp_send_json_success( array(
			'message' => __( 'Lesson saved successfully!', 'webtivus-lms' ),
			'item_id' => $item_id,
		) );
	}

	/**
	 * Ajax: Create or Update Quiz
	 */
	public static function ajax_frontend_save_quiz() {
		check_ajax_referer( 'webtivus_frontend_nonce', 'nonce' );

		if ( ! is_user_logged_in() ) {
			wp_send_json_error( array( 'message' => __( 'Please log in.', 'webtivus-lms' ) ) );
		}

		$item_id       = isset( $_POST['item_id'] ) ? absint( $_POST['item_id'] ) : 0;
		$course_id     = isset( $_POST['course_id'] ) ? absint( $_POST['course_id'] ) : 0;
		$topic_id      = isset( $_POST['topic_id'] ) ? absint( $_POST['topic_id'] ) : 0;
		$title         = isset( $_POST['title'] ) ? sanitize_text_field( wp_unslash( $_POST['title'] ) ) : '';
		$content       = isset( $_POST['content'] ) ? wp_kses_post( wp_unslash( $_POST['content'] ) ) : '';
		$time_limit    = isset( $_POST['time_limit'] ) ? absint( $_POST['time_limit'] ) : 15;
		$passing_grade = isset( $_POST['passing_grade'] ) ? absint( $_POST['passing_grade'] ) : 80;
		$max_attempts  = isset( $_POST['max_attempts'] ) ? absint( $_POST['max_attempts'] ) : 3;
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Raw JSON input decoded and thoroughly sanitized per field below.
		$questions_raw = isset( $_POST['questions_json'] ) ? wp_unslash( $_POST['questions_json'] ) : '';

		$questions = array();
		if ( ! empty( $questions_raw ) ) {
			$decoded = json_decode( $questions_raw, true );
			if ( is_array( $decoded ) ) {
				foreach ( $decoded as $q ) {
					$opts = array();
					if ( ! empty( $q['options'] ) && is_array( $q['options'] ) ) {
						foreach ( $q['options'] as $opt ) {
							$opts[] = array(
								'text'       => sanitize_text_field( $opt['text'] ?? '' ),
								'is_correct' => ! empty( $opt['is_correct'] ),
							);
						}
					}
					$questions[] = array(
						'id'          => sanitize_key( $q['id'] ?? uniqid( 'q_' ) ),
						'type'        => sanitize_key( $q['type'] ?? 'single_choice' ),
						'title'       => sanitize_text_field( $q['title'] ?? '' ),
						'mark'        => floatval( $q['mark'] ?? 10 ),
						'options'     => $opts,
						'explanation' => sanitize_textarea_field( $q['explanation'] ?? '' ),
					);
				}
			}
		}

		if ( empty( $title ) ) {
			wp_send_json_error( array( 'message' => __( 'Quiz title is required.', 'webtivus-lms' ) ) );
		}

		$course = get_post( $course_id );
		if ( ! $course || ( (int) $course->post_author !== get_current_user_id() && ! current_user_can( 'manage_options' ) ) ) {
			wp_send_json_error( array( 'message' => __( 'Access denied on course.', 'webtivus-lms' ) ) );
		}

		if ( $item_id > 0 ) {
			$existing = get_post( $item_id );
			if ( ! $existing || ( (int) $existing->post_author !== get_current_user_id() && ! current_user_can( 'manage_options' ) ) ) {
				wp_send_json_error( array( 'message' => __( 'Access denied on quiz.', 'webtivus-lms' ) ) );
			}
			wp_update_post( array(
				'ID'           => $item_id,
				'post_title'   => $title,
				'post_content' => $content,
			) );
		} else {
			$item_id = wp_insert_post( array(
				'post_type'    => 'webtivus_quiz',
				'post_title'   => $title,
				'post_content' => $content,
				'post_status'  => 'publish',
				'post_author'  => get_current_user_id(),
				'menu_order'   => 999,
			) );
			if ( is_wp_error( $item_id ) ) {
				wp_send_json_error( array( 'message' => $item_id->get_error_message() ) );
			}
		}

		update_post_meta( $item_id, '_webtivus_course_id', $course_id );
		update_post_meta( $item_id, '_webtivus_topic_id', $topic_id );
		update_post_meta( $item_id, '_webtivus_quiz_time_limit', $time_limit );
		update_post_meta( $item_id, '_webtivus_quiz_passing_grade', $passing_grade );
		update_post_meta( $item_id, '_webtivus_quiz_max_attempts', $max_attempts );
		update_post_meta( $item_id, '_webtivus_quiz_questions_data', $questions );

		wp_send_json_success( array(
			'message' => __( 'Quiz saved successfully!', 'webtivus-lms' ),
			'item_id' => $item_id,
		) );
	}

	/**
	 * Ajax: Create or Update Assignment
	 */
	public static function ajax_frontend_save_assignment() {
		check_ajax_referer( 'webtivus_frontend_nonce', 'nonce' );

		if ( ! is_user_logged_in() ) {
			wp_send_json_error( array( 'message' => __( 'Please log in.', 'webtivus-lms' ) ) );
		}

		$item_id      = isset( $_POST['item_id'] ) ? absint( $_POST['item_id'] ) : 0;
		$course_id    = isset( $_POST['course_id'] ) ? absint( $_POST['course_id'] ) : 0;
		$topic_id     = isset( $_POST['topic_id'] ) ? absint( $_POST['topic_id'] ) : 0;
		$title        = isset( $_POST['title'] ) ? sanitize_text_field( wp_unslash( $_POST['title'] ) ) : '';
		$content      = isset( $_POST['content'] ) ? wp_kses_post( wp_unslash( $_POST['content'] ) ) : '';
		$total_points = isset( $_POST['total_points'] ) ? absint( $_POST['total_points'] ) : 100;
		$pass_points  = isset( $_POST['pass_points'] ) ? absint( $_POST['pass_points'] ) : 60;

		if ( empty( $title ) ) {
			wp_send_json_error( array( 'message' => __( 'Assignment title is required.', 'webtivus-lms' ) ) );
		}

		$course = get_post( $course_id );
		if ( ! $course || ( (int) $course->post_author !== get_current_user_id() && ! current_user_can( 'manage_options' ) ) ) {
			wp_send_json_error( array( 'message' => __( 'Access denied on course.', 'webtivus-lms' ) ) );
		}

		if ( $item_id > 0 ) {
			$existing = get_post( $item_id );
			if ( ! $existing || ( (int) $existing->post_author !== get_current_user_id() && ! current_user_can( 'manage_options' ) ) ) {
				wp_send_json_error( array( 'message' => __( 'Access denied on assignment.', 'webtivus-lms' ) ) );
			}
			wp_update_post( array(
				'ID'           => $item_id,
				'post_title'   => $title,
				'post_content' => $content,
			) );
		} else {
			$item_id = wp_insert_post( array(
				'post_type'    => 'webtivus_assignment',
				'post_title'   => $title,
				'post_content' => $content,
				'post_status'  => 'publish',
				'post_author'  => get_current_user_id(),
				'menu_order'   => 999,
			) );
			if ( is_wp_error( $item_id ) ) {
				wp_send_json_error( array( 'message' => $item_id->get_error_message() ) );
			}
		}

		update_post_meta( $item_id, '_webtivus_course_id', $course_id );
		update_post_meta( $item_id, '_webtivus_topic_id', $topic_id );
		update_post_meta( $item_id, '_webtivus_assignment_total_points', $total_points );
		update_post_meta( $item_id, '_webtivus_assignment_pass_points', $pass_points );

		wp_send_json_success( array(
			'message' => __( 'Assignment saved successfully!', 'webtivus-lms' ),
			'item_id' => $item_id,
		) );
	}

	/**
	 * Ajax: Delete Curriculum Item (Lesson, Quiz, Assignment)
	 */
	public static function ajax_frontend_delete_item() {
		check_ajax_referer( 'webtivus_frontend_nonce', 'nonce' );

		if ( ! is_user_logged_in() ) {
			wp_send_json_error( array( 'message' => __( 'Please log in.', 'webtivus-lms' ) ) );
		}

		$item_id = isset( $_POST['item_id'] ) ? absint( $_POST['item_id'] ) : 0;
		if ( ! $item_id ) {
			wp_send_json_error( array( 'message' => __( 'Invalid item ID.', 'webtivus-lms' ) ) );
		}

		$post = get_post( $item_id );
		if ( ! $post ) {
			wp_send_json_error( array( 'message' => __( 'Item not found.', 'webtivus-lms' ) ) );
		}

		$course_id   = (int) get_post_meta( $item_id, '_webtivus_course_id', true );
		$course_post = get_post( $course_id );

		$current_user_id = get_current_user_id();
		if ( (int) $post->post_author !== $current_user_id && ( ! $course_post || (int) $course_post->post_author !== $current_user_id ) && ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Access denied.', 'webtivus-lms' ) ) );
		}

		wp_delete_post( $item_id, true );

		wp_send_json_success( array( 'message' => __( 'Item deleted successfully.', 'webtivus-lms' ) ) );
	}

	/**
	 * Ajax: Fetch Item Data for Frontend Editing Modal
	 */
	public static function ajax_frontend_get_item_data() {
		check_ajax_referer( 'webtivus_frontend_nonce', 'nonce' );

		if ( ! is_user_logged_in() ) {
			wp_send_json_error( array( 'message' => __( 'Please log in.', 'webtivus-lms' ) ) );
		}

		$item_id = isset( $_POST['item_id'] ) ? absint( $_POST['item_id'] ) : 0;
		$post    = get_post( $item_id );
		if ( ! $post ) {
			wp_send_json_error( array( 'message' => __( 'Item not found.', 'webtivus-lms' ) ) );
		}

		$course_id   = (int) get_post_meta( $item_id, '_webtivus_course_id', true );
		$course_post = get_post( $course_id );

		$current_user_id = get_current_user_id();
		if ( (int) $post->post_author !== $current_user_id && ( ! $course_post || (int) $course_post->post_author !== $current_user_id ) && ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Access denied.', 'webtivus-lms' ) ) );
		}

		$type = $post->post_type;
		$data = array(
			'item_id'  => $post->ID,
			'title'    => $post->post_title,
			'content'  => $post->post_content,
			'type'     => $type,
			'topic_id' => (int) get_post_meta( $post->ID, '_webtivus_topic_id', true ),
		);

		if ( 'webtivus_lesson' === $type ) {
			$data['video_source'] = get_post_meta( $post->ID, '_webtivus_lesson_video_source', true ) ?: 'youtube';
			$data['video_url']    = get_post_meta( $post->ID, '_webtivus_lesson_video_url', true ) ?: '';
			$data['duration']     = get_post_meta( $post->ID, '_webtivus_lesson_duration', true ) ?: '';
			$data['is_preview']   = get_post_meta( $post->ID, '_webtivus_is_preview', true ) ?: 'no';
		} elseif ( 'webtivus_quiz' === $type ) {
			$data['time_limit']    = get_post_meta( $post->ID, '_webtivus_quiz_time_limit', true ) ?: 15;
			$data['passing_grade'] = get_post_meta( $post->ID, '_webtivus_quiz_passing_grade', true ) ?: 80;
			$data['max_attempts']  = get_post_meta( $post->ID, '_webtivus_quiz_max_attempts', true ) ?: 3;
			$data['questions']     = get_post_meta( $post->ID, '_webtivus_quiz_questions_data', true ) ?: array();
		} elseif ( 'webtivus_assignment' === $type ) {
			$data['total_points']  = get_post_meta( $post->ID, '_webtivus_assignment_total_points', true ) ?: 100;
			$data['pass_points']   = get_post_meta( $post->ID, '_webtivus_assignment_pass_points', true ) ?: 60;
		}

		wp_send_json_success( $data );
	}

	/**
	 * Ajax: Course Enrollment (One-Click Instant Enrollment)
	 */
	public static function ajax_enroll_course() {
		check_ajax_referer( 'webtivus_frontend_nonce', 'nonce' );

		$course_id = isset( $_POST['course_id'] ) ? absint( $_POST['course_id'] ) : 0;
		if ( ! $course_id ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Invalid course.', 'webtivus-lms' ) ) );
		}

		$course = get_post( $course_id );
		if ( ! $course || 'webtivus_course' !== $course->post_type || 'publish' !== $course->post_status ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Course not found or unavailable.', 'webtivus-lms' ) ) );
		}

		if ( ! is_user_logged_in() ) {
			$return_url = get_permalink( $course_id );
			$login_url  = wp_login_url( $return_url );
			wp_send_json_error(
				array(
					'message'  => 'Please log in to your account to enroll. Redirecting to login...',
					'redirect' => $login_url,
				)
			);
		}

		$price_type = get_post_meta( $course_id, '_webtivus_price_type', true ) ?: 'free';
		$user_id    = get_current_user_id();

		$curriculum = Webtivus_LMS_Course_Builder::get_course_curriculum( $course_id );
		$target_url = get_permalink( $course_id );
		if ( ! empty( $curriculum[0]['items'][0]['id'] ) ) {
			$target_url = get_permalink( $curriculum[0]['items'][0]['id'] );
		}

		if ( 'free' === $price_type ) {
			Webtivus_LMS_Course_Player::enroll_user( $course_id, $user_id, null, array( 'status' => 'enrolled', 'payment_method' => 'free' ) );
			wp_send_json_success(
				array(
					'message'  => '🎉 Successfully enrolled! Redirecting to your lessons...',
					'redirect' => $target_url,
				)
			);
		} else {
			if ( class_exists( 'WooCommerce' ) && function_exists( 'wc_get_checkout_url' ) ) {
				$wc_product_id = self::get_or_create_course_wc_product( $course_id );
				$checkout_url  = $wc_product_id ? add_query_arg( 'add-to-cart', $wc_product_id, wc_get_checkout_url() ) : wc_get_checkout_url();
				wp_send_json_success(
					array(
						'message'  => 'This is a premium course. Redirecting to secure checkout...',
						'redirect' => $checkout_url,
					)
				);
			} else {
				wp_send_json_error(
					array(
						'message' => __( 'WooCommerce checkout is currently unavailable. Please select manual mobile banking or contact support.', 'webtivus-lms' ),
					)
				);
			}
		}
	}

	/**
	 * Ajax: Submit Mobile Banking (bKash/Nagad/Rocket) Manual Payment TrxID
	 */
	public static function ajax_submit_manual_payment() {
		check_ajax_referer( 'webtivus_frontend_nonce', 'nonce' );

		$course_id  = isset( $_POST['course_id'] ) ? absint( $_POST['course_id'] ) : 0;
		$method     = isset( $_POST['payment_method'] ) ? sanitize_text_field( wp_unslash( $_POST['payment_method'] ) ) : 'bkash';
		$sender_no  = isset( $_POST['payment_sender_no'] ) ? sanitize_text_field( wp_unslash( $_POST['payment_sender_no'] ) ) : '';
		$trx_id     = isset( $_POST['payment_trx_id'] ) ? sanitize_text_field( wp_unslash( $_POST['payment_trx_id'] ) ) : '';

		if ( ! $course_id || empty( $sender_no ) || empty( $trx_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Please provide both your sender phone number and Transaction ID (TrxID).', 'webtivus-lms' ) ) );
		}

		$course = get_post( $course_id );
		if ( ! $course || 'webtivus_course' !== $course->post_type || 'publish' !== $course->post_status ) {
			wp_send_json_error( array( 'message' => __( 'Invalid or unpublished course.', 'webtivus-lms' ) ) );
		}

		// M-SEC-1: Check TrxID uniqueness in enrolments table
		global $wpdb;
		$table_enrolments = $wpdb->prefix . 'webtivus_enrolments';
		$trx_exists = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT enrolment_id FROM {$table_enrolments} WHERE payment_trx_id = %s LIMIT 1",
				$trx_id
			)
		);
		if ( $trx_exists ) {
			wp_send_json_error( array( 'message' => __( 'This Transaction ID (TrxID) has already been submitted. Please check your dashboard or contact support.', 'webtivus-lms' ) ) );
		}

		// Handle user account (C1 Security Fix: never auto-login existing accounts without password)
		if ( ! is_user_logged_in() ) {
			$guest_email = isset( $_POST['guest_email'] ) ? sanitize_email( wp_unslash( $_POST['guest_email'] ) ) : '';
			$guest_name  = isset( $_POST['guest_name'] ) ? sanitize_text_field( wp_unslash( $_POST['guest_name'] ) ) : '';

			if ( empty( $guest_email ) || ! is_email( $guest_email ) ) {
				wp_send_json_error( array( 'message' => __( 'Please provide a valid email address.', 'webtivus-lms' ) ) );
			}

			$existing_user = get_user_by( 'email', $guest_email );
			if ( $existing_user ) {
				wp_send_json_error( array(
					'message' => __( 'An account with this email address already exists. Please sign in to your account first before submitting payment.', 'webtivus-lms' ),
				) );
			}

			$username = sanitize_user( current( explode( '@', $guest_email ) ), true );
			if ( username_exists( $username ) ) {
				$username .= '_' . wp_rand( 100, 999 );
			}
			$password = wp_generate_password( 12, false );
			$user_id  = wp_create_user( $username, $password, $guest_email );
			if ( is_wp_error( $user_id ) ) {
				wp_send_json_error( array( 'message' => $user_id->get_error_message() ) );
			}
			wp_update_user( array(
				'ID'           => $user_id,
				'display_name' => $guest_name ?: $username,
				'role'         => 'webtivus_student',
			) );

			wp_new_user_notification( $user_id, null, 'user' );

			// Automatically log new user in
			wp_set_current_user( $user_id );
			wp_set_auth_cookie( $user_id, true );
		} else {
			$user_id = get_current_user_id();
		}

		$price      = floatval( get_post_meta( $course_id, '_webtivus_sale_price', true ) ?: get_post_meta( $course_id, '_webtivus_regular_price', true ) );

		$enrolment_id = Webtivus_LMS_Course_Player::enroll_user(
			$course_id,
			$user_id,
			null,
			array(
				'status'            => 'pending',
				'payment_method'    => $method,
				'payment_amount'    => $price,
				'payment_sender_no' => $sender_no,
				'payment_trx_id'    => $trx_id,
			)
		);

		if ( ! $enrolment_id ) {
			wp_send_json_error( array( 'message' => 'Unable to record payment details. Please try again.' ) );
		}

		wp_send_json_success( array(
			'message' => __( '✓ Your Transaction ID has been submitted successfully! Once verified, your course access will be unlocked.', 'webtivus-lms' ),
			'status'  => 'pending',
		) );
	}

	/**
	 * Ajax: Redirect to WooCommerce Checkout for Course (H-SEC-4 Fix)
	 */
	public static function ajax_wc_checkout_redirect() {
		check_ajax_referer( 'webtivus_frontend_nonce', 'nonce' );

		if ( ! is_user_logged_in() ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Please sign in to proceed to checkout.', 'webtivus-lms' ) ) );
		}

		$course_id = isset( $_POST['course_id'] ) ? absint( $_POST['course_id'] ) : 0;
		if ( ! $course_id || ! class_exists( 'WooCommerce' ) ) {
			wp_send_json_error( array( 'message' => esc_html__( 'WooCommerce checkout is currently not available.', 'webtivus-lms' ) ) );
		}

		$course = get_post( $course_id );
		if ( ! $course || 'webtivus_course' !== $course->post_type || 'publish' !== $course->post_status ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Course not found or unavailable.', 'webtivus-lms' ) ) );
		}

		$price_type = get_post_meta( $course_id, '_webtivus_price_type', true );
		$price      = floatval( get_post_meta( $course_id, '_webtivus_course_price', true ) ?: get_post_meta( $course_id, '_webtivus_regular_price', true ) );
		if ( 'paid' !== $price_type || $price <= 0 ) {
			wp_send_json_error( array( 'message' => esc_html__( 'This course does not require paid checkout.', 'webtivus-lms' ) ) );
		}

		$product_id = self::get_or_create_course_wc_product( $course_id );
		if ( ! $product_id ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Unable to prepare WooCommerce checkout product.', 'webtivus-lms' ) ) );
		}

		$checkout_url = add_query_arg( 'add-to-cart', $product_id, wc_get_checkout_url() );

		if ( function_exists( 'WC' ) && WC()->cart ) {
			WC()->cart->add_to_cart( $product_id );
			wp_send_json_success( array(
				'redirect' => wc_get_checkout_url(),
			) );
		}

		wp_send_json_success( array(
			'redirect' => $checkout_url,
		) );
	}

	/**
	 * Helper: Get or dynamically create a linked WooCommerce virtual product for a course
	 */
	public static function get_or_create_course_wc_product( $course_id ) {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return 0;
		}

		$course = get_post( $course_id );
		if ( ! $course || 'webtivus_course' !== $course->post_type || 'publish' !== $course->post_status ) {
			return 0;
		}

		$existing_id = get_post_meta( $course_id, '_webtivus_wc_product_id', true );
		$price       = get_post_meta( $course_id, '_webtivus_regular_price', true ) ?: get_post_meta( $course_id, '_webtivus_course_price', true );
		$sale_price  = get_post_meta( $course_id, '_webtivus_sale_price', true );

		if ( $existing_id && get_post_status( $existing_id ) ) {
			$product = wc_get_product( $existing_id );
			if ( $product ) {
				$needs_save = false;
				if ( (string) $product->get_regular_price() !== (string) ( $price ?: '0' ) ) {
					$product->set_regular_price( $price ?: '0' );
					$needs_save = true;
				}
				if ( (string) $product->get_sale_price() !== (string) ( $sale_price ?: '' ) ) {
					$product->set_sale_price( $sale_price ?: '' );
					$needs_save = true;
				}
				if ( ! $product->is_virtual() ) {
					$product->set_virtual( true );
					$needs_save = true;
				}
				if ( ! $product->is_downloadable() ) {
					$product->set_downloadable( true );
					$needs_save = true;
				}
				if ( $needs_save ) {
					$product->save();
				}
			}
			return $existing_id;
		}

		$product = new WC_Product_Simple();
		$product->set_name( $course->post_title );
		$product->set_status( 'publish' );
		$product->set_catalog_visibility( 'visible' );
		$product->set_virtual( true );
		$product->set_downloadable( true );
		$product->set_regular_price( $price ?: '0' );
		if ( ! empty( $sale_price ) ) {
			$product->set_sale_price( $sale_price );
		}
		$product_id = $product->save();

		if ( $product_id ) {
			update_post_meta( $course_id, '_webtivus_wc_product_id', $product_id );
			update_post_meta( $product_id, '_webtivus_linked_course_id', $course_id );
			return $product_id;
		}

		return 0;
	}

	/**
	 * Filter: When cart contains an LMS course, require user registration on checkout!
	 * Standard WordPress.org LMS practice: eliminates the conflicting optional checkbox
	 * and lets WooCommerce natively handle account creation on checkout.
	 */
	public static function wc_require_registration_for_courses( $required ) {
		if ( self::cart_contains_course() ) {
			return true;
		}
		return $required;
	}

	/**
	 * Hook: When a new customer is registered during checkout, assign LMS student role!
	 */
	public static function wc_customer_assigned_student_role( $customer_id, $new_customer_data = array(), $password_generated = false ) {
		if ( $customer_id ) {
			$user = new WP_User( $customer_id );
			$user->add_role( 'webtivus_student' );
		}
	}

	/**
	 * Filter: Digital LMS course orders complete automatically upon payment!
	 */
	public static function wc_course_order_status_completed( $status, $order_id, $order = null ) {
		if ( ! $order && $order_id ) {
			$order = wc_get_order( $order_id );
		}
		if ( self::order_contains_course( $order ) ) {
			return 'completed';
		}
		return $status;
	}

	/**
	 * Helper: Check if WooCommerce Cart contains a Webtivus LMS course
	 */
	public static function cart_contains_course() {
		if ( ! class_exists( 'WooCommerce' ) || ! WC()->cart ) {
			return false;
		}
		foreach ( WC()->cart->get_cart() as $cart_item ) {
			$product_id = isset( $cart_item['product_id'] ) ? $cart_item['product_id'] : 0;
			if ( ! $product_id ) {
				continue;
			}
			if ( get_post_meta( $product_id, '_webtivus_linked_course_id', true ) ) {
				return true;
			}
			global $wpdb;
			$course_id = $wpdb->get_var( $wpdb->prepare(
				"SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_webtivus_wc_product_id' AND meta_value = %d LIMIT 1",
				$product_id
			) );
			if ( $course_id ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Helper: Check if WooCommerce Order contains a Webtivus LMS course
	 */
	public static function order_contains_course( $order ) {
		if ( ! $order ) {
			return false;
		}
		foreach ( $order->get_items() as $item ) {
			$product_id = $item->get_product_id();
			if ( get_post_meta( $product_id, '_webtivus_linked_course_id', true ) ) {
				return true;
			}
			global $wpdb;
			$course_id = $wpdb->get_var( $wpdb->prepare(
				"SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_webtivus_wc_product_id' AND meta_value = %d LIMIT 1",
				$product_id
			) );
			if ( $course_id ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Hook: When WooCommerce Order is Completed or Processing, enroll student!
	 */
	public static function wc_order_completed_enrol( $order_id ) {
		if ( ! $order_id || ! class_exists( 'WooCommerce' ) ) {
			return;
		}

		$order = wc_get_order( $order_id );
		// H-SEC-3 Fix: Enrol only when order is paid
		if ( ! $order || ! $order->is_paid() ) {
			return;
		}

		$customer_id = $order->get_customer_id();

		// Fallback for edge cases (e.g. manual offline order or external API guest order)
		if ( ! $customer_id ) {
			$email = $order->get_billing_email();
			if ( ! empty( $email ) ) {
				$existing_user = get_user_by( 'email', $email );
				if ( $existing_user ) {
					$customer_id = $existing_user->ID;
					$order->set_customer_id( $customer_id );
					$order->save();
				} else {
					$first_name = $order->get_billing_first_name();
					$last_name  = $order->get_billing_last_name();
					$username   = sanitize_user( current( explode( '@', $email ) ), true );
					if ( username_exists( $username ) ) {
						$username .= '_' . wp_rand( 100, 999 );
					}
					$password = wp_generate_password( 12, false );
					$user_id  = wp_create_user( $username, $password, $email );
					if ( ! is_wp_error( $user_id ) ) {
						wp_update_user( array(
							'ID'           => $user_id,
							'first_name'   => $first_name,
							'last_name'    => $last_name,
							'display_name' => trim( "$first_name $last_name" ) ?: $username,
							'role'         => 'webtivus_student',
						) );
						$customer_id = $user_id;
						$order->set_customer_id( $customer_id );
						$order->save();
						wp_new_user_notification( $user_id, null, 'both' );
					}
				}
			}
		}

		if ( ! $customer_id ) {
			return;
		}

		// Ensure the user has the student role
		$user = new WP_User( $customer_id );
		if ( $user->exists() && ! in_array( 'webtivus_student', (array) $user->roles, true ) ) {
			$user->add_role( 'webtivus_student' );
		}

		foreach ( $order->get_items() as $item ) {
			$product_id = $item->get_product_id();
			$course_id  = get_post_meta( $product_id, '_webtivus_linked_course_id', true );
			if ( ! $course_id ) {
				global $wpdb;
				$course_id = $wpdb->get_var( $wpdb->prepare(
					"SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_webtivus_wc_product_id' AND meta_value = %d LIMIT 1",
					$product_id
				) );
			}

			if ( $course_id ) {
				Webtivus_LMS_Course_Player::enroll_user(
					$course_id,
					$customer_id,
					$order_id,
					array(
						'status'         => 'enrolled',
						'payment_method' => 'woocommerce',
						'payment_amount' => $item->get_total(),
					)
				);
				Webtivus_LMS_Multi_Instructor::record_course_earning( $course_id, $order_id, (float) $item->get_total() );
			}
		}
	}

	/**
	 * Hook: When WooCommerce Order is Cancelled or Refunded, revoke access!
	 */
	public static function wc_order_cancelled_revoke( $order_id ) {
		if ( ! $order_id || ! class_exists( 'WooCommerce' ) ) {
			return;
		}
		global $wpdb;
		$table = $wpdb->prefix . 'webtivus_enrolments';
		$wpdb->update(
			$table,
			array( 'status' => 'cancelled' ),
			array( 'order_id' => $order_id )
		);
	}

	/**
	 * Handle 1-click enrollment for free courses (C3 Fix)
	 */
	public static function handle_free_course_enrollment() {
		if ( isset( $_GET['action'] ) && 'webtivus_free_enroll' === $_GET['action'] && isset( $_GET['course_id'] ) ) {
			$course_id = absint( $_GET['course_id'] );
			if ( ! $course_id ) {
				return;
			}

			// Verify nonce bound to specific course ID (with backward compatibility)
			$nonce = isset( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : '';
			if ( ! wp_verify_nonce( $nonce, 'webtivus_free_enroll_' . $course_id ) && ! wp_verify_nonce( $nonce, 'webtivus_free_enroll' ) ) {
				wp_die( esc_html__( 'Security check failed. Please refresh the course page.', 'webtivus-lms' ) );
			}

			$course = get_post( $course_id );
			if ( ! $course || 'webtivus_course' !== $course->post_type || 'publish' !== $course->post_status ) {
				wp_die( esc_html__( 'Course not found or unavailable.', 'webtivus-lms' ) );
			}

			$price_type = get_post_meta( $course_id, '_webtivus_price_type', true ) ?: 'free';
			if ( 'free' !== $price_type ) {
				wp_die( esc_html__( 'This course is a premium course and cannot be enrolled for free.', 'webtivus-lms' ) );
			}

			if ( ! is_user_logged_in() ) {
				$login_page_id = get_option( 'webtivus_student_login_page_id' );
				$login_url     = $login_page_id ? get_permalink( $login_page_id ) : home_url( '/student-login/' );
				wp_safe_redirect( add_query_arg( 'redirect_to', get_permalink( $course_id ), $login_url ) );
				exit;
			}

			$user_id = get_current_user_id();
			Webtivus_LMS_Course_Player::enroll_user( $course_id, $user_id, null, array( 'status' => 'enrolled', 'payment_method' => 'free' ) );

			$curriculum = Webtivus_LMS_Course_Builder::get_course_curriculum( $course_id );
			$first_url  = get_permalink( $course_id );
			if ( ! empty( $curriculum[0]['items'][0]['id'] ) ) {
				$first_url = get_permalink( $curriculum[0]['items'][0]['id'] );
			}
			wp_safe_redirect( $first_url );
			exit;
		}
	}

	/**
	 * Hook: Display Course Access & Classroom Launcher on WooCommerce Thank You / Order Received page!
	 */
	public static function wc_thankyou_course_access( $order_id ) {
		if ( ! $order_id || ! class_exists( 'WooCommerce' ) ) {
			return;
		}

		$order = wc_get_order( $order_id );
		// H-SEC-3 Fix: Enrol only when order is paid
		if ( ! $order || ! $order->is_paid() ) {
			return;
		}

		// Ensure order enrollment is recorded
		self::wc_order_completed_enrol( $order_id );

		// H-SEC-3 Fix: Auto-login customer on Thank You page only if valid order key matches and order is paid
		if ( ! is_user_logged_in() ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- thank-you page authenticates via the WooCommerce order key (hash_equals + paid-order check), not a nonce.
			$order_key = isset( $_GET['key'] ) ? sanitize_text_field( wp_unslash( $_GET['key'] ) ) : '';
			if ( ! empty( $order_key ) && hash_equals( $order->get_order_key(), $order_key ) && $order->is_paid() ) {
				$customer_id = $order->get_customer_id();
				if ( $customer_id ) {
					wp_set_current_user( $customer_id );
					wp_set_auth_cookie( $customer_id, true );
				}
			}
		}

		$enrolled_courses = array();
		foreach ( $order->get_items() as $item ) {
			$product_id = $item->get_product_id();
			$course_id  = get_post_meta( $product_id, '_webtivus_linked_course_id', true );
			if ( ! $course_id ) {
				global $wpdb;
				$course_id = $wpdb->get_var( $wpdb->prepare(
					"SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_webtivus_wc_product_id' AND meta_value = %d LIMIT 1",
					$product_id
				) );
			}
			if ( $course_id ) {
				$enrolled_courses[] = $course_id;
			}
		}

		if ( empty( $enrolled_courses ) ) {
			return;
		}

		$status        = $order->get_status();
		$is_active     = in_array( $status, array( 'completed', 'processing' ), true );
		$dashboard_url = get_permalink( get_option( 'webtivus_student_dashboard_page_id', 23 ) ) ?: home_url( '/student-dashboard/' );
		$courses_url   = get_permalink( get_option( 'webtivus_courses_page_id', 22 ) ) ?: home_url( '/courses/' );
		$order_number  = $order->get_order_number();
		$order_date    = wc_format_datetime( $order->get_date_created() );
		$payment_title = $order->get_payment_method_title();
		$order_total   = $order->get_formatted_order_total();

		?>
		<div class="webtivus-wc-thankyou-wrapper" style="margin: 30px 0;">
			<!-- Order Summary Card -->
			<div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 22px 26px; box-shadow: 0 4px 15px rgba(0,0,0,0.04); margin-bottom: 22px;">
				<div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; border-bottom: 1px solid #f1f5f9; padding-bottom: 14px; margin-bottom: 14px;">
					<div>
						<span style="font-size: 13px; color: #64748b; font-weight: 500;"><?php esc_html_e( 'Order Number:', 'webtivus-lms' ); ?></span>
						<strong style="font-size: 16px; color: #0f172a; margin-left: 5px;">#<?php echo esc_html( $order_number ); ?></strong>
					</div>
					<div>
						<span style="font-size: 13px; color: #64748b; font-weight: 500;"><?php esc_html_e( 'Date:', 'webtivus-lms' ); ?></span>
						<span style="font-size: 14px; color: #334155; margin-left: 5px;"><?php echo esc_html( $order_date ); ?></span>
					</div>
					<div>
						<span style="font-size: 13px; color: #64748b; font-weight: 500;"><?php esc_html_e( 'Payment Method:', 'webtivus-lms' ); ?></span>
						<span style="font-size: 14px; color: #334155; margin-left: 5px; font-weight: 600;"><?php echo esc_html( $payment_title ); ?></span>
					</div>
					<div>
						<span style="font-size: 13px; color: #64748b; font-weight: 500;"><?php esc_html_e( 'Total:', 'webtivus-lms' ); ?></span>
						<strong style="font-size: 17px; color: #f59e0b; margin-left: 5px;"><?php echo wp_kses_post( $order_total ); ?></strong>
					</div>
				</div>
				<p style="margin: 0; font-size: 14px; color: #475569; line-height: 1.5;">
					🎉 <strong><?php esc_html_e( 'Thank you! Your course purchase has been completed successfully.', 'webtivus-lms' ); ?></strong> <?php esc_html_e( 'You are now authenticated. Use the action buttons below to start your lessons, open your dashboard, or browse other courses.', 'webtivus-lms' ); ?>
				</p>
			</div>

			<!-- Purchased Courses Access Boxes -->
			<?php foreach ( $enrolled_courses as $c_id ) :
				$course = get_post( $c_id );
				if ( ! $course ) continue;
				$curriculum = Webtivus_LMS_Course_Builder::get_course_curriculum( $c_id );
				$first_url = get_permalink( $c_id );
				if ( ! empty( $curriculum[0]['items'][0]['id'] ) ) {
					$first_url = get_permalink( $curriculum[0]['items'][0]['id'] );
				}
				$thumb = get_the_post_thumbnail_url( $c_id, 'medium' ) ?: 'https://images.unsplash.com/photo-1516321318423-f06f85e504b3?w=300';
			?>
				<div class="webtivus-wc-thankyou-box" style="background: <?php echo $is_active ? '#f0fdf4' : '#fffbeb'; ?>; border: 2px solid <?php echo $is_active ? '#86efac' : '#fde68a'; ?>; border-radius: 14px; padding: 24px; margin-bottom: 20px; display: flex; gap: 22px; align-items: center; flex-wrap: wrap; box-shadow: 0 4px 18px rgba(0,0,0,0.05);">
					<img src="<?php echo esc_url( $thumb ); ?>" style="width: 100px; height: 100px; border-radius: 12px; object-fit: cover; flex-shrink: 0; box-shadow: 0 4px 10px rgba(0,0,0,0.08);">
					<div style="flex: 1; min-width: 280px;">
						<span style="background: <?php echo $is_active ? '#dcfce7' : '#fef3c7'; ?>; color: <?php echo $is_active ? '#15803d' : '#92400e'; ?>; font-size: 11.5px; font-weight: 700; padding: 4px 12px; border-radius: 20px; text-transform: uppercase; letter-spacing: 0.5px;">
							<?php echo $is_active ? esc_html__( '✓ Course Access Unlocked & Active', 'webtivus-lms' ) : esc_html__( '⏳ Processing Verification', 'webtivus-lms' ); ?>
						</span>
						<h3 style="margin: 10px 0 6px; font-size: 20px; color: #0f172a; line-height: 1.3; font-weight: 700;"><?php echo esc_html( $course->post_title ); ?></h3>
						<p style="margin: 0 0 16px; font-size: 14px; color: #475569; line-height: 1.5;">
							<?php esc_html_e( 'All lectures, practice materials, and certificate milestones are now unlocked and active. Choose an action below:', 'webtivus-lms' ); ?>
						</p>

						<!-- 3 Primary Action Buttons -->
						<div class="webtivus-thankyou-actions" style="display: flex; gap: 10px; flex-wrap: wrap; align-items: center;">
							<!-- Action 1: Start Classroom -->
							<a href="<?php echo esc_url( $first_url ); ?>" class="btn-thankyou-classroom" style="background: #10b981; color: #ffffff; padding: 11px 22px; font-size: 14px; font-weight: 700; border-radius: 8px; text-decoration: none; display: inline-flex; align-items: center; gap: 8px; box-shadow: 0 4px 12px rgba(16, 185, 129, 0.3); transition: all 0.2s ease;">
								🚀 <?php esc_html_e( 'Start Learning Now →', 'webtivus-lms' ); ?>
							</a>

							<!-- Action 2: Student Dashboard -->
							<a href="<?php echo esc_url( $dashboard_url ); ?>" class="btn-thankyou-dashboard" style="background: #0f172a; color: #ffffff; padding: 11px 20px; font-size: 14px; font-weight: 600; border-radius: 8px; text-decoration: none; display: inline-flex; align-items: center; gap: 8px; transition: all 0.2s ease;">
								🎓 Go to Student Dashboard
							</a>

							<!-- Action 3: Browse Another Course -->
							<a href="<?php echo esc_url( $courses_url ); ?>" class="btn-thankyou-more" style="background: #ffffff; color: #475569; border: 1px solid #cbd5e1; padding: 10px 18px; font-size: 13.5px; font-weight: 600; border-radius: 8px; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; transition: all 0.2s ease;">
								🔍 Browse Another Course
							</a>
						</div>
					</div>
				</div>
			<?php endforeach; ?>
		</div>
		<?php
	}

	/**
	 * Ajax: Instant Student Sign In / Registration and Auto-Enrollment
	 */
	public static function ajax_auth_and_enroll() {
		check_ajax_referer( 'webtivus_frontend_nonce', 'nonce' );

		$type      = isset( $_POST['auth_type'] ) ? sanitize_text_field( wp_unslash( $_POST['auth_type'] ) ) : 'login';
		$course_id = isset( $_POST['course_id'] ) ? absint( $_POST['course_id'] ) : 0;

		if ( ! $course_id ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Invalid course ID.', 'webtivus-lms' ) ) );
		}

		$course = get_post( $course_id );
		if ( ! $course || 'webtivus_course' !== $course->post_type || 'publish' !== $course->post_status ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Course not found or unavailable.', 'webtivus-lms' ) ) );
		}

		if ( 'register' === $type ) {
			$name     = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
			$email    = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- password fields must not be sanitized.
			$password = isset( $_POST['password'] ) ? (string) wp_unslash( $_POST['password'] ) : '';

			if ( empty( $name ) || empty( $email ) || empty( $password ) ) {
				wp_send_json_error( array( 'message' => 'Please fill in all registration fields.' ) );
			}

			if ( ! is_email( $email ) ) {
				wp_send_json_error( array( 'message' => 'Please provide a valid email address.' ) );
			}

			if ( email_exists( $email ) ) {
				wp_send_json_error( array( 'message' => 'An account already exists with this email. Please sign in instead.' ) );
			}

			// Generate clean username from email
			$username = sanitize_user( current( explode( '@', $email ) ), true );
			if ( username_exists( $username ) ) {
				$username .= '_' . wp_rand( 100, 999 );
			}

			$user_id = wp_create_user( $username, $password, $email );
			if ( is_wp_error( $user_id ) ) {
				wp_send_json_error( array( 'message' => $user_id->get_error_message() ) );
			}

			// Assign student role and display name
			wp_update_user(
				array(
					'ID'           => $user_id,
					'display_name' => $name,
					'role'         => 'webtivus_student',
				)
			);

			// Automatically log student in
			wp_set_current_user( $user_id );
			wp_set_auth_cookie( $user_id, true );

		} else {
			// Sign In
			$login_user = isset( $_POST['log'] ) ? sanitize_text_field( wp_unslash( $_POST['log'] ) ) : '';
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- password fields must not be sanitized.
			$login_pass = isset( $_POST['pwd'] ) ? (string) wp_unslash( $_POST['pwd'] ) : '';

			if ( empty( $login_user ) || empty( $login_pass ) ) {
				wp_send_json_error( array( 'message' => 'Please enter your username/email and password.' ) );
			}

			// If email provided, look up username
			if ( is_email( $login_user ) ) {
				$user_obj = get_user_by( 'email', $login_user );
				if ( $user_obj ) {
					$login_user = $user_obj->user_login;
				}
			}

			$credentials = array(
				'user_login'    => $login_user,
				'user_password' => $login_pass,
				'remember'      => true,
			);

			$user = wp_signon( $credentials, is_ssl() );
			if ( is_wp_error( $user ) ) {
				wp_send_json_error( array( 'message' => 'Invalid credentials. Please verify your login details.' ) );
			}

			$user_id = $user->ID;
		}

		// Enrollment or Payment flow based on course type
		$price_type = get_post_meta( $course_id, '_webtivus_price_type', true ) ?: 'free';

		if ( 'free' === $price_type ) {
			Webtivus_LMS_Course_Player::enroll_user( $course_id, $user_id, null, array( 'status' => 'enrolled', 'payment_method' => 'free' ) );

			$curriculum = Webtivus_LMS_Course_Builder::get_course_curriculum( $course_id );
			$target_url = get_permalink( $course_id );
			if ( ! empty( $curriculum[0]['items'][0]['id'] ) ) {
				$target_url = get_permalink( $curriculum[0]['items'][0]['id'] );
			}

			wp_send_json_success(
				array(
					'message'  => '🎉 Welcome! Enrolled successfully. Opening your classroom...',
					'redirect' => $target_url,
				)
			);
		} else {
			if ( class_exists( 'WooCommerce' ) && function_exists( 'wc_get_checkout_url' ) ) {
				$wc_product_id = self::get_or_create_course_wc_product( $course_id );
				$checkout_url  = $wc_product_id ? add_query_arg( 'add-to-cart', $wc_product_id, wc_get_checkout_url() ) : wc_get_checkout_url();
				wp_send_json_success(
					array(
						'message'  => '🎉 Welcome! Account authenticated. Redirecting to checkout...',
						'redirect' => $checkout_url,
					)
				);
			} else {
				wp_send_json_error(
					array(
						'message' => __( 'WooCommerce checkout is currently unavailable. Please use mobile banking or contact support.', 'webtivus-lms' ),
					)
				);
			}
		}
	}

	/**
	 * Header Dynamic Auth: Logout / Login / Register / My Account
	 * Shortcode: [webtivus_header_auth]
	 */
	public static function render_header_auth() {
		$student_login_page_id = get_option( 'webtivus_student_login_page_id' );
		$student_login_url     = $student_login_page_id ? get_permalink( $student_login_page_id ) : home_url( '/student-login/' );
		$logout_url            = wp_logout_url( home_url( '/' ) );

		ob_start();
		if ( is_user_logged_in() ) {
			$current_user  = wp_get_current_user();
			$display_name  = $current_user->display_name ?: $current_user->user_login;
			$is_admin      = current_user_can( 'manage_options' );
			$is_instructor = in_array( 'webtivus_instructor', (array) $current_user->roles, true );

			if ( $is_admin ) {
				$dashboard_url = admin_url( 'admin.php?page=webtivus-lms' );
				$dash_label    = __( 'Admin Panel', 'webtivus-lms' );
				$dash_icon     = '🛡️';
			} elseif ( $is_instructor ) {
				$dashboard_id  = get_option( 'webtivus_instructor_dashboard_page_id', 24 );
				$dashboard_url = get_permalink( $dashboard_id ) ?: home_url( '/instructor-dashboard/' );
				$dash_label    = __( 'Instructor Dashboard', 'webtivus-lms' );
				$dash_icon     = '👨‍🏫';
			} else {
				$dashboard_id  = get_option( 'webtivus_student_dashboard_page_id', 23 );
				$dashboard_url = get_permalink( $dashboard_id ) ?: home_url( '/student-dashboard/' );
				$dash_label    = __( 'My Account', 'webtivus-lms' );
				$dash_icon     = '🎓';
			}
			?>
			<div class="webtivus-header-auth-group logged-in">
				<?php
				/* translators: %s: user display name */
				$account_hover_title = sprintf( __( 'Logged in as %s. Go to Dashboard', 'webtivus-lms' ), $display_name );
				?>
				<a href="<?php echo esc_url( $dashboard_url ); ?>" class="webtivus-header-auth-btn webtivus-btn-account" title="<?php echo esc_attr( $account_hover_title ); ?>">
					<span class="btn-icon"><?php echo esc_html( $dash_icon ); ?></span>
					<span class="btn-label"><?php echo esc_html( $dash_label ); ?></span>
				</a>
				<a href="<?php echo esc_url( $logout_url ); ?>" class="webtivus-header-auth-btn webtivus-btn-logout" title="<?php esc_attr_e( 'Log out of your account', 'webtivus-lms' ); ?>">
					<span class="btn-icon">🚪</span>
					<span class="btn-label"><?php esc_html_e( 'Logout', 'webtivus-lms' ); ?></span>
				</a>
			</div>
			<?php
		} else {
			?>
			<div class="webtivus-header-auth-group logged-out">
				<a href="<?php echo esc_url( $student_login_url ); ?>" class="webtivus-header-auth-btn webtivus-btn-login-reg">
					<span class="btn-icon">🔑</span>
					<span class="btn-label"><?php esc_html_e( 'Login / Register', 'webtivus-lms' ); ?></span>
				</a>
			</div>
			<?php
		}
		return ob_get_clean();
	}

	/**
	 * Shortcode: [webtivus_student_auth]
	 * Standalone LMS Student Login & Registration Portal
	 */
	public static function render_student_auth( $atts = array() ) {
		$atts = shortcode_atts(
			array(
				'redirect'     => '',
				'account_type' => 'student',
			),
			$atts,
			'webtivus_student_auth'
		);

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only login redirect and tab query params.
		$explicit_redirect = ! empty( $_GET['redirect_to'] ) ? esc_url_raw( wp_unslash( $_GET['redirect_to'] ) ) : ( ! empty( $atts['redirect'] ) ? esc_url_raw( $atts['redirect'] ) : '' );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only login redirect and tab query params.
		$req_account_type  = isset( $_GET['account_type'] ) ? sanitize_text_field( wp_unslash( $_GET['account_type'] ) ) : ( ! empty( $atts['account_type'] ) ? sanitize_text_field( $atts['account_type'] ) : 'student' );

		$student_dash_default    = get_permalink( get_option( 'webtivus_student_dashboard_page_id', 23 ) ) ?: home_url( '/student-dashboard/' );
		$instructor_dash_default = get_permalink( get_option( 'webtivus_instructor_dashboard_page_id', 24 ) ) ?: home_url( '/instructor-dashboard/' );

		if ( ! empty( $explicit_redirect ) ) {
			$redirect_to = $explicit_redirect;
		} elseif ( 'instructor' === $req_account_type ) {
			$redirect_to = $instructor_dash_default;
		} else {
			$redirect_to = $student_dash_default;
		}

		ob_start();
		?>
		<div class="webtivus-student-auth-container">
			<?php if ( is_user_logged_in() ) : 
				$current_user  = wp_get_current_user();
				$display_name  = $current_user->display_name ?: $current_user->user_login;
				$avatar_url    = get_avatar_url( $current_user->ID, array( 'size' => 120 ) );
				$is_admin      = current_user_can( 'manage_options' );
				$is_instructor = in_array( 'webtivus_instructor', (array) $current_user->roles, true );

				$student_dash_url    = $student_dash_default;
				$instructor_dash_url = $instructor_dash_default;
				$courses_url         = get_permalink( get_option( 'webtivus_courses_page_id', 22 ) ) ?: home_url( '/courses/' );
				$logout_url          = wp_logout_url( home_url( '/' ) );
			?>
				<div class="webtivus-auth-card logged-in-card">
					<div class="auth-card-profile">
						<img src="<?php echo esc_url( $avatar_url ); ?>" alt="<?php echo esc_attr( $display_name ); ?>" class="auth-profile-avatar">
						<div class="auth-profile-meta">
							<?php if ( $is_admin ) : ?>
								<span class="dash-badge-instructor" style="background:#4338ca; color:#ffffff;">🛡️ Site Administrator</span>
							<?php elseif ( $is_instructor ) : ?>
								<span class="dash-badge-instructor">👨‍🏫 LMS Certified Instructor</span>
							<?php else : ?>
								<span class="student-badge">🎓 Active Student</span>
							<?php endif; ?>
							<h3>
								<?php
								/* translators: %s: user display name */
								printf( esc_html__( 'Welcome, %s!', 'webtivus-lms' ), esc_html( $display_name ) );
								?>
							</h3>
							<p><?php echo esc_html( $current_user->user_email ); ?></p>
						</div>
					</div>
					<div class="auth-card-links">
						<?php if ( $is_admin ) : ?>
							<a href="<?php echo esc_url( admin_url( 'admin.php?page=webtivus-lms' ) ); ?>" class="btn-auth-main" style="background:#4338ca !important;">
								🛡️ <?php esc_html_e( 'Go to LMS Admin Panel', 'webtivus-lms' ); ?> &rarr;
							</a>
							<div class="auth-sub-links" style="margin-top:10px;">
								<a href="<?php echo esc_url( $instructor_dash_url ); ?>" class="btn-auth-sub">👨‍🏫 <?php esc_html_e( 'Instructor Dashboard', 'webtivus-lms' ); ?></a>
								<a href="<?php echo esc_url( $student_dash_url ); ?>" class="btn-auth-sub">🎓 <?php esc_html_e( 'Student View', 'webtivus-lms' ); ?></a>
								<a href="<?php echo esc_url( $courses_url ); ?>" class="btn-auth-sub">📚 <?php esc_html_e( 'All Courses', 'webtivus-lms' ); ?></a>
								<a href="<?php echo esc_url( $logout_url ); ?>" class="btn-auth-logout">🚪 <?php esc_html_e( 'Log Out', 'webtivus-lms' ); ?></a>
							</div>
						<?php elseif ( $is_instructor ) : ?>
							<a href="<?php echo esc_url( $instructor_dash_url ); ?>" class="btn-auth-main" style="background:#2563eb !important; box-shadow:0 4px 12px rgba(37,99,235,0.3) !important;">
								👨‍🏫 <?php esc_html_e( 'Go to Instructor Dashboard', 'webtivus-lms' ); ?> &rarr;
							</a>
							<div class="auth-sub-links" style="margin-top:10px;">
								<a href="<?php echo esc_url( add_query_arg( 'student_view', '1', $student_dash_url ) ); ?>" class="btn-auth-sub">🎓 <?php esc_html_e( 'Student View', 'webtivus-lms' ); ?></a>
								<a href="<?php echo esc_url( $courses_url ); ?>" class="btn-auth-sub">📚 <?php esc_html_e( 'All Courses', 'webtivus-lms' ); ?></a>
								<a href="<?php echo esc_url( $logout_url ); ?>" class="btn-auth-logout">🚪 <?php esc_html_e( 'Log Out', 'webtivus-lms' ); ?></a>
							</div>
						<?php else : ?>
							<a href="<?php echo esc_url( $student_dash_url ); ?>" class="btn-auth-main">
								🎓 <?php esc_html_e( 'Go to Student Dashboard', 'webtivus-lms' ); ?> &rarr;
							</a>
							<div class="auth-sub-links">
								<a href="<?php echo esc_url( $courses_url ); ?>" class="btn-auth-sub">📚 <?php esc_html_e( 'Browse All Courses', 'webtivus-lms' ); ?></a>
								<a href="<?php echo esc_url( $logout_url ); ?>" class="btn-auth-logout">🚪 <?php esc_html_e( 'Log Out', 'webtivus-lms' ); ?></a>
							</div>
						<?php endif; ?>
					</div>
				</div>
			<?php else : ?>
				<div class="webtivus-auth-card">
					<div class="webtivus-auth-header">
						<span class="auth-logo-badge">🎓 <?php esc_html_e( 'Webtivus Learning & Teaching Portal', 'webtivus-lms' ); ?></span>
						<h2><?php esc_html_e( 'Sign In & Registration', 'webtivus-lms' ); ?></h2>
						<p><?php esc_html_e( 'Access your enrolled courses or teach and manage student masterclasses.', 'webtivus-lms' ); ?></p>
					</div>

					<!-- Become an Instructor Recruitment Callout -->
					<div class="webtivus-instructor-apply-callout" style="background:#eff6ff; border:1.5px solid #bfdbfe; border-radius:10px; padding:12px 16px; margin-bottom:18px; display:flex; align-items:center; justify-content:space-between; gap:10px; font-size:13px;">
						<div style="display:flex; align-items:center; gap:8px;">
							<span style="font-size:18px;">👨‍🏫</span>
							<span style="color:#1e40af; font-weight:600;">Want to teach on Webtivus? <strong>Earn 70% revenue share</strong></span>
						</div>
						<button type="button" id="btn-toggle-instructor-reg" class="button button-small" style="background:#2563eb; color:#ffffff; border:none; font-weight:700; border-radius:6px; padding:5px 14px; cursor:pointer;">Apply as Instructor →</button>
					</div>

					<div class="webtivus-auth-tabs">
						<button type="button" class="auth-tab-btn active" data-tab="tab-login">🔑 <?php esc_html_e( 'Sign In', 'webtivus-lms' ); ?></button>
						<button type="button" class="auth-tab-btn" data-tab="tab-register">📝 <?php esc_html_e( 'Create Account', 'webtivus-lms' ); ?></button>
					</div>

					<!-- Login Tab Pane -->
					<div class="auth-tab-pane active" id="pane-tab-login">
						<form id="webtivus-student-login-form" class="webtivus-auth-form" method="post">
							<input type="hidden" name="action" value="webtivus_student_login">
							<input type="hidden" name="redirect_to" value="<?php echo esc_attr( $redirect_to ); ?>">
							<?php wp_nonce_field( 'webtivus_frontend_nonce', 'nonce' ); ?>

							<div class="form-group">
								<label for="lms_log"><?php esc_html_e( 'Username or Email Address', 'webtivus-lms' ); ?> <span class="req">*</span></label>
								<input type="text" name="log" id="lms_log" required placeholder="name@example.com" class="webtivus-input">
							</div>

							<div class="form-group">
								<div class="label-row" style="display:flex; justify-content:space-between; align-items:center;">
									<label for="lms_pwd"><?php esc_html_e( 'Password', 'webtivus-lms' ); ?> <span class="req">*</span></label>
									<a href="<?php echo esc_url( wp_lostpassword_url() ); ?>" class="forgot-pass-link" style="font-size:12px; color:#f59e0b; text-decoration:none;"><?php esc_html_e( 'Forgot password?', 'webtivus-lms' ); ?></a>
								</div>
								<input type="password" name="pwd" id="lms_pwd" required placeholder="••••••••" class="webtivus-input">
							</div>

							<div class="form-group remember-row" style="display:flex; align-items:center; gap:8px;">
								<input type="checkbox" name="remember" id="lms_remember" value="1" checked>
								<label for="lms_remember" style="font-size:13px; color:#475569; margin:0; cursor:pointer;"><?php esc_html_e( 'Remember me', 'webtivus-lms' ); ?></label>
							</div>

							<button type="submit" class="btn-auth-submit" id="btn-login-submit">
								<?php esc_html_e( 'Sign In →', 'webtivus-lms' ); ?>
							</button>

							<div class="auth-form-feedback" id="login-feedback"></div>
						</form>
					</div>

					<!-- Register Tab Pane -->
					<div class="auth-tab-pane" id="pane-tab-register" style="display:none;">
						<form id="webtivus-student-register-form" class="webtivus-auth-form" method="post">
							<input type="hidden" name="action" value="webtivus_student_register">
							<input type="hidden" name="redirect_to" id="reg_form_redirect" value="<?php echo esc_attr( $redirect_to ); ?>">
							<?php wp_nonce_field( 'webtivus_frontend_nonce', 'nonce' ); ?>

							<!-- Account Type Selection (Student vs Instructor) -->
							<div class="form-group role-selector-wrap" style="margin-bottom:18px; padding:12px 14px; background:#f8fafc; border:1.5px solid #e2e8f0; border-radius:10px;">
								<label style="display:block; font-size:12px; font-weight:700; color:#475569; margin-bottom:8px; text-transform:uppercase; letter-spacing:0.04em;">
									<?php esc_html_e( 'Register as:', 'webtivus-lms' ); ?>
								</label>
								<div style="display:grid; grid-template-columns:1fr 1fr; gap:10px;">
									<label id="card-account-student" class="account-type-card student-type-card" style="display:flex; align-items:center; gap:8px; padding:10px 12px; border:1.5px solid #10b981; background:#ecfdf5; border-radius:8px; cursor:pointer; font-size:13px; font-weight:700; color:#065f46;">
										<input type="radio" name="account_type" value="student" <?php checked( $req_account_type, 'student' ); ?> style="accent-color:#10b981;"> 🎓 <?php esc_html_e( 'Student (Learn)', 'webtivus-lms' ); ?>
									</label>
									<label id="card-account-instructor" class="account-type-card instructor-type-card" style="display:flex; align-items:center; gap:8px; padding:10px 12px; border:1.5px solid #cbd5e1; background:#ffffff; border-radius:8px; cursor:pointer; font-size:13px; font-weight:700; color:#334155;">
										<input type="radio" name="account_type" value="instructor" <?php checked( $req_account_type, 'instructor' ); ?> style="accent-color:#2563eb;"> 👨‍🏫 <?php esc_html_e( 'Instructor (Teach)', 'webtivus-lms' ); ?>
									</label>
								</div>
							</div>

							<div class="form-group">
								<label for="reg_name"><?php esc_html_e( 'Full Name', 'webtivus-lms' ); ?> <span class="req">*</span></label>
								<input type="text" name="name" id="reg_name" required placeholder="e.g. John Doe" class="webtivus-input">
							</div>

							<div class="form-group">
								<label for="reg_email"><?php esc_html_e( 'Email Address', 'webtivus-lms' ); ?> <span class="req">*</span></label>
								<input type="email" name="email" id="reg_email" required placeholder="name@example.com" class="webtivus-input">
							</div>

							<div class="form-group">
								<label for="reg_username"><?php esc_html_e( 'Username (Optional)', 'webtivus-lms' ); ?></label>
								<input type="text" name="username" id="reg_username" placeholder="e.g. johndoe" class="webtivus-input">
								<small style="color:#64748b; font-size:11.5px;"><?php esc_html_e( 'Leave blank to generate automatically from your email.', 'webtivus-lms' ); ?></small>
							</div>

							<div class="form-group">
								<label for="reg_pwd"><?php esc_html_e( 'Password', 'webtivus-lms' ); ?> <span class="req">*</span></label>
								<input type="password" name="password" id="reg_pwd" required minlength="6" placeholder="<?php esc_attr_e( 'Minimum 6 characters', 'webtivus-lms' ); ?>" class="webtivus-input">
							</div>

							<button type="submit" class="btn-auth-submit" id="btn-register-submit">
								<?php echo ( 'instructor' === $req_account_type ) ? esc_html__( 'Register as Instructor →', 'webtivus-lms' ) : esc_html__( 'Create Student Account →', 'webtivus-lms' ); ?>
							</button>

							<div class="auth-form-feedback" id="register-feedback"></div>
						</form>
					</div>
				</div>
			<?php endif; ?>
		</div>
		<script>
		document.addEventListener('DOMContentLoaded', function() {
			var tabs = document.querySelectorAll('.webtivus-auth-tabs .auth-tab-btn');
			var panes = {
				'tab-login': document.getElementById('pane-tab-login'),
				'tab-register': document.getElementById('pane-tab-register')
			};

			tabs.forEach(function(btn) {
				btn.addEventListener('click', function() {
					tabs.forEach(function(b) { 
						b.classList.remove('active'); 
						b.blur();
					});
					btn.classList.add('active');
					btn.blur();
					var target = btn.getAttribute('data-tab');
					for (var key in panes) {
						if (panes[key]) {
							panes[key].style.display = (key === target) ? 'block' : 'none';
						}
					}
				});
			});

			// Role selection styling and submit button text sync
			var regRadios = document.querySelectorAll('input[name="account_type"]');
			var submitBtn = document.getElementById('btn-register-submit');
			var cardStudent = document.getElementById('card-account-student');
			var cardInstructor = document.getElementById('card-account-instructor');
			var regRedirect = document.getElementById('reg_form_redirect');
			var explicitParam = '<?php echo esc_js( $explicit_redirect ); ?>';
			var studentDashUrl = '<?php echo esc_js( $student_dash_default ); ?>';
			var instructorDashUrl = '<?php echo esc_js( $instructor_dash_default ); ?>';

			function updateRoleUI(type) {
				if (type === 'instructor') {
					if (!explicitParam && regRedirect) {
						regRedirect.value = instructorDashUrl;
					}
					if (cardInstructor) {
						cardInstructor.style.borderColor = 'var(--webtivus-primary, #10b981)';
						cardInstructor.style.background = '#ecfdf5';
						cardInstructor.style.color = '#065f46';
					}
					if (cardStudent) {
						cardStudent.style.borderColor = '#cbd5e1';
						cardStudent.style.background = '#ffffff';
						cardStudent.style.color = '#334155';
					}
					if (submitBtn) {
						submitBtn.innerHTML = 'Register as Instructor →';
						submitBtn.style.setProperty('background', 'var(--webtivus-primary, #10b981)', 'important');
						submitBtn.style.setProperty('color', '#ffffff', 'important');
						submitBtn.style.setProperty('border', 'none', 'important');
					}
				} else {
					if (!explicitParam && regRedirect) {
						regRedirect.value = studentDashUrl;
					}
					if (cardStudent) {
						cardStudent.style.borderColor = 'var(--webtivus-primary, #10b981)';
						cardStudent.style.background = '#ecfdf5';
						cardStudent.style.color = '#065f46';
					}
					if (cardInstructor) {
						cardInstructor.style.borderColor = '#cbd5e1';
						cardInstructor.style.background = '#ffffff';
						cardInstructor.style.color = '#334155';
					}
					if (submitBtn) {
						submitBtn.innerHTML = 'Create Student Account →';
						submitBtn.style.setProperty('background', 'var(--webtivus-primary, #10b981)', 'important');
						submitBtn.style.setProperty('color', '#ffffff', 'important');
						submitBtn.style.setProperty('border', 'none', 'important');
					}
				}
			}

			regRadios.forEach(function(r) {
				r.addEventListener('change', function() {
					updateRoleUI(r.value);
				});
			});

			var toggleBtn = document.getElementById('btn-toggle-instructor-reg');
			if (toggleBtn) {
				toggleBtn.addEventListener('click', function() {
					var regTabBtn = document.querySelector('.auth-tab-btn[data-tab="tab-register"]');
					if (regTabBtn) regTabBtn.click();
					var instRadio = document.querySelector('input[name="account_type"][value="instructor"]');
					if (instRadio) {
						instRadio.checked = true;
						updateRoleUI('instructor');
					}
				});
			}

			// If URL asked for instructor
			<?php if ( 'instructor' === $req_account_type ) : ?>
				var regTab = document.querySelector('.auth-tab-btn[data-tab="tab-register"]');
				if (regTab) regTab.click();
				updateRoleUI('instructor');
			<?php endif; ?>

			function handleAuthSubmit(formId, feedbackId, btnId) {
				var form = document.getElementById(formId);
				if (!form) return;
				var feedback = document.getElementById(feedbackId);
				var btn = document.getElementById(btnId);

				form.addEventListener('submit', function(e) {
					e.preventDefault();
					var origText = btn.innerHTML;
					btn.disabled = true;
					btn.innerHTML = '⏳ Processing...';
					feedback.style.display = 'none';
					feedback.className = 'auth-form-feedback';

					var formData = new FormData(form);

					fetch('<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>', {
						method: 'POST',
						body: formData
					})
					.then(function(res) { return res.json(); })
					.then(function(data) {
						btn.disabled = false;
						btn.innerHTML = origText;
						feedback.style.display = 'block';

						if (data && data.success) {
							feedback.className = 'auth-form-feedback success';
							feedback.innerHTML = data.data.message || 'Success!';
							if (data.data.redirect) {
								setTimeout(function() {
									window.location.href = data.data.redirect;
								}, 800);
							}
						} else {
							feedback.className = 'auth-form-feedback error';
							feedback.innerHTML = (data && data.data && data.data.message) ? data.data.message : 'An error occurred. Please try again.';
						}
					})
					.catch(function(err) {
						btn.disabled = false;
						btn.innerHTML = origText;
						feedback.style.display = 'block';
						feedback.className = 'auth-form-feedback error';
						feedback.innerHTML = 'Network error. Please try again.';
					});
				});
			}

			handleAuthSubmit('webtivus-student-login-form', 'login-feedback', 'btn-login-submit');
			handleAuthSubmit('webtivus-student-register-form', 'register-feedback', 'btn-register-submit');
		});
		</script>
		<?php
		return ob_get_clean();
	}

	/**
	 * Shortcode: [webtivus_become_instructor] / [webtivus_instructor_register]
	 */
	public static function render_become_instructor() {
		return self::render_student_auth( array( 'redirect' => home_url( '/instructor-dashboard/' ), 'account_type' => 'instructor' ) );
	}

	/**
	 * Ajax: Student / Instructor Login
	 */
	public static function ajax_student_login() {
		check_ajax_referer( 'webtivus_frontend_nonce', 'nonce' );

		$login_user = isset( $_POST['log'] ) ? sanitize_text_field( wp_unslash( $_POST['log'] ) ) : '';
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- password fields must not be sanitized.
		$login_pass = isset( $_POST['pwd'] ) ? (string) wp_unslash( $_POST['pwd'] ) : '';
		$remember   = ! empty( $_POST['remember'] );

		$student_dash_url    = get_permalink( get_option( 'webtivus_student_dashboard_page_id', 23 ) ) ?: home_url( '/student-dashboard/' );
		$instructor_dash_url = get_permalink( get_option( 'webtivus_instructor_dashboard_page_id', 24 ) ) ?: home_url( '/instructor-dashboard/' );
		$redirect            = isset( $_POST['redirect_to'] ) ? wp_validate_redirect( esc_url_raw( wp_unslash( $_POST['redirect_to'] ) ), $student_dash_url ) : $student_dash_url;

		if ( empty( $login_user ) || empty( $login_pass ) ) {
			wp_send_json_error( array( 'message' => __( 'Please enter your username/email and password.', 'webtivus-lms' ) ) );
		}

		if ( is_email( $login_user ) ) {
			$user_obj = get_user_by( 'email', $login_user );
			if ( $user_obj ) {
				$login_user = $user_obj->user_login;
			}
		}

		$credentials = array(
			'user_login'    => $login_user,
			'user_password' => $login_pass,
			'remember'      => $remember,
		);

		$user = wp_signon( $credentials, is_ssl() );
		if ( is_wp_error( $user ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid username or password. Please try again.', 'webtivus-lms' ) ) );
		}

		$is_instructor = in_array( 'webtivus_instructor', (array) $user->roles, true );
		$is_admin      = in_array( 'administrator', (array) $user->roles, true ) || current_user_can( 'manage_options' );

		if ( $is_instructor || $is_admin ) {
			if ( empty( $redirect ) || untrailingslashit( $redirect ) === untrailingslashit( $student_dash_url ) ) {
				$redirect = $instructor_dash_url;
			}
		} else {
			if ( empty( $redirect ) || untrailingslashit( $redirect ) === untrailingslashit( $instructor_dash_url ) ) {
				$redirect = $student_dash_url;
			}
		}

		wp_send_json_success( array(
			'message'  => __( '🎉 Logged in successfully! Redirecting to your dashboard...', 'webtivus-lms' ),
			'redirect' => $redirect,
		) );
	}

	/**
	 * Ajax: Student & Instructor Registration
	 */
	public static function ajax_student_register() {
		check_ajax_referer( 'webtivus_frontend_nonce', 'nonce' );

		$name         = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
		$username     = isset( $_POST['username'] ) ? sanitize_user( wp_unslash( $_POST['username'] ), true ) : '';
		$email        = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- password fields must not be sanitized.
		$password     = isset( $_POST['password'] ) ? (string) wp_unslash( $_POST['password'] ) : '';
		$student_dash_url    = get_permalink( get_option( 'webtivus_student_dashboard_page_id', 23 ) ) ?: home_url( '/student-dashboard/' );
		$redirect     = isset( $_POST['redirect_to'] ) ? wp_validate_redirect( esc_url_raw( wp_unslash( $_POST['redirect_to'] ) ), $student_dash_url ) : $student_dash_url;
		$account_type = isset( $_POST['account_type'] ) ? sanitize_text_field( wp_unslash( $_POST['account_type'] ) ) : 'student';

		if ( empty( $name ) || empty( $email ) || empty( $password ) ) {
			wp_send_json_error( array( 'message' => __( 'Please fill in all required registration fields.', 'webtivus-lms' ) ) );
		}

		if ( ! is_email( $email ) ) {
			wp_send_json_error( array( 'message' => __( 'Please provide a valid email address.', 'webtivus-lms' ) ) );
		}

		if ( email_exists( $email ) ) {
			wp_send_json_error( array( 'message' => __( 'An account already exists with this email address. Please sign in instead.', 'webtivus-lms' ) ) );
		}

		if ( empty( $username ) ) {
			$username = sanitize_user( current( explode( '@', $email ) ), true );
		}
		if ( username_exists( $username ) ) {
			$username .= '_' . wp_rand( 100, 999 );
		}

		if ( strlen( $password ) < 6 ) {
			wp_send_json_error( array( 'message' => __( 'Password must be at least 6 characters.', 'webtivus-lms' ) ) );
		}

		$user_id = wp_create_user( $username, $password, $email );
		if ( is_wp_error( $user_id ) ) {
			wp_send_json_error( array( 'message' => $user_id->get_error_message() ) );
		}

		// C2 Security Fix: Always assign student role initially. Instructor requires admin approval.
		wp_update_user( array(
			'ID'           => $user_id,
			'display_name' => $name,
			'role'         => 'webtivus_student',
		) );

		if ( 'instructor' === $account_type ) {
			update_user_meta( $user_id, '_webtivus_instructor_application', 'pending' );
			update_user_meta( $user_id, '_webtivus_instructor_applied_at', current_time( 'mysql' ) );
		}

		wp_set_current_user( $user_id );
		wp_set_auth_cookie( $user_id, true );

		$message = ( 'instructor' === $account_type )
			? __( '🎉 Congratulations! Your student account has been created, and your Instructor application has been submitted for admin review.', 'webtivus-lms' )
			: __( '🎉 Congratulations! Your student account has been created. Redirecting to your learning dashboard...', 'webtivus-lms' );

		wp_send_json_success( array(
			'message'  => $message,
			'redirect' => $student_dash_url,
		) );
	}

	/**
	 * Ajax: 1-Click upgrade to Instructor (Application Only - C2 Fix)
	 */
	public static function ajax_apply_instructor() {
		check_ajax_referer( 'webtivus_frontend_nonce', 'nonce' );
		if ( ! is_user_logged_in() ) {
			wp_send_json_error( array( 'message' => 'Please sign in first.' ) );
		}

		$user = wp_get_current_user();
		if ( in_array( 'webtivus_instructor', (array) $user->roles, true ) ) {
			wp_send_json_error( array( 'message' => __( 'You are already an LMS Certified Instructor.', 'webtivus-lms' ) ) );
		}

		// C2 Security Fix: Create pending application for admin approval, never self-promote
		update_user_meta( $user->ID, '_webtivus_instructor_application', 'pending' );
		update_user_meta( $user->ID, '_webtivus_instructor_applied_at', current_time( 'mysql' ) );

		wp_send_json_success( array(
			'message' => __( '🎉 Thank you! Your application to become an Instructor has been submitted successfully and is pending admin review.', 'webtivus-lms' ),
			'status'  => 'pending',
		) );
	}

	/**
	 * Ajax: Update Instructor Profile
	 */
	public static function ajax_update_instructor_profile() {
		check_ajax_referer( 'webtivus_frontend_nonce', 'nonce' );
		if ( ! is_user_logged_in() ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Please sign in first.', 'webtivus-lms' ) ) );
		}

		$user_id      = get_current_user_id();
		$current_user = wp_get_current_user();
		$display_name = isset( $_POST['display_name'] ) ? sanitize_text_field( wp_unslash( $_POST['display_name'] ) ) : '';
		$email        = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
		$bio          = isset( $_POST['bio'] ) ? sanitize_textarea_field( wp_unslash( $_POST['bio'] ) ) : '';
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- password fields must not be sanitized.
		$password     = isset( $_POST['new_password'] ) ? (string) wp_unslash( $_POST['new_password'] ) : '';
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- password fields must not be sanitized.
		$cur_pass     = isset( $_POST['current_password'] ) ? (string) wp_unslash( $_POST['current_password'] ) : '';

		if ( empty( $display_name ) || empty( $email ) ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Name and email are required.', 'webtivus-lms' ) ) );
		}

		if ( ! is_email( $email ) ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Please enter a valid email address.', 'webtivus-lms' ) ) );
		}

		$is_email_change = ( $email !== $current_user->user_email );
		$is_pass_change  = ( ! empty( $password ) );

		if ( $is_email_change || $is_pass_change ) {
			if ( empty( $cur_pass ) || ! wp_check_password( $cur_pass, $current_user->user_pass, $user_id ) ) {
				wp_send_json_error( array( 'message' => esc_html__( 'Current password is required and must be correct to change your email or password.', 'webtivus-lms' ) ) );
			}
		}

		if ( $is_email_change ) {
			$existing = email_exists( $email );
			if ( $existing && intval( $existing ) !== intval( $user_id ) ) {
				wp_send_json_error( array( 'message' => esc_html__( 'This email is already in use by another account.', 'webtivus-lms' ) ) );
			}
		}

		$update_args = array(
			'ID'           => $user_id,
			'display_name' => $display_name,
			'user_email'   => $email,
			'description'  => $bio,
		);

		if ( $is_pass_change ) {
			if ( strlen( $password ) < 6 ) {
				wp_send_json_error( array( 'message' => esc_html__( 'Password must be at least 6 characters.', 'webtivus-lms' ) ) );
			}
			$update_args['user_pass'] = $password;
		}

		$updated = wp_update_user( $update_args );
		if ( is_wp_error( $updated ) ) {
			wp_send_json_error( array( 'message' => $updated->get_error_message() ) );
		}

		wp_send_json_success( array( 'message' => esc_html__( '✓ Instructor profile updated successfully!', 'webtivus-lms' ) ) );
	}

	/**
	 * Add "🎓 LMS Student Dashboard" to WooCommerce My Account navigation menu
	 */
	public static function wc_account_add_lms_menu_item( $items ) {
		$new_items = array();
		foreach ( $items as $key => $title ) {
			if ( 'dashboard' === $key ) {
				$new_items[$key] = $title;
				$new_items['lms-student-dashboard'] = '🎓 LMS Student Dashboard';
			} else {
				$new_items[$key] = $title;
			}
		}
		return $new_items;
	}

	/**
	 * Redirect "lms-student-dashboard" WooCommerce endpoint to Student Dashboard page
	 */
	public static function wc_account_lms_endpoint_url( $url, $endpoint, $value, $permalink ) {
		if ( 'lms-student-dashboard' === $endpoint ) {
			$dashboard_id = get_option( 'webtivus_student_dashboard_page_id', 23 );
			return get_permalink( $dashboard_id ) ?: home_url( '/student-dashboard/' );
		}
		return $url;
	}

	/**
	 * Render high-impact LMS Student Dashboard portal banner inside WooCommerce My Account
	 */
	public static function wc_account_dashboard_lms_card() {
		$dashboard_url = get_permalink( get_option( 'webtivus_student_dashboard_page_id', 23 ) ) ?: home_url( '/student-dashboard/' );
		$user_id       = get_current_user_id();

		global $wpdb;
		$table_enrolments = $wpdb->prefix . 'webtivus_enrolments';
		$count = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$table_enrolments} WHERE user_id = %d AND status = 'enrolled'",
				$user_id
			)
		);
		$count = absint( $count );
		?>
		<div class="webtivus-wc-dashboard-card">
			<div class="card-content">
				<span class="card-badge">Webtivus LMS Portal</span>
				<h3>🎓 My Courses &amp; Learning Dashboard</h3>
				<p>You are currently enrolled in <strong><?php echo esc_html( $count ); ?> course<?php echo 1 === $count ? '' : 's'; ?></strong>. Continue watching video lectures, take module quizzes, track certificate milestones, and submit project assignments.</p>
			</div>
			<div class="card-action">
				<a href="<?php echo esc_url( $dashboard_url ); ?>" class="webtivus-btn-dashboard">
					Go to LMS Dashboard &rarr;
				</a>
			</div>
		</div>
		<?php
	}
}

// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
