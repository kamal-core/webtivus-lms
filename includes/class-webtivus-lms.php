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
		add_action( 'init', array( 'Webtivus_LMS_Activator', 'ensure_become_instructor_page' ), 20 );

		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_frontend_assets' ) );
	}

	/**
	 * Check database version and run schema migrations if updated (H-BUG-2)
	 */
	public function check_database_version() {
		$stored_version = get_option( 'webtivus_lms_db_version', '1.0.0' );
		$target_version = defined( 'WEBTIVUS_LMS_DB_SCHEMA_VERSION' ) ? WEBTIVUS_LMS_DB_SCHEMA_VERSION : WEBTIVUS_LMS_VERSION;
		if ( version_compare( $stored_version, $target_version, '<' ) ) {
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
	 * Register and conditionally enqueue frontend styles and scripts.
	 */
	public function enqueue_frontend_assets() {
		$ver_f_css   = file_exists( WEBTIVUS_LMS_PATH . 'assets/css/frontend.css' ) ? filemtime( WEBTIVUS_LMS_PATH . 'assets/css/frontend.css' ) : WEBTIVUS_LMS_VERSION;
		$ver_f_js    = file_exists( WEBTIVUS_LMS_PATH . 'assets/js/frontend.js' ) ? filemtime( WEBTIVUS_LMS_PATH . 'assets/js/frontend.js' ) : WEBTIVUS_LMS_VERSION;
		$ver_p_css   = file_exists( WEBTIVUS_LMS_PATH . 'assets/css/player.css' ) ? filemtime( WEBTIVUS_LMS_PATH . 'assets/css/player.css' ) : WEBTIVUS_LMS_VERSION;
		$ver_p_js    = file_exists( WEBTIVUS_LMS_PATH . 'assets/js/player.js' ) ? filemtime( WEBTIVUS_LMS_PATH . 'assets/js/player.js' ) : WEBTIVUS_LMS_VERSION;
		$ver_q_js    = file_exists( WEBTIVUS_LMS_PATH . 'assets/js/quiz.js' ) ? filemtime( WEBTIVUS_LMS_PATH . 'assets/js/quiz.js' ) : WEBTIVUS_LMS_VERSION;
		$ver_inst_js = file_exists( WEBTIVUS_LMS_PATH . 'assets/js/instructor-dashboard.js' ) ? filemtime( WEBTIVUS_LMS_PATH . 'assets/js/instructor-dashboard.js' ) : WEBTIVUS_LMS_VERSION;

		wp_register_style( 'webtivus-frontend', WEBTIVUS_LMS_URL . 'assets/css/frontend.css', array(), $ver_f_css );
		wp_add_inline_style( 'webtivus-frontend', Webtivus_LMS_Admin_Settings::get_dynamic_colors_css() );
		wp_register_style( 'webtivus-player', WEBTIVUS_LMS_URL . 'assets/css/player.css', array(), $ver_p_css );

		wp_register_script( 'webtivus-frontend-script', WEBTIVUS_LMS_URL . 'assets/js/frontend.js', array( 'jquery' ), $ver_f_js, true );
		wp_register_script( 'webtivus-player-script', WEBTIVUS_LMS_URL . 'assets/js/player.js', array( 'jquery', 'webtivus-frontend-script' ), $ver_p_js, true );
		wp_register_script( 'webtivus-quiz-script', WEBTIVUS_LMS_URL . 'assets/js/quiz.js', array( 'jquery', 'webtivus-frontend-script' ), $ver_q_js, true );
		wp_register_script( 'webtivus-instructor-dashboard', WEBTIVUS_LMS_URL . 'assets/js/instructor-dashboard.js', array( 'jquery', 'webtivus-frontend-script' ), $ver_inst_js, true );

		$is_lms_singular = is_singular( array( 'webtivus_course', 'webtivus_lesson', 'webtivus_quiz', 'webtivus_assignment', 'webtivus_certificate' ) );
		$is_lms_archive  = is_post_type_archive( 'webtivus_course' ) || is_tax( array( 'webtivus_course_category', 'webtivus_course_level' ) );
		$lms_pages       = array_filter(
			array(
				(int) get_option( 'webtivus_courses_page_id' ),
				(int) get_option( 'webtivus_student_dashboard_page_id' ),
				(int) get_option( 'webtivus_instructor_dashboard_page_id' ),
				(int) get_option( 'webtivus_student_login_page_id' ),
				(int) get_option( 'webtivus_become_instructor_page_id' ),
			)
		);
		$is_lms_page     = ! empty( $lms_pages ) && is_page( $lms_pages );
		$has_lms_sc      = false;
		if ( is_singular() ) {
			global $post;
			if ( $post instanceof WP_Post && false !== strpos( $post->post_content, '[webtivus_' ) ) {
				$has_lms_sc = true;
			}
		}

		$is_lms_context = $is_lms_singular || $is_lms_archive || $is_lms_page || $has_lms_sc;
		$this->localize_frontend_script( is_user_logged_in() || $is_lms_context );

		if ( ! $is_lms_context ) {
			return;
		}

		$needs_player     = is_singular( array( 'webtivus_course', 'webtivus_lesson', 'webtivus_quiz', 'webtivus_assignment' ) );
		$needs_quiz       = is_singular( 'webtivus_quiz' );
		$instructor_page  = (int) get_option( 'webtivus_instructor_dashboard_page_id' );
		$needs_instructor = ( $instructor_page > 0 && is_page( $instructor_page ) );
		if ( ! $needs_instructor && is_singular() && isset( $post ) && $post instanceof WP_Post ) {
			$needs_instructor = has_shortcode( $post->post_content, 'webtivus_instructor_dashboard' );
		}

		self::ensure_frontend_assets( $needs_player, $needs_quiz, $needs_instructor );
	}

	/**
	 * Build and attach localized frontend script data.
	 *
	 * @param bool $generate_nonce Whether to issue an interactive frontend nonce.
	 */
	private function localize_frontend_script( $generate_nonce ) {
		$watermark_data = Webtivus_LMS_Anti_Cheat::get_watermark_data();
		$localize_data  = array(
			'ajaxUrl'     => admin_url( 'admin-ajax.php' ),
			'nonce'       => $generate_nonce ? wp_create_nonce( 'webtivus_frontend_nonce' ) : '',
			'watermark'   => $watermark_data,
			'isLogged'    => is_user_logged_in(),
			'checkoutUrl' => function_exists( 'wc_get_checkout_url' ) ? wc_get_checkout_url() : home_url( '/checkout/' ),
			'siteUrl'     => home_url(),
		);

		wp_localize_script( 'webtivus-frontend-script', 'webtivusLMS', $localize_data );
	}

	/**
	 * Ensure frontend LMS assets are enqueued when LMS screens or shortcodes render.
	 *
	 * @param bool $needs_player     Whether player CSS/JS are needed.
	 * @param bool $needs_quiz       Whether quiz JS is needed.
	 * @param bool $needs_instructor Whether instructor dashboard media/JS are needed.
	 */
	public static function ensure_frontend_assets( $needs_player = false, $needs_quiz = false, $needs_instructor = false ) {
		static $nonce_ensured = false;

		wp_enqueue_style( 'webtivus-frontend' );
		Webtivus_LMS_Admin_Settings::enqueue_dynamic_font();
		wp_enqueue_script( 'webtivus-frontend-script' );

		if ( ! $nonce_ensured && ! wp_script_is( 'webtivus-frontend-script', 'done' ) ) {
			$wp_scripts = wp_scripts();
			$data       = $wp_scripts ? $wp_scripts->get_data( 'webtivus-frontend-script', 'data' ) : '';
			if ( empty( $data ) || false !== strpos( (string) $data, '"nonce":""' ) ) {
				self::instance()->localize_frontend_script( true );
			}
			$nonce_ensured = true;
		}

		if ( $needs_player || is_singular( array( 'webtivus_course', 'webtivus_lesson', 'webtivus_quiz', 'webtivus_assignment' ) ) ) {
			wp_enqueue_style( 'webtivus-player' );
			wp_enqueue_script( 'webtivus-player-script' );
		}

		if ( $needs_quiz || is_singular( 'webtivus_quiz' ) ) {
			wp_enqueue_script( 'webtivus-quiz-script' );
		}

		if ( $needs_instructor ) {
			wp_enqueue_script( 'webtivus-instructor-dashboard' );
			if ( is_user_logged_in() && ( current_user_can( 'upload_files' ) || current_user_can( 'webtivus_manage_courses' ) ) ) {
				wp_enqueue_media();
			}
		}
	}
}
