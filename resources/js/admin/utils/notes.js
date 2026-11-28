/**
 * Notes the UI shows for the relations of docs/architecture.md P6, D4.
 */
import { __, sprintf } from '@wordpress/i18n';

/**
 * The note of a highlighter turned off by the other one.
 *
 * @param {string} name Name of the highlighter that was switched off.
 * @return {string} Note.
 */
export function highlighterNote( name ) {
	return sprintf(
		/* translators: %s: name of the syntax highlighter that was switched off */
		__(
			'Only one highlighter runs. %s was switched off.',
			'wp-githuber-md'
		),
		name
	);
}

/**
 * Fixed notes, by option key.
 *
 * @return {Record<string, string>} Notes.
 */
export function fixedNotes() {
	return {
		support_clipboard: __(
			'The button appears on highlighted code blocks that name a language.',
			'wp-githuber-md'
		),
		support_katex: __(
			'Syntax: `$$ … $$` inline and ```katex blocks. KaTeX and MathJax can both be on.',
			'wp-githuber-md'
		),
		support_mathjax: __(
			'Syntax: `$ … $` inline and ```mathjax blocks. KaTeX and MathJax can both be on.',
			'wp-githuber-md'
		),
		html_to_markdown: __(
			'While this is on, autosave is off on the Markdown editor for authors, editors and administrators.',
			'wp-githuber-md'
		),
		disable_autosave: __(
			'HTML to Markdown also turns autosave off while it is on.',
			'wp-githuber-md'
		),
	};
}
