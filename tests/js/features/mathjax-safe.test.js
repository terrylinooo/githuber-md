/**
 * MathJax itself, not a stub: a formula from a post cannot produce a link
 * of another scheme, an id or a class of the page, or free CSS.
 */
import { describe, expect, it } from 'vitest';

import { render } from '../../../resources/js/features/mathjax.js';

/**
 * Render one inline formula and return its element.
 *
 * @param {string} tex TeX source.
 * @return {Promise<HTMLElement>} The code element after rendering.
 */
async function typeset( tex ) {
	document.body.innerHTML =
		'<p><code class="mathjax-inline language-mathjax"></code></p>';
	const code = document.querySelector( 'code' );

	code.textContent = tex;
	await render( [ code ] );

	return code;
}

describe( 'mathjax with the Safe extension', () => {
	it( 'keeps an https link', async () => {
		const code = await typeset( '\\href{https://example.com/a}{x}' );

		expect( code.innerHTML ).toContain( 'https://example.com/a' );
	} );

	it( 'drops a link of another scheme', async () => {
		const code = await typeset( '\\href{probe:value}{x}' );

		expect( code.querySelector( 'svg' ) ).not.toBeNull();
		expect( code.innerHTML ).not.toContain( 'probe:value' );
	} );

	it( 'drops ids, classes and styles the formula asks for', async () => {
		const code = await typeset(
			'\\cssId{probe-id}{a} \\class{probe-class}{b} \\style{position:fixed}{c}'
		);

		expect( code.querySelector( 'svg' ) ).not.toBeNull();
		expect( code.innerHTML ).not.toContain( 'probe-id' );
		expect( code.innerHTML ).not.toContain( 'probe-class' );
		expect( code.innerHTML ).not.toContain( 'position' );
	} );
} );
