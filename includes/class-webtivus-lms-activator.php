<?php
/**
 * Fired during plugin activation
 *
 * @package WebtivusLMS
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Webtivus_LMS_Activator {

	/**
	 * Run all activation tasks.
	 */
	public static function activate() {
		// 1. Create DB Tables
		Webtivus_LMS_DB_Schema::create_tables();

		// 2. Setup Roles & Capabilities
		self::setup_roles_and_capabilities();

		// 3. Create Essential Core Pages
		self::create_default_pages();

		// 4. Register CPTs and flush rewrites
		Webtivus_LMS_Course_CPT::register();
		Webtivus_LMS_Lesson_CPT::register();
		Webtivus_LMS_Quiz_CPT::register();
		Webtivus_LMS_Assignment_CPT::register();
		Webtivus_LMS_Certificate_CPT::register();

		// 5. Create Default Certificate Template if none exists (Task 6.2)
		self::create_default_certificate_template();

		flush_rewrite_rules();
	}

	/**
	 * Setup Roles and capabilities for Admin, Instructor and Student.
	 */
	private static function setup_roles_and_capabilities() {
		// Add Instructor Role
		add_role(
			'webtivus_instructor',
			__( 'LMS Instructor', 'webtivus-lms' ),
			array(
				'read'                      => true,
				'upload_files'              => true,
				'edit_posts'                => true,
				'edit_published_posts'      => true,
				'publish_posts'             => true,
				'webtivus_manage_courses'   => true,
				'webtivus_manage_lessons'   => true,
				'webtivus_manage_quizzes'   => true,
				'webtivus_grade_submissions'=> true,
				'webtivus_withdraw_earnings'=> true,
			)
		);

		// Add Student Role
		add_role(
			'webtivus_student',
			__( 'LMS Student', 'webtivus-lms' ),
			array(
				'read'         => true,
				'upload_files' => false,
			)
		);

		// Grant Full Capabilities to Administrator
		$admin_role = get_role( 'administrator' );
		if ( $admin_role ) {
			$admin_role->add_cap( 'manage_webtivus_lms' );
			$admin_role->add_cap( 'webtivus_manage_courses' );
			$admin_role->add_cap( 'webtivus_manage_lessons' );
			$admin_role->add_cap( 'webtivus_manage_quizzes' );
			$admin_role->add_cap( 'webtivus_grade_submissions' );
			$admin_role->add_cap( 'webtivus_manage_withdrawals' );
			$admin_role->add_cap( 'webtivus_manage_settings' );
		}
	}

	/**
	 * Automatically create standard LMS pages with shortcodes if not already existing.
	 */
	private static function create_default_pages() {
		$pages = array(
			'webtivus_courses_page_id' => array(
				'title'   => __( 'Courses', 'webtivus-lms' ),
				'content' => '[webtivus_courses]',
				'slug'    => 'courses',
			),
			'webtivus_student_dashboard_page_id' => array(
				'title'   => __( 'Student Dashboard', 'webtivus-lms' ),
				'content' => '[webtivus_student_dashboard]',
				'slug'    => 'student-dashboard',
			),
			'webtivus_instructor_dashboard_page_id' => array(
				'title'   => __( 'Instructor Dashboard', 'webtivus-lms' ),
				'content' => '[webtivus_instructor_dashboard]',
				'slug'    => 'instructor-dashboard',
			),
		);

		foreach ( $pages as $opt_key => $page_data ) {
			$existing_page_id = get_option( $opt_key );
			if ( ! $existing_page_id || ! get_post( $existing_page_id ) ) {
				$new_page_id = wp_insert_post(
					array(
						'post_title'     => $page_data['title'],
						'post_name'      => $page_data['slug'],
						'post_content'   => $page_data['content'],
						'post_status'    => 'publish',
						'post_type'      => 'page',
						'comment_status' => 'closed',
					)
				);
				if ( ! is_wp_error( $new_page_id ) ) {
					update_option( $opt_key, $new_page_id );
				}
			}
		}
	}

	/**
	 * Create default certificate template if none exists (Task 6.2)
	 */
	public static function create_default_certificate_template() {
		$existing = get_posts(
			array(
				'post_type'      => Webtivus_LMS_Certificate_CPT::POST_TYPE,
				'posts_per_page' => 1,
				'post_status'    => 'any',
				'fields'         => 'ids',
			)
		);

		if ( empty( $existing ) ) {
			$cert_id = wp_insert_post(
				array(
					'post_type'    => Webtivus_LMS_Certificate_CPT::POST_TYPE,
					'post_title'   => __( 'Default Certificate of Completion', 'webtivus-lms' ),
					'post_status'  => 'publish',
					'post_content' => '',
				)
			);

			if ( ! is_wp_error( $cert_id ) && $cert_id > 0 ) {
				update_post_meta( $cert_id, '_webtivus_cert_title', 'Certificate of Completion' );
				update_post_meta( $cert_id, '_webtivus_cert_subtitle', 'This is proudly presented to' );
				update_post_meta( $cert_id, '_webtivus_cert_body', 'For successfully completing and mastering all curriculum requirements for the course' );
				update_post_meta( $cert_id, '_webtivus_cert_instructor_sign', 'Webtivus Academy Director' );
				update_post_meta( $cert_id, '_webtivus_cert_orientation', 'landscape' );
			}
		}
	}
}
