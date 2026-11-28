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

		replaceWithDrawing( code, source, () => chart.drawSVG( code ) );
	} );
}
