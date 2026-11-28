/**
 * Decides which element goes to which feature. Pure and synchronous: one
 * pass over the root, no DOM changes (docs/architecture.md 6.3).
 */
import { languageOf, renderedFeatureOf } from './languages.js';

/**
 * Value of `data-githuber-md` on elements a previous run already assigned.
 *
 * @type {string}
 */
export const PROCESSED = 'done';

/**
 * Text that may hold an emoji shortcode; the emoji feature checks the names.
 *
 * @type {RegExp}
 */
const SHORTCODE_LIKE = /:[a-z0-9_+-]+:/;

/**
 * @typedef {Object} Lists
 * @property {Element[]} prism      Code to highlight with Prism.
 * @property {Element[]} highlight  Code to highlight with highlight.js.
 * @property {Element[]} clipboard  Code that gets a copy button.
 * @property {Element[]} katex      KaTeX blocks and inline math.
 * @property {Element[]} mathjax    MathJax blocks and inline math.
 * @property {Element[]} mermaid    Mermaid blocks.
 * @property {Element[]} flowchart  Flowchart blocks.
 * @property {Element[]} sequence   Sequence diagram blocks.
 * @property {Element[]} linkTarget Links that open in a new tab.
 * @property {Element[]} emoji      Content roots with text that looks like a shortcode.
 * @property {Element[]} toc        TOC containers to fill.
 */

/**
 * Assign the elements of a root to the enabled features.
 *
 * A code block is `pre > code` with a `language-*` class. A block with any
 * `language-*` class of a language an enabled feature renders belongs to
 * that feature only: it is not highlighted and gets no copy button. Every
 * other code block goes to one highlighter (Prism wins when both are on)
 * and, when enabled, gets a copy button; a `pre` gets one button however
 * many code elements it holds. Inline math (outside `pre`) goes to its
 * renderer and is never highlighted.
 *
 * @param {Document|Element} root           Element or document to look in.
 * @param {Object}           features       Enabled features (the loader configuration).
 * @param {Element[]}        [linkScope]    Elements whose links the link target applies to.
 * @param {Element[]}        [contentRoots] Elements that hold the post content (emoji).
 * @return {Lists} Elements per feature.
 */
export function classify( root, features, linkScope = [], contentRoots = [] ) {
	const lists = {
		prism: [],
		highlight: [],
		clipboard: [],
		katex: [],
		mathjax: [],
		mermaid: [],
		flowchart: [],
		sequence: [],
		linkTarget: [],
		emoji: [],
		toc: [],
	};

	const fresh = ( element ) => element.dataset.githuberMd !== PROCESSED;

	let highlighter = null;
	if ( features.prism ) {
		highlighter = 'prism';
	} else if ( features.highlight ) {
		highlighter = 'highlight';
	}

	const copied = new Set();

	for ( const code of root.querySelectorAll( 'pre > code' ) ) {
		if ( ! languageOf( code ) || ! fresh( code ) ) {
			continue;
		}

		const renderer = renderedFeatureOf( code, features );

		if ( renderer ) {
			lists[ renderer ].push( code );
			continue;
		}

		if ( highlighter ) {
			lists[ highlighter ].push( code );
		}

		if ( features.clipboard && ! copied.has( code.parentElement ) ) {
			copied.add( code.parentElement );
			lists.clipboard.push( code );
		}
	}

	for ( const [ selector, feature ] of [
		[ 'code.katex-inline', 'katex' ],
		[ 'code.mathjax-inline', 'mathjax' ],
	] ) {
		if ( features[ feature ] ) {
			lists[ feature ].push(
				...Array.from( root.querySelectorAll( selector ) ).filter(
					( code ) => ! code.closest( 'pre' ) && fresh( code )
				)
			);
		}
	}

	if ( features.linkTarget ) {
		const links = new Set();

		for ( const element of linkScope ) {
			for ( const link of element.querySelectorAll( 'a[href]' ) ) {
				if (
					! link.getAttribute( 'href' ).includes( '#' ) &&
					fresh( link )
				) {
					links.add( link );
				}
			}
		}

		lists.linkTarget = [ ...links ];
	}

	if ( features.emoji ) {
		lists.emoji = contentRoots.filter(
			( element ) =>
				fresh( element ) && SHORTCODE_LIKE.test( element.textContent )
		);
	}

	if ( features.toc ) {
		for ( const [ id, wanted ] of [
			[ 'md-post-toc', features.toc.post ],
			[ 'md-widget-toc', features.toc.widget ],
		] ) {
			const target = wanted && root.querySelector( `#${ id }` );

			if ( target && fresh( target ) ) {
				lists.toc.push( target );
			}
		}
	}

	return lists;
}
