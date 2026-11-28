/**
 * Mermaid diagrams.
 */
import mermaid from 'mermaid';

import { drawEach, prepareDiagram } from './diagram-block.js';

let initialized = false;

/**
 * Draw Mermaid blocks. Mermaid reads the source from the element and loads
 * each diagram type's code on demand. A block Mermaid cannot parse is
 * marked and the others are drawn.
 *
 * @param {HTMLElement[]} codes Code elements.
 */
export async function render( codes ) {
	if ( ! initialized ) {
		// A block Mermaid cannot parse keeps its source (6.3) instead of
		// Mermaid's own error picture.
		mermaid.initialize( {
			startOnLoad: false,
			suppressErrorRendering: true,
		} );
		initialized = true;
	}

	for ( const code of codes ) {
		prepareDiagram( code, [ 'mermaid' ], 'mermaid' );
	}

	// One run per block: mermaid.run() stops at the first syntax error.
	// Mermaid empties a block it cannot draw; the source goes back in.
	await drawEach( codes, async ( code ) => {
		const source = code.textContent;

		try {
			await mermaid.run( { nodes: [ code ] } );
		} catch ( error ) {
			code.textContent = source;
			throw error;
		}
	} );
}
