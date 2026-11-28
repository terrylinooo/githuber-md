/**
 * TOC behaviour beyond the list: clicks, the deep link on load, scope
 * de-duplication.
 */
import { afterEach, describe, expect, it, vi } from 'vitest';

import { headingsIn, render } from '../../../resources/js/features/toc.js';

afterEach( () => {
	vi.useRealTimers();
	vi.restoreAllMocks();
	window.history.replaceState( null, '', '/' );
} );

function setup() {
	document.body.innerHTML =
		'<div class="post"><h2>A</h2><h2 id="b">B</h2></div><nav id="md-post-toc"></nav><nav id="md-widget-toc"></nav>';
	return {
		targets: [
			document.getElementById( 'md-post-toc' ),
			document.getElementById( 'md-widget-toc' ),
		],
		scope: [ document.querySelector( '.post' ) ],
	};
}

describe( 'toc clicks', () => {
	it( 'prevent the jump and scroll smoothly to 80 px above the heading', () => {
		const { targets, scope } = setup();
		const scrollTo = vi
			.spyOn( window, 'scrollTo' )
			.mockImplementation( () => {} );
		window.matchMedia = vi.fn( () => ( { matches: false } ) );
		render( targets, { scope } );

		const heading = document.getElementById( 'b' );
		heading.getBoundingClientRect = () => ( { top: 500 } );
		Object.defineProperty( window, 'scrollY', {
			value: 100,
			configurable: true,
		} );

		const event = new window.MouseEvent( 'click', {
			bubbles: true,
			cancelable: true,
		} );
		document
			.querySelector( '#md-post-toc a[href="#b"]' )
			.dispatchEvent( event );

		expect( event.defaultPrevented ).toBe( true );
		expect( scrollTo ).toHaveBeenCalledWith( {
			top: 520,
			behavior: 'smooth',
		} );
	} );

	it( 'scroll instantly when the visitor prefers reduced motion', () => {
		const { targets, scope } = setup();
		const scrollTo = vi
			.spyOn( window, 'scrollTo' )
			.mockImplementation( () => {} );
		window.matchMedia = vi.fn( () => ( { matches: true } ) );
		render( targets, { scope } );

		document.querySelector( '#md-widget-toc a' ).click();

		expect( scrollTo.mock.calls[ 0 ][ 0 ].behavior ).toBe( 'auto' );
	} );

	it( 'leave clicks outside the links alone', () => {
		const { targets, scope } = setup();
		render( targets, { scope } );

		const event = new window.MouseEvent( 'click', {
			bubbles: true,
			cancelable: true,
		} );
		targets[ 0 ].dispatchEvent( event );

		expect( event.defaultPrevented ).toBe( false );
	} );
} );

describe( 'toc deep link', () => {
	it( 'scrolls the heading the URL names into view once, after building', () => {
		vi.useFakeTimers();
		window.history.replaceState( null, '', '/#toc-0' );
		const { targets, scope } = setup();
		const calls = [];
		window.Element.prototype.scrollIntoView = function () {
			calls.push( this.id );
		};

		render( targets, { scope } );
		expect( calls ).toEqual( [] );

		vi.runAllTimers();
		expect( calls ).toEqual( [ 'toc-0' ] );
	} );

	it( 'does nothing without a hash', () => {
		vi.useFakeTimers();
		const { targets, scope } = setup();
		const scroll = vi.fn();
		window.Element.prototype.scrollIntoView = scroll;

		render( targets, { scope } );
		vi.runAllTimers();

		expect( scroll ).not.toHaveBeenCalled();
	} );
} );

describe( 'headingsIn', () => {
	it( 'lists each heading once, in document order, across nested scopes', () => {
		document.body.innerHTML =
			'<div id="outer"><h2>First</h2><div id="inner"><h3>Second</h3></div><h2>Third</h2></div>';

		const headings = headingsIn( [
			document.getElementById( 'inner' ),
			document.getElementById( 'outer' ),
		] );

		expect( headings.map( ( heading ) => heading.textContent ) ).toEqual( [
			'First',
			'Second',
			'Third',
		] );
	} );
} );
