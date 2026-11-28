/**
 * Render cache of the preview pane (docs/architecture.md 7.6): drawn math
 * and diagram nodes are kept across previews, keyed by language and source
 * text, so typing in a paragraph does not redraw a Mermaid diagram.
 */
import { languageOf, renderedFeatureOf } from '../features/languages.js';
import { ERROR_CLASS } from '../features/diagram-block.js';

/**
 * Inline math class => feature that draws it.
 *
 * @type {Readonly<Record<string, string>>}
 */
const INLINE = Object.freeze( {
	'katex-inline': 'katex',
	'mathjax-inline': 'mathjax',
} );

/**
 * Attribute of a drawn node that may be reused: its key.
 *
 * @type {string}
 */
const KEY_ATTRIBUTE = 'data-githuber-md-key';

/**
 * Nodes of a fresh preview that a feature draws, with their keys: the `pre`
 * of a rendered code block, or the inline math element.
 *
 * @param {Element}                 root     Preview pane.
 * @param {Record<string, unknown>} features Enabled features.
 * @return {Array<[Element, string]>} Node and key pairs.
 */
function candidates( root, features ) {
	const found = [];

	for ( const code of root.querySelectorAll( 'pre > code' ) ) {
		if ( renderedFeatureOf( code, features ) ) {
			found.push( [
				code.parentElement,
				`${ languageOf( code ) }\n${ code.textContent }`,
			] );
		}
	}

	for ( const [ className, feature ] of Object.entries( INLINE ) ) {
		if ( ! features[ feature ] ) {
			continue;
		}

		for ( const code of root.querySelectorAll( `code.${ className }` ) ) {
			if ( ! code.closest( 'pre' ) ) {
				found.push( [ code, `${ className }\n${ code.textContent }` ] );
			}
		}
	}

	return found;
}

/**
 * Create the cache.
 *
 * @param {Record<string, unknown>} features Enabled features.
 * @return {{
 *   keep: (pane: Element) => Map<string, Element[]>,
 *   reuse: (pane: Element, kept: Map<string, Element[]>) => Array<[Element, string]>,
 *   commit: (drawn: Array<[Element, string]>) => void
 * }} The three steps of a preview.
 */
export function createRenderCache( features ) {
	return {
		/**
		 * Before the pane is replaced: the drawn nodes it holds, by key.
		 *
		 * @param {Element} pane Preview pane.
		 * @return {Map<string, Element[]>} Kept nodes.
		 */
		keep( pane ) {
			const kept = new Map();

			for ( const node of pane.querySelectorAll(
				`[${ KEY_ATTRIBUTE }]`
			) ) {
				const key = node.getAttribute( KEY_ATTRIBUTE );

				if ( ! kept.has( key ) ) {
					kept.set( key, [] );
				}
				kept.get( key ).push( node );
			}

			return kept;
		},

		/**
		 * After the pane is replaced: a block with a kept key gets the kept
		 * node (already marked as processed, so the features skip it); the
		 * others are returned, to be drawn.
		 *
		 * @param {Element}                pane Preview pane.
		 * @param {Map<string, Element[]>} kept Result of keep().
		 * @return {Array<[Element, string]>} Nodes still to draw, with keys.
		 */
		reuse( pane, kept ) {
			const fresh = [];

			for ( const [ node, key ] of candidates( pane, features ) ) {
				const same = kept.get( key );

				if ( same && same.length ) {
					node.replaceWith( same.shift() );
				} else {
					fresh.push( [ node, key ] );
				}
			}

			return fresh;
		},

		/**
		 * After drawing: the nodes drawn without an error may be reused by
		 * the next preview. A node whose drawing did not finish has no key
		 * and is drawn again.
		 *
		 * @param {Array<[Element, string]>} drawn Result of reuse().
		 */
		commit( drawn ) {
			for ( const [ node, key ] of drawn ) {
				const failed =
					node.classList.contains( ERROR_CLASS ) ||
					!! node.querySelector( `.${ ERROR_CLASS }` );

				if ( ! failed ) {
					node.setAttribute( KEY_ATTRIBUTE, key );
				}
			}
		},
	};
}
