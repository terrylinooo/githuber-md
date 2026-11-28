/**
 * Links open in a new tab.
 */
import { describe, expect, it } from 'vitest';

import { render } from '../../../resources/js/features/link-target.js';

describe( 'link target', () => {
	it( 'sets target and adds noopener, keeping other rel values', () => {
		document.body.innerHTML =
			'<a href="/a">a</a><a href="/b" rel="nofollow">b</a>';
		const links = Array.from( document.querySelectorAll( 'a' ) );

		render( links, '_blank' );

		expect( links.map( ( a ) => a.getAttribute( 'target' ) ) ).toEqual( [
			'_blank',
			'_blank',
		] );
		expect( links.map( ( a ) => a.getAttribute( 'rel' ) ) ).toEqual( [
			'noopener',
			'nofollow noopener',
		] );
	} );
} );
