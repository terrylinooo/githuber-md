/**
 * The diagram and KaTeX features with the libraries replaced by stubs: what
 * each does to the DOM and what it hands the library.
 */
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

const lib = vi.hoisted( () => ( {
	mermaid: { initialize: vi.fn(), run: vi.fn() },
	flowchart: { parse: vi.fn() },
	diagram: { parse: vi.fn() },
	katex: { render: vi.fn() },
} ) );

vi.mock( 'mermaid', () => ( { default: lib.mermaid } ) );
vi.mock( 'flowchart.js', () => ( { default: lib.flowchart } ) );
vi.mock( '@rokt33r/js-sequence-diagrams', () => ( { default: lib.diagram } ) );
vi.mock( 'katex', () => ( { default: lib.katex } ) );
vi.mock( 'katex/dist/katex.css', () => ( {} ) );
vi.mock( 'raphael', () => ( { default: { stub: 'raphael' } } ) );
vi.mock( 'underscore', () => ( { default: { stub: 'underscore' } } ) );

const mermaid = await import( '../../../resources/js/features/mermaid.js' );
const flowchart = await import( '../../../resources/js/features/flowchart.js' );
const sequence = await import( '../../../resources/js/features/sequence.js' );
const katex = await import( '../../../resources/js/features/katex.js' );

function blocks( html ) {
	document.body.innerHTML = html;
	return Array.from( document.querySelectorAll( 'code' ) );
}

beforeEach( () => {
	vi.spyOn( console, 'error' ).mockImplementation( () => {} );
} );

afterEach( () => {
	vi.restoreAllMocks();
	for ( const fn of [
		lib.mermaid.initialize,
		lib.mermaid.run,
		lib.flowchart.parse,
		lib.diagram.parse,
		lib.katex.render,
	] ) {
		fn.mockReset();
	}
} );

describe( 'mermaid', () => {
	it( 'initialises once without auto start and runs each block on its own', async () => {
		const codes = blocks(
			'<pre><code class="language-mermaid">graph LR; A--&gt;B;</code></pre><pre><code class="language-mermaid">bad</code></pre><pre><code class="language-mermaid">graph TD; C</code></pre>'
		);
		lib.mermaid.run.mockImplementation( ( { nodes } ) =>
			nodes[ 0 ].textContent === 'bad'
				? Promise.reject( new Error( 'Parse error' ) )
				: Promise.resolve()
		);

		await mermaid.render( codes );
		await mermaid.render( [] );

		expect( lib.mermaid.initialize ).toHaveBeenCalledTimes( 1 );
		expect( lib.mermaid.initialize ).toHaveBeenCalledWith( {
			startOnLoad: false,
			suppressErrorRendering: true,
		} );
		expect(
			lib.mermaid.run.mock.calls.map( ( [ options ] ) => options.nodes )
		).toEqual( codes.map( ( code ) => [ code ] ) );
		expect( codes.map( ( code ) => code.className ) ).toEqual( [
			'mermaid',
			'mermaid githuber-md-error',
			'mermaid',
		] );
		expect( codes[ 0 ].parentElement.style.textAlign ).toBe( 'center' );
	} );

	it( 'puts the source back into a block Mermaid emptied and could not draw', async () => {
		const [ code ] = blocks(
			'<pre><code class="language-mermaid">graph LR; A--&gt;</code></pre>'
		);
		lib.mermaid.run.mockImplementation( ( { nodes } ) => {
			nodes[ 0 ].innerHTML = '';
			return Promise.reject( new Error( 'Parse error' ) );
		} );

		await mermaid.render( [ code ] );

		expect( code.textContent ).toBe( 'graph LR; A-->' );
		expect( code.classList.contains( 'githuber-md-error' ) ).toBe( true );
	} );
} );

