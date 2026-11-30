<?php
/**
 * Webtivus LMS Interactive Code Playground
 *
 * Provides in-browser interactive code sandboxing for coding courses.
 *
 * @package WebtivusLMS\Modules\CodePlayground
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Webtivus_LMS_Code_Playground {

	/**
	 * Render the live playground UI
	 */
	public static function render_playground( $lesson_id ) {
		$enabled   = get_post_meta( $lesson_id, '_webtivus_enable_code_playground', true );
		if ( 'yes' !== $enabled ) {
			return '';
		}

		$lang      = get_post_meta( $lesson_id, '_webtivus_playground_lang', true ) ?: 'web';
		$init_code = get_post_meta( $lesson_id, '_webtivus_playground_init_code', true ) ?: "<!-- Write your HTML/CSS/JS here -->\n<h2>Hello, World!</h2>\n<p>Interactive Code Playground active!</p>";

		ob_start();
		?>
		<div class="webtivus-playground-wrapper">
			<div class="webtivus-playground-header">
				<div class="title">💻 Live Code Playground (<?php echo esc_html( strtoupper( $lang ) ); ?>)</div>
				<button type="button" class="webtivus-run-code-btn" id="webtivus-btn-run-code">▶ Run Code</button>
			</div>
			<div class="webtivus-playground-split">
				<div class="webtivus-editor-panel">
					<textarea id="webtivus-code-editor" class="webtivus-code-textarea" spellcheck="false"><?php echo esc_textarea( $init_code ); ?></textarea>
				</div>
				<div class="webtivus-preview-panel">
					<iframe id="webtivus-preview-frame" sandbox="allow-scripts allow-same-origin allow-modals" title="Live Preview"></iframe>
				</div>
			</div>
		</div>
		<?php
		return ob_get_clean();
	}
}
