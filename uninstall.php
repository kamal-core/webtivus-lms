<?php
/**
 * Fired when the plugin is deleted (H-BUG-1 Clean Uninstall)
 *
 * @package WebtivusLMS
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/**
 * Perform complete cleanup upon plugin uninstall.
 */
function webtivus_uninstall_plugin() {
	if ( 'yes' !== get_option( 'webtivus_delete_data_on_uninstall', 'no' ) ) {
		return;
	}

	global $wpdb;

	// 1. Drop all 10 LMS custom tables
	$webtivus_tables = array(
		$wpdb->prefix . 'webtivus_topics',
		$wpdb->prefix . 'webtivus_enrolments',
		$wpdb->prefix . 'webtivus_progress',
		$wpdb->prefix . 'webtivus_quiz_attempts',
		$wpdb->prefix . 'webtivus_quiz_answers',
		$wpdb->prefix . 'webtivus_assignment_submissions',
		$wpdb->prefix . 'webtivus_earnings',
		$wpdb->prefix . 'webtivus_withdrawals',
		$wpdb->prefix . 'webtivus_qa',
		$wpdb->prefix . 'webtivus_issued_certificates',
	);

	foreach ( $webtivus_tables as $webtivus_table ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table prefix with hardcoded name during uninstall
		$wpdb->query( "DROP TABLE IF EXISTS {$webtivus_table}" );
	}

	// 2. Delete all posts belonging to LMS custom post types
	$webtivus_post_types = array( 'webtivus_course', 'webtivus_lesson', 'webtivus_quiz', 'webtivus_assignment', 'webtivus_certificate' );
	foreach ( $webtivus_post_types as $webtivus_pt ) {
		$webtivus_posts = get_posts( array(
			'post_type'   => $webtivus_pt,
			'numberposts' => -1,
			'post_status' => 'any',
			'fields'      => 'ids',
		) );
		if ( ! empty( $webtivus_posts ) ) {
			foreach ( $webtivus_posts as $webtivus_p_id ) {
				wp_delete_post( $webtivus_p_id, true );
			}
		}
	}

	// 3. Delete created plugin pages
	$webtivus_page_options = array(
		'webtivus_courses_page_id',
		'webtivus_student_dashboard_page_id',
		'webtivus_instructor_dashboard_page_id',
		'webtivus_student_login_page_id',
		'webtivus_become_instructor_page_id',
	);
	foreach ( $webtivus_page_options as $webtivus_opt_key ) {
		$webtivus_page_id = (int) get_option( $webtivus_opt_key );
		if ( $webtivus_page_id > 0 ) {
			wp_delete_post( $webtivus_page_id, true );
		}
	}

	// 4. Remove custom roles and administrator capabilities
	remove_role( 'webtivus_student' );
	remove_role( 'webtivus_instructor' );

	$webtivus_admin_role = get_role( 'administrator' );
	if ( $webtivus_admin_role ) {
		$webtivus_caps = array(
			'webtivus_manage_courses',
			'webtivus_manage_lessons',
			'webtivus_manage_quizzes',
			'webtivus_manage_assignments',
			'webtivus_manage_enrolments',
			'webtivus_manage_certificates',
			'webtivus_manage_settings',
		);
		foreach ( $webtivus_caps as $webtivus_cap ) {
			$webtivus_admin_role->remove_cap( $webtivus_cap );
		}
	}

	// 5. Delete all webtivus_* options and transients
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- global options table clean
	$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE 'webtivus_%'" );
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- global options table clean
	$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_webtivus_%' OR option_name LIKE '_transient_timeout_webtivus_%'" );
}

webtivus_uninstall_plugin();