describe( 'flowchart', () => {
	it( 'empties the block, then draws the source into it', () => {
		const [ code ] = blocks(
			'<pre><code class="language-flow">st=&gt;start: S</code></pre>'
		);
		const drawSVG = vi.fn( ( element ) => {
			expect( element.textContent ).toBe( '' );
		} );
		lib.flowchart.parse.mockReturnValue( { drawSVG } );

		return flowchart.render( [ code ] ).then( () => {
			expect( lib.flowchart.parse ).toHaveBeenCalledWith(
				'st=>start: S'
			);
			expect( drawSVG ).toHaveBeenCalledWith( code );
			expect( code.className ).toBe( 'flowchart' );
		} );
	} );

	it( 'keeps ordinary links of nodes and drops other schemes and click functions', async () => {
		const [ code ] = blocks(
			'<pre><code class="language-flow">st=&gt;start: S</code></pre>'
		);
		const symbols = {
			web: { link: 'https://example.com/a', target: '_blank' },
			relative: { link: '/page?x=1:2', function: null },
			other: { link: 'probe:value', target: '_blank' },
			spaced: { link: ' pro\tbe:value' },
			callback: { link: null, function: 'alert' },
		};

		lib.flowchart.parse.mockReturnValue( { symbols, drawSVG: vi.fn() } );

		await flowchart.render( [ code ] );

		expect( symbols.web ).toMatchObject( {
			link: 'https://example.com/a',
			target: '_blank',
		} );
		expect( symbols.relative.link ).toBe( '/page?x=1:2' );
		expect( symbols.other ).toMatchObject( { link: null, target: null } );
		expect( symbols.spaced.link ).toBeNull();
		expect( symbols.callback.function ).toBeNull();
	} );

	it( 'marks a block the library cannot parse and draws the next', async () => {
		const codes = blocks(
			'<pre><code class="language-flowchart">nonsense</code></pre><pre><code class="language-flow">st=&gt;start: S</code></pre>'
		);
		const drawSVG = vi.fn();
		lib.flowchart.parse.mockImplementation( ( source ) => {
			if ( source === 'nonsense' ) {
				throw new TypeError(
					"Cannot read properties of null (reading 'key')"
				);
			}
			return { drawSVG };
		} );

		await flowchart.render( codes );

		expect(
			codes.map( ( code ) =>
				code.classList.contains( 'githuber-md-error' )
			)
		).toEqual( [ true, false ] );
		expect( drawSVG ).toHaveBeenCalledTimes( 1 );
	} );
} );

describe( 'broken diagrams keep their source', () => {
	it.each( [
		[ 'flowchart', () => flowchart, lib.flowchart, 'language-flow' ],
		[ 'sequence', () => sequence, lib.diagram, 'language-seq' ],
	] )(
		'%s: a parse failure leaves the text',
		async ( name, module, library, className ) => {
			const [ code ] = blocks(
				`<pre><code class="${ className }">broken &amp; source</code></pre>`
			);
			library.parse.mockImplementation( () => {
				throw new Error( 'parse' );
			} );

			await module().render( [ code ] );

			expect( code.textContent ).toBe( 'broken & source' );
			expect( code.classList.contains( 'githuber-md-error' ) ).toBe(
				true
			);
		}
	);

	it.each( [
		[ 'flowchart', () => flowchart, lib.flowchart, 'language-flow' ],
		[ 'sequence', () => sequence, lib.diagram, 'language-seq' ],
	] )(
		'%s: a drawing failure puts the text back',
		async ( name, module, library, className ) => {
			const [ code ] = blocks(
				`<pre><code class="${ className }">half drawn</code></pre>`
			);
			library.parse.mockReturnValue( {
				drawSVG: ( element ) => {
					element.innerHTML = '<svg></svg>';
					throw new Error( 'draw' );
				},
			} );

			await module().render( [ code ] );

			expect( code.innerHTML ).toBe( 'half drawn' );
			expect( code.classList.contains( 'githuber-md-error' ) ).toBe(
				true
			);
		}
	);
} );

describe( 'sequence', () => {
	it( 'provides Raphael and keeps an existing underscore global', () => {
		expect( window.Raphael ).toEqual( { stub: 'raphael' } );
		expect( window._ ).toEqual( { stub: 'underscore' } );
	} );

	it( 'draws with the simple theme into the emptied block', async () => {
		const codes = blocks(
			'<pre><code class="language-seq">A-&gt;B: x</code></pre><pre><code class="language-sequence">B-&gt;C: y</code></pre>'
		);
		const drawSVG = vi.fn( ( element ) => {
			expect( element.textContent ).toBe( '' );
		} );
		lib.diagram.parse.mockReturnValue( { drawSVG } );

		await sequence.render( codes );

		expect( lib.diagram.parse.mock.calls ).toEqual( [
			[ 'A->B: x' ],
			[ 'B->C: y' ],
		] );
		expect( drawSVG ).toHaveBeenCalledWith( codes[ 0 ], {
			theme: 'simple',
		} );
		expect( codes.map( ( code ) => code.className ) ).toEqual( [
			'sequence-diagram',
			'sequence-diagram',
		] );
	} );
} );

describe( 'katex', () => {
	it( 'renders blocks into a centred katex-container and inline math in place', async () => {
		const codes = blocks(
			'<pre><code class="language-katex">c = \\pm\\sqrt{a^2}</code></pre><p><code class="katex-inline">a^2</code></p>'
		);

		await katex.render( codes );

		expect( lib.katex.render.mock.calls ).toEqual( [
			[ 'c = \\pm\\sqrt{a^2}', codes[ 0 ], { throwOnError: false } ],
			[ 'a^2', codes[ 1 ], { throwOnError: false } ],
		] );
		expect( codes[ 0 ].className ).toBe( 'katex-container' );
		expect( codes[ 0 ].parentElement.style.textAlign ).toBe( 'center' );
		expect( codes[ 0 ].parentElement.style.background ).toBe( 'none' );
		expect( codes[ 1 ].className ).toBe( 'katex-inline' );
	} );
} );
