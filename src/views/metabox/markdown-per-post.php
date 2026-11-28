<?php
/**
 * Meta box: the per-post Markdown switch.
 *
 * @package Githuber
 *
 * @var array $args {
 *     @type string|false $choice             Per-post value: '', 'yes', 'no'.
 *     @type bool         $markdown_this_post False when richeditor_by_default chose the rich editor.
 *     @type bool         $mathjax            Whether the MathJax module is on.
 * }
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="submitbox p-r">
	<div class="misc-publishing-actions">
		<?php if ( 'no' !== $args['choice'] ) : ?>
		<div class="wpmd">
			<?php if ( $args['markdown_this_post'] ) : ?>
				<input type="checkbox" name="markdown_this_post" id="markdown-switch" value="yes" checked /><label for="markdown-switch"><?php esc_html_e( 'Enable Markdown', 'wp-githuber-md' ); ?></label>
			<?php else : ?>
				<input type="checkbox" name="markdown_this_post" id="markdown-switch" value="yes" /><label for="markdown-switch"><?php esc_html_e( 'Enable Markdown', 'wp-githuber-md' ); ?></label>
			<?php endif; ?>
		</div>
		<?php else : ?>
		<div class="wpmd">
			<input type="checkbox" name="markdown_this_post" id="markdown-switch" value="yes" /><label for="markdown-switch"><?php esc_html_e( 'Enable Markdown', 'wp-githuber-md' ); ?></label>
		</div>
		<?php endif; ?>
	</div>
</div>

<?php if ( $args['mathjax'] ) : ?>
<!-- BEGIN - This section is a templete for MathJax module -->
<script type="text/x-mathjax-config">
	MathJax.Hub.Config({
		showProcessingMessages: false,
		messageStyle: "none",
		extensions: [
			"tex2jax.js",
			"TeX/mediawiki-texvc.js",
			"TeX/noUndefined.js",
			"TeX/autoload-all.js",
			"TeX/AMSmath.js",
			"TeX/AMSsymbols.js"
		],
		jax: [
			"input/TeX",
			"output/SVG"
		],
		elements: document.getElementsByClassName("mathjax"),
		tex2jax: {
			skipTags: [
				"script",
				"noscript",
				"style",
				"textarea"
			],
			processClass: "mathjax"
		},
		processEscapes: true,
		preview: "none"
	});
</script>
<!-- END - This section is a templete for MathJax module -->
<?php endif; ?>
