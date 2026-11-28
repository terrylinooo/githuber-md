/**
 * Sequence diagrams (js-sequence-diagrams).
 */
import './sequence-globals.js';
import Diagram from '@rokt33r/js-sequence-diagrams';

import {
	drawEach,
	prepareDiagram,
	replaceWithDrawing,
} from './diagram-block.js';

/**
 * Draw sequence diagram blocks with the simple theme, as 1.x did.
 *
 * @param {HTMLElement[]} codes Code elements.
 * @return {Promise<void>} Settles when every block is drawn or marked.
 */
export function render( codes ) {
	return drawEach( codes, ( code ) => {
		const source = prepareDiagram(
			code,
			[ 'seq', 'sequence' ],
			'sequence-diagram'
		);

		const diagram = Diagram.parse( source );

		replaceWithDrawing( code, source, () =>
			diagram.drawSVG( code, { theme: 'simple' } )
		);
	} );
}
