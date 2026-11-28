/**
 * The TOC port produces exactly what jQuery-TOC 0.0.6 produced in 1.x: the
 * same heading ids, links and list markup (docs/architecture.md 6.6).
 *
 * The library runs from tests/js/fixtures/jquery.toc-0.0.6.min.js, a copy of
 * the 1.x file, with WordPress's jQuery, called as the 1.x footer script
 * called it.
 */
import { readFileSync } from 'node:fs';
import { resolve } from 'node:path';
import { describe, expect, it } from 'vitest';

import { render } from '../../../resources/js/features/toc.js';

const root = resolve( import.meta.dirname, '../../..' );
const jquerySource = readFileSync(
	resolve(
		root,
		'vendor/roots/wordpress-no-content/wp-includes/js/jquery/jquery.js'
	),
	'utf8'
);
const tocSource = readFileSync(
	resolve( root, 'tests/js/fixtures/jquery.toc-0.0.6.min.js' ),
	'utf8'
);

// Run a classic script in the global scope, like a <script> tag would.
const runScript = ( source ) => ( 0, eval )( source ); // eslint-disable-line no-eval

/**
 * Page markup: headings inside `.post`, and the TOC containers.
 *
 * @param {string} headings Heading markup.
 * @return {string} Body markup.
 */
const page = ( headings ) =>
	`<div class="post">${ headings }</div><nav id="md-post-toc"></nav><nav id="md-widget-toc"></nav>`;

/**
 * What a run leaves behind: heading ids and both TOCs.
 *
 * @return {Object} Snapshot.
 */
function snapshot() {
	return {
		ids: Array.from(
			document.querySelectorAll( 'h1, h2, h3, h4, h5, h6' ),
			( h ) => h.id
		),
		post: document.getElementById( 'md-post-toc' ).innerHTML,
		widget: document.getElementById( 'md-widget-toc' ).innerHTML,
	};
}

/**
 * Library output with each link pointed at its heading's final id: the one
 * difference the port makes on purpose (decisions round 10). The i-th link of
 * each TOC belongs to the i-th heading in the scope. Heading ids stay as the
 * library left them.
 *
 * @param {Object} result Snapshot of a library run.
 * @return {Object} Snapshot with final-id links.
 */
function withFinalIdLinks( result ) {
	const headings = Array.from(
		document.querySelectorAll(
			'.post h2, .post h3, .post h4, .post h5, .post h6'
		)
	);

	for ( const id of [ 'md-post-toc', 'md-widget-toc' ] ) {
		Array.from( document.querySelectorAll( `#${ id } a` ) ).forEach(
			( link, index ) => {
				link.setAttribute( 'href', `#${ headings[ index ].id }` );
			}
		);
	}

	const final = snapshot();

	expect( final.ids ).toEqual( result.ids );

	return final;
}

/**
 * Every TOC link points at an element of the document.
 *
 * @return {string[]} Hrefs that resolve to nothing.
 */
function deadLinks() {
	return Array.from(
		document.querySelectorAll( '#md-post-toc a, #md-widget-toc a' )
	)
		.map( ( link ) => link.getAttribute( 'href' ) )
		.filter( ( href ) => ! document.getElementById( href.slice( 1 ) ) );
}

function withLibrary( headings ) {
	document.body.innerHTML = page( headings );
	delete window.jQuery;
	runScript( jquerySource );
	runScript( tocSource );

	for ( const target of [ '#md-post-toc', '#md-widget-toc' ] ) {
		window.jQuery( target ).initTOC( {
			selector: 'h2, h3, h4, h5, h6',
			scope: '.post',
			overwrite: false,
			prefix: 'toc',
		} );
	}

	return snapshot();
}

function withPort( headings ) {
	document.body.innerHTML = page( headings );
	render(
		[
			document.getElementById( 'md-post-toc' ),
			document.getElementById( 'md-widget-toc' ),
		],
		{ scope: Array.from( document.querySelectorAll( '.post' ) ) }
	);

	return snapshot();
}

