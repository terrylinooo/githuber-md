/**
 * Runs the enabled features on a document or an element
 * (docs/architecture.md 6.2).
 */
import { PROCESSED, classify } from './classify.js';
import { findContentRoots, legacyScope } from './content-root.js';

/**
 * Feature => loader of its chunk.
 *
 * @type {Record<string, () => Promise<{render: (elements: Element[], options: Object) => Promise<void>|void}>>}
 */
const LOADERS = {
	prism: () => import( './prism.js' ),
	highlight: () => import( './highlight.js' ),
	clipboard: () => import( './clipboard.js' ),
	linkTarget: () => import( './link-target.js' ),
	katex: () => import( './katex.js' ),
	mathjax: () => import( './mathjax.js' ),
	mermaid: () => import( './mermaid.js' ),
	flowchart: () => import( './flowchart.js' ),
	sequence: () => import( './sequence.js' ),
	emoji: () => import( './emoji.js' ),
	toc: () => import( './toc.js' ),
};

/**
 * Options a feature's render() receives.
 *
 * @param {string}    feature Feature name.
 * @param {Object}    config  Loader configuration.
 * @param {Element[]} scope   Where the TOC looks for headings.
 * @return {Object|string|boolean} Options.
 */
function optionsFor( feature, config, scope ) {
	if ( feature === 'clipboard' ) {
		return config.text;
	}
	if ( feature === 'toc' ) {
		return { ...config.features.toc, scope };
	}
	return config.features[ feature ];
}

/**
 * Classify the root, then load and run every feature that has elements.
 * A feature that fails logs one error and does not stop the others.
 *
 * @param {Document|Element} root    Document, or an element such as the editor preview.
 * @param {Object}           config  Loader configuration.
 * @param {Object}           loaders Feature => chunk loader; tests pass their own.
 * @return {Promise<void>} Settles when every feature has finished.
 */
export async function run( root, config, loaders = LOADERS ) {
	const features = config.features || {};
	const isDocument = root.nodeType === 9;
	const roots = isDocument
		? findContentRoots( root, config.contentSelector || '' )
		: [ root ];

	if ( isDocument ) {
		for ( const element of roots ) {
			element.classList.add( 'githuber-md-content' );
		}
	}

	const scope = legacyScope( roots );
	const lists = classify( root, features, scope, roots );
	const tasks = [];

	for ( const [ feature, elements ] of Object.entries( lists ) ) {
		// Marked when assigned, before rendering, so a second run() never
		// queues an element twice, even while the first is still drawing.
		for ( const element of elements ) {
			element.dataset.githuberMd = PROCESSED;
		}

		if ( elements.length && loaders[ feature ] ) {
			tasks.push(
				loaders[ feature ]().then( ( module ) =>
					module.render(
						elements,
						optionsFor( feature, config, scope )
					)
				)
			);
		}
	}

	const results = await Promise.allSettled( tasks );

	for ( const result of results ) {
		if ( result.status === 'rejected' ) {
			// eslint-disable-next-line no-console
			console.error( 'WP Githuber MD:', result.reason );
		}
	}
}
