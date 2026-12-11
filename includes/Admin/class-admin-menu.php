<?php
/**
 * Webtivus LMS Admin Menu & Navigation
 *
 * @package WebtivusLMS\Admin
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.SlowDBQuery.slow_db_query_meta_key, WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- Custom LMS tables and admin dashboard application lookups.

class Webtivus_LMS_Admin_Menu {

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'register_admin_submenus' ), 20 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_admin_assets' ) );

		// AJAX handlers for Enrolments & Order Management
		add_action( 'wp_ajax_webtivus_approve_enrolment', array( __CLASS__, 'ajax_approve_enrolment' ) );
		add_action( 'wp_ajax_webtivus_reject_enrolment', array( __CLASS__, 'ajax_reject_enrolment' ) );
		add_action( 'wp_ajax_webtivus_manual_enroll', array( __CLASS__, 'ajax_manual_enroll' ) );

		// AJAX handlers for Instructor Withdrawals & Payouts
		add_action( 'wp_ajax_webtivus_approve_withdrawal', array( __CLASS__, 'ajax_approve_withdrawal' ) );
		add_action( 'wp_ajax_webtivus_reject_withdrawal', array( __CLASS__, 'ajax_reject_withdrawal' ) );

		// AJAX handlers for Instructor Applications (Task 6.1)
		add_action( 'wp_ajax_webtivus_approve_instructor_app', array( __CLASS__, 'ajax_approve_instructor_app' ) );
		add_action( 'wp_ajax_webtivus_reject_instructor_app', array( __CLASS__, 'ajax_reject_instructor_app' ) );
	}

	public static function register_admin_submenus() {
		add_submenu_page(
			'edit.php?post_type=webtivus_course',
			__( 'Enrolments & Orders', 'webtivus-lms' ),
			__( 'Enrolments & Orders', 'webtivus-lms' ),
			'manage_webtivus_lms',
			'webtivus-students',
			array( __CLASS__, 'render_students_page' )
		);

		add_submenu_page(
			'edit.php?post_type=webtivus_course',
			__( 'Instructor Withdrawals', 'webtivus-lms' ),
			__( 'Withdrawals', 'webtivus-lms' ),
			'manage_webtivus_lms',
			'webtivus-withdrawals',
			array( __CLASS__, 'render_withdrawals_page' )
		);

		add_submenu_page(
			'edit.php?post_type=webtivus_course',
			__( 'Instructor Applications', 'webtivus-lms' ),
			__( 'Instructors', 'webtivus-lms' ),
			'manage_options',
			'webtivus-instructors',
			array( __CLASS__, 'render_instructors_page' )
		);

		add_submenu_page(
			'edit.php?post_type=webtivus_course',
			__( 'Webtivus LMS Settings', 'webtivus-lms' ),
			__( 'Settings', 'webtivus-lms' ),
			'manage_options',
			'webtivus-settings',
			array( 'Webtivus_LMS_Admin_Settings', 'render_settings_page' )
		);
	}

	public static function enqueue_admin_assets( $hook ) {
		global $post_type;
		$lms_cpts   = array( 'webtivus_course', 'webtivus_lesson', 'webtivus_quiz', 'webtivus_assignment', 'webtivus_certificate' );
		$is_lms_cpt = in_array( $post_type, $lms_cpts, true );
		$is_lms_menu = ( false !== strpos( $hook, 'webtivus' ) );
		$screen     = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		$is_lms_tax = ( $screen && in_array( $screen->taxonomy, array( 'webtivus_course_category', 'webtivus_course_level' ), true ) );

		// M-BUG-6 Fix: Only enqueue on LMS screens
		if ( ! $is_lms_cpt && ! $is_lms_menu && ! $is_lms_tax ) {
			return;
		}

		$ver = file_exists( WEBTIVUS_LMS_PATH . 'assets/js/admin.js' ) ? filemtime( WEBTIVUS_LMS_PATH . 'assets/js/admin.js' ) : WEBTIVUS_LMS_VERSION;
		wp_enqueue_style( 'webtivus-admin-style', WEBTIVUS_LMS_URL . 'assets/css/admin.css', array(), $ver );
		wp_enqueue_script( 'webtivus-admin-script', WEBTIVUS_LMS_URL . 'assets/js/admin.js', array( 'jquery' ), $ver, true );

		wp_localize_script(
			'webtivus-admin-script',
			'webtivusAdmin',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'webtivus_admin_nonce' ),
			)
		);
	}

	public static function render_students_page() {
		global $wpdb;
		$table_enrolments = $wpdb->prefix . 'webtivus_enrolments';
		$currency         = class_exists( 'WooCommerce' ) && function_exists( 'get_woocommerce_currency_symbol' ) ? get_woocommerce_currency_symbol() : get_option( 'webtivus_currency_symbol', '$' );

		// Filter parameters
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only filter parameters in admin table.
		$status_filter = isset( $_GET['status'] ) ? sanitize_text_field( wp_unslash( $_GET['status'] ) ) : 'all';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only filter parameters in admin table.
		$search_query  = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only filter parameters in admin table.
		$course_filter = isset( $_GET['course_id'] ) ? absint( $_GET['course_id'] ) : 0;
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only filter parameters in admin table.
		$method_filter = isset( $_GET['method'] ) ? sanitize_text_field( wp_unslash( $_GET['method'] ) ) : 'all';

		// Dynamic Query Building
		$where_clauses = array( '1=1' );
		$params        = array();

		if ( in_array( $status_filter, array( 'pending', 'enrolled', 'cancelled' ), true ) ) {
			$where_clauses[] = 'e.status = %s';
			$params[]        = $status_filter;
		}

		if ( ! empty( $course_filter ) ) {
			$where_clauses[] = 'e.course_id = %d';
			$params[]        = $course_filter;
		}

		if ( 'all' !== $method_filter && ! empty( $method_filter ) ) {
			$where_clauses[] = 'e.payment_method = %s';
			$params[]        = $method_filter;
		}

		if ( ! empty( $search_query ) ) {
			$where_clauses[] = '(e.payment_trx_id LIKE %s OR e.payment_sender_no LIKE %s OR e.order_id LIKE %s OR u.display_name LIKE %s OR u.user_email LIKE %s OR p.post_title LIKE %s)';
			$like = '%' . $wpdb->esc_like( $search_query ) . '%';
			$params[] = $like;
			$params[] = $like;
			$params[] = $like;
			$params[] = $like;
			$params[] = $like;
			$params[] = $like;
		}

		$where_sql = implode( ' AND ', $where_clauses );
		$query = "SELECT e.* FROM {$table_enrolments} e
				  LEFT JOIN {$wpdb->users} u ON e.user_id = u.ID
				  LEFT JOIN {$wpdb->posts} p ON e.course_id = p.ID
				  WHERE {$where_sql}
				  ORDER BY e.enrolment_id DESC LIMIT 150";

		if ( ! empty( $params ) ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Dynamic query with prepared placeholders and sanitized params.
			$enrolments = $wpdb->get_results( $wpdb->prepare( $query, $params ) );
		} else {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Query contains no user input and only static table names.
			$enrolments = $wpdb->get_results( $query );
		}

		// Analytics Metrics
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom LMS table query
		$total_revenue   = (float) $wpdb->get_var( $wpdb->prepare( "SELECT SUM(payment_amount) FROM %i WHERE status = %s", $table_enrolments, 'enrolled' ) );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom LMS table query
		$total_count     = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i", $table_enrolments ) );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom LMS table query
		$pending_count   = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i WHERE status = %s", $table_enrolments, 'pending' ) );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom LMS table query
		$enrolled_count  = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i WHERE status = %s", $table_enrolments, 'enrolled' ) );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom LMS table query
		$cancelled_count = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i WHERE status = %s", $table_enrolments, 'cancelled' ) );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom LMS table query
		$free_count      = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i WHERE (payment_amount = 0 OR payment_method = %s) AND status = %s", $table_enrolments, 'free', 'enrolled' ) );

		$all_courses = get_posts( array(
			'post_type'      => 'webtivus_course',
			'posts_per_page' => -1,
			'post_status'    => 'publish',
		) );
		$all_users   = get_users( array( 'number' => 200, 'orderby' => 'display_name' ) );
		$has_filters = ( 'all' !== $status_filter || ! empty( $search_query ) || ! empty( $course_filter ) || 'all' !== $method_filter );
		?>
		<div class="wrap webtivus-enrolments-wrap">
			
			<!-- Modern SaaS Page Header -->
			<div class="webtivus-page-header">
				<div class="webtivus-header-left">
					<div class="webtivus-badge-eyebrow">
						<span class="dot-live"></span> LMS Student Management
					</div>
					<h1 class="webtivus-dashboard-title">
						Enrolments &amp; Orders
					</h1>
					<p class="webtivus-dashboard-desc">
						Track course sales, manage student enrollment privileges, and verify direct mobile banking transactions.
					</p>
				</div>
				<div class="webtivus-header-actions">
					<button type="button" class="webtivus-btn-secondary" id="btn-export-enrolments-csv" title="Export currently filtered list to CSV">
						📥 Export CSV
					</button>
					<button type="button" class="webtivus-btn-primary" id="btn-open-manual-enroll">
						➕ Manual Enroll Student
					</button>
				</div>
			</div>

			<!-- KPI Analytics Summary Cards -->
			<div class="webtivus-kpi-grid">
				<div class="webtivus-kpi-card kpi-revenue">
					<div class="kpi-icon-wrap icon-green">💰</div>
					<div class="kpi-body">
						<span class="kpi-label">Total Course Revenue</span>
						<div class="kpi-value"><?php echo esc_html( $currency . number_format( $total_revenue, 2 ) ); ?></div>
						<span class="kpi-meta">Gross sales from active enrollments</span>
					</div>
				</div>

				<div class="webtivus-kpi-card kpi-enrolled">
					<div class="kpi-icon-wrap icon-blue">🎓</div>
					<div class="kpi-body">
						<span class="kpi-label">Active Enrolled Students</span>
						<div class="kpi-value"><?php echo esc_html( number_format_i18n( $enrolled_count ) ); ?></div>
						<span class="kpi-meta">Students with active course access</span>
					</div>
				</div>

				<div class="webtivus-kpi-card kpi-pending <?php echo $pending_count > 0 ? 'alert-pending' : ''; ?>">
					<div class="kpi-icon-wrap icon-amber">⏳</div>
					<div class="kpi-body">
						<span class="kpi-label">Pending Verifications</span>
						<div class="kpi-value"><?php echo esc_html( number_format_i18n( $pending_count ) ); ?></div>
						<span class="kpi-meta">
							<?php echo $pending_count > 0 ? '⚠️ Immediate admin review required' : '✓ All mobile payments cleared'; ?>
						</span>
					</div>
				</div>

				<div class="webtivus-kpi-card kpi-free">
					<div class="kpi-icon-wrap icon-purple">🎁</div>
					<div class="kpi-body">
						<span class="kpi-label">Free Enrollments</span>
						<div class="kpi-value"><?php echo esc_html( number_format_i18n( $free_count ) ); ?></div>
						<span class="kpi-meta">Complimentary student signups</span>
					</div>
				</div>
			</div>

			<?php if ( $pending_count > 0 && 'pending' !== $status_filter ) : ?>
				<div class="webtivus-alert-banner">
					<div class="alert-content">
						<span class="alert-icon">🔔</span>
						<div>
							<strong>Attention Required:</strong> You have <strong><?php echo esc_html( $pending_count ); ?></strong> pending mobile banking (bKash/Nagad/Rocket) enrollment(s) awaiting verification.
						</div>
					</div>
					<a href="<?php echo esc_url( admin_url( 'edit.php?post_type=webtivus_course&page=webtivus-students&status=pending' ) ); ?>" class="webtivus-alert-action">
						Review Pending Orders →
					</a>
				</div>
			<?php endif; ?>

			<!-- Modern Filter & Search Toolbar -->
			<div class="webtivus-toolbar-card">
				<!-- Segmented Filter Tabs -->
				<div class="webtivus-nav-pills">
					<a href="<?php echo esc_url( admin_url( 'edit.php?post_type=webtivus_course&page=webtivus-students' ) ); ?>" class="webtivus-pill-item <?php echo ( 'all' === $status_filter ) ? 'active' : ''; ?>">
						All Orders <span class="pill-badge"><?php echo esc_html( $total_count ); ?></span>
					</a>
					<a href="<?php echo esc_url( admin_url( 'edit.php?post_type=webtivus_course&page=webtivus-students&status=pending' ) ); ?>" class="webtivus-pill-item <?php echo ( 'pending' === $status_filter ) ? 'active' : ''; ?> <?php echo $pending_count > 0 ? 'has-badge-alert' : ''; ?>">
						⏳ Pending <span class="pill-badge badge-amber"><?php echo esc_html( $pending_count ); ?></span>
					</a>
					<a href="<?php echo esc_url( admin_url( 'edit.php?post_type=webtivus_course&page=webtivus-students&status=enrolled' ) ); ?>" class="webtivus-pill-item <?php echo ( 'enrolled' === $status_filter ) ? 'active' : ''; ?>">
						✓ Active Access <span class="pill-badge badge-green"><?php echo esc_html( $enrolled_count ); ?></span>
					</a>
					<a href="<?php echo esc_url( admin_url( 'edit.php?post_type=webtivus_course&page=webtivus-students&status=cancelled' ) ); ?>" class="webtivus-pill-item <?php echo ( 'cancelled' === $status_filter ) ? 'active' : ''; ?>">
						✕ Cancelled <span class="pill-badge badge-muted"><?php echo esc_html( $cancelled_count ); ?></span>
					</a>
				</div>

				<!-- Live Search and Filters Form -->
				<form method="get" action="<?php echo esc_url( admin_url( 'edit.php' ) ); ?>" class="webtivus-filters-form">
					<input type="hidden" name="post_type" value="webtivus_course">
					<input type="hidden" name="page" value="webtivus-students">
					<?php if ( 'all' !== $status_filter ) : ?>
						<input type="hidden" name="status" value="<?php echo esc_attr( $status_filter ); ?>">
					<?php endif; ?>

					<div class="filter-inputs-row">
						<!-- Course Select -->
						<select name="course_id" class="webtivus-select-filter">
							<option value="">Filter by Course</option>
							<?php foreach ( $all_courses as $c ) : ?>
								<option value="<?php echo esc_attr( $c->ID ); ?>" <?php selected( $course_filter, $c->ID ); ?>>
									<?php echo esc_html( wp_trim_words( $c->post_title, 6, '...' ) ); ?>
								</option>
							<?php endforeach; ?>
						</select>

						<!-- Payment Method Select -->
						<select name="method" class="webtivus-select-filter">
							<option value="all">All Gateways</option>
							<option value="woocommerce" <?php selected( $method_filter, 'woocommerce' ); ?>>WooCommerce</option>
							<option value="bkash" <?php selected( $method_filter, 'bkash' ); ?>>bKash</option>
							<option value="nagad" <?php selected( $method_filter, 'nagad' ); ?>>Nagad</option>
							<option value="rocket" <?php selected( $method_filter, 'rocket' ); ?>>Rocket</option>
							<option value="manual" <?php selected( $method_filter, 'manual' ); ?>>Manual</option>
							<option value="free" <?php selected( $method_filter, 'free' ); ?>>Free</option>
						</select>

						<!-- Search Box -->
						<div class="webtivus-search-wrap">
							<span class="search-icon">🔍</span>
							<input type="search" name="s" id="webtivus-enrolment-search" value="<?php echo esc_attr( $search_query ); ?>" placeholder="Search student, email, TrxID, course..." class="webtivus-search-input">
						</div>

						<button type="submit" class="webtivus-btn-filter">Filter</button>
						
						<?php if ( $has_filters ) : ?>
							<a href="<?php echo esc_url( admin_url( 'edit.php?post_type=webtivus_course&page=webtivus-students' ) ); ?>" class="webtivus-btn-reset" title="Reset all filters">
								✕ Reset
							</a>
						<?php endif; ?>
					</div>
				</form>
			</div>

			<!-- Modern Data Table Card -->
			<div class="webtivus-table-card">
				<div class="table-responsive-container">
					<table class="webtivus-modern-table" id="webtivus-enrolments-table">
						<thead>
							<tr>
								<th style="width: 70px;">ID</th>
								<th style="width: 250px;">Student</th>
								<th style="min-width: 220px;">Course</th>
								<th style="width: 140px;">Gateway</th>
								<th style="width: 110px;">Amount</th>
								<th style="width: 210px;">TrxID / Reference</th>
								<th style="width: 140px;">Status</th>
								<th style="width: 140px;">Date</th>
								<th style="width: 170px; text-align: right;">Actions</th>
							</tr>
						</thead>
						<tbody>
							<?php if ( empty( $enrolments ) ) : ?>
								<tr class="no-records-row">
									<td colspan="9">
										<div class="webtivus-empty-box">
											<div class="empty-icon">📂</div>
											<h3>No enrolments found</h3>
											<p>There are no enrollment or transaction records matching your current filter criteria.</p>
											<?php if ( $has_filters ) : ?>
												<a href="<?php echo esc_url( admin_url( 'edit.php?post_type=webtivus_course&page=webtivus-students' ) ); ?>" class="button">Reset Filters</a>
											<?php endif; ?>
										</div>
									</td>
								</tr>
							<?php else : ?>
								<?php foreach ( $enrolments as $enr ) :
									$user       = get_userdata( $enr->user_id );
									$course     = get_post( $enr->course_id );
									$method     = strtolower( $enr->payment_method ?: 'free' );
									$thumb_url  = $course ? ( get_the_post_thumbnail_url( $course->ID, 'thumbnail' ) ?: '' ) : '';
									$edit_order = ( $enr->order_id && class_exists( 'WooCommerce' ) ) ? admin_url( 'post.php?post=' . $enr->order_id . '&action=edit' ) : '';
								?>
									<tr id="enrolment-row-<?php echo esc_attr( $enr->enrolment_id ); ?>" class="enrolment-status-<?php echo esc_attr( $enr->status ); ?>">
										<!-- ID -->
										<td class="col-id">
											<span class="badge-id">#<?php echo esc_html( $enr->enrolment_id ); ?></span>
										</td>

										<!-- Student -->
										<td class="col-student">
											<div class="student-profile-cell">
												<div class="student-avatar-ring">
													<?php echo get_avatar( $enr->user_id, 36, '', '', array( 'class' => 'student-avatar' ) ); ?>
												</div>
												<div class="student-info">
													<a href="<?php echo esc_url( admin_url( 'user-edit.php?user_id=' . $enr->user_id ) ); ?>" class="student-name" title="Edit student profile">
														<?php echo esc_html( $user ? $user->display_name : 'User #' . $enr->user_id ); ?>
													</a>
													<span class="student-email" title="<?php echo esc_attr( $user ? $user->user_email : '' ); ?>">
														<?php echo esc_html( $user ? $user->user_email : 'No email' ); ?>
													</span>
												</div>
											</div>
										</td>

										<!-- Course -->
										<td class="col-course">
											<div class="course-profile-cell">
												<?php if ( $thumb_url ) : ?>
													<img src="<?php echo esc_url( $thumb_url ); ?>" alt="" class="course-thumb-tiny">
												<?php else : ?>
													<div class="course-thumb-fallback">📚</div>
												<?php endif; ?>
												<div class="course-info">
													<?php if ( $course ) : ?>
														<a href="<?php echo esc_url( get_permalink( $course->ID ) ); ?>" target="_blank" class="course-title-link">
															<span class="course-title-text"><?php echo esc_html( $course->post_title ); ?></span>
															<span class="external-icon">↗</span>
														</a>
													<?php else : ?>
														<span class="course-title-text text-muted">Course #<?php echo esc_html( $enr->course_id ); ?></span>
													<?php endif; ?>
												</div>
											</div>
										</td>

										<!-- Gateway -->
										<td class="col-method">
											<?php if ( 'bkash' === $method ) : ?>
												<span class="gateway-badge gw-bkash">
													<span class="gw-dot"></span> bKash
												</span>
											<?php elseif ( 'nagad' === $method ) : ?>
												<span class="gateway-badge gw-nagad">
													<span class="gw-dot"></span> Nagad
												</span>
											<?php elseif ( 'rocket' === $method ) : ?>
												<span class="gateway-badge gw-rocket">
													<span class="gw-dot"></span> Rocket
												</span>
											<?php elseif ( 'woocommerce' === $method ) : ?>
												<span class="gateway-badge gw-wc">
													<span class="gw-dot"></span> WooCommerce
												</span>
											<?php elseif ( 'manual' === $method ) : ?>
												<span class="gateway-badge gw-manual">
													<span class="gw-dot"></span> Manual / Admin
												</span>
											<?php else : ?>
												<span class="gateway-badge gw-free">
													<span class="gw-dot"></span> Free Access
												</span>
											<?php endif; ?>
										</td>

										<!-- Amount -->
										<td class="col-amount">
											<?php if ( (float) $enr->payment_amount > 0 ) : ?>
												<strong class="amount-paid"><?php echo esc_html( $currency . number_format( (float) $enr->payment_amount, 2 ) ); ?></strong>
											<?php else : ?>
												<span class="amount-free"><?php echo esc_html( $currency . '0.00' ); ?></span>
											<?php endif; ?>
										</td>

										<!-- TrxID / Reference -->
										<td class="col-ref">
											<?php if ( ! empty( $enr->payment_trx_id ) || ! empty( $enr->payment_sender_no ) ) : ?>
												<div class="trx-info-box">
													<?php if ( ! empty( $enr->payment_trx_id ) ) : ?>
														<div class="trx-line">
															<span class="trx-tag" title="Click to copy TrxID" onclick="navigator.clipboard.writeText('<?php echo esc_js( $enr->payment_trx_id ); ?>'); alert('TrxID copied: <?php echo esc_js( $enr->payment_trx_id ); ?>');">
																<code><?php echo esc_html( $enr->payment_trx_id ); ?></code>
																<span class="copy-icon">📋</span>
															</span>
														</div>
													<?php endif; ?>
													<?php if ( ! empty( $enr->payment_sender_no ) ) : ?>
														<div class="sender-phone">
															<span class="phone-icon">📞</span> <?php echo esc_html( $enr->payment_sender_no ); ?>
														</div>
													<?php endif; ?>
												</div>
											<?php elseif ( ! empty( $enr->order_id ) ) : ?>
												<?php if ( $edit_order ) : ?>
													<a href="<?php echo esc_url( $edit_order ); ?>" target="_blank" class="wc-order-link" title="Open WooCommerce Order">
														🛒 Order #<?php echo esc_html( $enr->order_id ); ?> ↗
													</a>
												<?php else : ?>
													<span class="wc-order-text">Order #<?php echo esc_html( $enr->order_id ); ?></span>
												<?php endif; ?>
											<?php else : ?>
												<span class="text-muted">—</span>
											<?php endif; ?>
										</td>

										<!-- Status -->
										<td class="col-status">
											<?php if ( 'pending' === $enr->status ) : ?>
												<span class="status-pill status-pending">
													<span class="status-dot dot-pulse"></span> Pending
												</span>
											<?php elseif ( 'enrolled' === $enr->status ) : ?>
												<span class="status-pill status-enrolled">
													<span class="status-dot"></span> Enrolled
												</span>
											<?php else : ?>
												<span class="status-pill status-cancelled">
													<span class="status-dot"></span> Cancelled
												</span>
											<?php endif; ?>
										</td>

										<!-- Date -->
										<td class="col-date">
											<div class="date-cell">
												<span class="date-main"><?php echo esc_html( date_i18n( 'M j, Y', strtotime( $enr->enrolled_at ) ) ); ?></span>
												<span class="date-time"><?php echo esc_html( date_i18n( 'h:i A', strtotime( $enr->enrolled_at ) ) ); ?></span>
											</div>
										</td>

										<!-- Actions -->
										<td class="col-actions" style="text-align: right;">
											<?php if ( 'pending' === $enr->status ) : ?>
												<div class="action-btn-group">
													<button type="button" class="btn-action-approve btn-webtivus-approve" data-id="<?php echo esc_attr( $enr->enrolment_id ); ?>" title="Approve and grant student access">
														✓ Approve
													</button>
													<button type="button" class="btn-action-reject btn-webtivus-reject" data-id="<?php echo esc_attr( $enr->enrolment_id ); ?>" title="Reject payment">
														✕
													</button>
												</div>
											<?php elseif ( 'enrolled' === $enr->status ) : ?>
												<button type="button" class="btn-action-revoke btn-webtivus-reject" data-id="<?php echo esc_attr( $enr->enrolment_id ); ?>" title="Revoke student course access">
													Revoke Access
												</button>
											<?php else : ?>
												<button type="button" class="btn-action-reactivate btn-webtivus-approve" data-id="<?php echo esc_attr( $enr->enrolment_id ); ?>" title="Re-activate student access">
													Re-Activate
												</button>
											<?php endif; ?>
										</td>
									</tr>
								<?php endforeach; ?>
							<?php endif; ?>
						</tbody>
					</table>
				</div>

				<!-- Table Footer Stats -->
				<div class="webtivus-table-footer">
					<span class="footer-count">Showing <strong><?php echo esc_html( count( $enrolments ) ); ?></strong> of <strong><?php echo esc_html( $total_count ); ?></strong> total records</span>
					<span class="footer-hint">💡 Tip: Click on any TrxID to copy it directly to your clipboard.</span>
				</div>
			</div>
		</div>

		<!-- Modern Manual Enroll Student Modal -->
		<div id="webtivus-manual-enroll-modal" class="webtivus-admin-modal-overlay" style="display:none;">
			<div class="webtivus-admin-modal-box">
				<div class="modal-header">
					<div class="modal-header-icon">🎓</div>
					<div class="modal-header-text">
						<h3>Manual Student Enrollment</h3>
						<p>Grant instant, complimentary course access to any registered student.</p>
					</div>
					<button type="button" class="modal-close-icon" id="btn-close-manual-enroll">&times;</button>
				</div>

				<form id="webtivus-manual-enroll-form" class="modal-body">
					<div class="modal-form-group">
						<label for="manual-student-id">Select Student <span class="req">*</span></label>
						<select id="manual-student-id" required class="modal-select">
							<option value="">-- Choose Registered Student --</option>
							<?php foreach ( $all_users as $u ) : ?>
								<option value="<?php echo esc_attr( $u->ID ); ?>">
									<?php echo esc_html( $u->display_name . ' (' . $u->user_email . ')' ); ?>
								</option>
							<?php endforeach; ?>
						</select>
					</div>

					<div class="modal-form-group">
						<label for="manual-course-id">Select Course <span class="req">*</span></label>
						<select id="manual-course-id" required class="modal-select">
							<option value="">-- Choose Target Course --</option>
							<?php foreach ( $all_courses as $c ) : ?>
								<option value="<?php echo esc_attr( $c->ID ); ?>">
									<?php echo esc_html( $c->post_title ); ?>
								</option>
							<?php endforeach; ?>
						</select>
					</div>

					<div class="modal-actions">
						<button type="button" class="btn-modal-cancel" id="btn-close-manual-enroll-btn">Cancel</button>
						<button type="submit" class="btn-modal-submit" id="btn-submit-manual-enroll">Grant Access &amp; Enroll →</button>
					</div>
					<div id="manual-enroll-msg" class="modal-status-msg"></div>
				</form>
			</div>
		</div>
		<?php
	}

	/**
	 * AJAX: Approve an enrolment (grant active access & record earnings)
	 */
	public static function ajax_approve_enrolment() {
		check_ajax_referer( 'webtivus_admin_nonce', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) && ! current_user_can( 'manage_webtivus_lms' ) ) {
			wp_send_json_error( array( 'message' => 'Permission denied' ) );
		}

		$enrolment_id = isset( $_POST['enrolment_id'] ) ? absint( $_POST['enrolment_id'] ) : 0;
		if ( ! $enrolment_id ) {
			wp_send_json_error( array( 'message' => 'Invalid enrolment ID' ) );
		}

		global $wpdb;
		$table_enrolments = $wpdb->prefix . 'webtivus_enrolments';

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom LMS table query
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM %i WHERE enrolment_id = %d", $table_enrolments, $enrolment_id ) );
		if ( ! $row ) {
			wp_send_json_error( array( 'message' => 'Enrolment not found' ) );
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom LMS table update
		$wpdb->update(
			$table_enrolments,
			array(
				'status'      => 'enrolled',
				'enrolled_at' => current_time( 'mysql' ),
			),
			array( 'enrolment_id' => $enrolment_id ),
			array( '%s', '%s' ),
			array( '%d' )
		);

		// Record instructor earnings if paid
		if ( (float) $row->payment_amount > 0 ) {
			Webtivus_LMS_Multi_Instructor::record_course_earning( $row->course_id, $row->order_id ?: 0, (float) $row->payment_amount );
		}

		wp_send_json_success( array(
			'message'      => '✓ Enrolment approved and access unlocked!',
			'enrolment_id' => $enrolment_id,
		) );
	}

	/**
	 * AJAX: Reject/Revoke an enrolment
	 */
	public static function ajax_reject_enrolment() {
		check_ajax_referer( 'webtivus_admin_nonce', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) && ! current_user_can( 'manage_webtivus_lms' ) ) {
			wp_send_json_error( array( 'message' => 'Permission denied' ) );
		}

		$enrolment_id = isset( $_POST['enrolment_id'] ) ? absint( $_POST['enrolment_id'] ) : 0;
		if ( ! $enrolment_id ) {
			wp_send_json_error( array( 'message' => 'Invalid enrolment ID' ) );
		}

		global $wpdb;
		$table_enrolments = $wpdb->prefix . 'webtivus_enrolments';

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom LMS table update
		$wpdb->update(
			$table_enrolments,
			array( 'status' => 'cancelled' ),
			array( 'enrolment_id' => $enrolment_id ),
			array( '%s' ),
			array( '%d' )
		);

		wp_send_json_success( array(
			'message'      => 'Enrolment cancelled / access revoked.',
			'enrolment_id' => $enrolment_id,
		) );
	}

	/**
	 * AJAX: Manually enroll student into course
	 */
	public static function ajax_manual_enroll() {
		check_ajax_referer( 'webtivus_admin_nonce', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) && ! current_user_can( 'manage_webtivus_lms' ) ) {
			wp_send_json_error( array( 'message' => 'Permission denied' ) );
		}

		$user_id   = isset( $_POST['user_id'] ) ? absint( $_POST['user_id'] ) : 0;
		$course_id = isset( $_POST['course_id'] ) ? absint( $_POST['course_id'] ) : 0;

		if ( ! $user_id || ! $course_id ) {
			wp_send_json_error( array( 'message' => 'Please select both student and course.' ) );
		}

		global $wpdb;
		$table_enrolments = $wpdb->prefix . 'webtivus_enrolments';

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom LMS table query
		$existing = $wpdb->get_var( $wpdb->prepare(
			"SELECT enrolment_id FROM %i WHERE user_id = %d AND course_id = %d",
			$table_enrolments,
			$user_id,
			$course_id
		) );

		if ( $existing ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom LMS table update
		$wpdb->update(
				$table_enrolments,
				array(
					'status'         => 'enrolled',
					'payment_method' => 'manual',
					'enrolled_at'    => current_time( 'mysql' ),
				),
				array( 'enrolment_id' => $existing ),
				array( '%s', '%s', '%s' ),
				array( '%d' )
			);
		} else {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom LMS table query
			$wpdb->insert(
				$table_enrolments,
				array(
					'user_id'        => $user_id,
					'course_id'      => $course_id,
					'status'         => 'enrolled',
					'payment_method' => 'manual',
					'payment_amount' => 0.00,
					'enrolled_at'    => current_time( 'mysql' ),
				),
				array( '%d', '%d', '%s', '%s', '%f', '%s' )
			);
		}

		wp_send_json_success( array( 'message' => '✓ Student enrolled successfully!' ) );
	}

	/**
	 * AJAX: Approve and Mark Withdrawal as Paid
	 */
	public static function ajax_approve_withdrawal() {
		check_ajax_referer( 'webtivus_admin_nonce', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) && ! current_user_can( 'manage_webtivus_lms' ) ) {
			wp_send_json_error( array( 'message' => 'Permission denied' ) );
		}

		$withdrawal_id = isset( $_POST['withdrawal_id'] ) ? absint( $_POST['withdrawal_id'] ) : 0;
		if ( ! $withdrawal_id ) {
			wp_send_json_error( array( 'message' => 'Invalid withdrawal ID' ) );
		}

		global $wpdb;
		$table_withdrawals = $wpdb->prefix . 'webtivus_withdrawals';

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom LMS table update
		$wpdb->update(
			$table_withdrawals,
			array(
				'status'     => 'approved',
				'updated_at' => current_time( 'mysql' ),
			),
			array( 'withdrawal_id' => $withdrawal_id ),
			array( '%s', '%s' ),
			array( '%d' )
		);

		wp_send_json_success( array(
			'message'       => '✓ Withdrawal marked as Paid & Approved successfully!',
			'withdrawal_id' => $withdrawal_id,
		) );
	}

	/**
	 * AJAX: Reject Withdrawal Request
	 */
	public static function ajax_reject_withdrawal() {
		check_ajax_referer( 'webtivus_admin_nonce', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) && ! current_user_can( 'manage_webtivus_lms' ) ) {
			wp_send_json_error( array( 'message' => 'Permission denied' ) );
		}

		$withdrawal_id = isset( $_POST['withdrawal_id'] ) ? absint( $_POST['withdrawal_id'] ) : 0;
		$note          = isset( $_POST['note'] ) ? sanitize_text_field( wp_unslash( $_POST['note'] ) ) : 'Request rejected by administrator';

		if ( ! $withdrawal_id ) {
			wp_send_json_error( array( 'message' => 'Invalid withdrawal ID' ) );
		}

		global $wpdb;
		$table_withdrawals = $wpdb->prefix . 'webtivus_withdrawals';

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom LMS table update
		$wpdb->update(
			$table_withdrawals,
			array(
				'status'        => 'rejected',
				'response_note' => $note,
				'updated_at'    => current_time( 'mysql' ),
			),
			array( 'withdrawal_id' => $withdrawal_id ),
			array( '%s', '%s', '%s' ),
			array( '%d' )
		);

		wp_send_json_success( array(
			'message'       => 'Withdrawal request rejected. Requested funds have been restored to instructor available balance.',
			'withdrawal_id' => $withdrawal_id,
		) );
	}

	/**
	 * Modern SaaS Instructor Withdrawals Management Dashboard
	 */
	public static function render_withdrawals_page() {
		global $wpdb;
		$table_withdrawals = $wpdb->prefix . 'webtivus_withdrawals';
		$table_earnings    = $wpdb->prefix . 'webtivus_earnings';
		$currency         = class_exists( 'WooCommerce' ) && function_exists( 'get_woocommerce_currency_symbol' ) ? get_woocommerce_currency_symbol() : get_option( 'webtivus_currency_symbol', '$' );
		$commission_rate  = get_option( 'webtivus_instructor_commission_rate', '70' );

		// Filter parameters
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only filter parameters in admin table.
		$status_filter = isset( $_GET['status'] ) ? sanitize_text_field( wp_unslash( $_GET['status'] ) ) : 'all';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only filter parameters in admin table.
		$search_query  = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only filter parameters in admin table.
		$method_filter = isset( $_GET['method'] ) ? sanitize_text_field( wp_unslash( $_GET['method'] ) ) : 'all';

		// KPI Statistics
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom LMS table query
		$total_paid = (float) $wpdb->get_var( $wpdb->prepare( "SELECT SUM(amount) FROM %i WHERE status = %s", $table_withdrawals, 'approved' ) );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom LMS table query
		$pending_stats = $wpdb->get_row( $wpdb->prepare( "SELECT SUM(amount) as pending_sum, COUNT(*) as pending_count FROM %i WHERE status = %s", $table_withdrawals, 'pending' ) );
		$pending_sum   = (float) ( $pending_stats->pending_sum ?? 0 );
		$pending_count = (int) ( $pending_stats->pending_count ?? 0 );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom LMS table query
		$platform_earnings  = (float) $wpdb->get_var( $wpdb->prepare( "SELECT SUM(admin_amount) FROM %i", $table_earnings ) );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom LMS table query
		$active_instructors = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(DISTINCT user_id) FROM %i", $table_earnings ) );

		// Tab Counts
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom LMS table query
		$total_count    = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i", $table_withdrawals ) );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom LMS table query
		$approved_count = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i WHERE status = %s", $table_withdrawals, 'approved' ) );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom LMS table query
		$rejected_count = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i WHERE status = %s", $table_withdrawals, 'rejected' ) );

		// Build dynamic query
		$where_clauses = array( '1=1' );
		$query_params  = array();

		if ( 'all' !== $status_filter && in_array( $status_filter, array( 'pending', 'approved', 'rejected' ), true ) ) {
			$where_clauses[] = 'w.status = %s';
			$query_params[]  = $status_filter;
		}

		if ( 'all' !== $method_filter && ! empty( $method_filter ) ) {
			$where_clauses[] = 'w.method = %s';
			$query_params[]  = $method_filter;
		}

		if ( ! empty( $search_query ) ) {
			$where_clauses[] = '(w.account_details LIKE %s OR u.display_name LIKE %s OR u.user_email LIKE %s)';
			$like = '%' . $wpdb->esc_like( $search_query ) . '%';
			$query_params[] = $like;
			$query_params[] = $like;
			$query_params[] = $like;
		}

		$where_sql = implode( ' AND ', $where_clauses );
		$sql = "SELECT w.*, u.display_name, u.user_email 
				FROM {$table_withdrawals} w 
				LEFT JOIN {$wpdb->users} u ON w.user_id = u.ID 
				WHERE {$where_sql} 
				ORDER BY FIELD(w.status, 'pending') DESC, w.created_at DESC 
				LIMIT 100";

		if ( ! empty( $query_params ) ) {
			// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Dynamic query with prepared placeholders.
			$withdrawals = $wpdb->get_results( $wpdb->prepare( $sql, $query_params ) );
		} else {
			// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Query contains no user input.
			$withdrawals = $wpdb->get_results( $sql );
		}
		?>
		<div class="wrap webtivus-enrolments-wrap webtivus-withdrawals-wrap">

			<!-- Top Page Header -->
			<div class="webtivus-page-header">
				<div>
					<div class="webtivus-badge-eyebrow">
						<span class="dot-live"></span> REVENUE DISTRIBUTION &amp; PAYOUTS
					</div>
					<h1 class="webtivus-dashboard-title">💸 Instructor Withdrawals</h1>
					<p class="webtivus-dashboard-desc">
						Manage marketplace instructor earnings, verify destination account details (bKash, Nagad, Bank), and disburse payouts with real-time status updates.
					</p>
				</div>
				<div class="webtivus-header-actions">
					<button type="button" class="webtivus-btn-secondary" id="btn-export-withdrawals-csv">
						📥 Export Payouts CSV
					</button>
				</div>
			</div>

			<!-- Pending Requests Alert Banner -->
			<?php if ( $pending_count > 0 ) : ?>
				<div class="webtivus-alert-banner">
					<div style="display:flex; align-items:center; gap:10px;">
						<span style="font-size:20px;">⚡</span>
						<div>
							<strong style="color:#b45309; font-size:13.5px;">Attention Required:</strong>
							<span style="color:#78350f; font-size:13px; margin-left:4px;">
								You have <strong><?php echo esc_html( $pending_count ); ?></strong> pending payout request<?php echo $pending_count > 1 ? 's' : ''; ?> totaling <strong><?php echo esc_html( $currency . number_format( $pending_sum, 2 ) ); ?></strong> waiting for disbursement.
							</span>
						</div>
					</div>
					<a href="<?php echo esc_url( admin_url( 'edit.php?post_type=webtivus_course&page=webtivus-withdrawals&status=pending' ) ); ?>" class="button button-small" style="background:#f59e0b; color:#fff; border:none; font-weight:700; border-radius:5px;">Review Pending Requests →</a>
				</div>
			<?php endif; ?>

			<!-- KPI Summary Analytics Cards -->
			<div class="webtivus-kpi-grid">
				<div class="webtivus-kpi-card">
					<div class="kpi-icon-wrap icon-green">
						<span>💰</span>
					</div>
					<div class="kpi-body">
						<span class="kpi-label">Total Paid Out</span>
						<span class="kpi-value"><?php echo esc_html( $currency . number_format( $total_paid, 2 ) ); ?></span>
						<span class="kpi-meta"><?php echo esc_html( $approved_count ); ?> completed disbursements</span>
					</div>
				</div>

				<div class="webtivus-kpi-card <?php echo $pending_count > 0 ? 'alert-pending' : ''; ?>">
					<div class="kpi-icon-wrap icon-amber">
						<span>⏳</span>
					</div>
					<div class="kpi-body">
						<span class="kpi-label">Pending Payouts</span>
						<span class="kpi-value"><?php echo esc_html( $currency . number_format( $pending_sum, 2 ) ); ?></span>
						<span class="kpi-meta"><?php echo esc_html( $pending_count ); ?> requests pending approval</span>
					</div>
				</div>

				<div class="webtivus-kpi-card">
					<div class="kpi-icon-wrap icon-blue">
						<span>🏢</span>
					</div>
					<div class="kpi-body">
						<span class="kpi-label">Platform Share Earned</span>
						<span class="kpi-value"><?php echo esc_html( $currency . number_format( $platform_earnings, 2 ) ); ?></span>
						<span class="kpi-meta"><?php echo esc_html( 100 - (int) $commission_rate ); ?>% net platform retention</span>
					</div>
				</div>

				<div class="webtivus-kpi-card">
					<div class="kpi-icon-wrap icon-purple">
						<span>👨‍🏫</span>
					</div>
					<div class="kpi-body">
						<span class="kpi-label">Active Instructors</span>
						<span class="kpi-value"><?php echo esc_html( $active_instructors ); ?></span>
						<span class="kpi-meta">Earning instructors in pool</span>
					</div>
				</div>
			</div>

			<!-- Filter Bar & Search -->
			<div class="webtivus-filter-bar">
				<div class="webtivus-status-pills">
					<a href="<?php echo esc_url( admin_url( 'edit.php?post_type=webtivus_course&page=webtivus-withdrawals&status=all' ) ); ?>" class="webtivus-pill-item <?php echo ( 'all' === $status_filter ) ? 'active' : ''; ?>">
						All Requests <span class="pill-badge"><?php echo esc_html( $total_count ); ?></span>
					</a>
					<a href="<?php echo esc_url( admin_url( 'edit.php?post_type=webtivus_course&page=webtivus-withdrawals&status=pending' ) ); ?>" class="webtivus-pill-item <?php echo ( 'pending' === $status_filter ) ? 'active' : ''; ?> <?php echo $pending_count > 0 ? 'has-badge-alert' : ''; ?>">
						⏳ Pending <span class="pill-badge badge-amber"><?php echo esc_html( $pending_count ); ?></span>
					</a>
					<a href="<?php echo esc_url( admin_url( 'edit.php?post_type=webtivus_course&page=webtivus-withdrawals&status=approved' ) ); ?>" class="webtivus-pill-item <?php echo ( 'approved' === $status_filter ) ? 'active' : ''; ?>">
						✓ Paid / Approved <span class="pill-badge badge-green"><?php echo esc_html( $approved_count ); ?></span>
					</a>
					<a href="<?php echo esc_url( admin_url( 'edit.php?post_type=webtivus_course&page=webtivus-withdrawals&status=rejected' ) ); ?>" class="webtivus-pill-item <?php echo ( 'rejected' === $status_filter ) ? 'active' : ''; ?>">
						✕ Rejected <span class="pill-badge badge-muted"><?php echo esc_html( $rejected_count ); ?></span>
					</a>
				</div>

				<form method="get" action="<?php echo esc_url( admin_url( 'edit.php' ) ); ?>" class="webtivus-filters-form">
					<input type="hidden" name="post_type" value="webtivus_course" />
					<input type="hidden" name="page" value="webtivus-withdrawals" />
					<?php if ( 'all' !== $status_filter ) : ?>
						<input type="hidden" name="status" value="<?php echo esc_attr( $status_filter ); ?>" />
					<?php endif; ?>

					<div class="filter-inputs-row">
						<select name="method" class="webtivus-select-filter">
							<option value="all">💳 All Payout Methods</option>
							<option value="bkash" <?php selected( $method_filter, 'bkash' ); ?>>bKash</option>
							<option value="nagad" <?php selected( $method_filter, 'nagad' ); ?>>Nagad</option>
							<option value="rocket" <?php selected( $method_filter, 'rocket' ); ?>>Rocket</option>
							<option value="bank_transfer" <?php selected( $method_filter, 'bank_transfer' ); ?>>Bank Transfer</option>
							<option value="paypal" <?php selected( $method_filter, 'paypal' ); ?>>PayPal</option>
							<option value="stripe" <?php selected( $method_filter, 'stripe' ); ?>>Stripe Connect</option>
						</select>

						<div class="webtivus-search-wrap">
							<span class="search-icon">🔍</span>
							<input type="search" name="s" id="webtivus-withdrawal-search" class="webtivus-search-input" value="<?php echo esc_attr( $search_query ); ?>" placeholder="Search instructor, details..." autocomplete="off" />
						</div>

						<button type="submit" class="webtivus-btn-filter">Filter</button>

						<?php if ( 'all' !== $status_filter || ! empty( $search_query ) || 'all' !== $method_filter ) : ?>
							<a href="<?php echo esc_url( admin_url( 'edit.php?post_type=webtivus_course&page=webtivus-withdrawals' ) ); ?>" class="webtivus-btn-reset">Reset</a>
						<?php endif; ?>
					</div>
				</form>
			</div>

			<!-- Modern Data Table -->
			<div class="webtivus-table-card">
				<div class="table-responsive-container">
					<table class="webtivus-modern-table" id="webtivus-withdrawals-table">
						<thead>
							<tr>
								<th style="width:70px;">ID</th>
								<th style="width:230px;">Instructor</th>
								<th style="width:120px;">Amount</th>
								<th style="width:140px;">Payout Method</th>
								<th style="min-width:240px;">Destination &amp; Account Details</th>
								<th style="width:140px;">Status</th>
								<th style="width:150px;">Requested Date</th>
								<th style="width:170px; text-align:right;">Actions</th>
							</tr>
						</thead>
						<tbody>
							<?php if ( empty( $withdrawals ) ) : ?>
								<tr class="no-records-row">
									<td colspan="8" style="text-align:center; padding: 45px 20px;">
										<div style="max-width:380px; margin:0 auto;">
											<div style="font-size:36px; margin-bottom:12px;">💸</div>
											<h3 style="margin:0 0 6px; font-size:16px; font-weight:700; color:#0f172a;">No Withdrawal Requests Found</h3>
											<p style="margin:0; font-size:13px; color:#64748b; line-height:1.5;">
												When instructors submit payout requests from their frontend dashboard, they will appear here for verification and approval.
											</p>
										</div>
									</td>
								</tr>
							<?php else : ?>
								<?php
								foreach ( $withdrawals as $w ) :
									$user_id   = absint( $w->user_id );
									$disp_name = ! empty( $w->display_name ) ? $w->display_name : 'Instructor #' . $user_id;
									$email     = ! empty( $w->user_email ) ? $w->user_email : '';
									$method    = strtolower( trim( $w->method ) );
									$status    = strtolower( trim( $w->status ) );

									// Calculate instructor total lifetime earnings
									// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom LMS table query
									$lifetime_earned = (float) $wpdb->get_var( $wpdb->prepare(
										"SELECT SUM(instructor_amount) FROM %i WHERE user_id = %d",
										$table_earnings,
										$user_id
									) );
								?>
									<tr id="withdrawal-row-<?php echo esc_attr( $w->withdrawal_id ); ?>" class="withdrawal-row status-is-<?php echo esc_attr( $status ); ?>">
										<!-- ID -->
										<td class="col-id">
											<span class="badge-id">#<?php echo esc_html( $w->withdrawal_id ); ?></span>
										</td>

										<!-- Instructor Profile -->
										<td class="col-instructor">
											<div class="student-profile-cell">
												<div class="student-avatar-ring">
													<?php echo get_avatar( $user_id, 38, '', esc_attr( $disp_name ), array( 'class' => 'student-avatar' ) ); ?>
												</div>
												<div>
													<a href="<?php echo esc_url( get_edit_user_link( $user_id ) ); ?>" class="student-name">
														<?php echo esc_html( $disp_name ); ?>
													</a>
													<?php if ( $email ) : ?>
														<span class="student-email" title="<?php echo esc_attr( $email ); ?>">
															<?php echo esc_html( $email ); ?>
														</span>
													<?php endif; ?>
													<span style="font-size:11px; color:#10b981; font-weight:600; display:block; margin-top:2px;">
														Earned: <?php echo esc_html( $currency . number_format( $lifetime_earned, 2 ) ); ?>
													</span>
												</div>
											</div>
										</td>

										<!-- Amount -->
										<td class="col-amount">
											<strong class="amount-paid" style="font-size:14px; color:#0f172a;">
												<?php echo esc_html( $currency . number_format( (float) $w->amount, 2 ) ); ?>
											</strong>
										</td>

										<!-- Payout Method -->
										<td class="col-method">
											<?php if ( 'bkash' === $method ) : ?>
												<span class="gateway-badge gw-bkash">
													<span class="gw-dot"></span> bKash
												</span>
											<?php elseif ( 'nagad' === $method ) : ?>
												<span class="gateway-badge gw-nagad">
													<span class="gw-dot"></span> Nagad
												</span>
											<?php elseif ( 'rocket' === $method ) : ?>
												<span class="gateway-badge gw-rocket">
													<span class="gw-dot"></span> Rocket
												</span>
											<?php elseif ( 'bank_transfer' === $method || 'bank' === $method ) : ?>
												<span class="gateway-badge gw-bank">
													<span class="gw-dot"></span> Bank Transfer
												</span>
											<?php elseif ( 'paypal' === $method ) : ?>
												<span class="gateway-badge gw-paypal">
													<span class="gw-dot"></span> PayPal
												</span>
											<?php elseif ( 'stripe' === $method ) : ?>
												<span class="gateway-badge gw-stripe">
													<span class="gw-dot"></span> Stripe
												</span>
											<?php else : ?>
												<span class="gateway-badge gw-manual">
													<span class="gw-dot"></span> <?php echo esc_html( ucfirst( $method ) ); ?>
												</span>
											<?php endif; ?>
										</td>

										<!-- Account Details -->
										<td class="col-account">
											<div class="account-details-box">
												<div class="account-text-wrap">
													<code><?php echo nl2br( esc_html( $w->account_details ) ); ?></code>
												</div>
												<button type="button" class="btn-copy-account" data-text="<?php echo esc_attr( $w->account_details ); ?>" title="Copy Account Details">
													📋 Copy
												</button>
											</div>
											<?php if ( ! empty( $w->response_note ) ) : ?>
												<div style="font-size:11.5px; color:#64748b; margin-top:4px; font-style:italic;">
													Note: <?php echo esc_html( $w->response_note ); ?>
												</div>
											<?php endif; ?>
										</td>

										<!-- Status -->
										<td class="col-status">
											<?php if ( 'pending' === $status ) : ?>
												<span class="badge-status-pill pill-status-pending">
													<span class="status-pulse-dot"></span> Pending Payout
												</span>
											<?php elseif ( 'approved' === $status ) : ?>
												<span class="badge-status-pill pill-status-active">
													✓ Paid &amp; Approved
												</span>
											<?php elseif ( 'rejected' === $status ) : ?>
												<span class="badge-status-pill pill-status-cancelled">
													✕ Rejected
												</span>
											<?php else : ?>
												<span class="badge-status-pill pill-status-cancelled">
													<?php echo esc_html( ucfirst( $status ) ); ?>
												</span>
											<?php endif; ?>
										</td>

										<!-- Date -->
										<td class="col-date">
											<div style="font-size:12.5px; font-weight:600; color:#1e293b;">
												<?php echo esc_html( date_i18n( 'M j, Y', strtotime( $w->created_at ) ) ); ?>
											</div>
											<div style="font-size:11px; color:#94a3b8; margin-top:2px;">
												<?php echo esc_html( date_i18n( 'h:i A', strtotime( $w->created_at ) ) ); ?>
											</div>
										</td>

										<!-- Actions -->
										<td class="col-actions" style="text-align:right;">
											<?php if ( 'pending' === $status ) : ?>
												<div class="action-btn-group" style="justify-content: flex-end;">
													<button type="button" class="webtivus-btn-action-primary btn-webtivus-approve-withdrawal" data-id="<?php echo esc_attr( $w->withdrawal_id ); ?>" title="Mark as Paid">
														✓ Mark Paid
													</button>
													<button type="button" class="webtivus-btn-action-danger btn-webtivus-reject-withdrawal" data-id="<?php echo esc_attr( $w->withdrawal_id ); ?>" title="Reject Request">
														✕
													</button>
												</div>
											<?php elseif ( 'approved' === $status ) : ?>
												<span class="status-finalized-tag" style="color:#10b981; font-weight:700; font-size:12px;">
													✓ Paid
												</span>
											<?php elseif ( 'rejected' === $status ) : ?>
												<span class="status-finalized-tag" style="color:#ef4444; font-weight:600; font-size:12px;">
													✕ Rejected
												</span>
											<?php endif; ?>
										</td>
									</tr>
								<?php endforeach; ?>
							<?php endif; ?>
						</tbody>
					</table>
				</div>
			</div>

		</div>
		<?php
	}

	/**
	 * Ajax: Approve Instructor Application (Task 6.1)
	 */
	public static function ajax_approve_instructor_app() {
		check_ajax_referer( 'webtivus_admin_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Unauthorized access.', 'webtivus-lms' ) ) );
		}

		$user_id = isset( $_POST['user_id'] ) ? absint( $_POST['user_id'] ) : 0;
		if ( ! $user_id ) {
			wp_send_json_error( array( 'message' => __( 'Invalid user ID.', 'webtivus-lms' ) ) );
		}

		$user = get_userdata( $user_id );
		if ( ! $user ) {
			wp_send_json_error( array( 'message' => __( 'User not found.', 'webtivus-lms' ) ) );
		}

		$user->set_role( 'webtivus_instructor' );
		delete_user_meta( $user_id, '_webtivus_instructor_application' );
		update_user_meta( $user_id, '_webtivus_instructor_approved_at', current_time( 'mysql' ) );

		wp_send_json_success( array( 'message' => __( 'Instructor approved successfully!', 'webtivus-lms' ) ) );
	}

	/**
	 * Ajax: Reject Instructor Application (Task 6.1)
	 */
	public static function ajax_reject_instructor_app() {
		check_ajax_referer( 'webtivus_admin_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Unauthorized access.', 'webtivus-lms' ) ) );
		}

		$user_id = isset( $_POST['user_id'] ) ? absint( $_POST['user_id'] ) : 0;
		if ( ! $user_id ) {
			wp_send_json_error( array( 'message' => __( 'Invalid user ID.', 'webtivus-lms' ) ) );
		}

		delete_user_meta( $user_id, '_webtivus_instructor_application' );
		update_user_meta( $user_id, '_webtivus_instructor_rejected_at', current_time( 'mysql' ) );

		wp_send_json_success( array( 'message' => __( 'Instructor application rejected.', 'webtivus-lms' ) ) );
	}

	/**
	 * Render Instructor Applications & Directory Page (Task 6.1)
	 */
	public static function render_instructors_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'webtivus-lms' ) );
		}

		// phpcs:disable WordPress.DB.SlowDBQuery.slow_db_query_meta_key, WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- small batch lookup for pending applications.
		$pending_users = get_users(
			array(
				'meta_key'   => '_webtivus_instructor_application',
				'meta_value' => 'pending',
				'number'     => 100,
			)
		);
		// phpcs:enable WordPress.DB.SlowDBQuery.slow_db_query_meta_key, WordPress.DB.SlowDBQuery.slow_db_query_meta_value

		$active_instructors = get_users(
			array(
				'role'   => 'webtivus_instructor',
				'number' => 100,
			)
		);
		?>
		<div class="wrap webtivus-admin-wrap" style="max-width:1200px; margin-top:20px;">
			<div class="webtivus-header-flex" style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px;">
				<h1 style="font-size:24px; font-weight:700; color:#0f172a; margin:0;">
					🎓 <?php esc_html_e( 'Instructor Applications & Directory', 'webtivus-lms' ); ?>
				</h1>
			</div>

			<!-- Stats Row -->
			<div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(220px, 1fr)); gap:16px; margin-bottom:24px;">
				<div style="background:#ffffff; border:1px solid #e2e8f0; border-radius:10px; padding:18px;">
					<div style="color:#64748b; font-size:13px; font-weight:600; text-transform:uppercase;">
						<?php esc_html_e( 'Pending Review', 'webtivus-lms' ); ?>
					</div>
					<div style="font-size:28px; font-weight:800; color:#f59e0b; margin-top:4px;">
						<?php echo esc_html( count( $pending_users ) ); ?>
					</div>
				</div>
				<div style="background:#ffffff; border:1px solid #e2e8f0; border-radius:10px; padding:18px;">
					<div style="color:#64748b; font-size:13px; font-weight:600; text-transform:uppercase;">
						<?php esc_html_e( 'Active Instructors', 'webtivus-lms' ); ?>
					</div>
					<div style="font-size:28px; font-weight:800; color:#10b981; margin-top:4px;">
						<?php echo esc_html( count( $active_instructors ) ); ?>
					</div>
				</div>
			</div>

			<!-- Pending Applications Table -->
			<div style="background:#ffffff; border:1px solid #e2e8f0; border-radius:10px; padding:20px; margin-bottom:30px;">
				<h2 style="font-size:18px; font-weight:700; color:#0f172a; margin-top:0; margin-bottom:15px;">
					⏳ <?php esc_html_e( 'Pending Applications Requiring Approval', 'webtivus-lms' ); ?>
				</h2>
				<?php if ( empty( $pending_users ) ) : ?>
					<p style="color:#64748b; margin:0; padding:15px; background:#f8fafc; border-radius:6px;">
						<?php esc_html_e( 'No pending instructor applications found. All applicants have been reviewed.', 'webtivus-lms' ); ?>
					</p>
				<?php else : ?>
					<table class="wp-list-table widefat fixed striped">
						<thead>
							<tr>
								<th style="width:50px;"></th>
								<th><?php esc_html_e( 'Applicant', 'webtivus-lms' ); ?></th>
								<th><?php esc_html_e( 'Email', 'webtivus-lms' ); ?></th>
								<th><?php esc_html_e( 'Registered', 'webtivus-lms' ); ?></th>
								<th style="width:200px; text-align:right;"><?php esc_html_e( 'Actions', 'webtivus-lms' ); ?></th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ( $pending_users as $u ) : ?>
								<tr>
									<td><?php echo get_avatar( $u->ID, 36 ); ?></td>
									<td>
										<strong><?php echo esc_html( $u->display_name ?: $u->user_login ); ?></strong>
										<div style="font-size:12px; color:#64748b;">@<?php echo esc_html( $u->user_login ); ?></div>
									</td>
									<td><a href="mailto:<?php echo esc_attr( $u->user_email ); ?>"><?php echo esc_html( $u->user_email ); ?></a></td>
									<td><?php echo esc_html( date_i18n( 'M j, Y', strtotime( $u->user_registered ) ) ); ?></td>
									<td style="text-align:right;">
										<button type="button" class="button button-primary btn-approve-instructor" data-user-id="<?php echo esc_attr( $u->ID ); ?>">
											✓ <?php esc_html_e( 'Approve', 'webtivus-lms' ); ?>
										</button>
										<button type="button" class="button button-link-delete btn-reject-instructor" data-user-id="<?php echo esc_attr( $u->ID ); ?>" style="margin-left:8px;">
											✕ <?php esc_html_e( 'Reject', 'webtivus-lms' ); ?>
										</button>
									</td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				<?php endif; ?>
			</div>

			<!-- Active Instructors Table -->
			<div style="background:#ffffff; border:1px solid #e2e8f0; border-radius:10px; padding:20px;">
				<h2 style="font-size:18px; font-weight:700; color:#0f172a; margin-top:0; margin-bottom:15px;">
					👨‍🏫 <?php esc_html_e( 'Active Certified Instructors', 'webtivus-lms' ); ?>
				</h2>
				<?php if ( empty( $active_instructors ) ) : ?>
					<p style="color:#64748b; margin:0; padding:15px; background:#f8fafc; border-radius:6px;">
						<?php esc_html_e( 'No active instructors found.', 'webtivus-lms' ); ?>
					</p>
				<?php else : ?>
					<table class="wp-list-table widefat fixed striped">
						<thead>
							<tr>
								<th style="width:50px;"></th>
								<th><?php esc_html_e( 'Instructor Name', 'webtivus-lms' ); ?></th>
								<th><?php esc_html_e( 'Email', 'webtivus-lms' ); ?></th>
								<th><?php esc_html_e( 'Authored Courses', 'webtivus-lms' ); ?></th>
								<th><?php esc_html_e( 'Member Since', 'webtivus-lms' ); ?></th>
								<th style="text-align:right;"><?php esc_html_e( 'User Profile', 'webtivus-lms' ); ?></th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ( $active_instructors as $u ) :
								$courses_count = count_user_posts( $u->ID, 'webtivus_course' );
							?>
								<tr>
									<td><?php echo get_avatar( $u->ID, 36 ); ?></td>
									<td>
										<strong><?php echo esc_html( $u->display_name ?: $u->user_login ); ?></strong>
										<div style="font-size:12px; color:#64748b;">@<?php echo esc_html( $u->user_login ); ?></div>
									</td>
									<td><a href="mailto:<?php echo esc_attr( $u->user_email ); ?>"><?php echo esc_html( $u->user_email ); ?></a></td>
									<td><strong><?php echo esc_html( $courses_count ); ?></strong> <?php esc_html_e( 'courses', 'webtivus-lms' ); ?></td>
									<td><?php echo esc_html( date_i18n( 'M j, Y', strtotime( $u->user_registered ) ) ); ?></td>
									<td style="text-align:right;">
										<a href="<?php echo esc_url( get_edit_user_link( $u->ID ) ); ?>" class="button button-secondary">
											<?php esc_html_e( 'Edit User', 'webtivus-lms' ); ?>
										</a>
									</td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				<?php endif; ?>
			</div>
		</div>
		<?php
	}
}

// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.SlowDBQuery.slow_db_query_meta_key, WordPress.DB.SlowDBQuery.slow_db_query_meta_value
