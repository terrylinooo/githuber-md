/**
 * The settings page's tabs and sections.
 * Every schema key appears in exactly one section (tests/js/admin).
 */
import { __ } from '@wordpress/i18n';

/**
 * A section: a title and its fields as [ group, key ]. A section whose
 * `toggle` is set is a feature: the toggle heads it and the other fields
 * depend on it.
 *
 * @return {Array<{name: string, title: string, sections: Object[]}>} Tabs.
 */
export function settingsTabs() {
	const md = 'githuber_markdown';
	const mod = 'githuber_modules';
	const ext = 'githuber_extensions';
	const pref = 'githuber_preferences';

	return [
		{
			name: 'general',
			title: __( 'General', 'wp-githuber-md' ),
			sections: [
				{
					name: 'writing',
					title: __( 'Writing', 'wp-githuber-md' ),
					fields: [
						[ md, 'enable_markdown_for_post_types' ],
						[ md, 'disable_revision' ],
						[ md, 'disable_autosave' ],
						[ pref, 'richeditor_by_default' ],
						[ md, 'convert_rest_saves' ],
					],
				},
				{
					name: 'uninstall',
					title: __( 'Uninstall', 'wp-githuber-md' ),
					fields: [ [ pref, 'clear_all_settings' ] ],
				},
			],
		},
		{
			name: 'editor',
			title: __( 'Editor', 'wp-githuber-md' ),
			sections: [
				{
					name: 'markdown-editor',
					title: __( 'Markdown editor', 'wp-githuber-md' ),
					fields: [
						[ md, 'editor_live_preview' ],
						[ md, 'editor_sync_scrolling' ],
						[ md, 'editor_line_number' ],
						[ md, 'editor_editor_theme' ],
						[ md, 'editor_spell_check' ],
						[ md, 'editor_match_highlighter' ],
					],
				},
				{
					name: 'tools',
					title: __( 'Editor tools', 'wp-githuber-md' ),
					fields: [
						[ md, 'html_to_markdown' ],
						[ md, 'markdown_editor_switcher' ],
						[ md, 'fetch_remote_image' ],
					],
				},
				{
					name: 'image-paste',
					toggle: [ mod, 'support_image_paste' ],
					fields: [
						[ mod, 'image_paste_src' ],
						[ mod, 'imgur_client_id' ],
						[ mod, 'smms_api_key' ],
						[ mod, 'chevereto_api_url' ],
						[ mod, 'chevereto_api_key' ],
						[ mod, 'is_image_paste_media_library' ],
					],
				},
			],
		},
		{
			name: 'code',
			title: __( 'Code', 'wp-githuber-md' ),
			sections: [
				{
					name: 'prism',
					toggle: [ mod, 'support_prism' ],
					fields: [
						[ mod, 'prism_theme' ],
						[ mod, 'prism_line_number' ],
					],
				},
				{
					name: 'highlight',
					toggle: [ mod, 'support_highlight' ],
					fields: [ [ mod, 'highlight_theme' ] ],
				},
				{
					name: 'clipboard',
					toggle: [ mod, 'support_clipboard' ],
					fields: [],
				},
			],
		},
		{
			name: 'math',
			title: __( 'Math & diagrams', 'wp-githuber-md' ),
			sections: [
				{ name: 'katex', toggle: [ mod, 'support_katex' ], fields: [] },
				{
					name: 'mathjax',
					toggle: [ mod, 'support_mathjax' ],
					fields: [],
				},
				{
					name: 'mermaid',
					toggle: [ mod, 'support_mermaid' ],
					fields: [],
				},
				{
					name: 'flowchart',
					toggle: [ mod, 'support_flowchart' ],
					fields: [],
				},
				{
					name: 'sequence',
					toggle: [ mod, 'support_sequence_diagram' ],
					fields: [],
				},
			],
		},
		{
			name: 'content',
			title: __( 'Content', 'wp-githuber-md' ),
			sections: [
				{
					name: 'toc',
					toggle: [ mod, 'support_toc' ],
					fields: [
						[ mod, 'is_toc_widget' ],
						[ mod, 'display_toc_in_post' ],
						[ mod, 'post_toc_float' ],
						[ mod, 'post_toc_border' ],
					],
				},
				{
					name: 'emoji',
					toggle: [ mod, 'support_emojify' ],
					fields: [ [ mod, 'emojify_emoji_size' ] ],
				},
				{
					name: 'syntax',
					title: __( 'Markdown syntax', 'wp-githuber-md' ),
					fields: [
						[ ext, 'support_mardown_extra' ],
						[ ext, 'support_task_list' ],
						[ ext, 'support_html_figure' ],
						[ ext, 'support_inline_code_keyboard_style' ],
					],
				},
				{
					name: 'output',
					title: __( 'Output', 'wp-githuber-md' ),
					fields: [
						[ pref, 'post_link_target_attribute' ],
						[ pref, 'allow_shortcode' ],
						[ pref, 'smart_quotes' ],
						[ pref, 'restore_ampersands' ],
						[ pref, 'decode_code_blocks' ],
						[ pref, 'support_wpseo_analysis' ],
					],
				},
			],
		},
		{
			name: 'about',
			title: __( 'About', 'wp-githuber-md' ),
			sections: [],
		},
	];
}

/**
 * The tab and section of a key.
 *
 * @param {string} key Option key.
 * @return {{tab: string, section: string}|null} Location.
 */
export function locate( key ) {
	for ( const tab of settingsTabs() ) {
		for ( const section of tab.sections ) {
			const keys = [
				...( section.toggle ? [ section.toggle ] : [] ),
				...section.fields,
			].map( ( [ , name ] ) => name );

			if ( keys.includes( key ) ) {
				return { tab: tab.name, section: section.name };
			}
		}
	}

	return null;
}
