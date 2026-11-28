/**
 * The shipped catalogues are complete (docs/architecture.md P4b item 9):
 * every entry of the POT has a translation in each .po file, nothing is
 * fuzzy, and placeholders and HTML tags match the source.
 */
import { readFileSync } from 'node:fs';
import { resolve } from 'node:path';

import { describe, expect, it } from 'vitest';
import gettextParser from 'gettext-parser';

const languages = resolve( import.meta.dirname, '../../languages' );
const LOCALES = [ 'zh_TW', 'zh_CN' ];

/**
 * Entries of a catalogue, without the header.
 *
 * @param {string} file File in languages/.
 * @return {Object[]} Entries.
 */
function entries( file ) {
	const catalogue = gettextParser.po.parse(
		readFileSync( resolve( languages, file ) )
	);

	return Object.values( catalogue.translations ).flatMap( ( byId ) =>
		Object.values( byId ).filter( ( entry ) => entry.msgid !== '' )
	);
}

/**
 * Key of an entry: context and source text.
 *
 * @param {Object} entry Entry.
 * @return {string} Key.
 */
const keyOf = ( entry ) => `${ entry.msgctxt || '' }\u0004${ entry.msgid }`;

/**
 * printf placeholders of a text, sorted: `%s`, `%d`, `%1$s`.
 *
 * @param {string} text Text.
 * @return {string[]} Placeholders.
 */
const placeholders = ( text ) =>
	( text.match( /%(?:\d+\$)?[sd]/g ) || [] ).sort();

/**
 * HTML tags of a text, sorted.
 *
 * @param {string} text Text.
 * @return {string[]} Tags.
 */
const tags = ( text ) => ( text.match( /<\/?[a-z]+>/g ) || [] ).sort();

const pot = entries( 'wp-githuber-md.pot' );

describe.each( LOCALES )( '%s catalogue', ( locale ) => {
	const translated = new Map(
		entries( `wp-githuber-md-${ locale }.po` ).map( ( entry ) => [
			keyOf( entry ),
			entry,
		] )
	);

	it( 'has the POT entries', () => {
		expect( pot.length ).toBeGreaterThan( 150 );
	} );

	it( 'translates every entry of the POT', () => {
		const missing = pot
			.filter( ( entry ) => {
				const found = translated.get( keyOf( entry ) );

				return (
					! found ||
					found.msgstr.length === 0 ||
					found.msgstr.some( ( text ) => text.trim() === '' )
				);
			} )
			.map( ( entry ) => entry.msgid );

		expect( missing ).toEqual( [] );
	} );

	it( 'has no fuzzy entry', () => {
		const fuzzy = [ ...translated.values() ]
			.filter( ( entry ) =>
				( entry.comments?.flag || '' )
					.split( /,\s*/ )
					.includes( 'fuzzy' )
			)
			.map( ( entry ) => entry.msgid );

		expect( fuzzy ).toEqual( [] );
	} );

	it( 'keeps the placeholders and HTML tags of the source', () => {
		const different = pot.flatMap( ( entry ) => {
			const found = translated.get( keyOf( entry ) );

			return ( found?.msgstr || [] )
				.filter(
					( text ) =>
						placeholders( text ).join() !==
							placeholders( entry.msgid ).join() ||
						tags( text ).join() !== tags( entry.msgid ).join()
				)
				.map( ( text ) => `${ entry.msgid } => ${ text }` );
		} );

		expect( different ).toEqual( [] );
	} );

	it( 'has no entry that is not in the POT', () => {
		const known = new Set( pot.map( keyOf ) );

		expect(
			[ ...translated.keys() ].filter( ( key ) => ! known.has( key ) )
		).toEqual( [] );
	} );
} );
