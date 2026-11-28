/**
 * Stylesheets are added once; a failing one is logged once and does not
 * block what waits for it.
 */
import { afterEach, describe, expect, it, vi } from 'vitest';

import {
	loadStyle,
	loadStyleOrWarn,
} from '../../../resources/js/features/load-style.js';

const linkFor = ( href ) =>
	Array.from(
		document.head.querySelectorAll( 'link[rel=stylesheet]' )
	).filter( ( link ) => link.getAttribute( 'href' ) === href );

afterEach( () => {
	vi.restoreAllMocks();
} );

describe( 'loadStyle', () => {
	it( 'adds one link per URL and resolves on load', async () => {
		const first = loadStyle( '/a.css' );
		const second = loadStyle( '/a.css' );

		expect( linkFor( '/a.css' ) ).toHaveLength( 1 );
		expect( second ).toBe( first );

		linkFor( '/a.css' )[ 0 ].dispatchEvent( new Event( 'load' ) );
		await expect( first ).resolves.toBeUndefined();
	} );

	it( 'rejects when the stylesheet fails', async () => {
		const promise = loadStyle( '/b.css' );

		linkFor( '/b.css' )[ 0 ].dispatchEvent( new Event( 'error' ) );
		await expect( promise ).rejects.toThrow( '/b.css' );
	} );
} );

describe( 'loadStyleOrWarn', () => {
	it( 'resolves when the stylesheet fails and logs it once', async () => {
		const error = vi
			.spyOn( console, 'error' )
			.mockImplementation( () => {} );
		const first = loadStyleOrWarn( '/c.css' );

		linkFor( '/c.css' )[ 0 ].dispatchEvent( new Event( 'error' ) );
		await expect( first ).resolves.toBeUndefined();
		await expect( loadStyleOrWarn( '/c.css' ) ).resolves.toBeUndefined();

		expect( error ).toHaveBeenCalledTimes( 1 );
	} );
} );
