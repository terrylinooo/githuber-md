/**
 * The classifier decides which feature gets which element (defect 1).
 */
import { describe, expect, it } from 'vitest';

import { classify } from '../../../resources/js/features/classify.js';

const ALL = {
	prism: {},
	highlight: {},
	clipboard: true,
	katex: true,
	mathjax: true,
	mermaid: true,
	flowchart: true,
	sequence: true,
	linkTarget: '_blank',
};

function dom( html ) {
	document.body.innerHTML = html;
	return document.body;
}

const classes = ( list ) => list.map( ( element ) => element.className );

describe( 'classify', () => {
	it( 'gives a diagram block to its renderer only', () => {
		const root = dom(
			'<pre><code class="language-mermaid">graph TD</code></pre><pre><code class="language-php">echo 1;</code></pre>'
		);
		const lists = classify( root, ALL );

		expect( classes( lists.mermaid ) ).toEqual( [ 'language-mermaid' ] );
		expect( classes( lists.prism ) ).toEqual( [ 'language-php' ] );
		expect( classes( lists.clipboard ) ).toEqual( [ 'language-php' ] );
		expect( lists.highlight ).toEqual( [] );
	} );

	it( 'routes every rendered language to its feature', () => {
		const root = dom(
			[
				'mermaid',
				'flow',
				'flowchart',
				'seq',
				'sequence',
				'katex',
				'mathjax',
			]
				.map(
					( name ) =>
						`<pre><code class="language-${ name }">x</code></pre>`
				)
				.join( '' )
		);
		const lists = classify( root, ALL );

		expect( lists.mermaid ).toHaveLength( 1 );
		expect( lists.flowchart ).toHaveLength( 2 );
		expect( lists.sequence ).toHaveLength( 2 );
		expect( lists.katex ).toHaveLength( 1 );
		expect( lists.mathjax ).toHaveLength( 1 );
		expect( lists.prism ).toEqual( [] );
		expect( lists.clipboard ).toEqual( [] );
	} );

	it( 'treats a diagram block as code when its feature is off', () => {
		const root = dom(
			'<pre><code class="language-mermaid">graph TD</code></pre>'
		);
		const lists = classify( root, { ...ALL, mermaid: false } );

		expect( lists.mermaid ).toEqual( [] );
		expect( lists.prism ).toHaveLength( 1 );
		expect( lists.clipboard ).toHaveLength( 1 );
	} );

	it( 'never highlights inline math', () => {
		const root = dom(
			'<p><code class="mathjax-inline language-mathjax">E = mc^2</code> <code class="katex-inline">x</code></p>'
		);
		const lists = classify( root, ALL );

		expect( lists.mathjax ).toHaveLength( 1 );
		expect( lists.katex ).toHaveLength( 1 );
		expect( lists.prism ).toEqual( [] );
		expect( lists.highlight ).toEqual( [] );
		expect( lists.clipboard ).toEqual( [] );
	} );

	it( 'uses Prism when both highlighters are on, else highlight.js', () => {
		const html = '<pre><code class="language-js">a</code></pre>';

		expect( classify( dom( html ), ALL ).prism ).toHaveLength( 1 );
		expect( classify( dom( html ), ALL ).highlight ).toHaveLength( 0 );

		const lists = classify( dom( html ), { ...ALL, prism: false } );
		expect( lists.prism ).toHaveLength( 0 );
		expect( lists.highlight ).toHaveLength( 1 );
	} );

	it( 'routes unlabeled code blocks to the highlighter and clipboard, and ignores inline code', () => {
		const root = dom(
			'<pre><code>plain</code></pre><p><code class="language-js">x</code></p>'
		);
		const lists = classify( root, ALL );

		expect( lists.prism ).toEqual( [ root.querySelector( 'pre > code' ) ] );
		expect( lists.clipboard ).toEqual( [
			root.querySelector( 'pre > code' ),
		] );

		const hljsLists = classify( root, { ...ALL, prism: false } );
		expect( hljsLists.highlight ).toEqual( [
			root.querySelector( 'pre > code' ),
		] );
	} );

	it( 'uses the first language class', () => {
		const root = dom(
			'<pre><code class="x language-mermaid language-php">x</code></pre>'
		);

		expect( classify( root, ALL ).mermaid ).toHaveLength( 1 );
	} );

	it( 'skips elements a previous run processed', () => {
		const root = dom(
			'<pre><code class="language-php" data-githuber-md="done">a</code></pre><pre><code class="language-php">b</code></pre>'
		);

		expect( classify( root, ALL ).prism ).toHaveLength( 1 );
	} );

	it( 'leaves everything alone when no feature is on', () => {
		const root = dom(
			'<pre><code class="language-php">a</code></pre><a href="/x">x</a>'
		);
		const lists = classify( root, {}, [ root ] );

		expect( Object.values( lists ).flat() ).toEqual( [] );
	} );

	it( 'picks links in the scope whose href has no #', () => {
		const root = dom(
			'<div id="scope"><a href="https://example.com/">a</a><a href="#top">b</a><a href="/page#x">c</a><a>d</a></div><a href="/outside">e</a>'
		);
		const lists = classify( root, ALL, [ root.querySelector( '#scope' ) ] );

		expect( lists.linkTarget.map( ( a ) => a.textContent ) ).toEqual( [
			'a',
		] );
	} );

	it( 'gives a block with any rendered-language class to that renderer only', () => {
		const root = dom(
			'<pre><code class="language-php language-mermaid">graph TD</code></pre>' +
				'<pre><code class="language-katex language-js">x</code></pre>'
		);
		const lists = classify( root, ALL );

		expect( lists.mermaid ).toHaveLength( 1 );
		expect( lists.katex ).toHaveLength( 1 );
		expect( lists.prism ).toEqual( [] );
		expect( lists.clipboard ).toEqual( [] );
	} );

	it( 'highlights such a block by its first language when the renderer is off', () => {
		const root = dom(
			'<pre><code class="language-php language-mermaid">x</code></pre>'
		);
		const lists = classify( root, { ...ALL, mermaid: false } );

		expect( lists.mermaid ).toEqual( [] );
		expect( lists.prism ).toHaveLength( 1 );
	} );

	it( 'adds one copy button per pre', () => {
		const root = dom(
			'<pre><code class="language-php">a</code><code class="language-php">b</code></pre>'
		);
		const lists = classify( root, ALL );

		expect( lists.prism ).toHaveLength( 2 );
		expect( lists.clipboard ).toHaveLength( 1 );
	} );

	it( 'does not take inline math classes inside a pre', () => {
		const root = dom(
			'<pre><code class="katex-inline">x</code></pre><pre><code class="mathjax-inline">y</code></pre>'
		);
		const lists = classify( root, ALL );

		expect( lists.katex ).toEqual( [] );
		expect( lists.mathjax ).toEqual( [] );
	} );

	it( 'skips links a previous run processed', () => {
		const root = dom(
			'<a href="/a" data-githuber-md="done">a</a><a href="/b">b</a>'
		);

		expect(
			classify( root, ALL, [ root ] ).linkTarget.map(
				( a ) => a.textContent
			)
		).toEqual( [ 'b' ] );
	} );

	it( 'ignores names that only look like rendered languages', () => {
		const root = dom(
			'<pre><code class="language-constructor">x</code></pre><pre><code class="language-toString">y</code></pre>'
		);
		const lists = classify( root, ALL );

		expect( lists.prism ).toHaveLength( 2 );
	} );

	it( 'gives content roots with shortcode-like text to emoji', () => {
		const root = dom(
			'<div id="a">Go :rocket:</div><div id="b">plain</div>'
		);
		const roots = Array.from( root.querySelectorAll( 'div' ) );

		expect(
			classify( root, { emoji: true }, [], roots ).emoji.map(
				( e ) => e.id
			)
		).toEqual( [ 'a' ] );
		expect( classify( root, {}, [], roots ).emoji ).toEqual( [] );
	} );

	it( 'gives the enabled TOC containers to the TOC', () => {
		const root = dom(
			'<nav id="md-post-toc"></nav><nav id="md-widget-toc"></nav>'
		);

		expect(
			classify( root, { toc: { post: true, widget: true } } ).toc.map(
				( e ) => e.id
			)
		).toEqual( [ 'md-post-toc', 'md-widget-toc' ] );
		expect(
			classify( root, { toc: { post: false, widget: true } } ).toc.map(
				( e ) => e.id
			)
		).toEqual( [ 'md-widget-toc' ] );
		expect( classify( root, {} ).toc ).toEqual( [] );
	} );

	it( 'skips a TOC container a previous run filled', () => {
		const root = dom(
			'<nav id="md-post-toc" data-githuber-md="done"></nav><nav id="md-widget-toc"></nav>'
		);

		expect(
			classify( root, { toc: { post: true, widget: true } } ).toc.map(
				( e ) => e.id
			)
		).toEqual( [ 'md-widget-toc' ] );
	} );
} );
