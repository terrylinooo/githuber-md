/**
 * Code block languages that are rendered (diagrams, math), not highlighted.
 */

/**
 * Language name => feature that renders blocks of that language.
 *
 * @type {Readonly<Record<string, string>>}
 */
export const RENDERED_LANGUAGES = Object.freeze( {
	mermaid: 'mermaid',
	flow: 'flowchart',
	flowchart: 'flowchart',
	seq: 'sequence',
	sequence: 'sequence',
	katex: 'katex',
	mathjax: 'mathjax',
} );

/**
 * Language of a code element: the name of its first `language-*` class.
 *
 * @param {Element} code Code element.
 * @return {string|null} Language name, or null.
 */
export function languageOf( code ) {
	for ( const name of code.classList ) {
		if ( name.startsWith( 'language-' ) && name.length > 9 ) {
			return name.slice( 9 );
		}
	}
	return null;
}

/**
 * Feature that renders a code element: the first of its `language-*`
 * classes that names a rendered language whose feature is enabled. Any such
 * class makes the block rendered, whatever other language classes it has, so
 * a block is never highlighted and drawn by two features at once (defect 1).
 *
 * @param {Element}                 code     Code element.
 * @param {Record<string, unknown>} features Enabled features.
 * @return {string|null} Feature name, or null.
 */
export function renderedFeatureOf( code, features ) {
	for ( const name of code.classList ) {
		const language = name.startsWith( 'language-' ) ? name.slice( 9 ) : '';
		const feature = Object.hasOwn( RENDERED_LANGUAGES, language )
			? RENDERED_LANGUAGES[ language ]
			: null;

		if ( feature && features[ feature ] ) {
			return feature;
		}
	}
	return null;
}
