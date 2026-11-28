/**
 * When the theme stylesheet fails, Prism still highlights. Runs the real
 * load-style module: the test fires the link's error event.
 */
import { describe, expect, it, vi } from 'vitest';

import { render } from '../../../resources/js/features/prism.js';

describe( 'prism with a failing stylesheet', () => {
	it( 'highlights after the link errors and logs once', async () => {
		const error = vi
			.spyOn( console, 'error' )
			.mockImplementation( () => {} );
		document.body.innerHTML =
			'<pre><code class="language-js">let a = 1;</code></pre>';
		const code = document.querySelector( 'code' );

		const done = render( [ code ], {
			theme: 'twilight',
			lineNumbers: false,
		} );

		await vi.waitFor( () => {
			expect(
				document.head.querySelector( 'link[rel=stylesheet]' )
			).not.toBeNull();
		} );
		for ( const link of document.head.querySelectorAll(
			'link[rel=stylesheet]'
		) ) {
			link.dispatchEvent( new Event( 'error' ) );
		}
		await done;

		expect( code.querySelectorAll( '.token' ).length ).toBeGreaterThan( 0 );
		expect( error ).toHaveBeenCalledTimes( 1 );
	} );
} );
