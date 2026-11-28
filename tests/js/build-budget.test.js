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
