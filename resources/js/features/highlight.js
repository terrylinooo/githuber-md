/**
 * highlight.js highlighting. Each language is its own chunk.
 */
// Generated at build time by vite.config.js (alias => language file).
// eslint-disable-next-line import/no-unresolved
import aliases from 'virtual:githuber-md/highlight-aliases';
import { highlightThemeUrl } from './highlight-themes.js';
import { languageOf } from './languages.js';
import { loadStyleOrWarn } from './load-style.js';

const LANGUAGES = import.meta.glob( [
	'/node_modules/highlight.js/es/languages/*.js',
	'!/node_modules/highlight.js/es/languages/*.js.js',
] );

/**
 * Language file for a block language: the file of that name or the file
 * that declares it as an alias.
 *
 * @param {string|null} language Block language.
 * @return {string|null} File name without `.js`.
 */
function fileFor( language ) {
	if ( ! language ) {
		return null;
	}

	const name = language.toLowerCase();

	if ( LANGUAGES[ `/node_modules/highlight.js/es/languages/${ name }.js` ] ) {
		return name;
	}

	return Object.hasOwn( aliases, name ) ? aliases[ name ] : null;
}

/**
 * Highlight code blocks. Every block's `pre` gets the class `hljs`; a block
 * without a language or whose language highlight.js does not know is not
 * tokenized or auto-detected, and its `code` also gets `hljs` so theme box
 * styles (`pre code.hljs`) apply consistently.
 *
 * @param {HTMLElement[]}   codes   Code elements.
 * @param {{theme: string}} options highlight.js options.
 */
export async function render( codes, options ) {
	const { default: hljs } = await import( 'highlight.js/lib/core' );
	const blocks = codes.map( ( code ) => ( {
		code,
		file: fileFor( languageOf( code ) ),
	} ) );
	const files = [
		...new Set( blocks.map( ( block ) => block.file ).filter( Boolean ) ),
	];

	const [ , ...grammars ] = await Promise.all( [
		loadStyleOrWarn( highlightThemeUrl( options.theme ) ),
		...files.map( ( file ) =>
			LANGUAGES[
				`/node_modules/highlight.js/es/languages/${ file }.js`
			]()
		),
	] );

	files.forEach( ( file, index ) => {
		if ( ! hljs.getLanguage( file ) ) {
			hljs.registerLanguage( file, grammars[ index ].default );
		}
	} );

	hljs.configure( { ignoreUnescapedHTML: true } );

	for ( const { code, file } of blocks ) {
		code.parentElement.classList.add( 'hljs' );

		if ( file ) {
			hljs.highlightElement( code );
		} else {
			code.classList.add( 'hljs' );
		}
	}
}
