<?php
/**
 * Webtivus LMS Admin Settings, Styling Customizer & Shortcode Manager
 *
 * @package WebtivusLMS\Admin
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Webtivus_LMS_Admin_Settings {

	public static function init() {
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue_dynamic_font' ) );
		add_action( 'wp_head', array( __CLASS__, 'output_dynamic_colors_css' ), 99 );
	}

	public static function enqueue_dynamic_font() {
		$font_family = get_option( 'webtivus_font_family', 'system' );
		if ( 'system' !== $font_family && ! empty( $font_family ) ) {
			$font_param = str_replace( ' ', '+', $font_family );
			wp_enqueue_style(
				'webtivus-google-font',
				'https://fonts.googleapis.com/css2?family=' . esc_attr( $font_param ) . ':wght@400;500;600;700;800&display=swap',
				array(),
				WEBTIVUS_LMS_VERSION
			);
		}
	}

	public static function sanitize_commission_rate( $val ) {
		$rate = floatval( $val );
		return min( 100, max( 0, $rate ) );
	}

	public static function sanitize_watermark_opacity( $val ) {
		$opacity = floatval( $val );
		return min( 1.0, max( 0.05, $opacity ) );
	}

	public static function sanitize_watermark_speed( $val ) {
		$speed = floatval( $val );
		return min( 10.0, max( 0.1, $speed ) );
	}

	public static function register_settings() {
		// General Monetization & Commission
		register_setting( 'webtivus_settings_group', 'webtivus_currency_symbol', array( 'sanitize_callback' => 'sanitize_text_field' ) );
		register_setting( 'webtivus_settings_group', 'webtivus_instructor_commission_rate', array( 'sanitize_callback' => array( __CLASS__, 'sanitize_commission_rate' ) ) );
		register_setting( 'webtivus_settings_group', 'webtivus_instructor_course_approval', array( 'sanitize_callback' => 'sanitize_text_field' ) );
		register_setting( 'webtivus_settings_group', 'webtivus_payment_mode', array( 'sanitize_callback' => 'sanitize_text_field' ) );
		register_setting( 'webtivus_settings_group', 'webtivus_bkash_enabled', array( 'sanitize_callback' => 'sanitize_text_field' ) );
		register_setting( 'webtivus_settings_group', 'webtivus_bkash_number', array( 'sanitize_callback' => 'sanitize_text_field' ) );
		register_setting( 'webtivus_settings_group', 'webtivus_bkash_type', array( 'sanitize_callback' => 'sanitize_text_field' ) );
		register_setting( 'webtivus_settings_group', 'webtivus_nagad_enabled', array( 'sanitize_callback' => 'sanitize_text_field' ) );
		register_setting( 'webtivus_settings_group', 'webtivus_nagad_number', array( 'sanitize_callback' => 'sanitize_text_field' ) );
		register_setting( 'webtivus_settings_group', 'webtivus_nagad_type', array( 'sanitize_callback' => 'sanitize_text_field' ) );
		register_setting( 'webtivus_settings_group', 'webtivus_rocket_enabled', array( 'sanitize_callback' => 'sanitize_text_field' ) );
		register_setting( 'webtivus_settings_group', 'webtivus_rocket_number', array( 'sanitize_callback' => 'sanitize_text_field' ) );
		register_setting( 'webtivus_settings_group', 'webtivus_payment_instructions', array( 'sanitize_callback' => 'sanitize_textarea_field' ) );
		register_setting( 'webtivus_settings_group', 'webtivus_woocommerce_enabled', array( 'sanitize_callback' => 'sanitize_text_field' ) );

		// Security & Proctoring
		register_setting( 'webtivus_settings_group', 'webtivus_enable_watermark', array( 'sanitize_callback' => 'sanitize_text_field' ) );
		register_setting( 'webtivus_settings_group', 'webtivus_watermark_text', array( 'sanitize_callback' => 'sanitize_text_field' ) );
		register_setting( 'webtivus_settings_group', 'webtivus_watermark_opacity', array( 'sanitize_callback' => array( __CLASS__, 'sanitize_watermark_opacity' ) ) );
		register_setting( 'webtivus_settings_group', 'webtivus_watermark_fontsize', array( 'sanitize_callback' => 'absint' ) );
		register_setting( 'webtivus_settings_group', 'webtivus_watermark_speed', array( 'sanitize_callback' => array( __CLASS__, 'sanitize_watermark_speed' ) ) );
		register_setting( 'webtivus_settings_group', 'webtivus_watermark_color', array( 'sanitize_callback' => 'sanitize_hex_color' ) );
		register_setting( 'webtivus_settings_group', 'webtivus_max_tab_switches', array( 'sanitize_callback' => 'absint' ) );

		// AI Keys
		register_setting( 'webtivus_settings_group', 'webtivus_gemini_api_key', array( 'sanitize_callback' => 'sanitize_text_field' ) );

		// 🎨 Branding, Theme Colors & Typography
		register_setting( 'webtivus_settings_group', 'webtivus_primary_color', array( 'sanitize_callback' => 'sanitize_hex_color' ) );
		register_setting( 'webtivus_settings_group', 'webtivus_primary_hover_color', array( 'sanitize_callback' => 'sanitize_hex_color' ) );
		register_setting( 'webtivus_settings_group', 'webtivus_accent_color', array( 'sanitize_callback' => 'sanitize_hex_color' ) );
		register_setting( 'webtivus_settings_group', 'webtivus_player_dark_bg', array( 'sanitize_callback' => 'sanitize_hex_color' ) );
		register_setting( 'webtivus_settings_group', 'webtivus_hero_bg_start', array( 'sanitize_callback' => 'sanitize_hex_color' ) );
		register_setting( 'webtivus_settings_group', 'webtivus_hero_bg_end', array( 'sanitize_callback' => 'sanitize_hex_color' ) );
		register_setting( 'webtivus_settings_group', 'webtivus_font_family', array( 'sanitize_callback' => 'sanitize_text_field' ) );

		// 🏛️ Course Catalog / Archive Layout & Styling
		register_setting( 'webtivus_settings_group', 'webtivus_catalog_show_hero', array( 'sanitize_callback' => 'sanitize_text_field' ) );
		register_setting( 'webtivus_settings_group', 'webtivus_catalog_hero_badge', array( 'sanitize_callback' => 'sanitize_text_field' ) );
		register_setting( 'webtivus_settings_group', 'webtivus_catalog_hero_title', array( 'sanitize_callback' => 'sanitize_text_field' ) );
		register_setting( 'webtivus_settings_group', 'webtivus_catalog_hero_subtitle', array( 'sanitize_callback' => 'sanitize_textarea_field' ) );
		register_setting( 'webtivus_settings_group', 'webtivus_catalog_hero_pill1', array( 'sanitize_callback' => 'sanitize_text_field' ) );
		register_setting( 'webtivus_settings_group', 'webtivus_catalog_hero_pill2', array( 'sanitize_callback' => 'sanitize_text_field' ) );
		register_setting( 'webtivus_settings_group', 'webtivus_catalog_hero_pill3', array( 'sanitize_callback' => 'sanitize_text_field' ) );
		register_setting( 'webtivus_settings_group', 'webtivus_catalog_show_hero_card', array( 'sanitize_callback' => 'sanitize_text_field' ) );
		register_setting( 'webtivus_settings_group', 'webtivus_catalog_show_search', array( 'sanitize_callback' => 'sanitize_text_field' ) );
		register_setting( 'webtivus_settings_group', 'webtivus_catalog_show_filter', array( 'sanitize_callback' => 'sanitize_text_field' ) );
		register_setting( 'webtivus_settings_group', 'webtivus_catalog_show_sort', array( 'sanitize_callback' => 'sanitize_text_field' ) );
		register_setting( 'webtivus_settings_group', 'webtivus_catalog_columns', array( 'sanitize_callback' => 'absint' ) );
		register_setting( 'webtivus_settings_group', 'webtivus_card_border_radius', array( 'sanitize_callback' => 'sanitize_text_field' ) );
		register_setting( 'webtivus_settings_group', 'webtivus_card_shadow', array( 'sanitize_callback' => 'sanitize_text_field' ) );

		// 📄 Single Course Page Layout Settings
		register_setting( 'webtivus_settings_group', 'webtivus_single_course_layout', array( 'sanitize_callback' => 'sanitize_text_field' ) );
		register_setting( 'webtivus_settings_group', 'webtivus_single_show_learning_outcomes', array( 'sanitize_callback' => 'sanitize_text_field' ) );
		register_setting( 'webtivus_settings_group', 'webtivus_single_show_curriculum', array( 'sanitize_callback' => 'sanitize_text_field' ) );
		register_setting( 'webtivus_settings_group', 'webtivus_single_show_features', array( 'sanitize_callback' => 'sanitize_text_field' ) );
	}

	public static function hex_to_rgb( $hex ) {
		$hex = ltrim( $hex, '#' );
		if ( strlen( $hex ) === 3 ) {
			$r = hexdec( substr( $hex, 0, 1 ) . substr( $hex, 0, 1 ) );
			$g = hexdec( substr( $hex, 1, 1 ) . substr( $hex, 1, 1 ) );
			$b = hexdec( substr( $hex, 2, 1 ) . substr( $hex, 2, 1 ) );
		} elseif ( strlen( $hex ) === 6 ) {
			$r = hexdec( substr( $hex, 0, 2 ) );
			$g = hexdec( substr( $hex, 2, 2 ) );
			$b = hexdec( substr( $hex, 4, 2 ) );
		} else {
			return '16, 185, 129';
		}
		return "$r, $g, $b";
	}

	public static function output_dynamic_colors_css() {
		$primary       = get_option( 'webtivus_primary_color', '#10b981' );
		$primary_hover = get_option( 'webtivus_primary_hover_color', '#059669' );
		$accent        = get_option( 'webtivus_accent_color', '#34d399' );
		$dark_bg       = get_option( 'webtivus_player_dark_bg', '#0b0f19' );
		$hero_start    = get_option( 'webtivus_hero_bg_start', '#0b1120' );
		$hero_end      = get_option( 'webtivus_hero_bg_end', '#1e293b' );
		$font_family   = get_option( 'webtivus_font_family', 'system' );
		$card_radius   = get_option( 'webtivus_card_border_radius', '16px' );
		$primary_rgb   = self::hex_to_rgb( $primary );

		$font_stack = ( 'system' === $font_family || empty( $font_family ) )
			? '-apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif'
			: "'" . esc_attr( $font_family ) . "', -apple-system, BlinkMacSystemFont, sans-serif";
		?>
		<style id="webtivus-dynamic-branding">
			:root {
				--webtivus-primary: <?php echo esc_attr( $primary ); ?>;
				--webtivus-primary-hover: <?php echo esc_attr( $primary_hover ); ?>;
				--webtivus-accent: <?php echo esc_attr( $accent ); ?>;
				--webtivus-dark-bg: <?php echo esc_attr( $dark_bg ); ?>;
				--webtivus-hero-start: <?php echo esc_attr( $hero_start ); ?>;
				--webtivus-hero-end: <?php echo esc_attr( $hero_end ); ?>;
				--webtivus-card-radius: <?php echo esc_attr( $card_radius ); ?>;
				--webtivus-primary-rgb: <?php echo esc_attr( $primary_rgb ); ?>;
				--webtivus-font-family: <?php echo esc_html( $font_stack ); ?>;
			}

			/* Global Typography */
			.webtivus-catalog-wrap,
			.webtivus-course-card,
			.webtivus-single-card-embed,
			.webtivus-course-landing,
			.webtivus-player-app,
			.webtivus-student-dash-wrap,
			.webtivus-instructor-dash-wrap {
				font-family: var(--webtivus-font-family) !important;
			}

			/* Hero Banner Dynamic Background & Styling */
			.webtivus-catalog-hero {
				background: linear-gradient(135deg, var(--webtivus-hero-start) 0%, #0f172a 50%, var(--webtivus-hero-end) 100%) !important;
			}
			.webtivus-hero-badge {
				color: var(--webtivus-accent) !important;
				border-color: rgba(var(--webtivus-primary-rgb), 0.35) !important;
				background: rgba(var(--webtivus-primary-rgb), 0.15) !important;
			}
			.h-stat-pill strong {
				color: var(--webtivus-accent) !important;
			}

			/* Category Pills: Full theme button reset & clean branding */
			button.webtivus-cat-pill,
			.webtivus-cat-pill {
				background: #ffffff !important;
				color: #475569 !important;
				border: 1.5px solid #e2e8f0 !important;
				box-shadow: 0 1px 2px rgba(0,0,0,0.03) !important;
				outline: none !important;
			}
			button.webtivus-cat-pill:hover,
			.webtivus-cat-pill:hover {
				background: #f8fafc !important;
				color: #0f172a !important;
				border-color: var(--webtivus-primary) !important;
			}
			button.webtivus-cat-pill.active,
			.webtivus-cat-pill.active {
				background: var(--webtivus-primary) !important;
				color: #ffffff !important;
				border-color: var(--webtivus-primary) !important;
				box-shadow: 0 4px 14px rgba(var(--webtivus-primary-rgb), 0.35) !important;
			}

			/* Theme / Hello Elementor Button Reset (#c36 leak prevention) */
			.webtivus-course-landing button,
			.webtivus-course-landing [type="button"],
			.webtivus-course-landing [type="submit"],
			.webtivus-course-single-page button,
			.webtivus-course-single-page [type="button"],
			.webtivus-course-single-page [type="submit"],
			.webtivus-catalog-wrap button,
			.webtivus-catalog-wrap [type="button"],
			.webtivus-catalog-wrap [type="submit"],
			.webtivus-modal-card button,
			.webtivus-modal-card [type="button"],
			.webtivus-modal-card [type="submit"],
			.webtivus-student-auth-container button,
			.webtivus-student-auth-container [type="button"],
			.webtivus-student-auth-container [type="submit"],
			.webtivus-auth-card button,
			.webtivus-auth-card [type="button"],
			.webtivus-auth-card [type="submit"],
			.webtivus-student-dash-wrap button,
			.webtivus-student-dash-wrap [type="button"],
			.webtivus-student-dash-wrap [type="submit"],
			.webtivus-instructor-dash-wrap button,
			.webtivus-instructor-dash-wrap [type="button"],
			.webtivus-instructor-dash-wrap [type="submit"],
			.auth-tab-btn,
			.btn-auth-submit {
				border-color: #cbd5e1;
				color: inherit;
				background-color: transparent;
			}

			/* Auth Tabs Explicit Reset & Styling (Complete immunity to #c36) */
			.webtivus-auth-tabs .auth-tab-btn,
			.webtivus-auth-tabs button.auth-tab-btn,
			.webtivus-auth-tabs [type="button"].auth-tab-btn,
			.webtivus-auth-card .webtivus-auth-tabs button {
				background: transparent !important;
				color: #64748b !important;
				border: none !important;
				outline: none !important;
				box-shadow: none !important;
			}
			.webtivus-auth-tabs .auth-tab-btn:hover,
			.webtivus-auth-tabs button.auth-tab-btn:hover {
				background: #e2e8f0 !important;
				color: #0f172a !important;
				border: none !important;
				outline: none !important;
				box-shadow: none !important;
			}
			.webtivus-auth-tabs .auth-tab-btn:focus,
			.webtivus-auth-tabs .auth-tab-btn:active,
			.webtivus-auth-tabs button.auth-tab-btn:focus,
			.webtivus-auth-tabs button.auth-tab-btn:active {
				background: transparent !important;
				color: #64748b !important;
				border: none !important;
				outline: none !important;
				box-shadow: none !important;
			}
			.webtivus-auth-tabs .auth-tab-btn.active,
			.webtivus-auth-tabs button.auth-tab-btn.active,
			.webtivus-auth-tabs [type="button"].auth-tab-btn.active,
			.webtivus-auth-tabs .auth-tab-btn.active:hover,
			.webtivus-auth-tabs .auth-tab-btn.active:focus,
			.webtivus-auth-tabs .auth-tab-btn.active:active {
				background: #ffffff !important;
				color: #0f172a !important;
				border: 1px solid #e2e8f0 !important;
				box-shadow: 0 2px 8px rgba(0, 0, 0, 0.06) !important;
				font-weight: 700 !important;
				outline: none !important;
			}

			/* Complete & Main Action Buttons (Primary Site Colors) */
			.webtivus-btn-complete,
			.webtivus-btn-complete-bottom,
			.webtivus-btn-primary,
			.webtivus-card-btn.btn-view,
			.webtivus-btn-cta-main,
			.btn-auth-submit,
			button.btn-auth-submit,
			input[type="submit"].btn-auth-submit,
			#btn-register-submit,
			#btn-login-submit,
			#btn-enroll-now,
			#btn-enroll-now-direct,
			#btn-free-enroll-direct,
			#btn-free-enroll-login,
			#btn-submit-modal-login,
			#btn-submit-modal-register,
			#btn-submit-manual-trx,
			#btn-wc-direct-checkout,
			#btn-start-quiz,
			#btn-finish-quiz,
			#btn-send-ai-question,
			#btn-activate-instructor-role,
			#btn-save-instructor-profile,
			#btn-submit-withdrawal,
			#btn-create-course-submit {
				background: var(--webtivus-primary) !important;
				color: #ffffff !important;
				border: 1px solid var(--webtivus-primary) !important;
				text-decoration: none !important;
				outline: none !important;
			}

			.webtivus-btn-complete:hover,
			.webtivus-btn-complete:focus,
			.webtivus-btn-complete:active,
			.webtivus-btn-complete-bottom:hover,
			.webtivus-btn-complete-bottom:focus,
			.webtivus-btn-complete-bottom:active,
			.webtivus-btn-primary:hover,
			.webtivus-btn-primary:focus,
			.webtivus-btn-primary:active,
			.webtivus-card-btn.btn-view:hover,
			.webtivus-card-btn.btn-view:focus,
			.webtivus-card-btn.btn-view:active,
			.webtivus-btn-cta-main:hover,
			.webtivus-btn-cta-main:focus,
			.webtivus-btn-cta-main:active,
			.btn-auth-submit:hover,
			.btn-auth-submit:focus,
			.btn-auth-submit:active,
			button.btn-auth-submit:hover,
			button.btn-auth-submit:focus,
			button.btn-auth-submit:active,
			#btn-register-submit:hover,
			#btn-register-submit:focus,
			#btn-register-submit:active,
			#btn-login-submit:hover,
			#btn-login-submit:focus,
			#btn-login-submit:active,
			#btn-enroll-now:hover,
			#btn-enroll-now:focus,
			#btn-enroll-now:active,
			#btn-enroll-now-direct:hover,
			#btn-enroll-now-direct:focus,
			#btn-enroll-now-direct:active,
			#btn-free-enroll-direct:hover,
			#btn-free-enroll-direct:focus,
			#btn-free-enroll-direct:active,
			#btn-free-enroll-login:hover,
			#btn-free-enroll-login:focus,
			#btn-free-enroll-login:active,
			#btn-submit-modal-login:hover,
			#btn-submit-modal-login:focus,
			#btn-submit-modal-login:active,
			#btn-submit-modal-register:hover,
			#btn-submit-modal-register:focus,
			#btn-submit-modal-register:active,
			#btn-submit-manual-trx:hover,
			#btn-submit-manual-trx:focus,
			#btn-submit-manual-trx:active,
			#btn-wc-direct-checkout:hover,
			#btn-wc-direct-checkout:focus,
			#btn-wc-direct-checkout:active,
			#btn-start-quiz:hover,
			#btn-start-quiz:focus,
			#btn-start-quiz:active,
			#btn-finish-quiz:hover,
			#btn-finish-quiz:focus,
			#btn-finish-quiz:active,
			#btn-send-ai-question:hover,
			#btn-send-ai-question:focus,
			#btn-send-ai-question:active,
			#btn-activate-instructor-role:hover,
			#btn-activate-instructor-role:focus,
			#btn-activate-instructor-role:active,
			#btn-save-instructor-profile:hover,
			#btn-save-instructor-profile:focus,
			#btn-save-instructor-profile:active,
			#btn-submit-withdrawal:hover,
			#btn-submit-withdrawal:focus,
			#btn-submit-withdrawal:active,
			#btn-create-course-submit:hover,
			#btn-create-course-submit:focus,
			#btn-create-course-submit:active {
				background: var(--webtivus-primary-hover) !important;
				border-color: var(--webtivus-primary-hover) !important;
				color: #ffffff !important;
				outline: none !important;
			}

			/* Secondary Buttons: Share and Expand All (Prevent #c36 on hover/focus) */
			.btn-share-course,
			button.btn-share-course {
				background: #f8fafc !important;
				border: 1.5px solid #e2e8f0 !important;
				color: #475569 !important;
				border-radius: 8px !important;
				box-shadow: none !important;
				outline: none !important;
			}
			.btn-share-course:hover,
			.btn-share-course:focus,
			.btn-share-course:active,
			button.btn-share-course:hover,
			button.btn-share-course:focus,
			button.btn-share-course:active {
				background: #ffffff !important;
				border-color: var(--webtivus-primary) !important;
				color: var(--webtivus-primary) !important;
				box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05) !important;
				outline: none !important;
			}

			.webtivus-btn-toggle-all,
			button.webtivus-btn-toggle-all {
				background: #ffffff !important;
				border: 1.5px solid #cbd5e1 !important;
				color: var(--webtivus-primary) !important;
				border-radius: 8px !important;
				outline: none !important;
			}
			.webtivus-btn-toggle-all:hover,
			.webtivus-btn-toggle-all:focus,
			.webtivus-btn-toggle-all:active,
			button.webtivus-btn-toggle-all:hover,
			button.webtivus-btn-toggle-all:focus,
			button.webtivus-btn-toggle-all:active {
				background: rgba(var(--webtivus-primary-rgb), 0.08) !important;
				border-color: var(--webtivus-primary) !important;
				color: var(--webtivus-primary-hover) !important;
				outline: none !important;
			}

			/* Modal copy account buttons & active tabs */
			.btn-copy-acc,
			button.btn-copy-acc {
				background: #ffffff !important;
				border: 1px solid #cbd5e1 !important;
				color: #475569 !important;
			}
			.btn-copy-acc:hover,
			button.btn-copy-acc:hover {
				border-color: var(--webtivus-primary) !important;
				color: var(--webtivus-primary) !important;
			}
			.webtivus-m-tab.active {
				background: var(--webtivus-primary) !important;
				border-color: var(--webtivus-primary) !important;
				color: #ffffff !important;
			}

			/* Enrolled button */
			.webtivus-card-btn.btn-enrolled {
				background: rgba(var(--webtivus-primary-rgb), 0.12) !important;
				color: var(--webtivus-primary-hover) !important;
				border: 1px solid rgba(var(--webtivus-primary-rgb), 0.3) !important;
			}
			.webtivus-card-btn.btn-enrolled:hover {
				background: var(--webtivus-primary) !important;
				color: #ffffff !important;
			}

			/* Cards */
			.webtivus-course-card {
				border-radius: var(--webtivus-card-radius) !important;
			}
			.webtivus-card-title a:hover {
				color: var(--webtivus-primary) !important;
			}

			/* Search input focus */
			.webtivus-search-box input:focus {
				border-color: var(--webtivus-primary) !important;
				box-shadow: 0 0 0 3px rgba(var(--webtivus-primary-rgb), 0.18) !important;
			}

			/* AI Assistant Toggle & Chat */
			.webtivus-btn-ai-toggle {
				background: var(--webtivus-primary-hover) !important;
				color: #ffffff !important;
			}
			.ai-msg.user {
				background: var(--webtivus-primary-hover) !important;
				color: #ffffff !important;
			}

			/* Progress Bars */
			.topbar-center .webtivus-progress-bar,
			.webtivus-progress-bar {
				background: linear-gradient(90deg, var(--webtivus-primary), var(--webtivus-primary-hover)) !important;
			}

			/* Curriculum & Playlist Toggle */
			.webtivus-btn-playlist-toggle {
				color: var(--webtivus-accent) !important;
				border-color: rgba(var(--webtivus-primary-rgb), 0.4) !important;
			}
			.webtivus-btn-playlist-toggle:hover {
				background: var(--webtivus-primary) !important;
				color: #ffffff !important;
			}

			/* Topbar Pagination & Nav Buttons */
			.top-nav-btn:hover {
				background: var(--webtivus-primary) !important;
				color: #ffffff !important;
			}
			.nav-arrow {
				color: var(--webtivus-primary) !important;
			}
			.webtivus-nav-btn:hover {
				border-color: var(--webtivus-primary) !important;
			}
			.webtivus-nav-btn.prev,
			.webtivus-nav-btn.next {
				border-color: rgba(var(--webtivus-primary-rgb), 0.4) !important;
			}

			/* Curriculum Active Playing Lesson */
			.topic-items li.current-playing a {
				color: var(--webtivus-accent) !important;
				border-left: 4px solid var(--webtivus-primary) !important;
				background: rgba(var(--webtivus-primary-rgb), 0.15) !important;
			}
			.topic-items li.is-done .icon {
				color: var(--webtivus-primary) !important;
			}

			/* Dark Mode Player Background */
			body.webtivus-player-body,
			body.webtivus-quiz-body,
			.webtivus-player-app.theme-dark {
				background: var(--webtivus-dark-bg) !important;
			}
			.theme-dark .webtivus-player-main {
				background: var(--webtivus-dark-bg) !important;
			}

			/* Student & Instructor Dashboard Navigation */
			.webtivus-dash-nav li.active a,
			.webtivus-dash-nav li.active a:hover,
			.webtivus-dash-nav li.active a:focus,
			.webtivus-dash-nav li.active a:active {
				background: var(--webtivus-primary) !important;
				color: #ffffff !important;
			}
			.webtivus-dash-nav li:not(.active) a:hover {
				color: var(--webtivus-primary) !important;
				background: #f1f5f9 !important;
			}
			.dash-avatar {
				border-color: var(--webtivus-primary) !important;
			}
			.dash-badge-student {
				background: rgba(var(--webtivus-primary-rgb), 0.15) !important;
				color: var(--webtivus-primary-hover) !important;
			}
			.webtivus-check-icon,
			.webtivus-feature-checklist li .dashicons,
			.webtivus-feature-checklist span.dashicons {
				color: var(--webtivus-primary) !important;
			}
			.webtivus-price-badge.free {
				background: var(--webtivus-primary) !important;
			}
			.preview-badge,
			.start-badge {
				background: rgba(var(--webtivus-primary-rgb), 0.12) !important;
				color: var(--webtivus-primary-hover) !important;
			}
			.webtivus-modal-tabs .webtivus-m-tab.active {
				color: var(--webtivus-primary-hover) !important;
				border-bottom: 2px solid var(--webtivus-primary) !important;
			}
		</style>
		<?php
	}

	/**
	 * Render Standalone Shortcodes & Page Builder Screen
	 */
	public static function render_shortcodes_page() {
		?>
		<div class="wrap webtivus-settings-wrap">
			<h1>📋 Webtivus LMS Shortcodes & Page Builder</h1>
			<p style="color:#64748b; font-size:14px; margin-top:4px;">
				Generate, customize, and copy shortcodes to embed course catalogs, featured grids, student portals, and course cards on any page or Elementor.
			</p>

			<?php self::render_shortcodes_builder_tab(); ?>
		</div>
		<?php
	}

	/**
	 * Render Full Settings Page with Live Tabs
	 */
	public static function render_settings_page() {
		$primary       = get_option( 'webtivus_primary_color', '#10b981' );
		$primary_hover = get_option( 'webtivus_primary_hover_color', '#059669' );
		$accent        = get_option( 'webtivus_accent_color', '#34d399' );
		$dark_bg       = get_option( 'webtivus_player_dark_bg', '#0b0f19' );
		$hero_start    = get_option( 'webtivus_hero_bg_start', '#0b1120' );
		$hero_end      = get_option( 'webtivus_hero_bg_end', '#1e293b' );
		$font_family   = get_option( 'webtivus_font_family', 'system' );

		// Layout options
		$show_hero     = get_option( 'webtivus_catalog_show_hero', 'yes' );
		$hero_badge    = get_option( 'webtivus_catalog_hero_badge', '🎓 WEBTIVUS LMS ACADEMY' );
		$hero_title    = get_option( 'webtivus_catalog_hero_title', 'Explore Our Masterclass Courses' );
		$hero_subtitle = get_option( 'webtivus_catalog_hero_subtitle', 'Level up your skills with project-driven courses, interactive live code sandboxes, proctored quizzes, and verified certificates.' );
		$hero_pill1    = get_option( 'webtivus_catalog_hero_pill1', 'Specialized Courses' );
		$hero_pill2    = get_option( 'webtivus_catalog_hero_pill2', 'Project & Quiz Driven' );
		$hero_pill3    = get_option( 'webtivus_catalog_hero_pill3', 'In-Player AI Tutor' );
		$show_hero_card= get_option( 'webtivus_catalog_show_hero_card', 'yes' );
		$show_search   = get_option( 'webtivus_catalog_show_search', 'yes' );
		$show_filter   = get_option( 'webtivus_catalog_show_filter', 'yes' );
		$show_sort     = get_option( 'webtivus_catalog_show_sort', 'yes' );
		$columns       = get_option( 'webtivus_catalog_columns', '3' );
		$card_radius   = get_option( 'webtivus_card_border_radius', '16px' );
		$card_shadow   = get_option( 'webtivus_card_shadow', 'modern' );

		// Single course options
		$single_layout = get_option( 'webtivus_single_course_layout', 'sidebar_right' );
		$single_outcomes= get_option( 'webtivus_single_show_learning_outcomes', 'yes' );
		$single_curric = get_option( 'webtivus_single_show_curriculum', 'yes' );
		$single_feat   = get_option( 'webtivus_single_show_features', 'yes' );
		?>
		<div class="wrap webtivus-settings-wrap">
			<h1 style="display:flex; align-items:center; gap:10px; margin-bottom:15px;">
				<span>⚙️ Webtivus LMS Control Center</span>
				<span style="font-size:12px; background:#10b981; color:#fff; padding:3px 10px; border-radius:20px; font-weight:600;">Next-Gen LMS</span>
			</h1>

			<!-- Tab Navigation Bar -->
			<div class="webtivus-admin-tabs-nav" style="display:flex; gap:6px; margin-bottom:20px; border-bottom:2px solid #e2e8f0; padding-bottom:0;">
				<button type="button" class="webtivus-admin-tab-btn active" data-tab="tab-branding" style="padding:10px 18px; border:none; background:transparent; font-size:14px; font-weight:700; color:#0f172a; border-bottom:3px solid #10b981; cursor:pointer;">
					🎨 Branding, Colors & Font
				</button>
				<button type="button" class="webtivus-admin-tab-btn" data-tab="tab-catalog" style="padding:10px 18px; border:none; background:transparent; font-size:14px; font-weight:600; color:#64748b; cursor:pointer;">
					🏛️ Archive & Catalog Layout
				</button>
				<button type="button" class="webtivus-admin-tab-btn" data-tab="tab-single" style="padding:10px 18px; border:none; background:transparent; font-size:14px; font-weight:600; color:#64748b; cursor:pointer;">
					📄 Single Course Page
				</button>
				<button type="button" class="webtivus-admin-tab-btn" data-tab="tab-shortcodes" style="padding:10px 18px; border:none; background:transparent; font-size:14px; font-weight:600; color:#64748b; cursor:pointer;">
					📋 Shortcodes Manager
				</button>
				<button type="button" class="webtivus-admin-tab-btn" data-tab="tab-monetization" style="padding:10px 18px; border:none; background:transparent; font-size:14px; font-weight:600; color:#64748b; cursor:pointer;">
					💵 Monetization
				</button>
				<button type="button" class="webtivus-admin-tab-btn" data-tab="tab-security" style="padding:10px 18px; border:none; background:transparent; font-size:14px; font-weight:600; color:#64748b; cursor:pointer;">
					🛡️ Anti-Piracy & AI
				</button>
			</div>

			<form method="post" action="options.php">
				<?php settings_fields( 'webtivus_settings_group' ); ?>
				<?php do_settings_sections( 'webtivus_settings_group' ); ?>

				<!-- TAB 1: 🎨 Branding, Colors & Font -->
				<div class="webtivus-admin-tab-pane" id="tab-branding">
					<div class="webtivus-settings-card">
						<h2>🎨 Branding, Theme Colors & Styling</h2>
						<p style="color: #64748b; margin-top: 0; font-size: 14px;">
							Customize the color palette, buttons, hero gradient, and typography across the entire LMS platform.
						</p>

						<!-- Quick 1-Click Preset Palettes -->
						<div style="margin-bottom: 22px; padding: 15px 18px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px;">
							<strong style="display: block; margin-bottom: 12px; font-size: 13px; color: #1e293b;">⚡ 1-Click Color Preset Palettes:</strong>
							<div style="display: flex; gap: 10px; flex-wrap: wrap;">
								<button type="button" class="button preset-color-btn" data-primary="#10b981" data-hover="#059669" data-accent="#34d399" data-bg="#0b0f19" data-hstart="#064e3b" data-hend="#0f172a" style="background:#10b981; color:#fff; border:none; font-weight:600; padding:6px 14px; border-radius:6px; cursor:pointer;">🟢 Emerald Green</button>
								<button type="button" class="button preset-color-btn" data-primary="#2563eb" data-hover="#1d4ed8" data-accent="#60a5fa" data-bg="#0b1120" data-hstart="#1e3a8a" data-hend="#0f172a" style="background:#2563eb; color:#fff; border:none; font-weight:600; padding:6px 14px; border-radius:6px; cursor:pointer;">🔵 Royal Blue</button>
								<button type="button" class="button preset-color-btn" data-primary="#8b5cf6" data-hover="#7c3aed" data-accent="#c084fc" data-bg="#0f0c1b" data-hstart="#3b0764" data-hend="#0f172a" style="background:#8b5cf6; color:#fff; border:none; font-weight:600; padding:6px 14px; border-radius:6px; cursor:pointer;">🟣 Modern Purple</button>
								<button type="button" class="button preset-color-btn" data-primary="#f59e0b" data-hover="#d97706" data-accent="#fbbf24" data-bg="#140f07" data-hstart="#78350f" data-hend="#0f172a" style="background:#f59e0b; color:#fff; border:none; font-weight:600; padding:6px 14px; border-radius:6px; cursor:pointer;">🟠 Amber / Gold</button>
								<button type="button" class="button preset-color-btn" data-primary="#e11d48" data-hover="#be123c" data-accent="#fb7185" data-bg="#16080d" data-hstart="#881337" data-hend="#0f172a" style="background:#e11d48; color:#fff; border:none; font-weight:600; padding:6px 14px; border-radius:6px; cursor:pointer;">🔴 Crimson Rose</button>
								<button type="button" class="button preset-color-btn" data-primary="#06b6d4" data-hover="#0891b2" data-accent="#22d3ee" data-bg="#081418" data-hstart="#164e63" data-hend="#0f172a" style="background:#06b6d4; color:#fff; border:none; font-weight:600; padding:6px 14px; border-radius:6px; cursor:pointer;">🩵 Cyber Cyan</button>
							</div>
						</div>

						<table class="form-table">
							<tr>
								<th scope="row">Primary Brand / Action Color</th>
								<td>
									<div style="display:flex; align-items:center; gap:10px;">
										<input type="color" id="picker_primary" value="<?php echo esc_attr( $primary ); ?>" style="width:48px; height:36px; padding:0; border:1px solid #ccd0d4; border-radius:4px; cursor:pointer;">
										<input type="text" name="webtivus_primary_color" id="webtivus_primary_color" value="<?php echo esc_attr( $primary ); ?>" class="regular-text" style="width:110px; font-family:monospace; font-weight:600;">
									</div>
									<p class="description">Used for Mark Complete buttons, Enroll buttons, and active filter pills.</p>
								</td>
							</tr>
							<tr>
								<th scope="row">Secondary / Button Hover Color</th>
								<td>
									<div style="display:flex; align-items:center; gap:10px;">
										<input type="color" id="picker_hover" value="<?php echo esc_attr( $primary_hover ); ?>" style="width:48px; height:36px; padding:0; border:1px solid #ccd0d4; border-radius:4px; cursor:pointer;">
										<input type="text" name="webtivus_primary_hover_color" id="webtivus_primary_hover_color" value="<?php echo esc_attr( $primary_hover ); ?>" class="regular-text" style="width:110px; font-family:monospace; font-weight:600;">
									</div>
									<p class="description">Used for button hover states, AI Tutor button, and progress bar gradient.</p>
								</td>
							</tr>
							<tr>
								<th scope="row">Accent / Highlight Tint Color</th>
								<td>
									<div style="display:flex; align-items:center; gap:10px;">
										<input type="color" id="picker_accent" value="<?php echo esc_attr( $accent ); ?>" style="width:48px; height:36px; padding:0; border:1px solid #ccd0d4; border-radius:4px; cursor:pointer;">
										<input type="text" name="webtivus_accent_color" id="webtivus_accent_color" value="<?php echo esc_attr( $accent ); ?>" class="regular-text" style="width:110px; font-family:monospace; font-weight:600;">
									</div>
									<p class="description">Used for active lesson highlights, hero badges, and navigation arrows.</p>
								</td>
							</tr>
							<tr>
								<th scope="row">Hero Gradient Start Color</th>
								<td>
									<div style="display:flex; align-items:center; gap:10px;">
										<input type="color" id="picker_hero_start" value="<?php echo esc_attr( $hero_start ); ?>" style="width:48px; height:36px; padding:0; border:1px solid #ccd0d4; border-radius:4px; cursor:pointer;">
										<input type="text" name="webtivus_hero_bg_start" id="webtivus_hero_bg_start" value="<?php echo esc_attr( $hero_start ); ?>" class="regular-text" style="width:110px; font-family:monospace; font-weight:600;">
									</div>
									<p class="description">Left gradient starting tone for the Course Catalog Hero banner.</p>
								</td>
							</tr>
							<tr>
								<th scope="row">Hero Gradient End Color</th>
								<td>
									<div style="display:flex; align-items:center; gap:10px;">
										<input type="color" id="picker_hero_end" value="<?php echo esc_attr( $hero_end ); ?>" style="width:48px; height:36px; padding:0; border:1px solid #ccd0d4; border-radius:4px; cursor:pointer;">
										<input type="text" name="webtivus_hero_bg_end" id="webtivus_hero_bg_end" value="<?php echo esc_attr( $hero_end ); ?>" class="regular-text" style="width:110px; font-family:monospace; font-weight:600;">
									</div>
									<p class="description">Right gradient ending tone for the Course Catalog Hero banner.</p>
								</td>
							</tr>
							<tr>
								<th scope="row">Player Dark Mode Background</th>
								<td>
									<div style="display:flex; align-items:center; gap:10px;">
										<input type="color" id="picker_dark_bg" value="<?php echo esc_attr( $dark_bg ); ?>" style="width:48px; height:36px; padding:0; border:1px solid #ccd0d4; border-radius:4px; cursor:pointer;">
										<input type="text" name="webtivus_player_dark_bg" id="webtivus_player_dark_bg" value="<?php echo esc_attr( $dark_bg ); ?>" class="regular-text" style="width:110px; font-family:monospace; font-weight:600;">
									</div>
									<p class="description">Deep distraction-free background color for course player in dark mode.</p>
								</td>
							</tr>
							<tr>
								<th scope="row">Global Typography / Font Family</th>
								<td>
									<select name="webtivus_font_family" id="webtivus_font_family" class="regular-text">
										<option value="system" <?php selected( $font_family, 'system' ); ?>>System Default (-apple-system, Segoe UI, Roboto)</option>
										<option value="Plus Jakarta Sans" <?php selected( $font_family, 'Plus Jakarta Sans' ); ?>>Plus Jakarta Sans (Modern SaaS)</option>
										<option value="Inter" <?php selected( $font_family, 'Inter' ); ?>>Inter (Clean & Professional)</option>
										<option value="Poppins" <?php selected( $font_family, 'Poppins' ); ?>>Poppins (Geometric & Friendly)</option>
										<option value="Outfit" <?php selected( $font_family, 'Outfit' ); ?>>Outfit (Contemporary Tech)</option>
										<option value="Montserrat" <?php selected( $font_family, 'Montserrat' ); ?>>Montserrat (Bold & Modern)</option>
										<option value="Roboto" <?php selected( $font_family, 'Roboto' ); ?>>Roboto (Standard Material)</option>
									</select>
									<p class="description">Applies clean Google Font across Course Catalog, Player, Cards, and Dashboard.</p>
								</td>
							</tr>
						</table>
					</div>
				</div>

				<!-- TAB 2: 🏛️ Course Archive & Catalog Layout -->
				<div class="webtivus-admin-tab-pane" id="tab-catalog" style="display: none;">
					<div class="webtivus-settings-card">
						<h2>🏛️ Course Archive & Catalog Layout Customizer</h2>
						<p style="color: #64748b; margin-top: 0; font-size: 14px;">
							Manage the header hero banner, search bar, category filters, and card presentation on <a href="<?php echo esc_url( home_url( '/courses/' ) ); ?>" target="_blank">/courses/</a>.
						</p>

						<table class="form-table">
							<tr>
								<th scope="row">Show Hero Banner</th>
								<td>
									<label>
										<input type="checkbox" name="webtivus_catalog_show_hero" value="yes" <?php checked( $show_hero, 'yes' ); ?>>
										Display the top visual hero banner on the course archive page.
									</label>
								</td>
							</tr>
							<tr>
								<th scope="row">Hero Top Badge Text</th>
								<td>
									<input type="text" name="webtivus_catalog_hero_badge" value="<?php echo esc_attr( $hero_badge ); ?>" class="regular-text">
								</td>
							</tr>
							<tr>
								<th scope="row">Hero Main Headline</th>
								<td>
									<input type="text" name="webtivus_catalog_hero_title" value="<?php echo esc_attr( $hero_title ); ?>" class="large-text">
								</td>
							</tr>
							<tr>
								<th scope="row">Hero Subtitle / Description</th>
								<td>
									<textarea name="webtivus_catalog_hero_subtitle" rows="3" class="large-text"><?php echo esc_textarea( $hero_subtitle ); ?></textarea>
								</td>
							</tr>
							<tr>
								<th scope="row">Hero Metric Pills</th>
								<td>
									<div style="display:flex; flex-direction:column; gap:8px;">
										<input type="text" name="webtivus_catalog_hero_pill1" value="<?php echo esc_attr( $hero_pill1 ); ?>" placeholder="Pill 1: Specialized Courses" class="regular-text">
										<input type="text" name="webtivus_catalog_hero_pill2" value="<?php echo esc_attr( $hero_pill2 ); ?>" placeholder="Pill 2: Project & Quiz Driven" class="regular-text">
										<input type="text" name="webtivus_catalog_hero_pill3" value="<?php echo esc_attr( $hero_pill3 ); ?>" placeholder="Pill 3: In-Player AI Tutor" class="regular-text">
									</div>
								</td>
							</tr>
							<tr>
								<th scope="row">Show Hero Feature Showcase Card</th>
								<td>
									<label>
										<input type="checkbox" name="webtivus_catalog_show_hero_card" value="yes" <?php checked( $show_hero_card, 'yes' ); ?>>
										Show the right-side interactive glass card highlighting Code Sandboxes, Proctoring & Certificates.
									</label>
								</td>
							</tr>
							<tr>
								<th scope="row">Toolbar Controls</th>
								<td>
									<p><label><input type="checkbox" name="webtivus_catalog_show_search" value="yes" <?php checked( $show_search, 'yes' ); ?>> <strong>Show Live Search Box</strong> (Instant real-time search)</label></p>
									<p><label><input type="checkbox" name="webtivus_catalog_show_filter" value="yes" <?php checked( $show_filter, 'yes' ); ?>> <strong>Show Category Filter Pills</strong></label></p>
									<p><label><input type="checkbox" name="webtivus_catalog_show_sort" value="yes" <?php checked( $show_sort, 'yes' ); ?>> <strong>Show Sort Dropdown</strong> (Newest, Price, Title)</label></p>
								</td>
							</tr>
							<tr>
								<th scope="row">Default Grid Columns</th>
								<td>
									<select name="webtivus_catalog_columns" class="small-text">
										<option value="2" <?php selected( $columns, '2' ); ?>>2 Columns</option>
										<option value="3" <?php selected( $columns, '3' ); ?>>3 Columns (Recommended)</option>
										<option value="4" <?php selected( $columns, '4' ); ?>>4 Columns</option>
									</select>
								</td>
							</tr>
							<tr>
								<th scope="row">Course Card Border Radius</th>
								<td>
									<select name="webtivus_card_border_radius" class="small-text">
										<option value="8px" <?php selected( $card_radius, '8px' ); ?>>8px (Subtle)</option>
										<option value="12px" <?php selected( $card_radius, '12px' ); ?>>12px (Standard)</option>
										<option value="16px" <?php selected( $card_radius, '16px' ); ?>>16px (Modern - Default)</option>
										<option value="20px" <?php selected( $card_radius, '20px' ); ?>>20px (Curved)</option>
										<option value="24px" <?php selected( $card_radius, '24px' ); ?>>24px (Pill style)</option>
									</select>
								</td>
							</tr>
						</table>
					</div>
				</div>

				<!-- TAB 3: 📄 Single Course Page Layout -->
				<div class="webtivus-admin-tab-pane" id="tab-single" style="display: none;">
					<div class="webtivus-settings-card">
						<h2>📄 Single Course Page Layout & Modules</h2>
						<p style="color: #64748b; margin-top: 0; font-size: 14px;">
							Customize the layout architecture and modules of the course landing page.
						</p>

						<table class="form-table">
							<tr>
								<th scope="row">Sidebar Position</th>
								<td>
									<label><input type="radio" name="webtivus_single_course_layout" value="sidebar_right" <?php checked( $single_layout, 'sidebar_right' ); ?>> <strong>Right Sidebar</strong> (Standard Layout)</label> &nbsp;&nbsp;&nbsp;&nbsp;
									<label><input type="radio" name="webtivus_single_course_layout" value="sidebar_left" <?php checked( $single_layout, 'sidebar_left' ); ?>> <strong>Left Sidebar</strong> (Enrollment Box on Left)</label>
								</td>
							</tr>
							<tr>
								<th scope="row">Show/Hide Sections</th>
								<td>
									<p><label><input type="checkbox" name="webtivus_single_show_learning_outcomes" value="yes" <?php checked( $single_outcomes, 'yes' ); ?>> <strong>"What You Will Learn" Checklists</strong></label></p>
									<p><label><input type="checkbox" name="webtivus_single_show_curriculum" value="yes" <?php checked( $single_curric, 'yes' ); ?>> <strong>Curriculum & Modules Accordion</strong></label></p>
									<p><label><input type="checkbox" name="webtivus_single_show_features" value="yes" <?php checked( $single_feat, 'yes' ); ?>> <strong>Course Features Checklist</strong> (Lifetime access, Certificate, AI Tutor)</label></p>
								</td>
							</tr>
						</table>
					</div>
				</div>

				<!-- TAB 4: 📋 Shortcodes & Embeds -->
				<div class="webtivus-admin-tab-pane" id="tab-shortcodes" style="display: none;">
					<?php self::render_shortcodes_builder_tab(); ?>
				</div>

				<!-- TAB 5: 💵 Monetization & Payment Gateways -->
				<div class="webtivus-admin-tab-pane" id="tab-monetization" style="display: none;">
					<div class="webtivus-settings-card" style="margin-bottom: 25px;">
						<h2>💵 General Monetization & Marketplace</h2>
						<table class="form-table">
							<tr>
								<th scope="row">Currency Symbol</th>
								<td>
									<input type="text" name="webtivus_currency_symbol" value="<?php echo esc_attr( get_option( 'webtivus_currency_symbol', '$' ) ); ?>" class="small-text">
									<p class="description">e.g. $, €, £, ¥</p>
								</td>
							</tr>
							<tr>
								<th scope="row">Instructor Commission Rate (%)</th>
								<td>
									<input type="number" name="webtivus_instructor_commission_rate" value="<?php echo esc_attr( get_option( 'webtivus_instructor_commission_rate', '70' ) ); ?>" class="small-text"> %
									<p class="description">Percentage of course sale proceeds going to instructors (remaining goes to platform admin).</p>
								</td>
							</tr>
							<tr>
								<th scope="row">Instructor Course Publishing Approval</th>
								<td>
									<?php $approval_mode = get_option( 'webtivus_instructor_course_approval', 'review' ); ?>
									<select name="webtivus_instructor_course_approval" style="min-width: 280px; font-weight: 600;">
										<option value="review" <?php selected( $approval_mode, 'review' ); ?>>⏳ Admin Review Required (Pending Approval)</option>
										<option value="direct" <?php selected( $approval_mode, 'direct' ); ?>>🚀 Direct Publishing Allowed (Auto-Publish)</option>
									</select>
									<p class="description">When <strong>Admin Review Required</strong> is selected, instructors' new courses are submitted for admin review and stay pending until an administrator approves and publishes them.</p>
								</td>
							</tr>
							<tr>
								<th scope="row">Payment Engine Mode</th>
								<td>
									<?php $cur_mode = get_option( 'webtivus_payment_mode', 'both' ); ?>
									<select name="webtivus_payment_mode" style="min-width: 280px; font-weight: 600;">
										<option value="both" <?php selected( $cur_mode, 'both' ); ?>>🌟 Dual Mode (Direct bKash/Nagad + WooCommerce)</option>
										<option value="offline_only" <?php selected( $cur_mode, 'offline_only' ); ?>>📱 Direct Mobile Banking Only (bKash / Nagad / TrxID)</option>
										<option value="woocommerce_only" <?php selected( $cur_mode, 'woocommerce_only' ); ?>>🛒 WooCommerce Checkout Only</option>
									</select>
									<p class="description">In <strong>Dual Mode</strong>, students can choose between manual bKash/Nagad TrxID submission or automated WooCommerce card/online checkout.</p>
								</td>
							</tr>
						</table>
					</div>

					<!-- Direct Mobile Banking: bKash, Nagad, Rocket -->
					<div class="webtivus-settings-card" style="margin-bottom: 25px;">
						<div style="display: flex; align-items: center; justify-content: space-between; border-bottom: 1px solid #f1f5f9; padding-bottom: 12px; margin-bottom: 18px;">
							<h2 style="margin: 0; font-size: 18px;">📱 Direct Mobile Banking (bKash / Nagad / Rocket TrxID)</h2>
							<span style="background: #dcfce7; color: #166534; font-size: 12px; font-weight: 700; padding: 4px 10px; border-radius: 20px;">Manual TrxID & Admin Approval</span>
						</div>
						<p style="color: #64748b; margin-top: 0;">Students will see these account numbers at checkout to Send Money and submit their Transaction ID (TrxID) for admin approval.</p>

						<table class="form-table">
							<!-- bKash -->
							<tr>
								<th scope="row">bKash Account</th>
								<td>
									<label style="margin-right: 15px;">
										<input type="checkbox" name="webtivus_bkash_enabled" value="yes" <?php checked( get_option( 'webtivus_bkash_enabled', 'yes' ), 'yes' ); ?>>
										<strong>Enable bKash</strong>
									</label>
									<input type="text" name="webtivus_bkash_number" placeholder="017XXXXXXXX" value="<?php echo esc_attr( get_option( 'webtivus_bkash_number', '' ) ); ?>" style="width: 200px; margin-right: 10px;">
									<select name="webtivus_bkash_type" style="width: 120px;">
										<option value="Personal" <?php selected( get_option( 'webtivus_bkash_type', 'Personal' ), 'Personal' ); ?>>Personal</option>
										<option value="Merchant" <?php selected( get_option( 'webtivus_bkash_type' ), 'Merchant' ); ?>>Merchant</option>
										<option value="Agent" <?php selected( get_option( 'webtivus_bkash_type' ), 'Agent' ); ?>>Agent</option>
									</select>
								</td>
							</tr>

							<!-- Nagad -->
							<tr>
								<th scope="row">Nagad Account</th>
								<td>
									<label style="margin-right: 15px;">
										<input type="checkbox" name="webtivus_nagad_enabled" value="yes" <?php checked( get_option( 'webtivus_nagad_enabled', 'yes' ), 'yes' ); ?>>
										<strong>Enable Nagad</strong>
									</label>
									<input type="text" name="webtivus_nagad_number" placeholder="018XXXXXXXX" value="<?php echo esc_attr( get_option( 'webtivus_nagad_number', '' ) ); ?>" style="width: 200px; margin-right: 10px;">
									<select name="webtivus_nagad_type" style="width: 120px;">
										<option value="Personal" <?php selected( get_option( 'webtivus_nagad_type', 'Personal' ), 'Personal' ); ?>>Personal</option>
										<option value="Merchant" <?php selected( get_option( 'webtivus_nagad_type' ), 'Merchant' ); ?>>Merchant</option>
									</select>
								</td>
							</tr>

							<!-- Rocket -->
							<tr>
								<th scope="row">Rocket Account (Optional)</th>
								<td>
									<label style="margin-right: 15px;">
										<input type="checkbox" name="webtivus_rocket_enabled" value="yes" <?php checked( get_option( 'webtivus_rocket_enabled', 'no' ), 'yes' ); ?>>
										<strong>Enable Rocket</strong>
									</label>
									<input type="text" name="webtivus_rocket_number" placeholder="01XXXXXXXXX-X" value="<?php echo esc_attr( get_option( 'webtivus_rocket_number', '' ) ); ?>" style="width: 200px;">
								</td>
							</tr>

							<!-- Payment Instructions -->
							<tr>
								<th scope="row">Payment Instructions</th>
								<td>
									<?php
									$default_inst = "1. Send payment of the course fee to the designated account number above.\n2. Once payment is complete, enter your Sender Phone Number and Transaction ID (TrxID) in the form below.\n3. Upon verification, your course access will be automatically unlocked.";
									?>
									<textarea name="webtivus_payment_instructions" rows="4" style="width: 100%; max-width: 580px;"><?php echo esc_textarea( get_option( 'webtivus_payment_instructions', $default_inst ) ); ?></textarea>
									<p class="description">This guidance message will appear in the checkout modal above the TrxID input form.</p>
								</td>
							</tr>
						</table>
					</div>

					<!-- WooCommerce Integration -->
					<div class="webtivus-settings-card">
						<div style="display: flex; align-items: center; justify-content: space-between; border-bottom: 1px solid #f1f5f9; padding-bottom: 12px; margin-bottom: 18px;">
							<h2 style="margin: 0; font-size: 18px;">🛒 WooCommerce Integration (Automated Checkout)</h2>
							<?php if ( class_exists( 'WooCommerce' ) ) : ?>
								<span style="background: #dbeafe; color: #1e40af; font-size: 12px; font-weight: 700; padding: 4px 10px; border-radius: 20px;">✓ WooCommerce Active</span>
							<?php else : ?>
								<span style="background: #fef3c7; color: #92400e; font-size: 12px; font-weight: 700; padding: 4px 10px; border-radius: 20px;">WooCommerce Not Installed / Active</span>
							<?php endif; ?>
						</div>

						<table class="form-table">
							<tr>
								<th scope="row">Enable WooCommerce Engine</th>
								<td>
									<label>
										<input type="checkbox" name="webtivus_woocommerce_enabled" value="yes" <?php checked( get_option( 'webtivus_woocommerce_enabled', 'yes' ), 'yes' ); ?> <?php disabled( ! class_exists( 'WooCommerce' ) ); ?>>
										Allow students to purchase courses via WooCommerce cart & checkout with automated instant enrollment on payment.
									</label>
									<?php if ( ! class_exists( 'WooCommerce' ) ) : ?>
										<p class="description" style="color: #d97706;">Install and activate WooCommerce to enable automated online card/gateway checkout.</p>
									<?php endif; ?>
								</td>
							</tr>
						</table>
					</div>
				</div>

				<!-- TAB 6: 🛡️ Security & Anti-Piracy -->
				<div class="webtivus-admin-tab-pane" id="tab-security" style="display: none;">
					<div class="webtivus-settings-card">
						<h2>🛡️ Video Security & Dynamic Watermarking (Anti-Piracy)</h2>
						<p class="description" style="margin-bottom: 20px; font-size: 13.5px;">
							Protect your premium course videos from screen recording, unauthorized copying, and illegal sharing by floating a customizable, dynamic watermark containing student credentials or custom brand text.
						</p>

						<table class="form-table">
							<tr>
								<th scope="row">Watermark Status</th>
								<td>
									<label style="font-weight: 600; font-size: 14px; cursor: pointer;">
										<input type="checkbox" name="webtivus_enable_watermark" id="webtivus_enable_watermark" value="yes" <?php checked( get_option( 'webtivus_enable_watermark', 'yes' ), 'yes' ); ?>>
										Enable Dynamic Floating Watermark
									</label>
									<p class="description">When enabled, the animated watermark will float subtly across all lesson video players.</p>
								</td>
							</tr>

							<tr>
								<th scope="row">Watermark Content / Template</th>
								<td>
									<?php $cur_wm_text = get_option( 'webtivus_watermark_text', '{username} | {email} | IP: {ip}' ); ?>
									<input type="text" name="webtivus_watermark_text" id="webtivus_watermark_text" value="<?php echo esc_attr( $cur_wm_text ); ?>" class="large-text" placeholder="e.g. {username} | {email} | IP: {ip}" style="font-family: monospace; font-size: 13.5px; font-weight: 600; padding: 8px 12px; border-radius: 6px;">
									
									<div style="margin-top: 10px;">
										<span style="font-size: 12px; font-weight: 700; color: #475569; display: block; margin-bottom: 6px;">Available Dynamic Tags (click to insert):</span>
										<div style="display: flex; gap: 8px; flex-wrap: wrap;">
											<button type="button" class="button button-small btn-insert-wm-tag" data-tag="{email}" title="Insert Student Email">📧 {email}</button>
											<button type="button" class="button button-small btn-insert-wm-tag" data-tag="{username}" title="Insert Student Username">👤 {username}</button>
											<button type="button" class="button button-small btn-insert-wm-tag" data-tag="{name}" title="Insert Student Full Name">🏷️ {name}</button>
											<button type="button" class="button button-small btn-insert-wm-tag" data-tag="{ip}" title="Insert Student IP Address">🌐 {ip}</button>
											<button type="button" class="button button-small btn-insert-wm-tag" data-tag="{site_title}" title="Insert Site Title">🏛️ {site_title}</button>
											<button type="button" class="button button-small btn-insert-wm-tag" data-tag="{date}" title="Insert Current Date">📅 {date}</button>
										</div>
									</div>

									<div style="margin-top: 14px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 12px;">
										<span style="font-size: 12px; font-weight: 700; color: #334155; display: block; margin-bottom: 6px;">Quick Presets:</span>
										<div style="display: flex; gap: 8px; flex-wrap: wrap;">
											<button type="button" class="button button-small btn-wm-preset" data-template="{email}">Only Student Email</button>
											<button type="button" class="button button-small btn-wm-preset" data-template="{username} • {email}">Username &amp; Email</button>
											<button type="button" class="button button-small btn-wm-preset" data-template="{site_title} • {email}">Brand &amp; Student Email</button>
											<button type="button" class="button button-small btn-wm-preset" data-template="{username} | {email} | IP: {ip}">Full Anti-Piracy (User + Email + IP)</button>
											<button type="button" class="button button-small btn-wm-preset" data-template="© <?php echo esc_js( get_bloginfo( 'name' ) ); ?> • Protected Content">Custom Copyright Only</button>
										</div>
									</div>
								</td>
							</tr>

							<tr>
								<th scope="row">Watermark Opacity</th>
								<td>
									<?php $cur_opacity = get_option( 'webtivus_watermark_opacity', '0.22' ); ?>
									<select name="webtivus_watermark_opacity" id="webtivus_watermark_opacity" style="min-width: 220px;">
										<option value="0.10" <?php selected( $cur_opacity, '0.10' ); ?>>10% — Ultra Subtle</option>
										<option value="0.15" <?php selected( $cur_opacity, '0.15' ); ?>>15% — Very Subtle</option>
										<option value="0.22" <?php selected( $cur_opacity, '0.22' ); ?>>22% — Balanced (Recommended)</option>
										<option value="0.35" <?php selected( $cur_opacity, '0.35' ); ?>>35% — Medium Visible</option>
										<option value="0.50" <?php selected( $cur_opacity, '0.50' ); ?>>50% — Highly Prominent</option>
										<option value="0.75" <?php selected( $cur_opacity, '0.75' ); ?>>75% — Strong Anti-Piracy</option>
									</select>
									<p class="description">Lower opacity keeps the video readable; higher opacity offers maximum piracy deterrence.</p>
								</td>
							</tr>

							<tr>
								<th scope="row">Font Size &amp; Color</th>
								<td>
									<div style="display: flex; gap: 20px; align-items: center;">
										<div>
											<?php $cur_fsize = get_option( 'webtivus_watermark_fontsize', '13' ); ?>
											<label style="font-size: 12px; font-weight: 600; display: block; margin-bottom: 4px;">Font Size:</label>
											<select name="webtivus_watermark_fontsize" id="webtivus_watermark_fontsize" style="min-width: 120px;">
												<option value="11" <?php selected( $cur_fsize, '11' ); ?>>11px (Small)</option>
												<option value="13" <?php selected( $cur_fsize, '13' ); ?>>13px (Medium - Default)</option>
												<option value="15" <?php selected( $cur_fsize, '15' ); ?>>15px (Large)</option>
												<option value="18" <?php selected( $cur_fsize, '18' ); ?>>18px (Extra Large)</option>
											</select>
										</div>
										<div>
											<?php $cur_color = get_option( 'webtivus_watermark_color', '#ffffff' ); ?>
											<label style="font-size: 12px; font-weight: 600; display: block; margin-bottom: 4px;">Text Color:</label>
											<input type="color" name="webtivus_watermark_color" id="webtivus_watermark_color" value="<?php echo esc_attr( $cur_color ); ?>" style="height: 30px; width: 60px; padding: 2px; cursor: pointer; border-radius: 4px; border: 1px solid #cbd5e1;">
										</div>
									</div>
								</td>
							</tr>

							<tr>
								<th scope="row">Animation &amp; Movement</th>
								<td>
									<?php $cur_speed = get_option( 'webtivus_watermark_speed', 'normal' ); ?>
									<select name="webtivus_watermark_speed" id="webtivus_watermark_speed" style="min-width: 220px;">
										<option value="slow" <?php selected( $cur_speed, 'slow' ); ?>>🐢 Slow Floating</option>
										<option value="normal" <?php selected( $cur_speed, 'normal' ); ?>>🌊 Smooth Floating (Default)</option>
										<option value="fast" <?php selected( $cur_speed, 'fast' ); ?>>⚡ Fast Movement</option>
										<option value="static" <?php selected( $cur_speed, 'static' ); ?>>📌 Static Overlay (No Animation)</option>
									</select>
									<p class="description">Floating watermarks continuously bounce across the video frame to defeat screen crop filters.</p>
								</td>
							</tr>

							<tr>
								<th scope="row">Live Preview</th>
								<td>
									<div style="position: relative; width: 100%; max-width: 480px; height: 160px; background: #0f172a; border-radius: 8px; overflow: hidden; border: 1.5px solid #334155; box-shadow: inset 0 2px 8px rgba(0,0,0,0.5);">
										<div style="position: absolute; inset: 0; display: flex; align-items: center; justify-content: center; color: #475569; font-size: 14px; font-weight: 600; user-select: none;">
											<span>▶ Lesson Video Preview Area</span>
										</div>
										<canvas id="webtivus-admin-wm-preview" style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; pointer-events: none;"></canvas>
									</div>
									<p class="description">This preview dynamically reflects your settings above in real-time.</p>
								</td>
							</tr>

							<tr>
								<th scope="row">Quiz Tab-Switch Tolerance</th>
								<td>
									<input type="number" name="webtivus_max_tab_switches" value="<?php echo esc_attr( get_option( 'webtivus_max_tab_switches', '3' ) ); ?>" class="small-text"> times
									<p class="description">Number of times a student can switch tabs during a quiz before automatic lock or warning.</p>
								</td>
							</tr>
						</table>
					</div>

					<div class="webtivus-settings-card" style="margin-top:20px;">
						<h2>✨ Artificial Intelligence (AI) Powerhouse</h2>
						<table class="form-table">
							<tr>
								<th scope="row">Google Gemini API Key</th>
								<td>
									<input type="password" name="webtivus_gemini_api_key" value="<?php echo esc_attr( get_option( 'webtivus_gemini_api_key' ) ); ?>" class="regular-text">
									<p class="description">Used for AI Course Outline generation, In-Player AI Tutor, and AI Quiz generator.</p>
								</td>
							</tr>
						</table>
					</div>
				</div>

				<div style="margin-top:25px; padding-top:15px; border-top:1px solid #e2e8f0;">
					<?php submit_button( __( 'Save All Changes', 'webtivus-lms' ), 'primary large' ); ?>
				</div>
			</form>
		</div>

		<script>
		jQuery(document).ready(function($) {
			// Tab Navigation switching
			$('.webtivus-admin-tab-btn').on('click', function(e) {
				e.preventDefault();
				var tab = $(this).data('tab');
				$('.webtivus-admin-tab-btn').removeClass('active').css({
					'color': '#64748b',
					'border-bottom': 'none',
					'font-weight': '600'
				});
				$(this).addClass('active').css({
					'color': '#0f172a',
					'border-bottom': '3px solid #10b981',
					'font-weight': '700'
				});

				$('.webtivus-admin-tab-pane').hide();
				$('#' + tab).fadeIn(150, function() {
					$(window).trigger('resize');
				});
			});

			// Two-way sync between color pickers and text inputs
			function bindColorSync(pickerId, textId) {
				$('#' + pickerId).on('input change', function() {
					$('#' + textId).val($(this).val());
				});
				$('#' + textId).on('input change', function() {
					var val = $(this).val();
					if (/^#[0-9A-Fa-f]{6}$/.test(val)) {
						$('#' + pickerId).val(val);
					}
				});
			}

			bindColorSync('picker_primary', 'webtivus_primary_color');
			bindColorSync('picker_hover', 'webtivus_primary_hover_color');
			bindColorSync('picker_accent', 'webtivus_accent_color');
			bindColorSync('picker_hero_start', 'webtivus_hero_bg_start');
			bindColorSync('picker_hero_end', 'webtivus_hero_bg_end');
			bindColorSync('picker_dark_bg', 'webtivus_player_dark_bg');

			// Quick Preset Button Click Handler
			$('.preset-color-btn').on('click', function(e) {
				e.preventDefault();
				var p = $(this).data('primary');
				var h = $(this).data('hover');
				var a = $(this).data('accent');
				var bg = $(this).data('bg');
				var hs = $(this).data('hstart');
				var he = $(this).data('hend');

				$('#picker_primary, #webtivus_primary_color').val(p);
				$('#picker_hover, #webtivus_primary_hover_color').val(h);
				$('#picker_accent, #webtivus_accent_color').val(a);
				$('#picker_dark_bg, #webtivus_player_dark_bg').val(bg);
				if (hs) $('#picker_hero_start, #webtivus_hero_bg_start').val(hs);
				if (he) $('#picker_hero_end, #webtivus_hero_bg_end').val(he);
			});

			// Watermark Tag Inserter & Presets
			$('.btn-insert-wm-tag').on('click', function(e) {
				e.preventDefault();
				var tag = $(this).data('tag');
				var $input = $('#webtivus_watermark_text');
				var cur = $input.val();
				$input.val(cur ? (cur + ' ' + tag) : tag).trigger('input');
			});

			$('.btn-wm-preset').on('click', function(e) {
				e.preventDefault();
				var tpl = $(this).data('template');
				$('#webtivus_watermark_text').val(tpl).trigger('input');
			});

			// Watermark Live Canvas Preview
			var wmPreviewCanvas = document.getElementById('webtivus-admin-wm-preview');
			if (wmPreviewCanvas) {
				var wmCtx = wmPreviewCanvas.getContext('2d');
				var wmX = 20, wmY = 40, wmDx = 0.7, wmDy = 0.5;

				function resizeWmPreview() {
					if (wmPreviewCanvas.parentElement) {
						wmPreviewCanvas.width = wmPreviewCanvas.parentElement.clientWidth;
						wmPreviewCanvas.height = wmPreviewCanvas.parentElement.clientHeight;
					}
				}
				resizeWmPreview();
				$(window).on('resize', resizeWmPreview);

				function drawAdminWatermark() {
					if (!wmCtx) return;
					wmCtx.clearRect(0, 0, wmPreviewCanvas.width, wmPreviewCanvas.height);

					if ($('#webtivus_enable_watermark').is(':checked')) {
						var rawText = $('#webtivus_watermark_text').val() || '{username} | {email} | IP: {ip}';
						var sample = rawText
							.replace(/{username}/g, 'john_doe')
							.replace(/{email}/g, 'student@example.com')
							.replace(/{name}/g, 'John Doe')
							.replace(/{ip}/g, '192.168.1.102')
							.replace(/{site_title}/g, 'LearnCraft')
							.replace(/{date}/g, '2026-11-25');

						var op = parseFloat($('#webtivus_watermark_opacity').val()) || 0.22;
						var fs = parseInt($('#webtivus_watermark_fontsize').val()) || 13;
						var col = $('#webtivus_watermark_color').val() || '#ffffff';
						var spMode = $('#webtivus_watermark_speed').val() || 'normal';

						var mult = 1;
						if (spMode === 'slow') mult = 0.5;
						else if (spMode === 'fast') mult = 1.8;
						else if (spMode === 'static') mult = 0;

						// Convert hex to rgba
						var hex = col.replace('#', '');
						if (hex.length === 3) hex = hex.split('').map(function(c) { return c + c; }).join('');
						var r = parseInt(hex.substring(0, 2), 16) || 255;
						var g = parseInt(hex.substring(2, 4), 16) || 255;
						var b = parseInt(hex.substring(4, 6), 16) || 255;

						wmCtx.font = fs + 'px monospace';
						wmCtx.fillStyle = 'rgba(' + r + ',' + g + ',' + b + ',' + op + ')';
						wmCtx.fillText(sample, wmX, wmY);

						if (mult > 0) {
							wmX += wmDx * mult;
							wmY += wmDy * mult;
							var w = wmCtx.measureText(sample).width || 120;
							if (wmX + w > wmPreviewCanvas.width || wmX < 10) wmDx = -wmDx;
							if (wmY > wmPreviewCanvas.height - 15 || wmY < 25) wmDy = -wmDy;
						}
					}
					requestAnimationFrame(drawAdminWatermark);
				}
				drawAdminWatermark();
			}
		});
		</script>
		<?php
	}

	/**
	 * Render Visual Shortcode Builder & Cheatsheet
	 */
	public static function render_shortcodes_builder_tab() {
		$categories = get_terms( array( 'taxonomy' => 'course_category', 'hide_empty' => false ) );
		$courses    = get_posts( array( 'post_type' => 'webtivus_course', 'posts_per_page' => 50 ) );
		?>
		<div class="webtivus-settings-card">
			<h2>🛠️ Interactive Visual Shortcode Generator</h2>
			<p style="color:#64748b; font-size:14px; margin-top:0;">
				Customize parameters below to automatically generate the exact shortcode you need. Click <strong>"Copy Shortcode"</strong> to paste it into any WordPress page, post, or Elementor widget!
			</p>

			<div style="display:grid; grid-template-columns: 1fr 1fr; gap:25px; background:#f8fafc; border:1px solid #e2e8f0; border-radius:12px; padding:25px; margin-bottom:25px;">
				<!-- Left Column: Generator Controls -->
				<div>
					<p style="margin-top:0;">
						<label><strong>Shortcode Type:</strong></label><br>
						<select id="sc_gen_type" style="width:100%; max-width:320px; padding:8px 12px; border-radius:6px;">
							<option value="catalog">Full Catalog & Archive [webtivus_courses]</option>
							<option value="featured">Featured / Compact Grid [webtivus_featured_courses]</option>
							<option value="single_card">Single Standalone Card [webtivus_course_card]</option>
						</select>
					</p>

					<div id="sc_field_single_card" style="display:none;">
						<p>
							<label><strong>Select Course:</strong></label><br>
							<select id="sc_gen_single_id" style="width:100%; max-width:320px; padding:8px 12px; border-radius:6px;">
								<?php foreach ( $courses as $c ) : ?>
									<option value="<?php echo esc_attr( $c->ID ); ?>"><?php echo esc_html( $c->post_title ); ?> (ID: <?php echo esc_html( $c->ID ); ?>)</option>
								<?php endforeach; ?>
							</select>
						</p>
					</div>

					<div id="sc_fields_grid">
						<p>
							<label><strong>Grid Columns:</strong></label><br>
							<select id="sc_gen_cols" style="width:100%; max-width:320px; padding:8px 12px; border-radius:6px;">
								<option value="3">3 Columns (Standard)</option>
								<option value="2">2 Columns</option>
								<option value="4">4 Columns (Wide)</option>
							</select>
						</p>

						<p>
							<label><strong>Number of Courses to Show:</strong></label><br>
							<input type="number" id="sc_gen_count" value="6" style="width:120px; padding:8px 12px; border-radius:6px;">
							<span style="color:#64748b; font-size:12px;">(-1 for unlimited)</span>
						</p>

						<p>
							<label><strong>Filter by Category:</strong></label><br>
							<select id="sc_gen_cat" style="width:100%; max-width:320px; padding:8px 12px; border-radius:6px;">
								<option value="">All Categories</option>
								<?php if ( ! empty( $categories ) && ! is_wp_error( $categories ) ) : ?>
									<?php foreach ( $categories as $cat ) : ?>
										<option value="<?php echo esc_attr( $cat->slug ); ?>"><?php echo esc_html( $cat->name ); ?></option>
									<?php endforeach; ?>
								<?php endif; ?>
							</select>
						</p>

						<p>
							<label><strong>Filter by Pricing:</strong></label><br>
							<select id="sc_gen_price" style="width:100%; max-width:320px; padding:8px 12px; border-radius:6px;">
								<option value="">All (Free & Paid)</option>
								<option value="free">Free Courses Only</option>
								<option value="paid">Paid Courses Only</option>
							</select>
						</p>

						<div id="sc_catalog_toggles">
							<p><strong>Visibility Toggles:</strong></p>
							<label style="display:block; margin-bottom:6px;"><input type="checkbox" id="sc_gen_show_hero" checked> Show Hero Banner Header</label>
							<label style="display:block; margin-bottom:6px;"><input type="checkbox" id="sc_gen_show_search" checked> Show Live Search Bar</label>
							<label style="display:block; margin-bottom:6px;"><input type="checkbox" id="sc_gen_show_filter" checked> Show Category Filter Pills</label>
						</div>
					</div>
				</div>

				<!-- Right Column: Live Output & 1-Click Copy Box -->
				<div style="display:flex; flex-direction:column; justify-content:center; background:#0f172a; border-radius:12px; padding:25px; color:#fff;">
					<strong style="color:#38bdf8; font-size:13px; text-transform:uppercase; letter-spacing:1px; margin-bottom:8px; display:block;">
						⚡ Live Generated Shortcode:
					</strong>
					<div id="sc_live_code_box" style="background:#1e293b; border:1px solid #334155; padding:16px 20px; border-radius:8px; font-family:monospace; font-size:16px; color:#34d399; font-weight:700; word-break:break-all; min-height:30px; display:flex; align-items:center;">
						[webtivus_courses count="6" columns="3"]
					</div>

					<div style="margin-top:20px; display:flex; align-items:center; gap:12px;">
						<button type="button" class="button button-primary" id="btn_copy_live_sc" style="background:#10b981; border-color:#059669; padding:6px 20px; height:auto; font-size:14px; font-weight:700;">
							📋 Copy Shortcode
						</button>
						<span id="sc_copy_toast" style="color:#34d399; font-weight:600; font-size:13px; display:none;">✓ Copied to Clipboard!</span>
					</div>

					<p style="color:#94a3b8; font-size:12px; line-height:1.5; margin-top:20px; margin-bottom:0;">
						💡 <em>Tip: You can paste this shortcode in any Page, Post, or the "Shortcode" widget in Elementor to display your courses instantly.</em>
					</p>
				</div>
			</div>

			<!-- Master Shortcode Reference Table -->
			<h2>📚 Master Shortcodes Cheatsheet</h2>
			<table class="wp-list-table widefat fixed striped" style="border-radius:8px; overflow:hidden;">
				<thead>
					<tr>
						<th style="width:260px;"><strong>Shortcode</strong></th>
						<th><strong>Description & Purpose</strong></th>
						<th style="width:130px;"><strong>Action</strong></th>
					</tr>
				</thead>
				<tbody>
					<tr>
						<td><code style="font-size:14px; color:#10b981; font-weight:700;">[webtivus_courses]</code></td>
						<td>
							<strong>Full Course Catalog & Archive</strong><br>
							Displays the complete course listing with Hero Banner, Live Search Bar, Category Filter Pills, and Sorting dropdown.
						</td>
						<td>
							<button type="button" class="button button-small btn-quick-copy" data-code="[webtivus_courses]">📋 Copy</button>
						</td>
					</tr>
					<tr>
						<td><code style="font-size:14px; color:#10b981; font-weight:700;">[webtivus_featured_courses]</code></td>
						<td>
							<strong>Featured Courses Grid (Homepage Friendly)</strong><br>
							Renders a compact, sleek 3-column course grid without the large Hero header or search bar, perfect for homepages.
						</td>
						<td>
							<button type="button" class="button button-small btn-quick-copy" data-code="[webtivus_featured_courses count=&quot;3&quot; columns=&quot;3&quot;]">📋 Copy</button>
						</td>
					</tr>
					<tr>
						<td><code style="font-size:14px; color:#10b981; font-weight:700;">[webtivus_course_card id="..."]</code></td>
						<td>
							<strong>Single Standalone Course Card</strong><br>
							Embed a single course card with thumbnail, stats, price, and enroll button into a blog post or landing page.
						</td>
						<td>
							<button type="button" class="button button-small btn-quick-copy" data-code="[webtivus_course_card id=&quot;40&quot;]">📋 Copy</button>
						</td>
					</tr>
					<tr>
						<td><code style="font-size:14px; color:#10b981; font-weight:700;">[webtivus_student_dashboard]</code></td>
						<td>
							<strong>Student Learning Portal</strong><br>
							Enrolled courses, lesson progress, quiz attempt history, downloadable QR certificates, and profile editor.
						</td>
						<td>
							<button type="button" class="button button-small btn-quick-copy" data-code="[webtivus_student_dashboard]">📋 Copy</button>
						</td>
					</tr>
					<tr>
						<td><code style="font-size:14px; color:#10b981; font-weight:700;">[webtivus_instructor_dashboard]</code></td>
						<td>
							<strong>Instructor Management Portal</strong><br>
							Total course sales, student analytics, commission balance, and withdrawal request management.
						</td>
						<td>
							<button type="button" class="button button-small btn-quick-copy" data-code="[webtivus_instructor_dashboard]">📋 Copy</button>
						</td>
					</tr>
				</tbody>
			</table>
		</div>

		<script>
		jQuery(document).ready(function($) {
			function updateShortcodeGenerator() {
				var type = $('#sc_gen_type').val();
				var code = '';

				if (type === 'single_card') {
					$('#sc_field_single_card').show();
					$('#sc_fields_grid').hide();
					var courseId = $('#sc_gen_single_id').val() || '40';
					code = '[webtivus_course_card id="' + courseId + '"]';
				} else if (type === 'featured') {
					$('#sc_field_single_card').hide();
					$('#sc_fields_grid').show();
					$('#sc_catalog_toggles').hide();
					var cols = $('#sc_gen_cols').val();
					var count = $('#sc_gen_count').val();
					var cat = $('#sc_gen_cat').val();
					var price = $('#sc_gen_price').val();

					code = '[webtivus_featured_courses';
					if (count && count !== '3') code += ' count="' + count + '"';
					if (cols && cols !== '3') code += ' columns="' + cols + '"';
					if (cat) code += ' category="' + cat + '"';
					if (price) code += ' price="' + price + '"';
					code += ']';
				} else {
					$('#sc_field_single_card').hide();
					$('#sc_fields_grid').show();
					$('#sc_catalog_toggles').show();
					var cols = $('#sc_gen_cols').val();
					var count = $('#sc_gen_count').val();
					var cat = $('#sc_gen_cat').val();
					var price = $('#sc_gen_price').val();
					var showHero = $('#sc_gen_show_hero').is(':checked') ? 'yes' : 'no';
					var showSearch = $('#sc_gen_show_search').is(':checked') ? 'yes' : 'no';
					var showFilter = $('#sc_gen_show_filter').is(':checked') ? 'yes' : 'no';

					code = '[webtivus_courses';
					if (count && count !== '12') code += ' count="' + count + '"';
					if (cols && cols !== '3') code += ' columns="' + cols + '"';
					if (cat) code += ' category="' + cat + '"';
					if (price) code += ' price="' + price + '"';
					if (showHero === 'no') code += ' show_hero="no"';
					if (showSearch === 'no') code += ' show_search="no"';
					if (showFilter === 'no') code += ' show_filter="no"';
					code += ']';
				}

				$('#sc_live_code_box').text(code);
			}

			$('#sc_gen_type, #sc_gen_single_id, #sc_gen_cols, #sc_gen_count, #sc_gen_cat, #sc_gen_price, #sc_gen_show_hero, #sc_gen_show_search, #sc_gen_show_filter').on('change input', function() {
				updateShortcodeGenerator();
			});

			updateShortcodeGenerator();

			// 1-Click Copy Live Code
			$('#btn_copy_live_sc').on('click', function(e) {
				e.preventDefault();
				var text = $('#sc_live_code_box').text().trim();
				navigator.clipboard.writeText(text).then(function() {
					$('#sc_copy_toast').fadeIn(200).delay(2000).fadeOut(200);
				});
			});

			// Quick Copy buttons in table
			$('.btn-quick-copy').on('click', function(e) {
				e.preventDefault();
				var $btn = $(this);
				var text = $btn.data('code');
				navigator.clipboard.writeText(text).then(function() {
					var orig = $btn.text();
					$btn.text('✓ Copied!').css('color', '#10b981');
					setTimeout(function() {
						$btn.text(orig).css('color', '');
					}, 1800);
				});
			});
		});
		</script>
		<?php
	}
}
