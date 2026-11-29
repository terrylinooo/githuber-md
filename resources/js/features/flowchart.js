/**
 * Flowcharts (flowchart.js).
 */
import './sequence-globals.js';
import flowchart from 'flowchart.js';

import {
	drawEach,
	prepareDiagram,
	replaceWithDrawing,
} from './diagram-block.js';
import { isSafeUrl } from './safe-url.js';

/**
 * Draw flowchart blocks (`flow` and `flowchart`).
 *
 * @param {HTMLElement[]} codes Code elements.
 * @return {Promise<void>} Settles when every block is drawn or marked.
 */
export function render( codes ) {
	return drawEach( codes, ( code ) => {
		const source = prepareDiagram(
			code,
			[ 'flow', 'flowchart' ],
			'flowchart'
		);

		const chart = flowchart.parse( source );

		// The source is the post's text. flowchart.js would turn `:>url`
		// into a link of any scheme and call the global function named by
		// `:$name` on a click; only ordinary links are kept.
		for ( const symbol of Object.values( chart.symbols || {} ) ) {
			symbol.function = null;

			if ( symbol.link && ! isSafeUrl( symbol.link ) ) {
				symbol.link = null;
				symbol.target = null;
			}
		}

		replaceWithDrawing( code, source, () => chart.drawSVG( code ) );
	} );
}
