/**
 * Scroll interpolation (docs/architecture.md 7.6).
 */
import { describe, expect, it } from 'vitest';

import {
	anchors,
	interpolate,
} from '../../../resources/js/editor/scroll-sync.js';

describe( 'interpolate', () => {
	const editor = [ 0, 100, 300, 1000 ];
	const preview = [ 0, 200, 400, 2000 ];

	it( 'maps anchors onto anchors', () => {
		expect( interpolate( editor, preview, 0 ) ).toBe( 0 );
		expect( interpolate( editor, preview, 100 ) ).toBe( 200 );
		expect( interpolate( editor, preview, 300 ) ).toBe( 400 );
		expect( interpolate( editor, preview, 1000 ) ).toBe( 2000 );
	} );

	it( 'interpolates linearly between the surrounding anchors', () => {
		expect( interpolate( editor, preview, 50 ) ).toBe( 100 );
		expect( interpolate( editor, preview, 200 ) ).toBe( 300 );
		expect( interpolate( editor, preview, 650 ) ).toBe( 1200 );
	} );

	it( 'works in the other direction', () => {
		expect( interpolate( preview, editor, 300 ) ).toBe( 200 );
	} );

	it( 'clamps positions outside the document', () => {
		expect( interpolate( editor, preview, -10 ) ).toBe( 0 );
		expect( interpolate( editor, preview, 5000 ) ).toBe( 2000 );
	} );

	it( 'falls back to the scroll ratio when the heading counts differ', () => {
		expect( interpolate( [ 0, 100, 1000 ], [ 0, 2000 ], 250 ) ).toBe( 500 );
		expect( interpolate( [ 0, 1000 ], [ 0, 50, 300, 500 ], 500 ) ).toBe(
			250
		);
	} );

	it( 'handles two anchors at the same place', () => {
		expect(
			interpolate( [ 0, 100, 100, 200 ], [ 0, 10, 50, 100 ], 100 )
		).toBe( 10 );
	} );

	it( 'a pane that cannot scroll maps to 0', () => {
		expect( interpolate( [ 0, 0 ], [ 0, 500 ], 0 ) ).toBe( 0 );
	} );
} );

describe( 'anchors', () => {
	it( 'adds the start and the end and keeps the list ascending', () => {
		expect( anchors( [ 40, 30, 90 ], 80 ) ).toEqual( [
			0, 40, 40, 80, 80,
		] );
		expect( anchors( [], 500 ) ).toEqual( [ 0, 500 ] );
	} );
} );
