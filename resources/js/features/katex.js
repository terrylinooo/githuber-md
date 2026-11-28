/**
 * KaTeX: `katex` blocks and inline `$$…$$` math. Vite loads the stylesheet
 * (and its fonts) with this chunk, before the chunk resolves.
 */
import katex from 'katex';
import 'katex/dist/katex.css';

import { drawEach } from './diagram-block.js';

/**
 * Render blocks and inline math. A block becomes `code.katex-container` in a
 * centred `pre`, as in 1.x; inline math keeps its `code.katex-inline`. A
 * syntax error shows KaTeX's own red source text.
 *
 * @param {HTMLElement[]} codes Code elements.
 * @return {Promise<void>} Settles when every block is drawn or marked.
 */
export function render( codes ) {
	return drawEach( codes, ( code ) => {
		const source = code.textContent;

		if ( code.classList.contains( 'language-katex' ) ) {
			code.classList.replace( 'language-katex', 'katex-container' );

			if ( code.parentElement && code.parentElement.tagName === 'PRE' ) {
				code.parentElement.style.textAlign = 'center';
				code.parentElement.style.background = 'none';
			}
		}

		katex.render( source, code, { throwOnError: false } );
	} );
}
