<?php
/**
 * Webtivus LMS Database Schema Manager
 *
 * Creates and maintains custom high-performance database tables
 * for topics, enrolments, progress, quizzes, assignments, earnings, and certificates.
 *
 * @package WebtivusLMS\Database
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Webtivus_LMS_DB_Schema {

	/**
	 * Run DB Delta to create or update all custom tables.
	 */
	public static function create_tables() {
		global $wpdb;

		$charset_collate = $wpdb->get_charset_collate();
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		// 1. Course Topics Table
		$table_topics = $wpdb->prefix . 'webtivus_topics';
		$sql_topics   = "CREATE TABLE {$table_topics} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			course_id bigint(20) unsigned NOT NULL,
			topic_name varchar(255) NOT NULL,
			topic_summary text DEFAULT NULL,
			topic_order int(11) NOT NULL DEFAULT 0,
			created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			KEY course_id (course_id),
			KEY topic_order (topic_order)
		) {$charset_collate};";
		dbDelta( $sql_topics );

		// 1b. Topic Items Ordering & Mapping Table
		$table_topic_items = $wpdb->prefix . 'webtivus_topic_items';
		$sql_topic_items   = "CREATE TABLE {$table_topic_items} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			topic_id bigint(20) unsigned NOT NULL,
			item_id bigint(20) unsigned NOT NULL,
			item_type varchar(50) NOT NULL DEFAULT 'webtivus_lesson',
			item_order int(11) NOT NULL DEFAULT 0,
			created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			KEY topic_id (topic_id),
			KEY item_id (item_id),
			KEY item_order (item_order)
		) {$charset_collate};";
		dbDelta( $sql_topic_items );

		// 2. Enrolments Table
		$table_enrolments = $wpdb->prefix . 'webtivus_enrolments';
		$sql_enrolments   = "CREATE TABLE {$table_enrolments} (
			enrolment_id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			user_id bigint(20) unsigned NOT NULL,
			course_id bigint(20) unsigned NOT NULL,
			status varchar(50) NOT NULL DEFAULT 'enrolled',
			order_id bigint(20) unsigned DEFAULT NULL,
			payment_method varchar(50) NOT NULL DEFAULT 'free',
			payment_amount decimal(12,2) NOT NULL DEFAULT 0.00,
			payment_sender_no varchar(50) DEFAULT NULL,
			payment_trx_id varchar(100) DEFAULT NULL,
			admin_notes text DEFAULT NULL,
			enrolled_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			completed_at datetime DEFAULT NULL,
			expires_at datetime DEFAULT NULL,
			PRIMARY KEY  (enrolment_id),
			KEY user_id (user_id),
			KEY course_id (course_id),
			KEY status (status),
			KEY payment_trx_id (payment_trx_id)
		) {$charset_collate};";
		dbDelta( $sql_enrolments );

		// Ensure columns exist on existing table upgrades
		self::maybe_upgrade_columns();

		// 3. Learning Progress Table
		$table_progress = $wpdb->prefix . 'webtivus_progress';
		$sql_progress   = "CREATE TABLE {$table_progress} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			user_id bigint(20) unsigned NOT NULL,
			course_id bigint(20) unsigned NOT NULL,
			item_id bigint(20) unsigned NOT NULL,
			item_type varchar(50) NOT NULL DEFAULT 'lesson',
			is_completed tinyint(1) NOT NULL DEFAULT 0,
			watch_time_seconds int(11) NOT NULL DEFAULT 0,
			completed_at datetime DEFAULT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY user_item (user_id, item_id),
			KEY user_course (user_id, course_id),
			KEY is_completed (is_completed)
		) {$charset_collate};";
		dbDelta( $sql_progress );

		// 4. Quiz Attempts Table (Includes tab_switches_count for Anti-cheat)
		$table_attempts = $wpdb->prefix . 'webtivus_quiz_attempts';
		$sql_attempts   = "CREATE TABLE {$table_attempts} (
			attempt_id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			user_id bigint(20) unsigned NOT NULL,
			course_id bigint(20) unsigned NOT NULL,
			quiz_id bigint(20) unsigned NOT NULL,
			total_questions int(11) NOT NULL DEFAULT 0,
			total_marks decimal(8,2) NOT NULL DEFAULT 0.00,
			earned_marks decimal(8,2) NOT NULL DEFAULT 0.00,
			passing_grade decimal(5,2) NOT NULL DEFAULT 0.00,
			attempt_status varchar(50) NOT NULL DEFAULT 'in_progress',
			attempt_info longtext DEFAULT NULL,
			tab_switches_count int(11) NOT NULL DEFAULT 0,
			started_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			ended_at datetime DEFAULT NULL,
			PRIMARY KEY  (attempt_id),
			KEY user_id (user_id),
			KEY quiz_id (quiz_id),
			KEY course_id (course_id),
			KEY attempt_status (attempt_status)
		) {$charset_collate};";
		dbDelta( $sql_attempts );

		// 5. Quiz Answers Table
		$table_answers = $wpdb->prefix . 'webtivus_quiz_answers';
		$sql_answers   = "CREATE TABLE {$table_answers} (
			answer_id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			attempt_id bigint(20) unsigned NOT NULL,
			question_id bigint(20) unsigned NOT NULL,
			given_answer longtext DEFAULT NULL,
			question_mark decimal(8,2) NOT NULL DEFAULT 0.00,
			achieved_mark decimal(8,2) NOT NULL DEFAULT 0.00,
			is_correct tinyint(1) NOT NULL DEFAULT 0,
			instructor_feedback text DEFAULT NULL,
			PRIMARY KEY  (answer_id),
			KEY attempt_id (attempt_id),
			KEY question_id (question_id)
		) {$charset_collate};";
		dbDelta( $sql_answers );

		// 6. Assignment Submissions Table
		$table_submissions = $wpdb->prefix . 'webtivus_assignment_submissions';
		$sql_submissions   = "CREATE TABLE {$table_submissions} (
			submission_id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			assignment_id bigint(20) unsigned NOT NULL,
			course_id bigint(20) unsigned NOT NULL,
			user_id bigint(20) unsigned NOT NULL,
			submission_content longtext DEFAULT NULL,
			attached_files longtext DEFAULT NULL,
			evaluated_by bigint(20) unsigned DEFAULT NULL,
			total_marks decimal(8,2) NOT NULL DEFAULT 0.00,
			earned_marks decimal(8,2) NOT NULL DEFAULT 0.00,
			status varchar(50) NOT NULL DEFAULT 'submitted',
			feedback text DEFAULT NULL,
			submitted_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			evaluated_at datetime DEFAULT NULL,
			PRIMARY KEY  (submission_id),
			KEY assignment_id (assignment_id),
			KEY user_id (user_id),
			KEY status (status)
		) {$charset_collate};";
		dbDelta( $sql_submissions );

		// 7. Earnings Table (Multi-instructor)
		$table_earnings = $wpdb->prefix . 'webtivus_earnings';
		$sql_earnings   = "CREATE TABLE {$table_earnings} (
			earning_id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			user_id bigint(20) unsigned NOT NULL,
			course_id bigint(20) unsigned NOT NULL,
			order_id bigint(20) unsigned DEFAULT NULL,
			course_price decimal(12,2) NOT NULL DEFAULT 0.00,
			instructor_rate decimal(5,2) NOT NULL DEFAULT 0.00,
			instructor_amount decimal(12,2) NOT NULL DEFAULT 0.00,
			admin_amount decimal(12,2) NOT NULL DEFAULT 0.00,
			deduction_amount decimal(12,2) NOT NULL DEFAULT 0.00,
			created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY  (earning_id),
			KEY user_id (user_id),
			KEY course_id (course_id)
		) {$charset_collate};";
		dbDelta( $sql_earnings );

		// 8. Withdrawals Table
		$table_withdrawals = $wpdb->prefix . 'webtivus_withdrawals';
		$sql_withdrawals   = "CREATE TABLE {$table_withdrawals} (
			withdrawal_id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			user_id bigint(20) unsigned NOT NULL,
			amount decimal(12,2) NOT NULL DEFAULT 0.00,
			method varchar(100) NOT NULL DEFAULT 'bank_transfer',
			account_details longtext DEFAULT NULL,
			status varchar(50) NOT NULL DEFAULT 'pending',
			response_note text DEFAULT NULL,
			created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			updated_at datetime DEFAULT NULL,
			PRIMARY KEY  (withdrawal_id),
			KEY user_id (user_id),
			KEY status (status)
		) {$charset_collate};";
		dbDelta( $sql_withdrawals );

		// 9. Q&A and Discussions Table
		$table_qa = $wpdb->prefix . 'webtivus_qa';
		$sql_qa   = "CREATE TABLE {$table_qa} (
			qa_id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			course_id bigint(20) unsigned NOT NULL,
			lesson_id bigint(20) unsigned DEFAULT NULL,
			user_id bigint(20) unsigned NOT NULL,
			parent_id bigint(20) unsigned NOT NULL DEFAULT 0,
			question_title varchar(255) DEFAULT NULL,
			content longtext NOT NULL,
			is_answered tinyint(1) NOT NULL DEFAULT 0,
			created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY  (qa_id),
			KEY course_id (course_id),
			KEY lesson_id (lesson_id),
			KEY parent_id (parent_id)
		) {$charset_collate};";
		dbDelta( $sql_qa );

		// 10. Issued Certificates Table (with unique verification hash)
		$table_certs = $wpdb->prefix . 'webtivus_issued_certificates';
		$sql_certs   = "CREATE TABLE {$table_certs} (
			cert_id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			certificate_hash varchar(64) NOT NULL,
			course_id bigint(20) unsigned NOT NULL,
			user_id bigint(20) unsigned NOT NULL,
			template_id bigint(20) unsigned NOT NULL DEFAULT 0,
			issued_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY  (cert_id),
			UNIQUE KEY certificate_hash (certificate_hash),
			KEY user_course (user_id, course_id)
		) {$charset_collate};";
		dbDelta( $sql_certs );

		$schema_version = defined( 'WEBTIVUS_LMS_DB_SCHEMA_VERSION' ) ? WEBTIVUS_LMS_DB_SCHEMA_VERSION : WEBTIVUS_LMS_VERSION;
		update_option( 'webtivus_lms_db_version', $schema_version );
	}

	/**
	 * Check and add any missing columns to existing database tables.
	 */
	public static function maybe_upgrade_columns() {
		global $wpdb;
		$table_enrolments = $wpdb->prefix . 'webtivus_enrolments';

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table prefix with hardcoded name
		$cols = $wpdb->get_col( "DESC {$table_enrolments}", 0 );
		if ( ! empty( $cols ) ) {
			if ( ! in_array( 'payment_method', $cols, true ) ) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.SchemaChange -- schema upgrade
				$wpdb->query( "ALTER TABLE {$table_enrolments} ADD COLUMN payment_method varchar(50) NOT NULL DEFAULT 'free' AFTER order_id" );
			}
			if ( ! in_array( 'payment_amount', $cols, true ) ) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.SchemaChange -- schema upgrade
				$wpdb->query( "ALTER TABLE {$table_enrolments} ADD COLUMN payment_amount decimal(12,2) NOT NULL DEFAULT 0.00 AFTER payment_method" );
			}
			if ( ! in_array( 'payment_sender_no', $cols, true ) ) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.SchemaChange -- schema upgrade
				$wpdb->query( "ALTER TABLE {$table_enrolments} ADD COLUMN payment_sender_no varchar(50) DEFAULT NULL AFTER payment_amount" );
			}
			if ( ! in_array( 'payment_trx_id', $cols, true ) ) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.SchemaChange -- schema upgrade
				$wpdb->query( "ALTER TABLE {$table_enrolments} ADD COLUMN payment_trx_id varchar(100) DEFAULT NULL AFTER payment_sender_no" );
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.SchemaChange -- schema upgrade
				$wpdb->query( "ALTER TABLE {$table_enrolments} ADD INDEX (payment_trx_id)" );
			}
			if ( ! in_array( 'admin_notes', $cols, true ) ) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.SchemaChange -- schema upgrade
				$wpdb->query( "ALTER TABLE {$table_enrolments} ADD COLUMN admin_notes text DEFAULT NULL AFTER payment_trx_id" );
			}
		}
	}
}
