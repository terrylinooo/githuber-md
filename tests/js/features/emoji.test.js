/**
 * Emoji shortcodes become Unicode characters, in post content only.
 */
import { describe, expect, it } from 'vitest';

import { render } from '../../../resources/js/features/emoji.js';

describe( 'emoji', () => {
	it( 'converts known shortcodes in text', async () => {
		document.body.innerHTML =
			'<div id="c"><p>Go :rocket: now :+1:</p></div>';

		await render( [ document.getElementById( 'c' ) ] );

		const spans = Array.from(
			document.querySelectorAll( '.githuber-md-emoji' )
		);
		expect(
			spans.map( ( span ) => [
				span.textContent,
				span.getAttribute( 'aria-label' ),
				span.getAttribute( 'role' ),
			] )
		).toEqual( [
			[ '🚀', 'rocket', 'img' ],
			[ '👍', '+1', 'img' ],
		] );
		expect( document.querySelector( 'p' ).textContent ).toBe(
			'Go 🚀 now 👍'
		);
	} );

	it( 'skips code, pre, script, style, textarea and .no-emojify', async () => {
		const skipped =
			'<code>:rocket:</code><pre>:rocket:</pre><script>":rocket:"</script><style>/* :rocket: */</style><textarea>:rocket:</textarea><span class="no-emojify"><b>:rocket:</b></span>';
		document.body.innerHTML = `<div id="c">${ skipped }</div>`;

		await render( [ document.getElementById( 'c' ) ] );

		expect( document.getElementById( 'c' ).innerHTML ).toBe( skipped );
	} );

	it( 'leaves unknown names and text outside the roots alone', async () => {
		document.body.innerHTML =
			'<div id="c"><p>:octocat: :not_an_emoji:</p></div><div id="comments">:rocket:</div>';

		await render( [ document.getElementById( 'c' ) ] );

		expect(
			document.querySelectorAll( '.githuber-md-emoji' )
		).toHaveLength( 0 );
		expect( document.getElementById( 'comments' ).textContent ).toBe(
			':rocket:'
		);
		expect( document.querySelector( 'p' ).textContent ).toBe(
			':octocat: :not_an_emoji:'
		);
	} );
} );
