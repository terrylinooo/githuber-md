<?php
/**
 * Setting profiles for the golden tests.
 *
 * Each profile is a set of saved plugin options plus the role of the user who
 * saves the post. Only options that change saved or rendered output matter
 * here; the rest are included so the profiles match real installs.
 *
 * @package Githuber\Tests
 */

// Activation defaults (githuber_activate_plugin()).
$githuber_markdown = array(
	'enable_markdown_for_post_types' => array( 'post', 'page' ),
	'disable_revision'               => 'no',
	'disable_autosave'               => 'yes',
	'html_to_markdown'               => 'yes',
	'markdown_editor_switcher'       => 'yes',
	'fetch_remote_image'             => 'no',
	'editor_live_preview'            => 'yes',
	'editor_sync_scrolling'          => 'yes',
	'editor_html_decode'             => 'yes',
	'editor_toolbar_theme'           => 'default',
	'editor_editor_theme'            => 'default',
);

// Settings page defaults (Controller\Setting).
$githuber_modules_defaults = array(
	'support_prism'            => 'no',
	'prism_theme'              => 'default',
	'prism_line_number'        => 'no',
	'prism_src'                => 'default',
	'support_highlight'        => 'no',
	'highlight_theme'          => 'default',
	'highlight_src'            => 'default',
	'support_clipboard'        => 'no',
	'clipboard_src'            => 'default',
	'support_image_paste'      => 'no',
	'support_toc'              => 'no',
	'is_toc_widget'            => 'yes',
	'display_toc_in_post'      => 'yes',
	'post_toc_float'           => 'default',
	'post_toc_border'          => 'yes',
	'support_katex'            => 'no',
	'katex_src'                => 'default',
	'support_mermaid'          => 'no',
	'mermaid_src'              => 'default',
	'support_flowchart'        => 'no',
	'flowchart_src'            => 'default',
	'support_sequence_diagram' => 'no',
	'sequence_diagram_src'     => 'default',
	'support_mathjax'          => 'no',
	'mathjax_src'              => 'cloudflare',
	'support_emojify'          => 'no',
	'emojify_src'              => 'default',
	'emojify_emoji_size'       => '1.5em',
);

$githuber_extensions_defaults = array(
	'support_mardown_extra'              => 'no',
	'support_task_list'                  => 'no',
	'support_html_figure'                => 'no',
	'support_inline_code_keyboard_style' => 'no',
);

$githuber_preferences_defaults = array(
	'post_link_target_attribute' => '_self',
	'allow_shortcode'            => 'yes',
	'smart_quotes'               => 'yes',
	'restore_ampersands'         => 'no',
	'support_wpseo_analysis'     => 'no',
	'clear_all_settings'         => 'no',
	'decode_code_blocks'         => 'no',
	'richeditor_by_default'      => 'no',
);

$githuber_defaults = array(
	'githuber_markdown'    => $githuber_markdown,
	'githuber_modules'     => $githuber_modules_defaults,
	'githuber_extensions'  => $githuber_extensions_defaults,
	'githuber_preferences' => $githuber_preferences_defaults,
);

$githuber_all_features                        = $githuber_defaults;
$githuber_all_features['githuber_modules']    = array_merge(
	$githuber_modules_defaults,
	array(
		'support_prism'            => 'yes',
		'support_highlight'        => 'yes',
		'support_clipboard'        => 'yes',
		'support_toc'              => 'yes',
		'support_katex'            => 'yes',
		'support_mermaid'          => 'yes',
		'support_flowchart'        => 'yes',
		'support_sequence_diagram' => 'yes',
		'support_mathjax'          => 'yes',
		'support_emojify'          => 'yes',
	)
);
$githuber_all_features['githuber_extensions'] = array_merge(
	$githuber_extensions_defaults,
	array(
		'support_task_list'                  => 'yes',
		'support_html_figure'                => 'yes',
		'support_inline_code_keyboard_style' => 'yes',
	)
);
$githuber_all_features['githuber_preferences']['post_link_target_attribute'] = '_blank';

$githuber_markdown_extra = $githuber_all_features;
$githuber_markdown_extra['githuber_extensions']['support_mardown_extra'] = 'yes';

$githuber_no_shortcode_decode = $githuber_defaults;
$githuber_no_shortcode_decode['githuber_preferences']['allow_shortcode']    = 'no';
$githuber_no_shortcode_decode['githuber_preferences']['decode_code_blocks'] = 'yes';

$githuber_plain_display = $githuber_all_features;
$githuber_plain_display['githuber_preferences']['smart_quotes']       = 'no';
$githuber_plain_display['githuber_preferences']['restore_ampersands'] = 'yes';

return array(
	// Activated, settings page never saved. Note: HTML5 figure is ON here,
	// because the parser only disables it when the option is exactly 'no'.
	'fresh-install'       => array(
		'options' => array( 'githuber_markdown' => $githuber_markdown ),
	),
	// Settings page saved once with its defaults.
	'defaults'            => array(
		'options' => $githuber_defaults,
	),
	// Same as defaults, but the browser submitted CRLF line endings.
	'defaults-crlf'       => array(
		'options' => $githuber_defaults,
		'crlf'    => true,
	),
	// Every module and extension on, Parsedown (not Extra).
	'all-features'        => array(
		'options' => $githuber_all_features,
	),
	// What the browser submits: textarea values are sent with CRLF.
	'all-features-crlf'   => array(
		'options' => $githuber_all_features,
		'crlf'    => true,
	),
	'markdown-extra'      => array(
		'options' => $githuber_markdown_extra,
	),
	'no-shortcode-decode' => array(
		'options' => $githuber_no_shortcode_decode,
	),
	// An author has no unfiltered_html capability, so KSES runs on save.
	'author-kses'         => array(
		'options' => $githuber_all_features,
		'role'    => 'author',
	),
	// Display-only profile: smart quotes off, ampersands restored.
	'plain-display'       => array(
		'options' => $githuber_plain_display,
	),
);
