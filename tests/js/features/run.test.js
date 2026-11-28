/**
 * run(): classification, marking, loading, failure isolation.
 */
import { afterEach, describe, expect, it, vi } from 'vitest';

import { run } from '../../../resources/js/features/index.js';

const CONFIG = {
	features: { prism: {}, clipboard: true, mermaid: true },
	contentSelector: '',
	text: { copy: 'Copy', copied: 'Copied' },
};

function page() {
	document.body.innerHTML =
		'<div class="entry-content"><pre><code class="language-php">a</code></pre><pre><code class="language-mermaid">graph TD</code></pre></div>';
}

afterEach( () => {
	vi.restoreAllMocks();
} );

describe( 'run', () => {
	it( 'runs every feature with elements; a failing one does not stop the others', async () => {
		page();
		const error = vi
			.spyOn( console, 'error' )
			.mockImplementation( () => {} );
		const renderPrism = vi.fn();
		const loaders = {
			prism: () => Promise.resolve( { render: renderPrism } ),
			clipboard: () => Promise.reject( new Error( 'chunk failed' ) ),
		};

		await run( document, CONFIG, loaders );

		expect( renderPrism ).toHaveBeenCalledTimes( 1 );
		expect( renderPrism.mock.calls[ 0 ][ 0 ] ).toEqual( [
			document.querySelector( 'code.language-php' ),
		] );
		expect( renderPrism.mock.calls[ 0 ][ 1 ] ).toEqual( {} );
		expect( error ).toHaveBeenCalledTimes( 1 );
		expect( error.mock.calls[ 0 ][ 1 ].message ).toBe( 'chunk failed' );
	} );

	it( 'passes the button labels to the clipboard feature', async () => {
		page();
		const renderClipboard = vi.fn();

		await run( document, CONFIG, {
			clipboard: () => Promise.resolve( { render: renderClipboard } ),
		} );

		expect( renderClipboard.mock.calls[ 0 ][ 1 ] ).toEqual( CONFIG.text );
	} );

	it( 'marks content roots and assigned elements; a second run does nothing', async () => {
		page();
		const loaders = {
			prism: vi.fn( () => Promise.resolve( { render() {} } ) ),
			clipboard: vi.fn( () => Promise.resolve( { render() {} } ) ),
		};

		await run( document, CONFIG, loaders );

		expect(
			document
				.querySelector( '.entry-content' )
				.classList.contains( 'githuber-md-content' )
		).toBe( true );
		expect(
			Array.from(
				document.querySelectorAll( 'code' ),
				( code ) => code.dataset.githuberMd
			)
		).toEqual( [ 'done', 'done' ] );

		await run( document, CONFIG, loaders );

		expect( loaders.prism ).toHaveBeenCalledTimes( 1 );
		expect( loaders.clipboard ).toHaveBeenCalledTimes( 1 );
	} );

	it( 'loads nothing for features without elements', async () => {
		document.body.innerHTML = '<p>Plain.</p>';
		const loaders = { prism: vi.fn(), clipboard: vi.fn() };

		await run( document, CONFIG, loaders );

		expect( loaders.prism ).not.toHaveBeenCalled();
		expect( loaders.clipboard ).not.toHaveBeenCalled();
	} );

	it( 'works on an element root without touching the document roots', async () => {
		page();
		const pane = document.createElement( 'div' );
		pane.innerHTML = '<pre><code class="language-php">x</code></pre>';
		document.body.append( pane );
		const render = vi.fn();

		await run( pane, CONFIG, {
			prism: () => Promise.resolve( { render } ),
		} );

		expect( render.mock.calls[ 0 ][ 0 ] ).toEqual( [
			pane.querySelector( 'code' ),
		] );
		expect( document.querySelector( '.githuber-md-content' ) ).toBeNull();
	} );

	it( 'gives the TOC its options and the legacy scope', async () => {
		document.body.innerHTML =
			'<article class="post" id="p1"><div class="entry-content"><div class="post-toc-block"><nav id="md-post-toc"></nav></div><h2>A</h2></div></article><div class="post" id="p2"></div>';
		const render = vi.fn();

		await run(
			document,
			{ features: { toc: { post: true, widget: false } } },
			{ toc: () => Promise.resolve( { render } ) }
		);

		const [ targets, options ] = render.mock.calls[ 0 ];
		expect( targets ).toEqual( [
			document.getElementById( 'md-post-toc' ),
		] );
		expect( options.post ).toBe( true );
		expect( options.scope.map( ( element ) => element.id ) ).toEqual( [
			'p1',
			'p2',
		] );
	} );
} );
