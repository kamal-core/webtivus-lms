<?php
/**
 * Plugin Name:       Webtivus LMS - Next-Gen Learning Management System
 * Plugin URI:        https://webtivus.com/lms
 * Description:       An ultra-advanced, all-in-one Learning Management System (LMS) with full course builder, interactive quizzes, video security, AI assistant, certificates, and multi-instructor marketplace.
 * Version:           1.0.0
 * Author:            Webtivus Team
 * Author URI:        https://webtivus.com
 * Text Domain:       webtivus-lms
 * Domain Path:       /languages
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

// Plugin Constants
define( 'WEBTIVUS_LMS_VERSION', '1.0.0' );
define( 'WEBTIVUS_LMS_FILE', __FILE__ );
define( 'WEBTIVUS_LMS_BASENAME', plugin_basename( __FILE__ ) );
define( 'WEBTIVUS_LMS_PATH', plugin_dir_path( __FILE__ ) );
define( 'WEBTIVUS_LMS_URL', plugin_dir_url( __FILE__ ) );
define( 'WEBTIVUS_LMS_TEMPLATES_PATH', WEBTIVUS_LMS_PATH . 'templates/' );

/**
 * Autoloader Registration
 */
require_once WEBTIVUS_LMS_PATH . 'includes/class-webtivus-autoloader.php';
Webtivus_LMS_Autoloader::register();

require_once WEBTIVUS_LMS_PATH . 'includes/class-webtivus-lms-activator.php';
require_once WEBTIVUS_LMS_PATH . 'includes/class-webtivus-lms-deactivator.php';

/**
 * Activation & Deactivation Hooks
 */
register_activation_hook( __FILE__, array( 'Webtivus_LMS_Activator', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'Webtivus_LMS_Deactivator', 'deactivate' ) );

/**
 * Main Instance of Webtivus LMS.
 *
 * @return Webtivus_LMS
 */
function webtivus_lms() {
	return Webtivus_LMS::instance();
}

// Start the engine
add_action( 'plugins_loaded', 'webtivus_lms', 10 );
