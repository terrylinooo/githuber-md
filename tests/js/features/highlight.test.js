/**
 * highlight.js highlighting with the real library in jsdom. Stylesheets
 * cannot load in jsdom; load-style is replaced.
 */
import { describe, expect, it, vi } from 'vitest';

vi.mock( '../../../resources/js/features/load-style.js', () => ( {
	loadStyle: vi.fn(),
	loadStyleOrWarn: vi.fn( () => Promise.resolve() ),
} ) );

const { render } =
	await import( '../../../resources/js/features/highlight.js' );

describe( 'highlight.js', () => {
	it( 'highlights by file name and by alias, and marks every pre', async () => {
		document.body.innerHTML =
			'<pre><code class="language-python">print(1)</code></pre><pre><code class="language-js">let a = "x";</code></pre>';
		const codes = Array.from( document.querySelectorAll( 'code' ) );

		await render( codes, { theme: 'github' } );

		for ( const code of codes ) {
			expect( code.parentElement.classList.contains( 'hljs' ) ).toBe(
				true
			);
			expect(
				code.querySelectorAll( '[class^="hljs-"]' ).length
			).toBeGreaterThan( 0 );
		}
	} );

	it( 'does not highlight or auto-detect an unknown language or unlabeled block', async () => {
		document.body.innerHTML =
			'<pre><code class="language-nope">let a = 1;</code></pre><pre><code class="language-constructor">x</code></pre><pre><code>plain &lt;code&gt;</code></pre>';
		const codes = Array.from( document.querySelectorAll( 'code' ) );

		await render( codes, { theme: 'default' } );

		expect( codes.map( ( code ) => code.innerHTML ) ).toEqual( [
			'let a = 1;',
			'x',
			'plain &lt;code&gt;',
		] );
		expect(
			codes.every(
				( code ) =>
					code.parentElement.classList.contains( 'hljs' ) &&
					code.classList.contains( 'hljs' )
			)
		).toBe( true );
	} );
} );
