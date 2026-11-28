/**
 * The loader stays small and holds no library code (docs/architecture.md
 * 4.3). Runs on the output of `make assets`.
 */
import { readFileSync, readdirSync, statSync } from 'node:fs';
import { resolve } from 'node:path';
import { describe, expect, it } from 'vitest';

const build = resolve( import.meta.dirname, '../../build' );
const entries = readFileSync( resolve( build, 'entries.php' ), 'utf8' );
const file = entries.match( /'frontend' => array\( 'file' => '([^']+)'/ )[ 1 ];
const source = readFileSync( resolve( build, file ), 'utf8' );

describe( 'front-end loader build', () => {
	it( 'is the only frontend entry file in build/js', () => {
		const candidates = readdirSync( resolve( build, 'js' ) ).filter(
			( name ) => name.startsWith( 'frontend-' )
		);

		expect( candidates ).toEqual( [ file.replace( 'js/', '' ) ] );
	} );

	it( 'is at most 8 KiB', () => {
		expect( statSync( resolve( build, file ) ).size ).toBeLessThanOrEqual(
			8 * 1024
		);
	} );

	it.each( [
		'Prism.languages',
		'hljs.registerLanguage',
		'katex.renderToString',
		'mermaid.initialize',
		'MathJax.startup',
		'EditorView',
	] )( 'holds no library code: %s', ( marker ) => {
		expect( source.includes( marker ) ).toBe( false );
	} );

	it( 'imports no chunk statically: the loader is one file', () => {
		const statics = [
			...source.matchAll(
				/(?:^|[;\n])\s*import\s*(?:[\w*{}\s,]+from\s*)?["'`]([^"'`]+)["'`]/g
			),
		];

		expect( statics ).toEqual( [] );
	} );

	it( 'imports no bare package specifier statically', () => {
		const statics = [
			...source.matchAll(
				/(?:^|[;\n])\s*import\s*(?:[\w*{}\s,]+from\s*)?["'`]([^"'`]+)["'`]/g
			),
		].map( ( match ) => match[ 1 ] );

		expect(
			statics.filter( ( specifier ) => ! /^[./]/.test( specifier ) )
		).toEqual( [] );
	} );
} );

/**
 * Split a selector list on the commas that are not inside parentheses.
 *
 * @param {string} list Selector list.
 * @return {string[]} Selectors.
 */
function splitSelectors( list ) {
	const parts = [];
	let depth = 0;
	let current = '';

	for ( const char of list ) {
		if ( '(' === char ) {
			depth++;
		} else if ( ')' === char ) {
			depth--;
		}

		if ( ',' === char && 0 === depth ) {
			parts.push( current.trim() );
			current = '';
		} else {
			current += char;
		}
	}

	parts.push( current.trim() );
	return parts;
}

describe( 'admin app build', () => {
	const admin = entries.match(
		/'admin' => array\( 'file' => '([^']+)', 'css' => array\( '([^']+)' \)/
	);

	it( 'has its script and one stylesheet', () => {
		expect( admin ).not.toBeNull();
	} );

	it( 'script at most 150 KiB, React not bundled', () => {
		const script = readFileSync( resolve( build, admin[ 1 ] ), 'utf8' );

		expect(
			statSync( resolve( build, admin[ 1 ] ) ).size
		).toBeLessThanOrEqual( 150 * 1024 );
		expect( script ).toContain( 'window.wp.element' );
		expect( script.includes( 'react.production' ) ).toBe( false );
		expect( script.includes( '__SECRET_INTERNALS' ) ).toBe( false );
	} );

	it( 'stylesheet at most 50 KiB, scoped to the app', () => {
		const css = readFileSync( resolve( build, admin[ 2 ] ), 'utf8' );

		expect(
			statSync( resolve( build, admin[ 2 ] ) ).size
		).toBeLessThanOrEqual( 50 * 1024 );

		// Every rule that sets a property is inside #githuber-md-admin, on
		// the two plugin screens only, or Tailwind's custom properties.
		const selectors = [ ...css.matchAll( /([^{}]+)\{([^{}]*)\}/g ) ]
			.filter( ( [ , , body ] ) => body.trim() !== '' )
			.flatMap( ( [ , selector, body ] ) =>
				splitSelectors( selector ).map( ( item ) => [ item, body ] )
			)
			.filter( ( [ selector ] ) => ! selector.startsWith( '@' ) );
		const outside = selectors.filter(
			( [ selector, body ] ) =>
				! selector.includes( '#githuber-md-admin' ) &&
				! selector.startsWith( '.githuber-md-admin-screen ' ) &&
				! body
					.split( ';' )
					.filter( Boolean )
					.every( ( declaration ) =>
						declaration.trim().startsWith( '--tw-' )
					) &&
				! /^(from|to|\d+%)$/.test( selector )
		);

		expect( outside.map( ( [ selector ] ) => selector ) ).toEqual( [] );
	} );
} );
