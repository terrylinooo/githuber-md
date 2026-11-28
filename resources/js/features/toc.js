/**
 * Table of contents: a dependency-free port of the jquery.toc 0.0.6 library
 * (assets/js/jquery.toc.min.js in 1.x) as the plugin called it. Heading ids
 * and the list structure are the library's, byte for byte, because links to
 * those ids exist on the web (docs/architecture.md 6.6;
 * tests/js/features/toc.test.js compares with the library). One deliberate
 * difference: every TOC link points at its heading's final id, where the
 * library left the post TOC pointing at an id the widget run had encoded
 * again (decisions round 10).
 */

/**
 * Headings that get an entry, as 1.x configured the library.
 *
 * @type {string}
 */
export const SELECTOR = 'h2, h3, h4, h5, h6';

/**
 * Prefix of generated ids.
 *
 * @type {string}
 */
const PREFIX = 'toc';

/**
 * Space left above a heading the page scrolls to.
 *
 * @type {number}
 */
const OFFSET = 80;

/**
 * Smallest digit in a string, as the library reads levels: `h3` is 3, the
 * selector `h2, h3, …` is 2.
 *
 * @param {string} text Tag name or selector.
 * @return {number} Level.
 */
function level( text ) {
	const digits = text.match( /\d/g );
	return digits ? Math.min( ...digits.map( Number ) ) : 1;
}

/**
 * Headings inside the scope, in document order, each once.
 *
 * @param {Element[]} scope Elements to look in.
 * @return {Element[]} Headings.
 */
export function headingsIn( scope ) {
	const found = new Set();

	for ( const element of scope ) {
		for ( const heading of element.querySelectorAll( SELECTOR ) ) {
			found.add( heading );
		}
	}

	return [ ...found ].sort( ( a, b ) =>
		// eslint-disable-next-line no-bitwise
		a.compareDocumentPosition( b ) & 4 ? -1 : 1
	);
}

/**
 * Build the list for the headings, giving each heading its id.
 *
 * Levels: a heading `d` levels deeper than the previous one opens `d` nested
 * lists under the previous item (with an item between consecutive lists); a
 * heading `d` levels higher goes up `2 × d` parents. Whenever that parent
 * does not exist, the outer list is used. A heading keeps an id it has, but
 * the id is percent-encoded (again on every run, as the library does).
 *
 * @param {Document}  doc      Document.
 * @param {Element[]} headings Headings.
 * @param {Array}     [links]  Receives `{ link, heading }` for every entry.
 * @return {HTMLOListElement} List.
 */
export function buildList( doc, headings, links = [] ) {
	const root = doc.createElement( 'ol' );
	let parent = root;
	let previous = null;
	let current = level( SELECTOR );

	headings.forEach( ( heading, index ) => {
		const depth = level( heading.tagName );
		const change = depth - current;

		if ( change > 0 ) {
			parent = previous;
			for ( let left = change; left--; ) {
				const list = doc.createElement( 'ol' );

				if ( parent ) {
					parent.append( list );
				}
				parent = parent ? list : null;

				if ( left && parent ) {
					const item = doc.createElement( 'li' );
					parent.append( item );
					parent = item;
				}
			}
		}

		if ( change < 0 ) {
			for ( let up = 2 * -change; up-- && parent; ) {
				parent = parent.parentElement;
			}
		}

		if ( ! parent ) {
			parent = root;
		}

		const item = doc.createElement( 'li' );
		const link = doc.createElement( 'a' );
		const id = encodeURIComponent( heading.id || `${ PREFIX }-${ index }` );

		link.textContent = heading.textContent;
		heading.id = id;
		link.href = `#${ id }`;

		links.push( { link, heading } );
		item.append( link );
		parent.append( item );
		previous = item;
		current = depth;
	} );

	return root;
}

/**
 * Scroll to a heading, leaving room above it; instant when the visitor
 * prefers reduced motion.
 *
 * @param {Element} heading Heading.
 */
function scrollToHeading( heading ) {
	const view = heading.ownerDocument.defaultView;
	const reduced = view.matchMedia?.(
		'(prefers-reduced-motion: reduce)'
	).matches;

	view.scrollTo( {
		top: heading.getBoundingClientRect().top + view.scrollY - OFFSET,
		behavior: reduced ? 'auto' : 'smooth',
	} );
}

/**
 * Fill the TOC containers (`#md-post-toc`, `#md-widget-toc`), each with its
 * own run, post TOC first, so heading ids end up exactly as jQuery-TOC left
 * them. Every link then points at its heading's final id. Then scroll to the
 * heading the URL names.
 *
 * @param {HTMLElement[]}      targets TOC containers.
 * @param {{scope: Element[]}} options Where the headings are.
 */
export function render( targets, options ) {
	const links = [];

	for ( const target of targets ) {
		const doc = target.ownerDocument;

		target.append( buildList( doc, headingsIn( options.scope ), links ) );

		target.addEventListener( 'click', ( event ) => {
			const link = event.target.closest( 'a[href^="#"]' );
			const heading =
				link &&
				doc.getElementById( link.getAttribute( 'href' ).slice( 1 ) );

			if ( heading ) {
				event.preventDefault();
				scrollToHeading( heading );
			}
		} );
	}

	// Each run encodes an existing id again (as the library did, and ids
	// must stay as they were), so an earlier TOC's link can point at an id
	// the heading no longer has. Point every link at the final id.
	for ( const { link, heading } of links ) {
		link.href = `#${ heading.id }`;
	}

	const hash = targets.length
		? targets[ 0 ].ownerDocument.defaultView.location.hash
		: '';

	if ( hash ) {
		setTimeout( () => {
			const heading = targets[ 0 ].ownerDocument.getElementById(
				hash.slice( 1 )
			);

			if ( heading ) {
				heading.scrollIntoView();
			}
		}, 0 );
	}
}
