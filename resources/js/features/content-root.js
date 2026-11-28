/**
 * Where the post content is (docs/architecture.md 6.6).
 */

/**
 * Selectors tried in order when the page has no TOC marker and no selector
 * was configured. The first one that matches anything wins.
 *
 * @type {string[]}
 */
export const FALLBACK_SELECTORS = [
	'.wp-block-post-content',
	'.entry-content',
	'.post-content',
	'.post',
	'article',
	'main',
];

/**
 * The elements that hold post content.
 *
 * 1. The parent of the TOC block (the_content puts it first in the content).
 * 2. Else the configured selector.
 * 3. Else the first of FALLBACK_SELECTORS that matches.
 *
 * @param {Document} document Document.
 * @param {string}   selector Configured selector, '' for none.
 * @return {Element[]} Content roots.
 */
export function findContentRoots( document, selector ) {
	const marker = document.getElementById( 'md-post-toc' );
	const block = marker && marker.closest( '.post-toc-block' );

	if ( block && block.parentElement ) {
		return [ block.parentElement ];
	}

	if ( selector ) {
		return Array.from( document.querySelectorAll( selector ) );
	}

	for ( const fallback of FALLBACK_SELECTORS ) {
		const found = document.querySelectorAll( fallback );

		if ( found.length ) {
			return Array.from( found );
		}
	}

	return [];
}

/**
 * Where the TOC and the link target look.
 *
 * Pages that work today keep their exact scope: when a root is (inside) a
 * `.post` element, the scope is every `.post` of the document, as the 1.x
 * scripts' `$( '.post' )` was. Otherwise (block themes, pages on classic
 * themes) the scope is the roots themselves.
 *
 * @param {Element[]} roots Content roots.
 * @return {Element[]} Scope.
 */
export function legacyScope( roots ) {
	if ( roots.length && roots.some( ( root ) => root.closest( '.post' ) ) ) {
		return Array.from(
			roots[ 0 ].ownerDocument.querySelectorAll( '.post' )
		);
	}

	return roots;
}
