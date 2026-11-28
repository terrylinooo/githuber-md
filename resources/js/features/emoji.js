/**
 * Emoji shortcodes (`:rocket:`) in post content become Unicode characters.
 */

/**
 * A shortcode.
 *
 * @type {RegExp}
 */
export const SHORTCODE = /:([a-z0-9_+-]+):/g;

/**
 * Whether text may hold a shortcode (not global: test() keeps no state).
 *
 * @type {RegExp}
 */
const SHORTCODE_LIKE = /:[a-z0-9_+-]+:/;

/**
 * Elements whose text is never converted.
 *
 * @type {string}
 */
const SKIP = 'script, style, textarea, pre, code, .no-emojify';

/**
 * Text nodes of a root that may hold shortcodes, outside skipped elements.
 *
 * @param {Element} root Content root.
 * @return {Text[]} Text nodes.
 */
export function textNodes( root ) {
	const walker = root.ownerDocument.createTreeWalker(
		root,
		root.ownerDocument.defaultView.NodeFilter.SHOW_TEXT
	);
	const nodes = [];

	for ( let node = walker.nextNode(); node; node = walker.nextNode() ) {
		if (
			SHORTCODE_LIKE.test( node.data ) &&
			! node.parentElement.closest( SKIP )
		) {
			nodes.push( node );
		}
	}

	return nodes;
}

/**
 * Replace known shortcodes in a text node with emoji spans. Unknown names
 * (`:octocat:`) stay as text.
 *
 * @param {Text}                text  Text node.
 * @param {Map<string, string>} names Shortcode name => emoji.
 */
export function convert( text, names ) {
	const doc = text.ownerDocument;
	const fragment = doc.createDocumentFragment();
	let last = 0;
	let changed = false;

	for ( const match of text.data.matchAll( SHORTCODE ) ) {
		if ( ! names.has( match[ 1 ] ) ) {
			continue;
		}

		const span = doc.createElement( 'span' );
		span.className = 'githuber-md-emoji';
		span.setAttribute( 'role', 'img' );
		span.setAttribute( 'aria-label', match[ 1 ] );
		span.textContent = names.get( match[ 1 ] );

		fragment.append( text.data.slice( last, match.index ), span );
		last = match.index + match[ 0 ].length;
		changed = true;
	}

	if ( changed ) {
		fragment.append( text.data.slice( last ) );
		text.replaceWith( fragment );
	}
}

/**
 * Convert the shortcodes in the content roots. The emoji data is loaded only
 * when a text node holds something that looks like a shortcode.
 *
 * @param {Element[]} roots Content roots.
 */
export async function render( roots ) {
	const nodes = roots.flatMap( ( root ) => textNodes( root ) );

	if ( ! nodes.length ) {
		return;
	}

	const { gemoji } = await import( 'gemoji' );
	const names = new Map();

	for ( const entry of gemoji ) {
		for ( const name of entry.names ) {
			names.set( name, entry.emoji );
		}
	}

	for ( const node of nodes ) {
		convert( node, names );
	}
}