const CASES = {
	'no ids': '<h2>A</h2><h3>B</h3><h2>C</h2>',
	'existing ASCII ids':
		'<h2 id="intro">Intro</h2><h3>Next</h3><h3 id="x-y_z">Z</h3>',
	'existing non-ASCII id': '<h2 id="é x">Accent</h2><h2>Plain</h2>',
	'id with spaces and symbols':
		'<h2 id="a b&amp;c">A</h2><h3 id="100%">B</h3>',
	'mixed levels h2 h4 h2 h6 h3':
		'<h2>a</h2><h4>b</h4><h2>c</h2><h6>d</h6><h3>e</h3>',
	'first heading deeper: h3 h2 h3': '<h3>A</h3><h2>B</h2><h3>C</h3>',
	'first heading deeper: h4 h4 h2': '<h4>A</h4><h4>B</h4><h2>C</h2>',
	'h2 h4': '<h2>A</h2><h4>B</h4>',
	'deep climb past the top: h6 h2 h6 h2':
		'<h6>a</h6><h2>b</h2><h6>c</h6><h2>d</h2>',
	'theme headings inside .post':
		'<h1>Title</h1><h2>Section</h2><div class="comments"><h3>Comments</h3></div>',
	'text with markup': '<h2>A <code>b</code> &amp; <em>c</em></h2>',
	'no headings': '<p>Nothing.</p>',
};

describe( 'toc port', () => {
	it.each( Object.entries( CASES ) )(
		'matches jQuery-TOC: %s',
		( name, headings ) => {
			const expected = withFinalIdLinks( withLibrary( headings ) );
			const port = withPort( headings );

			expect( port ).toEqual( expected );
			expect( deadLinks() ).toEqual( [] );
		}
	);

	it( 'points both TOCs at the re-encoded id, where the library left a dead link', () => {
		withLibrary( '<h2 id="é x">A</h2>' );
		expect( deadLinks() ).toEqual( [ '#%C3%A9%20x' ] );

		withPort( '<h2 id="é x">A</h2>' );
		expect( deadLinks() ).toEqual( [] );
		expect(
			Array.from( document.querySelectorAll( 'nav a' ), ( a ) =>
				a.getAttribute( 'href' )
			)
		).toEqual( [ '#%25C3%25A9%2520x', '#%25C3%25A9%2520x' ] );
	} );

	it( 'produces the strings checked against the library (docs 6.6)', () => {
		expect( withPort( '<h3>A</h3><h2>B</h2><h3>C</h3>' ).post ).toBe(
			'<ol><li><a href="#toc-0">A</a></li><li><a href="#toc-1">B</a><ol><li><a href="#toc-2">C</a></li></ol></li></ol>'
		);
		expect( withPort( '<h2>A</h2><h4>B</h4>' ).post ).toBe(
			'<ol><li><a href="#toc-0">A</a><ol><li><ol><li><a href="#toc-1">B</a></li></ol></li></ol></li></ol>'
		);

		// One TOC encodes an existing id once.
		document.body.innerHTML = page( '<h2 id="é x">A</h2>' );
		render( [ document.getElementById( 'md-post-toc' ) ], {
			scope: Array.from( document.querySelectorAll( '.post' ) ),
		} );
		expect( document.querySelector( 'h2' ).id ).toBe( '%C3%A9%20x' );
		expect(
			document.querySelector( '#md-post-toc a' ).getAttribute( 'href' )
		).toBe( '#%C3%A9%20x' );

		// With the widget TOC too, the second run encodes it again, as the
		// library did (each initTOC() call encodes the id it finds).
		expect( withPort( '<h2 id="é x">A</h2>' ).ids ).toEqual( [
			'%25C3%25A9%2520x',
		] );
	} );

	it( 'reads only the scope it is given', () => {
		document.body.innerHTML =
			'<div class="wp-block-post-content" id="c"><h2>Mine</h2></div><ul><li class="post"><h3>Other post</h3></li></ul><nav id="md-post-toc"></nav>';

		render( [ document.getElementById( 'md-post-toc' ) ], {
			scope: [ document.getElementById( 'c' ) ],
		} );

		expect( document.querySelector( 'h3' ).id ).toBe( '' );
		expect( document.getElementById( 'md-post-toc' ).textContent ).toBe(
			'Mine'
		);
	} );

	it( 'leaves a [toc] paragraph as it is', () => {
		document.body.innerHTML =
			'<div class="post"><p>[toc]</p><h2>A</h2><p>Text [toc] here.</p></div><nav id="md-post-toc"></nav>';
		const before = document.querySelector( '.post' ).innerHTML;

		render( [ document.getElementById( 'md-post-toc' ) ], {
			scope: Array.from( document.querySelectorAll( '.post' ) ),
		} );

		expect( document.querySelector( '.post' ).innerHTML ).toBe(
			before.replace( '<h2>', '<h2 id="toc-0">' )
		);
	} );
} );
