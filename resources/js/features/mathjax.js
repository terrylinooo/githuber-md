/**
 * MathJax 3: `mathjax` blocks and inline `$…$` math, converted element by
 * element to SVG. Nothing global: no `window.MathJax`, no page scan.
 */
import { mathjax } from 'mathjax-full/js/mathjax.js';
import { TeX } from 'mathjax-full/js/input/tex.js';
import { AllPackages } from 'mathjax-full/js/input/tex/AllPackages.js';
import { SVG } from 'mathjax-full/js/output/svg.js';
import { browserAdaptor } from 'mathjax-full/js/adaptors/browserAdaptor.js';
import { RegisterHTMLHandler } from 'mathjax-full/js/handlers/html.js';
import { SafeHandler } from 'mathjax-full/js/ui/safe/SafeHandler.js';

import { drawEach } from './diagram-block.js';

/**
 * Macros of MathJax 2's mediawiki-texvc extension, which 1.x loaded and
 * MathJax 3 does not have.
 *
 * @type {Record<string, string>}
 */
export const TEXVC_MACROS = {
	R: '{\\mathbb{R}}',
	N: '{\\mathbb{N}}',
	Z: '{\\mathbb{Z}}',
	Q: '{\\mathbb{Q}}',
	C: '{\\mathbb{C}}',
	H: '{\\mathbb{H}}',
	empty: '{\\emptyset}',
	O: '{\\emptyset}',
	alef: '{\\aleph}',
	sgn: '{\\operatorname{sgn}}',
	part: '{\\partial}',
	infin: '{\\infty}',
	lang: '{\\langle}',
	rang: '{\\rangle}',
	hArr: '{\\Leftrightarrow}',
	rArr: '{\\Rightarrow}',
	lArr: '{\\Leftarrow}',
	harr: '{\\leftrightarrow}',
	rarr: '{\\rightarrow}',
	larr: '{\\leftarrow}',
	exist: '{\\exists}',
	isin: '{\\in}',
	ne: '{\\neq}',
	bull: '{\\bullet}',
	sdot: '{\\cdot}',
	Reals: '{\\mathbb{R}}',
	reals: '{\\mathbb{R}}',
	cnums: '{\\mathbb{C}}',
	Complex: '{\\mathbb{C}}',
	natnums: '{\\mathbb{N}}',
};

let mathDocumentInstance;

/**
 * The MathJax document, created once.
 *
 * @return {Object} MathJax document.
 */
function mathDocument() {
	if ( ! mathDocumentInstance ) {
		const adaptor = browserAdaptor();
		const output = new SVG( { fontCache: 'local' } );

		// The formula is the post's text. MathJax's Safe extension keeps
		// `\href` to http and https, and `\class`, `\cssId` and `\style`
		// to harmless values.
		SafeHandler( RegisterHTMLHandler( adaptor ) );
		mathDocumentInstance = mathjax.document( window.document, {
			safeOptions: {
				safeProtocols: {
					http: true,
					https: true,
					file: false,
					javascript: false,
					data: false,
				},
			},
			InputJax: new TeX( {
				packages: AllPackages.filter(
					( name ) => name !== 'require' && name !== 'autoload'
				),
				macros: TEXVC_MACROS,
			} ),
			OutputJax: output,
		} );

		// MathJax's own CSS (display math centred, as in 1.x), which its
		// page-wide typesetting would add.
		adaptor.append(
			adaptor.head( window.document ),
			output.styleSheet( mathDocumentInstance )
		);
	}
	return mathDocumentInstance;
}

/**
 * Render blocks (display math) and inline math. The elements keep their
 * classes; their content becomes the SVG.
 *
 * @param {HTMLElement[]} codes Code elements.
 * @return {Promise<void>} Settles when every block is drawn or marked.
 */
export function render( codes ) {
	const math = mathDocument();

	return drawEach( codes, ( code ) => {
		const display = ! code.classList.contains( 'mathjax-inline' );
		const node = math.convert( code.textContent, { display } );

		// convert() does not mark display math; MathJax's CSS centres it by
		// this attribute, as its page-wide typesetting would.
		if ( display ) {
			node.setAttribute( 'display', 'true' );
		}

		code.replaceChildren( node );

		// 1.x cleared the background and border of every MathJax element
		// (inline math too, so it does not look like inline code), and of
		// the block's pre.
		const elements = display ? [ code, code.parentElement ] : [ code ];

		for ( const element of elements ) {
			element.style.background = 'transparent';
			element.style.border = '0';
		}
	} );
}
