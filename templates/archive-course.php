<?php
/**
 * Course Archive and Category Taxonomy Template
 *
 * @package WebtivusLMS\Templates
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

$webtivus_current_cat = '';
if ( is_tax( 'webtivus_course_category' ) ) {
	$webtivus_term = get_queried_object();
	if ( $webtivus_term && isset( $webtivus_term->slug ) ) {
		$webtivus_current_cat = sanitize_text_field( (string) $webtivus_term->slug );
	}
}

$webtivus_current_lvl = '';
if ( is_tax( 'webtivus_course_level' ) ) {
	$webtivus_lvl_term = get_queried_object();
	if ( $webtivus_lvl_term && isset( $webtivus_lvl_term->slug ) ) {
		$webtivus_current_lvl = sanitize_text_field( (string) $webtivus_lvl_term->slug );
	}
}
?>

<div class="webtivus-archive-page-wrap elementor-element e-con-boxed e-con e-parent" style="padding: 30px 0 96px; min-height: 70vh;">
	<div class="e-con-inner">
		<?php
		echo wp_kses(
			Webtivus_LMS_Shortcodes::render_courses_catalog(
				array(
					'category' => $webtivus_current_cat,
					'level'    => $webtivus_current_lvl,
				)
			),
			Webtivus_LMS_Shortcodes::get_catalog_allowed_html()
		);
		?>
	</div>
</div>

<?php
get_footer();
