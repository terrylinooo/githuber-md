/**
 * The emoji data is imported only when some text looks like a shortcode.
 */
import { describe, expect, it, vi } from 'vitest';

const data = vi.hoisted( () => ( { imports: 0 } ) );

vi.mock( 'gemoji', () => {
	data.imports++;
	return { gemoji: [ { emoji: '🚀', names: [ 'rocket' ] } ] };
} );

const { render } = await import( '../../../resources/js/features/emoji.js' );

describe( 'emoji data', () => {
	it( 'is not imported for roots without shortcodes, even in code', async () => {
		document.body.innerHTML =
			'<div id="c"><p>Plain text: no emoji.</p><code>:rocket:</code></div>';

		await render( [ document.getElementById( 'c' ) ] );

		expect( data.imports ).toBe( 0 );
	} );

	it( 'is imported once a text node holds a shortcode', async () => {
		document.body.innerHTML = '<div id="c"><p>Go :rocket:</p></div>';

		await render( [ document.getElementById( 'c' ) ] );

		expect( data.imports ).toBe( 1 );
		expect(
			document.querySelector( '.githuber-md-emoji' ).textContent
		).toBe( '🚀' );
	} );
} );
