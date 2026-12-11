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
define( 'WEBTIVUS_LMS_DB_SCHEMA_VERSION', '1.0.1' );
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
 * Return any unmet environment requirements for Webtivus LMS.
 *
 * @return array List of human-readable requirement descriptions.
 */
function webtivus_lms_get_missing_requirements() {
	$missing = array();

	if ( version_compare( PHP_VERSION, '7.4', '<' ) ) {
		$missing[] = sprintf(
			/* translators: 1: required PHP version, 2: current PHP version */
			__( 'PHP %1$s or higher (running %2$s)', 'webtivus-lms' ),
			'7.4',
			PHP_VERSION
		);
	}

	global $wp_version;
	$current_wp = isset( $wp_version ) ? (string) $wp_version : get_bloginfo( 'version' );
	if ( ! empty( $current_wp ) && version_compare( $current_wp, '6.2', '<' ) ) {
		$missing[] = sprintf(
			/* translators: 1: required WordPress version, 2: current WordPress version */
			__( 'WordPress %1$s or higher (running %2$s)', 'webtivus-lms' ),
			'6.2',
			$current_wp
		);
	}

	if ( ! extension_loaded( 'json' ) || ! function_exists( 'json_encode' ) || ! function_exists( 'json_decode' ) ) {
		$missing[] = __( 'PHP JSON extension', 'webtivus-lms' );
	}

	if ( ! extension_loaded( 'hash' ) || ! function_exists( 'hash' ) ) {
		$missing[] = __( 'PHP Hash extension', 'webtivus-lms' );
	}

	return $missing;
}

/**
 * Render an admin notice when minimum environment requirements are not met.
 */
function webtivus_lms_requirements_notice() {
	if ( ! current_user_can( 'activate_plugins' ) ) {
		return;
	}
	$missing = webtivus_lms_get_missing_requirements();
	if ( empty( $missing ) ) {
		return;
	}
	?>
	<div class="notice notice-error">
		<p>
			<strong><?php esc_html_e( 'Webtivus LMS cannot run because your environment is missing required dependencies:', 'webtivus-lms' ); ?></strong>
			<?php echo esc_html( implode( ', ', $missing ) ); ?>.
		</p>
	</div>
	<?php
}

/**
 * Main Instance of Webtivus LMS.
 *
 * @return Webtivus_LMS|null
 */
function webtivus_lms() {
	if ( ! empty( webtivus_lms_get_missing_requirements() ) ) {
		add_action( 'admin_notices', 'webtivus_lms_requirements_notice' );
		return null;
	}

	return Webtivus_LMS::instance();
}

// Start the engine
add_action( 'plugins_loaded', 'webtivus_lms', 10 );
