/**
 * Editor themes (docs/architecture.md 7.3, 8.3): `light` with wp-admin
 * colours, `dark` with One Dark.
 */
import { EditorView } from '@codemirror/view';
import {
	HighlightStyle,
	defaultHighlightStyle,
	syntaxHighlighting,
} from '@codemirror/language';
import { tags } from '@lezer/highlight';
import { oneDark } from '@codemirror/theme-one-dark';

/**
 * The default highlight style with headings bold but not underlined (an
 * underlined `# Title` reads like a link).
 *
 * @type {HighlightStyle}
 */
export const lightHighlightStyle = HighlightStyle.define(
	defaultHighlightStyle.specs.map( ( spec ) => {
		if ( spec.tag !== tags.heading ) {
			return spec;
		}

		const { textDecoration, ...rest } = spec;

		return { ...rest, fontWeight: 'bold' };
	} )
);

const light = EditorView.theme(
	{
		'&': {
			color: '#1d2327',
			backgroundColor: '#fff',
		},
		'.cm-content': {
			caretColor: '#1d2327',
		},
		'.cm-gutters': {
			backgroundColor: '#f6f7f7',
			color: '#646970',
			borderRight: '1px solid #dcdcde',
		},
		'.cm-activeLineGutter': {
			backgroundColor: '#f0f0f1',
		},
		'&.cm-focused .cm-selectionBackground, .cm-selectionBackground, ::selection':
			{
				backgroundColor: '#c5d9ed',
			},
		'.cm-selectionMatch': {
			backgroundColor: '#e2ecf6',
		},
	},
	{ dark: false }
);

/**
 * Extensions of a theme.
 *
 * @param {'light'|'dark'} name Theme.
 * @return {Array} Extensions.
 */
export function themeExtensions( name ) {
	if ( name === 'dark' ) {
		return [ oneDark ];
	}

	return [
		light,
		syntaxHighlighting( lightHighlightStyle, { fallback: true } ),
	];
}
