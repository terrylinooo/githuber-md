/**
 * Builds the editor's JavaScript translations (docs/architecture.md 7.8).
 *
 * For each languages/*.po, keeps the entries whose reference is under
 * resources/js/ and writes
 * languages/wp-githuber-md-<locale>-githuber-md-editor.json in the Jed
 * format WordPress loads for the script handle `githuber-md-editor`.
 *
 * Run through `make i18n`, after `wp i18n make-pot` and after the
 * catalogues were updated.
 */
import { readFileSync, readdirSync, writeFileSync } from 'node:fs';
import { resolve } from 'node:path';

import gettextParser from 'gettext-parser';

const DOMAIN = 'wp-githuber-md';
const HANDLE = 'githuber-md-editor';
const SOURCE = 'resources/js/';

const root = resolve( import.meta.dirname, '..' );
const languages = resolve( root, 'languages' );

/**
 * Whether an entry is used by the editor's JavaScript.
 *
 * @param {Object} entry Parsed entry.
 * @return {boolean} Whether a reference points into resources/js/.
 */
function usedInJs( entry ) {
	const references = entry.comments?.reference || '';

	return references
		.split( /\s+/ )
		.some( ( reference ) => reference.startsWith( SOURCE ) );
}

/**
 * Jed locale data of a catalogue.
 *
 * @param {Object} catalogue Parsed .po file.
 * @param {string} locale    Locale.
 * @return {Object} Jed JSON.
 */
export function jedData( catalogue, locale ) {
	const messages = {
		'': {
			domain: 'messages',
			lang: locale,
			'plural-forms':
				catalogue.headers[ 'Plural-Forms' ] ||
				'nplurals=2; plural=(n != 1);',
		},
	};

	for ( const [ context, entries ] of Object.entries(
		catalogue.translations
	) ) {
		for ( const [ id, entry ] of Object.entries( entries ) ) {
			if (
				! id ||
				! usedInJs( entry ) ||
				entry.msgstr.every( ( text ) => ! text )
			) {
				continue;
			}

			const key = context ? `${ context }\u0004${ id }` : id;

			messages[ key ] = entry.msgstr;
		}
	}

	return {
		'translation-revision-date':
			catalogue.headers[ 'PO-Revision-Date' ] || '',
		generator: 'bin/build-js-translations.mjs',
		domain: 'messages',
		locale_data: { messages },
	};
}

/**
 * Write one JSON file per catalogue.
 *
 * @return {string[]} Written file names.
 */
export function build() {
	const written = [];
	const pattern = new RegExp( `^${ DOMAIN }-(.+)\\.po$` );

	for ( const file of readdirSync( languages ).sort() ) {
		const match = file.match( pattern );

		if ( ! match ) {
			continue;
		}

		const locale = match[ 1 ];
		const catalogue = gettextParser.po.parse(
			readFileSync( resolve( languages, file ) )
		);
		const name = `${ DOMAIN }-${ locale }-${ HANDLE }.json`;

		writeFileSync(
			resolve( languages, name ),
			JSON.stringify( jedData( catalogue, locale ) ) + '\n'
		);
		written.push( name );
	}

	return written;
}

if ( import.meta.url === `file://${ process.argv[ 1 ] }` ) {
	for ( const name of build() ) {
		// eslint-disable-next-line no-console
		console.log( `languages/${ name }` );
	}
}
