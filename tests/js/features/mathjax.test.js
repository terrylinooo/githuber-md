/**
 * MathJax feature with MathJax replaced by stubs: what it configures and
 * what it does to each element.
 */
import { afterEach, describe, expect, it, vi } from 'vitest';

const mj = vi.hoisted( () => ( {
	texOptions: null,
	convert: vi.fn(),
	adaptor: { append: vi.fn(), head: vi.fn( ( doc ) => doc.head ) },
	sheet: null,
	safeHandler: null,
} ) );

vi.mock( 'mathjax-full/js/mathjax.js', () => ( {
	mathjax: { document: vi.fn( () => ( { convert: mj.convert } ) ) },
} ) );
vi.mock( 'mathjax-full/js/input/tex.js', () => ( {
	TeX: class {
		constructor( options ) {
			mj.texOptions = options;
		}
	},
} ) );
vi.mock( 'mathjax-full/js/input/tex/AllPackages.js', () => ( {
	AllPackages: [ 'base', 'ams', 'require', 'autoload', 'newcommand' ],
} ) );
vi.mock( 'mathjax-full/js/output/svg.js', () => ( {
	SVG: class {
		styleSheet() {
			mj.sheet = document.createElement( 'style' );
			return mj.sheet;
		}
	},
} ) );
vi.mock( 'mathjax-full/js/adaptors/browserAdaptor.js', () => ( {
	browserAdaptor: () => mj.adaptor,
} ) );
vi.mock( 'mathjax-full/js/handlers/html.js', () => ( {
	RegisterHTMLHandler: vi.fn( () => 'html-handler' ),
} ) );
vi.mock( 'mathjax-full/js/ui/safe/SafeHandler.js', () => ( {
	SafeHandler: ( handler ) => {
		mj.safeHandler = handler;
	},
} ) );

const { render, TEXVC_MACROS } =
	await import( '../../../resources/js/features/mathjax.js' );

afterEach( () => {
	vi.restoreAllMocks();
} );

describe( 'mathjax', () => {
	it( 'renders display and inline math, styled as 1.x', async () => {
		mj.convert.mockImplementation( () =>
			document.createElement( 'mjx-container' )
		);
		document.body.innerHTML =
			'<pre><code class="language-mathjax">x^2</code></pre><p><code class="mathjax-inline language-mathjax">b^2</code></p>';
		const [ block, inline ] = Array.from(
			document.querySelectorAll( 'code' )
		);

		await render( [ block, inline ] );

		expect( mj.convert.mock.calls ).toEqual( [
			[ 'x^2', { display: true } ],
			[ 'b^2', { display: false } ],
		] );
		expect( block.firstElementChild.getAttribute( 'display' ) ).toBe(
			'true'
		);
		expect( inline.firstElementChild.hasAttribute( 'display' ) ).toBe(
			false
		);
		expect( block.className ).toBe( 'language-mathjax' );

		// MathJax's stylesheet, created with the document, once.
		expect( mj.adaptor.append ).toHaveBeenCalledTimes( 1 );
		expect( mj.adaptor.append ).toHaveBeenCalledWith(
			document.head,
			mj.sheet
		);

		for ( const element of [ block, block.parentElement, inline ] ) {
			// jsdom reports `background: transparent` as `none`.
			expect( [ 'transparent', 'none' ] ).toContain(
				element.style.background
			);
			expect( element.style.borderWidth || element.style.border ).toMatch(
				/^0/
			);
		}
		expect( inline.parentElement.getAttribute( 'style' ) ).toBeNull();
	} );

	it( 'configures TeX with the texvc macros and without packages that load files', () => {
		expect( mj.texOptions.packages ).toEqual( [
			'base',
			'ams',
			'newcommand',
		] );
		expect( mj.texOptions.macros ).toBe( TEXVC_MACROS );
		expect( TEXVC_MACROS ).toMatchObject( {
			R: '{\\mathbb{R}}',
			C: '{\\mathbb{C}}',
			alef: '{\\aleph}',
			hArr: '{\\Leftrightarrow}',
			natnums: '{\\mathbb{N}}',
		} );
		expect( Object.keys( TEXVC_MACROS ) ).toHaveLength( 30 );
	} );

	it( "wraps the HTML handler in MathJax's Safe extension", () => {
		expect( mj.safeHandler ).toBe( 'html-handler' );
	} );

	it( 'marks math MathJax cannot convert and renders the rest', async () => {
		vi.spyOn( console, 'error' ).mockImplementation( () => {} );
		mj.convert.mockImplementation( ( source ) => {
			if ( source === 'bad' ) {
				throw new Error( 'TeX error' );
			}
			return document.createElement( 'mjx-container' );
		} );
		document.body.innerHTML =
			'<pre><code class="language-mathjax">bad</code></pre><pre><code class="language-mathjax">ok</code></pre>';
		const codes = Array.from( document.querySelectorAll( 'code' ) );

		await render( codes );

		expect(
			codes.map( ( code ) =>
				code.classList.contains( 'githuber-md-error' )
			)
		).toEqual( [ true, false ] );
		expect( codes[ 1 ].querySelector( 'mjx-container' ) ).not.toBeNull();
	} );
} );
