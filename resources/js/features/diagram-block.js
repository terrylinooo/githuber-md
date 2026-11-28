/**
 * Shared steps of the diagram features.
 */

/**
 * Prepare a diagram code element as the 1.x modules did: the
 * `language-<name>` classes give way to the renderer's class, and the `pre`
 * is centred without a background.
 *
 * @param {HTMLElement} code      Code element.
 * @param {string[]}    languages Language names of the feature.
 * @param {string}      className Class the renderer's CSS and tests use.
 * @return {string} The diagram source.
 */
export function prepareDiagram( code, languages, className ) {
	const source = code.textContent;

	for ( const language of languages ) {
		code.classList.remove( `language-${ language }` );
	}
	code.classList.add( className );

	if ( code.parentElement && code.parentElement.tagName === 'PRE' ) {
		code.parentElement.style.textAlign = 'center';
		code.parentElement.style.background = 'none';
	}

	return source;
}

/**
 * Class of a diagram or math block whose source could not be drawn.
 *
 * @type {string}
 */
export const ERROR_CLASS = 'githuber-md-error';

/**
 * Draw each block on its own: a block that fails is marked with
 * ERROR_CLASS and logged, and the others are still drawn.
 *
 * @param {HTMLElement[]}                              blocks Blocks.
 * @param {(block: HTMLElement) => Promise<void>|void} draw   Draws one block.
 */
export async function drawEach( blocks, draw ) {
	for ( const block of blocks ) {
		try {
			await draw( block );
		} catch ( error ) {
			block.classList.add( ERROR_CLASS );
			// eslint-disable-next-line no-console
			console.error( 'WP Githuber MD:', error );
		}
	}
}

/**
 * Empty the element and draw into it; when drawing fails, put the source
 * back, so a broken block keeps its text (docs/architecture.md 6.3).
 *
 * @param {HTMLElement} code   Code element.
 * @param {string}      source Diagram source.
 * @param {() => void}  draw   Draws into the element.
 */
export function replaceWithDrawing( code, source, draw ) {
	code.textContent = '';

	try {
		draw();
	} catch ( error ) {
		code.textContent = source;
		throw error;
	}
}
