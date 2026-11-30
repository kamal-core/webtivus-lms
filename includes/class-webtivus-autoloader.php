<?php
/**
 * Webtivus LMS Autoloader
 *
 * Automatically loads classes based on standard WordPress naming conventions.
 *
 * @package WebtivusLMS
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Webtivus_LMS_Autoloader {

	/**
	 * Register the autoloader.
	 */
	public static function register() {
		spl_autoload_register( array( __CLASS__, 'autoload' ) );
	}

	/**
	 * Autoload callback.
	 *
	 * @param string $class_name Class name to load.
	 */
	public static function autoload( $class_name ) {
		if ( strpos( $class_name, 'Webtivus_LMS' ) !== 0 ) {
			return;
		}

		$class_file = 'class-' . strtolower( str_replace( '_', '-', $class_name ) ) . '.php';

		// Mapping known directories
		$search_dirs = array(
			WEBTIVUS_LMS_PATH . 'includes/',
			WEBTIVUS_LMS_PATH . 'includes/PostTypes/',
			WEBTIVUS_LMS_PATH . 'includes/Database/',
			WEBTIVUS_LMS_PATH . 'includes/Modules/',
			WEBTIVUS_LMS_PATH . 'includes/Modules/CourseBuilder/',
			WEBTIVUS_LMS_PATH . 'includes/Modules/CoursePlayer/',
			WEBTIVUS_LMS_PATH . 'includes/Modules/QuizEngine/',
			WEBTIVUS_LMS_PATH . 'includes/Modules/CertificateEngine/',
			WEBTIVUS_LMS_PATH . 'includes/Modules/ContentDrip/',
			WEBTIVUS_LMS_PATH . 'includes/Modules/MultiInstructor/',
			WEBTIVUS_LMS_PATH . 'includes/Modules/AiAssistant/',
			WEBTIVUS_LMS_PATH . 'includes/Modules/AntiCheat/',
			WEBTIVUS_LMS_PATH . 'includes/Modules/CodePlayground/',
			WEBTIVUS_LMS_PATH . 'includes/Modules/Notification/',
			WEBTIVUS_LMS_PATH . 'includes/Api/',
			WEBTIVUS_LMS_PATH . 'includes/Admin/',
			WEBTIVUS_LMS_PATH . 'includes/Frontend/',
		);

		// Also try without 'webtivus-lms-' prefix for sub-classes
		$clean_name = str_replace( 'webtivus-lms-', '', strtolower( str_replace( '_', '-', $class_name ) ) );
		$alt_file   = 'class-' . $clean_name . '.php';

		// Also try with 'webtivus-' prefix
		$alt_file2  = 'class-webtivus-' . $clean_name . '.php';

		foreach ( $search_dirs as $dir ) {
			if ( file_exists( $dir . $class_file ) ) {
				require_once $dir . $class_file;
				return;
			}
			if ( file_exists( $dir . $alt_file ) ) {
				require_once $dir . $alt_file;
				return;
			}
			if ( file_exists( $dir . $alt_file2 ) ) {
				require_once $dir . $alt_file2;
				return;
			}
		}
	}
}
