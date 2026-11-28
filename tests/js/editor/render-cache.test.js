/**
 * Render cache of the preview (docs/architecture.md 7.6): an unchanged math
 * or diagram node is reused, a changed one is drawn again.
 */
import { describe, expect, it, vi } from 'vitest';

import { createPreview } from '../../../resources/js/editor/preview.js';
import { createRenderCache } from '../../../resources/js/editor/render-cache.js';
import { run } from '../../../resources/js/features/index.js';

const FEATURES = { mermaid: {}, katex: {}, flowchart: {} };

const mermaidBlock = ( source ) =>
	`<pre><code class="language-mermaid">${ source }</code></pre>`;

/**
 * A preview whose server render returns the given HTML and whose features
 * are stub chunks that record what they draw.
 *
 * @param {Object} [options]      Options.
 * @param {string} [options.fail] Source a stub diagram fails on.
 * @return {Object} Preview, pane and the drawn sources.
 */
function setup( { fail = '' } = {} ) {
	document.body.innerHTML = '<div class="githuber-md-preview"></div>';

	const pane = document.body.firstElementChild;
	const drawn = [];
	const stub = ( name ) => () =>
		Promise.resolve( {
			render: ( elements ) => {
				for ( const element of elements ) {
					const source = element.textContent;

					drawn.push( `${ name }:${ source }` );

					if ( source === fail ) {
						element.classList.add( 'githuber-md-error' );
					} else {
						element.innerHTML = `<svg data-source="${ source }"></svg>`;
					}
				}
			},
		} );
	const loaders = {
		mermaid: stub( 'mermaid' ),
		katex: stub( 'katex' ),
		flowchart: stub( 'flowchart' ),
	};

	const preview = createPreview( {
		pane,
		render: ( text ) => Promise.resolve( text ),
		draw: ( root ) => run( root, { features: FEATURES }, loaders ),
		onError: vi.fn(),
		onRendered: vi.fn(),
		cache: createRenderCache( FEATURES ),
	} );

	return { pane, drawn, preview };
}

describe( 'render cache', () => {
	it( 'reuses an unchanged diagram node and redraws a changed one', async () => {
		const { pane, drawn, preview } = setup();

		await preview.now(
			`<p>One</p>${ mermaidBlock( 'graph A' ) }${ mermaidBlock(
				'graph B'
			) }`
		);
		const [ first, second ] = pane.querySelectorAll( 'pre' );

		expect( drawn ).toEqual( [ 'mermaid:graph A', 'mermaid:graph B' ] );

		drawn.length = 0;
		await preview.now(
			`<p>One more</p>${ mermaidBlock( 'graph A' ) }${ mermaidBlock(
				'graph C'
			) }`
		);
		const [ kept, changed ] = pane.querySelectorAll( 'pre' );

		expect( kept ).toBe( first );
		expect( kept.querySelector( 'svg' ).dataset.source ).toBe( 'graph A' );
		expect( changed ).not.toBe( second );
		expect( changed.querySelector( 'svg' ).dataset.source ).toBe(
			'graph C'
		);
		expect( drawn ).toEqual( [ 'mermaid:graph C' ] );
		expect( pane.querySelector( 'p' ).textContent ).toBe( 'One more' );
	} );

	it( 'keys by language and source', async () => {
		const { pane, drawn, preview } = setup();

		await preview.now( mermaidBlock( 'x' ) );
		drawn.length = 0;

		await preview.now( '<pre><code class="language-flow">x</code></pre>' );

		expect( drawn ).toEqual( [ 'flowchart:x' ] );
		expect( pane.querySelectorAll( 'pre' ) ).toHaveLength( 1 );
	} );

	it( 'reuses each kept node once and inline math too', async () => {
		const { pane, drawn, preview } = setup();
		const html = `${ mermaidBlock( 'same' ) }${ mermaidBlock(
			'same'
		) }<p><code class="katex-inline">a^2</code></p>`;

		await preview.now( html );
		const before = [ ...pane.querySelectorAll( 'pre, code.katex-inline' ) ];

		drawn.length = 0;
		await preview.now( `${ html }${ mermaidBlock( 'same' ) }` );
		const after = [ ...pane.querySelectorAll( 'pre, code.katex-inline' ) ];

		expect( after ).toHaveLength( 4 );
		before.forEach( ( node, index ) =>
			expect( after[ index ] ).toBe( node )
		);
		expect( before ).not.toContain( after[ 3 ] );
		expect( drawn ).toEqual( [ 'mermaid:same' ] );
	} );

	it( 'draws a block that failed again', async () => {
		const { drawn, preview } = setup( { fail: 'broken' } );

		await preview.now( mermaidBlock( 'broken' ) );
		await preview.now( mermaidBlock( 'broken' ) );

		expect( drawn ).toEqual( [ 'mermaid:broken', 'mermaid:broken' ] );
	} );

	it( 'leaves the pane alone without a cache', async () => {
		document.body.innerHTML = '<div></div>';
		const pane = document.body.firstElementChild;
		const draw = vi.fn( () => Promise.resolve() );
		const preview = createPreview( {
			pane,
			render: ( text ) => Promise.resolve( text ),
			draw,
			onError: vi.fn(),
			onRendered: vi.fn(),
		} );

		await preview.now( mermaidBlock( 'a' ) );
		const first = pane.querySelector( 'pre' );
		await preview.now( mermaidBlock( 'a' ) );

		expect( pane.querySelector( 'pre' ) ).not.toBe( first );
		expect( pane.querySelector( '[data-githuber-md-key]' ) ).toBeNull();
	} );
} );
