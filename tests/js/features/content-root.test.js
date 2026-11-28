/**
 * Where the post content is, and the scope of TOC and link target.
 */
import { describe, expect, it } from 'vitest';

import {
	findContentRoots,
	legacyScope,
} from '../../../resources/js/features/content-root.js';

function page( html ) {
	document.body.innerHTML = html;
	return document;
}

const ids = ( elements ) => elements.map( ( element ) => element.id );

describe( 'findContentRoots', () => {
	it( 'uses the parent of the TOC block first', () => {
		const doc = page(
			'<main><div class="wp-block-post-content" id="block"><div id="content"><div class="post-toc-block"><nav id="md-post-toc"></nav></div><p>x</p></div></div></main>'
		);

		expect(
			ids( findContentRoots( doc, '.wp-block-post-content' ) )
		).toEqual( [ 'content' ] );
	} );

	it( 'uses the configured selector next', () => {
		const doc = page(
			'<div class="mine" id="a"></div><div class="mine" id="b"></div><div class="entry-content" id="c"></div>'
		);

		expect( ids( findContentRoots( doc, '.mine' ) ) ).toEqual( [
			'a',
			'b',
		] );
	} );

	it( 'finds block theme markup', () => {
		const doc = page(
			'<main id="m"><article id="art"><div class="wp-block-post-content" id="c1"></div></article><div class="wp-block-post-content" id="c2"></div></main>'
		);

		expect( ids( findContentRoots( doc, '' ) ) ).toEqual( [ 'c1', 'c2' ] );
	} );

	it( 'prefers block theme markup over classic markup', () => {
		const doc = page(
			'<div class="entry-content" id="classic"></div><div class="wp-block-post-content" id="block"></div>'
		);

		expect( ids( findContentRoots( doc, '' ) ) ).toEqual( [ 'block' ] );
	} );

	it( 'finds classic theme markup', () => {
		const doc = page(
			'<article class="post" id="p"><div class="entry-content" id="c"></div></article>'
		);

		expect( ids( findContentRoots( doc, '' ) ) ).toEqual( [ 'c' ] );
	} );

	it( 'falls back in order down to main', () => {
		expect(
			ids(
				findContentRoots(
					page( '<div class="post" id="p"></div>' ),
					''
				)
			)
		).toEqual( [ 'p' ] );
		expect(
			ids(
				findContentRoots(
					page( '<article id="a"></article><main id="m"></main>' ),
					''
				)
			)
		).toEqual( [ 'a' ] );
		expect(
			ids( findContentRoots( page( '<main id="m"></main>' ), '' ) )
		).toEqual( [ 'm' ] );
		expect( findContentRoots( page( '<div></div>' ), '' ) ).toEqual( [] );
	} );
} );

describe( 'legacyScope', () => {
	it( 'is every .post when a root lies in a .post (classic themes, as 1.x)', () => {
		const doc = page(
			'<div class="post" id="p1"><div class="entry-content" id="c"></div></div><div class="post" id="p2"></div>'
		);

		expect( ids( legacyScope( [ doc.getElementById( 'c' ) ] ) ) ).toEqual( [
			'p1',
			'p2',
		] );
	} );

	it( 'is the roots themselves otherwise (block themes)', () => {
		const doc = page(
			'<div class="wp-block-post-content" id="c"></div><div class="post" id="p"></div>'
		);

		expect( ids( legacyScope( [ doc.getElementById( 'c' ) ] ) ) ).toEqual( [
			'c',
		] );
	} );

	it( 'is empty without roots', () => {
		expect( legacyScope( [] ) ).toEqual( [] );
	} );
} );
