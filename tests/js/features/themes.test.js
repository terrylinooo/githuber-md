/**
 * Theme option values => stylesheets (docs/architecture.md 8.3).
 */
import { existsSync } from 'node:fs';
import { resolve } from 'node:path';
import { describe, expect, it } from 'vitest';

import legacyHighlightThemes from '../fixtures/legacy-highlight-themes.json';
import {
	AVAILABLE_THEMES,
	RENAMED_THEMES,
	resolveHighlightTheme,
} from '../../../resources/js/features/highlight-themes.js';
import {
	PRISM_THEMES,
	prismThemeFile,
} from '../../../resources/js/features/prism-themes.js';

const root = resolve( import.meta.dirname, '../../..' );

const highlightFileExists = ( file ) =>
	existsSync(
		resolve( root, 'node_modules/highlight.js/styles', `${ file }.min.css` )
	);

describe( 'highlight.js themes', () => {
	it( 'resolves every legacy value to an existing file', () => {
		const missing = legacyHighlightThemes.filter(
			( value ) => ! highlightFileExists( resolveHighlightTheme( value ) )
		);

		expect( legacyHighlightThemes ).toHaveLength( 89 );
		expect( missing ).toEqual( [] );
	} );

	it( 'resolves no legacy value but default itself to default', () => {
		const toDefault = legacyHighlightThemes.filter(
			( value ) => resolveHighlightTheme( value ) === 'default'
		);

		expect( toDefault ).toEqual( [ 'default' ] );
	} );

	it( 'applies the rules in order: same name, base16, rename table', () => {
		expect( resolveHighlightTheme( 'github' ) ).toBe( 'github' );
		expect( resolveHighlightTheme( 'zenburn' ) ).toBe( 'base16/zenburn' );
		expect( resolveHighlightTheme( 'darkula' ) ).toBe( 'base16/darcula' );
		expect( resolveHighlightTheme( 'kimbie.dark' ) ).toBe( 'kimbie-dark' );
		expect( resolveHighlightTheme( 'no-such-theme' ) ).toBe( 'default' );
		expect( resolveHighlightTheme( '' ) ).toBe( 'default' );
		expect( resolveHighlightTheme( 'constructor' ) ).toBe( 'default' );
		expect( resolveHighlightTheme( 'toString' ) ).toBe( 'default' );
	} );

	it( 'needs the rename table for 19 values, base16 for 20, as checked', () => {
		const rule = ( value ) => {
			if ( AVAILABLE_THEMES.has( value ) ) {
				return 'name';
			}
			if ( AVAILABLE_THEMES.has( `base16/${ value }` ) ) {
				return 'base16';
			}
			return RENAMED_THEMES[ value ] ? 'table' : 'none';
		};
		const byRule = { name: 0, base16: 0, table: 0, none: 0 };

		for ( const value of legacyHighlightThemes ) {
			byRule[ rule( value ) ]++;
		}

		expect( byRule ).toEqual( {
			name: 50,
			base16: 20,
			table: 19,
			none: 0,
		} );
	} );
} );

describe( 'Prism themes', () => {
	it( 'maps every option value to a file of prismjs 1.30', () => {
		const missing = Object.keys( PRISM_THEMES ).filter(
			( value ) =>
				! existsSync(
					resolve(
						root,
						'node_modules/prismjs/themes',
						prismThemeFile( value )
					)
				)
		);

		expect( missing ).toEqual( [] );
	} );

	it( 'uses the default theme for empty or unknown values', () => {
		expect( prismThemeFile( 'default' ) ).toBe( 'prism.min.css' );
		expect( prismThemeFile( 'okaidia' ) ).toBe( 'prism-okaidia.min.css' );
		expect( prismThemeFile( '' ) ).toBe( 'prism.min.css' );
		expect( prismThemeFile( 'nope' ) ).toBe( 'prism.min.css' );
		expect( prismThemeFile( 'constructor' ) ).toBe( 'prism.min.css' );
		expect( prismThemeFile( '__proto__' ) ).toBe( 'prism.min.css' );
	} );
} );
