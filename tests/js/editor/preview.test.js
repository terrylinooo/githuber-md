/**
 * Preview scheduling (docs/architecture.md 7.6).
 */
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

import { createPreview } from '../../../resources/js/editor/preview.js';

const flush = async () => {
	for ( let index = 0; index < 10; index++ ) {
		await Promise.resolve();
	}
};

describe( 'createPreview', () => {
	let pane;
	let requests;
	let draw;
	let onError;
	let onRendered;
	let preview;

	beforeEach( () => {
		vi.useFakeTimers( { toFake: [ 'setTimeout', 'clearTimeout' ] } );
		document.body.innerHTML =
			'<div class="githuber-md-preview" aria-busy="false"><p>old</p></div>';
		pane = document.body.firstElementChild;
		requests = [];
		draw = vi.fn( () => Promise.resolve() );
		onError = vi.fn();
		onRendered = vi.fn();
		preview = createPreview( {
			pane,
			render: ( text, signal ) =>
				new Promise( ( resolve, reject ) => {
					requests.push( { text, signal, resolve, reject } );
				} ),
			draw,
			onError,
			onRendered,
		} );
	} );

	afterEach( () => {
		vi.useRealTimers();
	} );

	it( 'renders 400 ms after the last change, once', () => {
		preview.schedule( 'a' );
		vi.advanceTimersByTime( 300 );
		preview.schedule( 'ab' );
		vi.advanceTimersByTime( 399 );
		expect( requests ).toHaveLength( 0 );

		vi.advanceTimersByTime( 1 );
		expect( requests.map( ( request ) => request.text ) ).toEqual( [
			'ab',
		] );
		expect( pane.getAttribute( 'aria-busy' ) ).toBe( 'true' );
	} );

	it( 'puts the HTML in the pane, then runs the features on it', async () => {
		preview.now( 'x' );
		requests[ 0 ].resolve( '<p>new</p>' );
		await flush();

		expect( pane.innerHTML ).toBe( '<p>new</p>' );
		expect( draw ).toHaveBeenCalledWith( pane );
		expect( pane.getAttribute( 'aria-busy' ) ).toBe( 'false' );
		expect( onRendered ).toHaveBeenCalledTimes( 1 );
		expect( pane.dataset.rendered ).toBe( '1' );
	} );

	it( 'puts exactly the server HTML in the pane, without sanitising it', async () => {
		// The contract: the server (KSES for users without unfiltered_html)
		// is the sanitiser; the pane gets the response through innerHTML.
		const html =
			'<p onclick="go()">a</p><img src="x" onerror="boom()"><script>run()</script>';

		preview.now( 'x' );
		requests[ 0 ].resolve( html );
		await flush();

		expect( pane.innerHTML ).toBe( html );
		expect( pane.querySelector( 'img' ).getAttribute( 'onerror' ) ).toBe(
			'boom()'
		);
	} );

	it( 'aborts the previous request and drops its late response', async () => {
		preview.now( 'first' );
		preview.now( 'second' );

		expect( requests[ 0 ].signal.aborted ).toBe( true );
		expect( requests[ 1 ].signal.aborted ).toBe( false );

		requests[ 1 ].resolve( '<p>second</p>' );
		await flush();
		requests[ 0 ].resolve( '<p>first</p>' );
		await flush();

		expect( pane.innerHTML ).toBe( '<p>second</p>' );
		expect( draw ).toHaveBeenCalledTimes( 1 );
	} );

	it( 'keeps the last good preview and reports a failure', async () => {
		preview.now( 'x' );
		requests[ 0 ].reject( { message: 'The text is too long to preview.' } );
		await flush();

		expect( pane.innerHTML ).toBe( '<p>old</p>' );
		expect( pane.getAttribute( 'aria-busy' ) ).toBe( 'false' );
		expect( onError ).toHaveBeenCalledWith( {
			message: 'The text is too long to preview.',
		} );
		expect( onRendered ).not.toHaveBeenCalled();
	} );

	it( 'does not report an aborted request', async () => {
		preview.now( 'first' );
		preview.now( 'second' );
		requests[ 0 ].reject( new Error( 'aborted' ) );
		await flush();

		expect( onError ).not.toHaveBeenCalled();
		expect( pane.getAttribute( 'aria-busy' ) ).toBe( 'true' );
	} );

	it( 'a render now cancels a scheduled one', () => {
		preview.schedule( 'later' );
		preview.now( 'now' );
		vi.advanceTimersByTime( 1000 );

		expect( requests.map( ( request ) => request.text ) ).toEqual( [
			'now',
		] );
	} );
} );
