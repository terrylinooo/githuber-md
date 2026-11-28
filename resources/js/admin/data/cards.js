/**
 * The dashboard's feature cards (docs/architecture.md P6, D2). Titles and
 * descriptions come from the server's field texts of `key`.
 */
import { __ } from '@wordpress/i18n';

/**
 * Card groups and cards.
 *
 * Card: `key` and `group` (the option), `icon`, `traits` (frontend, editor,
 * saved, tool), `tab` (the settings tab with the feature's own settings,
 * if any).
 *
 * @return {Array<{name: string, title: string, cards: Object[]}>} Groups.
 */
export function cardGroups() {
	const modules = 'githuber_modules';
	const extensions = 'githuber_extensions';
	const markdown = 'githuber_markdown';

	return [
		{
			name: 'code',
			title: __( 'Code', 'wp-githuber-md' ),
			cards: [
				{
					key: 'support_prism',
					group: modules,
					icon: 'code',
					traits: [ 'frontend', 'editor' ],
					tab: 'code',
				},
				{
					key: 'support_highlight',
					group: modules,
					icon: 'palette',
					traits: [ 'frontend', 'editor' ],
					tab: 'code',
				},
				{
					key: 'support_clipboard',
					group: modules,
					icon: 'copy',
					traits: [ 'frontend' ],
				},
			],
		},
		{
			name: 'math',
			title: __( 'Math', 'wp-githuber-md' ),
			cards: [
				{
					key: 'support_katex',
					group: modules,
					icon: 'sigma',
					traits: [ 'frontend', 'editor', 'saved' ],
				},
				{
					key: 'support_mathjax',
					group: modules,
					icon: 'function',
					traits: [ 'frontend', 'editor', 'saved' ],
				},
			],
		},
		{
			name: 'diagrams',
			title: __( 'Diagrams', 'wp-githuber-md' ),
			cards: [
				{
					key: 'support_mermaid',
					group: modules,
					icon: 'diagram',
					traits: [ 'frontend', 'editor' ],
				},
				{
					key: 'support_flowchart',
					group: modules,
					icon: 'flow',
					traits: [ 'frontend', 'editor' ],
				},
				{
					key: 'support_sequence_diagram',
					group: modules,
					icon: 'sequence',
					traits: [ 'frontend', 'editor' ],
				},
			],
		},
		{
			name: 'content',
			title: __( 'Content', 'wp-githuber-md' ),
			cards: [
				{
					key: 'support_toc',
					group: modules,
					icon: 'list',
					traits: [ 'frontend' ],
					tab: 'content',
				},
				{
					key: 'support_emojify',
					group: modules,
					icon: 'smile',
					traits: [ 'frontend' ],
					tab: 'content',
				},
			],
		},
		{
			name: 'markdown',
			title: __( 'Markdown', 'wp-githuber-md' ),
			cards: [
				{
					key: 'support_mardown_extra',
					group: extensions,
					icon: 'markdown',
					traits: [ 'saved' ],
				},
				{
					key: 'support_task_list',
					group: extensions,
					icon: 'checklist',
					traits: [ 'saved', 'frontend' ],
				},
				{
					key: 'support_html_figure',
					group: extensions,
					icon: 'figure',
					traits: [ 'saved' ],
				},
				{
					key: 'support_inline_code_keyboard_style',
					group: extensions,
					icon: 'keyboard',
					traits: [ 'saved', 'frontend' ],
				},
			],
		},
		{
			name: 'tools',
			title: __( 'Editor tools', 'wp-githuber-md' ),
			cards: [
				{
					key: 'support_image_paste',
					group: modules,
					icon: 'upload',
					traits: [ 'editor', 'tool' ],
					tab: 'editor',
				},
				{
					key: 'html_to_markdown',
					group: markdown,
					icon: 'convert',
					traits: [ 'tool' ],
				},
				{
					key: 'markdown_editor_switcher',
					group: markdown,
					icon: 'switch',
					traits: [ 'tool' ],
				},
				{
					key: 'fetch_remote_image',
					group: markdown,
					icon: 'download',
					traits: [ 'tool', 'saved' ],
				},
			],
		},
	];
}
