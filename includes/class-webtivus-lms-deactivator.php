<?php
/**
 * Fired during plugin deactivation
 *
 * @package WebtivusLMS
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Webtivus_LMS_Deactivator {

	/**
	 * Deactivate tasks.
	 */
	public static function deactivate() {
		flush_rewrite_rules();
	}
}
