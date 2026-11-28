/**
 * Scroll sync between the editor and the preview (docs/architecture.md 7.6).
 */
import { syntaxTree } from '@codemirror/language';

/**
 * Where the other pane goes when one pane is at `position`.
 *
 * Both anchor lists start with 0 and end with the pane's maximum scroll
 * offset; the n-th anchor of one pane matches the n-th of the other. With
 * lists of different length the plain scroll ratio is used.
 *
 * @param {number[]} from     Anchors of the driving pane, ascending.
 * @param {number[]} to       Anchors of the other pane, ascending.
 * @param {number}   position Scroll offset of the driving pane.
 * @return {number} Scroll offset for the other pane.
 */
export function interpolate( from, to, position ) {
	const fromMax = from[ from.length - 1 ];
	const toMax = to[ to.length - 1 ];

	if ( fromMax <= 0 ) {
		return 0;
	}

	const clamped = Math.min( Math.max( position, 0 ), fromMax );

	if ( from.length !== to.length ) {
		return ( clamped / fromMax ) * toMax;
	}

	for ( let index = 1; index < from.length; index++ ) {
		if ( clamped <= from[ index ] ) {
			const start = from[ index - 1 ];
			const span = from[ index ] - start;
			const ratio = span > 0 ? ( clamped - start ) / span : 0;

			return to[ index - 1 ] + ratio * ( to[ index ] - to[ index - 1 ] );
		}
	}

	return toMax;
}

/**
 * Anchor list: 0, the given positions clamped and kept ascending, max.
 *
 * @param {number[]} positions Heading positions.
 * @param {number}   max       Maximum scroll offset.
 * @return {number[]} Anchors.
 */
export function anchors( positions, max ) {
	const list = [ 0 ];

	for ( const position of positions ) {
		list.push(
			Math.min( Math.max( position, list[ list.length - 1 ] ), max )
		);
	}

	list.push( Math.max( max, list[ list.length - 1 ] ) );

	return list;
}

const HEADING = /^(ATXHeading[1-6]|SetextHeading[12])$/;

/**
 * Heading positions in the editor, in pixels from the top of the document.
 *
 * @param {Object} view Editor view.
 * @return {number[]} Positions.
 */
function editorHeadings( view ) {
	const positions = [];

	syntaxTree( view.state ).iterate( {
		enter( node ) {
			if ( HEADING.test( node.name ) ) {
				positions.push( view.lineBlockAt( node.from ).top );
				return false;
			}
			return undefined;
		},
	} );

	return positions;
}

/**
 * Heading positions in the preview, outside a TOC block.
 *
 * @param {Element} pane Preview pane.
 * @return {number[]} Positions.
 */
function previewHeadings( pane ) {
	return Array.from( pane.querySelectorAll( 'h1, h2, h3, h4, h5, h6' ) )
		.filter( ( heading ) => ! heading.closest( '.post-toc-block' ) )
		.map( ( heading ) => heading.offsetTop );
}

/**
 * Keep the two panes in step while the layout shows both.
 *
 * @param {Object}        view     Editor view.
 * @param {Element}       pane     Preview pane (its own scroll container).
 * @param {() => boolean} isActive Whether syncing applies now (split mode).
 * @return {{refresh: () => void}} Call refresh() after the preview changed.
 */
export function installScrollSync( view, pane, isActive ) {
	const scroller = view.scrollDOM;
	let editorAnchors = [ 0, 0 ];
	let previewAnchors = [ 0, 0 ];
	let driver = null;
	let ignore = null;

	const refresh = () => {
		const editorMax = scroller.scrollHeight - scroller.clientHeight;
		const previewMax = pane.scrollHeight - pane.clientHeight;

		editorAnchors = anchors( editorHeadings( view ), editorMax );
		previewAnchors = anchors( previewHeadings( pane ), previewMax );
	};

	const follow = ( source ) => {
		if ( ! isActive() || ignore === source ) {
			return;
		}
		if ( driver && driver !== source ) {
			return;
		}

		const fromEditor = source === scroller;
		const target = fromEditor ? pane : scroller;
		const position = fromEditor
			? interpolate( editorAnchors, previewAnchors, scroller.scrollTop )
			: interpolate( previewAnchors, editorAnchors, pane.scrollTop );

		ignore = target;
		target.scrollTop = position;
		window.requestAnimationFrame( () => {
			ignore = null;
		} );
	};

	for ( const element of [ scroller, pane ] ) {
		element.addEventListener( 'pointerenter', () => {
			driver = element;
		} );
		element.addEventListener( 'focusin', () => {
			driver = element;
		} );
		element.addEventListener( 'scroll', () => follow( element ), {
			passive: true,
		} );
	}

	window.addEventListener( 'resize', refresh );

	return { refresh };
}
