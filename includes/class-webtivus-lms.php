<?php
/**
 * Main Webtivus LMS Core Class
 *
 * Singleton orchestrator coordinating all subsystems, post types,
 * modules, security safeguards, and REST APIs.
 *
 * @package WebtivusLMS
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Webtivus_LMS {

	/**
	 * Singleton instance
	 *
	 * @var Webtivus_LMS
	 */
	private static $instance = null;

	/**
	 * Get singleton instance.
	 */
	public static function instance() {
		if ( is_null( self::$instance ) ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor
	 */
	private function __construct() {
		$this->setup_hooks();
		$this->init_modules();
	}

	/**
	 * Setup WordPress core hooks
	 */
	private function setup_hooks() {
		add_action( 'plugins_loaded', array( $this, 'check_database_version' ) );

		add_action( 'init', array( 'Webtivus_LMS_Course_CPT', 'register' ) );
		add_action( 'init', array( 'Webtivus_LMS_Lesson_CPT', 'register' ) );
		add_action( 'init', array( 'Webtivus_LMS_Quiz_CPT', 'register' ) );
		add_action( 'init', array( 'Webtivus_LMS_Assignment_CPT', 'register' ) );
		add_action( 'init', array( 'Webtivus_LMS_Certificate_CPT', 'register' ) );
		add_action( 'init', array( 'Webtivus_LMS_Activator', 'create_default_certificate_template' ), 20 );
		add_action( 'init', array( 'Webtivus_LMS_Activator', 'ensure_student_login_page' ), 20 );

		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_frontend_assets' ) );
	}

	/**
	 * Check database version and run schema migrations if updated (H-BUG-2)
	 */
	public function check_database_version() {
		$stored_version = get_option( 'webtivus_lms_db_version', '1.0.0' );
		if ( version_compare( $stored_version, WEBTIVUS_LMS_VERSION, '<' ) ) {
			Webtivus_LMS_DB_Schema::create_tables();
		}
		if ( class_exists( 'Webtivus_LMS_Activator' ) ) {
			Webtivus_LMS_Activator::create_default_certificate_template();
		}
	}

	/**
	 * Initialize all modules
	 */
	private function init_modules() {
		Webtivus_LMS_Course_Builder::init();
		Webtivus_LMS_Course_Player::init();
		Webtivus_LMS_Quiz_Engine::init();
		Webtivus_LMS_Anti_Cheat::init();
		Webtivus_LMS_Ai_Assistant::init();
		Webtivus_LMS_Multi_Instructor::init();
		Webtivus_LMS_Certificate_Engine::init();
		Webtivus_LMS_Shortcodes::init();
		Webtivus_LMS_Admin_Settings::init();

		if ( is_admin() ) {
			Webtivus_LMS_Admin_Menu::init();
		}
	}

	/**
	 * Enqueue Frontend styles and scripts
	 */
	public function enqueue_frontend_assets() {
		$ver_f_css = file_exists( WEBTIVUS_LMS_PATH . 'assets/css/frontend.css' ) ? filemtime( WEBTIVUS_LMS_PATH . 'assets/css/frontend.css' ) : WEBTIVUS_LMS_VERSION;
		$ver_f_js  = file_exists( WEBTIVUS_LMS_PATH . 'assets/js/frontend.js' ) ? filemtime( WEBTIVUS_LMS_PATH . 'assets/js/frontend.js' ) : WEBTIVUS_LMS_VERSION;
		$ver_p_css = file_exists( WEBTIVUS_LMS_PATH . 'assets/css/player.css' ) ? filemtime( WEBTIVUS_LMS_PATH . 'assets/css/player.css' ) : WEBTIVUS_LMS_VERSION;
		$ver_p_js  = file_exists( WEBTIVUS_LMS_PATH . 'assets/js/player.js' ) ? filemtime( WEBTIVUS_LMS_PATH . 'assets/js/player.js' ) : WEBTIVUS_LMS_VERSION;

		wp_enqueue_style( 'webtivus-frontend', WEBTIVUS_LMS_URL . 'assets/css/frontend.css', array(), $ver_f_css );
		wp_enqueue_style( 'webtivus-player', WEBTIVUS_LMS_URL . 'assets/css/player.css', array(), $ver_p_css );

		wp_enqueue_script( 'webtivus-frontend-script', WEBTIVUS_LMS_URL . 'assets/js/frontend.js', array( 'jquery' ), $ver_f_js, true );
		wp_enqueue_script( 'webtivus-player-script', WEBTIVUS_LMS_URL . 'assets/js/player.js', array( 'jquery', 'webtivus-frontend-script' ), $ver_p_js, true );
		wp_enqueue_script( 'webtivus-quiz-script', WEBTIVUS_LMS_URL . 'assets/js/quiz.js', array( 'jquery', 'webtivus-frontend-script' ), WEBTIVUS_LMS_VERSION, true );

		$ver_inst_js = file_exists( WEBTIVUS_LMS_PATH . 'assets/js/instructor-dashboard.js' ) ? filemtime( WEBTIVUS_LMS_PATH . 'assets/js/instructor-dashboard.js' ) : WEBTIVUS_LMS_VERSION;
		wp_register_script( 'webtivus-instructor-dashboard', WEBTIVUS_LMS_URL . 'assets/js/instructor-dashboard.js', array( 'jquery', 'webtivus-frontend-script' ), $ver_inst_js, true );

		if ( is_user_logged_in() && ( current_user_can( 'upload_files' ) || current_user_can( 'webtivus_manage_courses' ) ) ) {
			wp_enqueue_media();
		}

		$should_generate_nonce = is_user_logged_in() || is_singular( array( 'webtivus_course', 'webtivus_lesson', 'webtivus_quiz', 'webtivus_assignment', 'webtivus_certificate' ) );
		if ( ! $should_generate_nonce ) {
			$lms_pages = array(
				(int) get_option( 'webtivus_courses_page_id' ),
				(int) get_option( 'webtivus_student_dashboard_page_id' ),
				(int) get_option( 'webtivus_instructor_dashboard_page_id' ),
				(int) get_option( 'webtivus_student_login_page_id' ),
				(int) get_option( 'webtivus_become_instructor_page_id' ),
			);
			$should_generate_nonce = is_page( array_filter( $lms_pages ) );
		}

		$watermark_data = Webtivus_LMS_Anti_Cheat::get_watermark_data();
		$localize_data  = array(
			'ajaxUrl'     => admin_url( 'admin-ajax.php' ),
			'nonce'       => $should_generate_nonce ? wp_create_nonce( 'webtivus_frontend_nonce' ) : '',
			'watermark'   => $watermark_data,
			'isLogged'    => is_user_logged_in(),
			'checkoutUrl' => function_exists( 'wc_get_checkout_url' ) ? wc_get_checkout_url() : home_url( '/checkout/' ),
			'siteUrl'     => home_url(),
		);

		wp_localize_script( 'webtivus-frontend-script', 'webtivusLMS', $localize_data );
	}
}
