/**
 * Prism highlighting. Each language is its own chunk, loaded with the
 * components it depends on as Prism's own dependency data describes them.
 */
import { languageOf } from './languages.js';
import { loadStyleOrWarn } from './load-style.js';
import { prismThemeUrl } from './prism-themes.js';

const COMPONENTS = import.meta.glob( [
	'/node_modules/prismjs/components/prism-*.js',
	'!/node_modules/prismjs/components/prism-*.min.js',
	'!/node_modules/prismjs/components/prism-core.js',
] );

const LINE_NUMBERS_STYLE = Object.values(
	import.meta.glob(
		'/node_modules/prismjs/plugins/line-numbers/prism-line-numbers.min.css',
		{ query: '?url', import: 'default', eager: true }
	)
)[ 0 ];

/** Component ids loaded so far, for Prism's dependency loader. */
const loaded = [ 'core' ];

let setup;

/**
 * Load Prism's core (in manual mode) and its dependency data once.
 *
 * @return {Promise<Object>} Prism, its dependency loader, component data and name => id map.
 */
function loadCore() {
	if ( ! setup ) {
		setup = ( async () => {
			window.Prism = window.Prism || {};
			window.Prism.manual = true;

			await import( 'prismjs/components/prism-core.js' );

			const [ { default: getLoader }, { default: components } ] =
				await Promise.all( [
					import( 'prismjs/dependencies.js' ),
					import( 'prismjs/components.js' ),
				] );

			// Language names and aliases => component id.
			const ids = new Map();

			for ( const [ id, language ] of Object.entries(
				components.languages
			) ) {
				if ( id === 'meta' ) {
					continue;
				}
				ids.set( id, id );
				for ( const alias of [].concat( language.alias || [] ) ) {
					ids.set( alias, id );
				}
			}

			return { Prism: window.Prism, getLoader, components, ids };
		} )();
	}

	return setup;
}

/**
 * Load the given components and everything they need.
 *
 * @param {Object}   prism Result of loadCore().
 * @param {string[]} ids   Component ids.
 * @return {Promise<void>} Settles when loaded.
 */
function loadComponents( prism, ids ) {
	const wanted = ids.filter( ( id ) => ! loaded.includes( id ) );

	if ( ! wanted.length ) {
		return Promise.resolve();
	}

	return prism.getLoader( prism.components, wanted, loaded ).load(
		( id ) => {
			const load =
				COMPONENTS[
					`/node_modules/prismjs/components/prism-${ id }.js`
				];
			loaded.push( id );
			return load ? load() : Promise.resolve();
		},
		{
			series: async ( before, after ) => {
				await before;
				await after();
			},
			parallel: ( values ) => Promise.all( values ),
		}
	);
}

/**
 * Highlight code blocks.
 *
 * The theme stylesheet and the grammars load together; elements are
 * highlighted only after the stylesheet, so tokens never show uncoloured
 * first. Unlabeled blocks (no `language-*` class) are styled as plain text
 * (`language-none`) without loading a grammar; an unknown explicit language
 * is left as it is, without a request.
 *
 * @param {HTMLElement[]}                         codes   Code elements.
 * @param {{theme: string, lineNumbers: boolean}} options Prism options.
 */
export async function render( codes, options ) {
	const prism = await loadCore();
	const blocks = codes
		.map( ( code ) => {
			const language = languageOf( code );
			return {
				code,
				unlabeled: ! language,
				id: language ? prism.ids.get( language ) : null,
			};
		} )
		.filter( ( block ) => block.id || block.unlabeled );

	const styles = [ loadStyleOrWarn( prismThemeUrl( options.theme ) ) ];
	const scripts = [
		loadComponents(
			prism,
			blocks.map( ( block ) => block.id ).filter( Boolean )
		),
	];

	if ( options.lineNumbers ) {
		styles.push( loadStyleOrWarn( LINE_NUMBERS_STYLE ) );
		scripts.push(
			import( 'prismjs/plugins/line-numbers/prism-line-numbers.js' )
		);
	}

	await Promise.all( [ ...styles, ...scripts ] );

	for ( const { code } of blocks ) {
		if ( options.lineNumbers ) {
			code.parentElement.classList.add( 'line-numbers' );
		}
		prism.Prism.highlightElement( code );
	}
}
