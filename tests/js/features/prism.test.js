/**
 * Prism highlighting with the real library in jsdom. Stylesheets cannot load
 * in jsdom; load-style is replaced.
 */
import { beforeEach, describe, expect, it, vi } from 'vitest';

const style = vi.hoisted( () => ( { fail: false } ) );

vi.mock( '../../../resources/js/features/load-style.js', () => ( {
	loadStyle: vi.fn(),
	loadStyleOrWarn: vi.fn( () => {
		if ( style.fail ) {
			// eslint-disable-next-line no-console
			console.error(
				'WP Githuber MD:',
				new Error( 'stylesheet failed' )
			);
		}
		return Promise.resolve();
	} ),
} ) );

const { render } = await import( '../../../resources/js/features/prism.js' );

beforeEach( () => {
	style.fail = false;
	vi.restoreAllMocks();
} );

describe( 'prism', () => {
	it( 'highlights known languages, loading their dependencies (php needs markup-templating)', async () => {
		document.body.innerHTML =
			'<pre><code class="language-php">&lt;?php echo "x";</code></pre><pre><code class="language-py">print(1)</code></pre>';
		const codes = Array.from( document.querySelectorAll( 'code' ) );

		await render( codes, { theme: 'default', lineNumbers: false } );

		expect(
			codes[ 0 ].querySelectorAll( '.token' ).length
		).toBeGreaterThan( 0 );
		expect(
			codes[ 1 ].querySelectorAll( '.token' ).length
		).toBeGreaterThan( 0 );
		expect(
			codes[ 0 ].parentElement.classList.contains( 'language-php' )
		).toBe( true );
	} );

	it( 'keeps Prism in manual mode: blocks it was not given stay untouched', async () => {
		document.body.innerHTML =
			'<pre><code class="language-js">let a = 1;</code></pre><pre><code class="language-mermaid">graph TD</code></pre>';
		const js = document.querySelector( 'code.language-js' );

		await render( [ js ], { theme: 'default', lineNumbers: false } );
		await new Promise( ( resolve ) => setTimeout( resolve, 50 ) );

		expect( window.Prism.manual ).toBe( true );
		expect(
			document.querySelector( 'code.language-mermaid' ).innerHTML
		).toBe( 'graph TD' );
		expect( document.querySelector( 'pre.language-mermaid' ) ).toBeNull();
	} );

	it( 'leaves an unknown language as it is', async () => {
		document.body.innerHTML =
			'<pre><code class="language-nope">x &lt; y</code></pre>';
		const code = document.querySelector( 'code' );

		await render( [ code ], { theme: 'default', lineNumbers: false } );

		expect( code.innerHTML ).toBe( 'x &lt; y' );
		expect( code.parentElement.className ).toBe( '' );
	} );

	it( 'styles an unlabeled code block as plain text without tokenizing', async () => {
		document.body.innerHTML = '<pre><code>x &lt; y</code></pre>';
		const code = document.querySelector( 'code' );

		await render( [ code ], { theme: 'default', lineNumbers: true } );

		expect( code.textContent ).toBe( 'x < y' );
		expect( code.querySelectorAll( '.token' ) ).toHaveLength( 0 );
		expect( code.classList.contains( 'language-none' ) ).toBe( true );
		expect( code.parentElement.classList.contains( 'language-none' ) ).toBe(
			true
		);
		expect( code.parentElement.classList.contains( 'line-numbers' ) ).toBe(
			true
		);
		expect( code.querySelector( '.line-numbers-rows' ) ).not.toBeNull();
	} );

	it( 'adds line numbers when asked', async () => {
		document.body.innerHTML =
			'<pre><code class="language-js">a\nb</code></pre>';
		const code = document.querySelector( 'code' );

		await render( [ code ], { theme: 'okaidia', lineNumbers: true } );

		expect( code.parentElement.classList.contains( 'line-numbers' ) ).toBe(
			true
		);
		expect(
			code.parentElement.querySelector( '.line-numbers-rows' )
		).not.toBeNull();
	} );

	it( 'still highlights when the theme stylesheet fails', async () => {
		style.fail = true;
		const error = vi
			.spyOn( console, 'error' )
			.mockImplementation( () => {} );
		document.body.innerHTML =
			'<pre><code class="language-js">let a = 1;</code></pre>';
		const code = document.querySelector( 'code' );

		await render( [ code ], { theme: 'default', lineNumbers: false } );

		expect( code.querySelectorAll( '.token' ).length ).toBeGreaterThan( 0 );
		expect( error ).toHaveBeenCalledTimes( 1 );
	} );
} );
