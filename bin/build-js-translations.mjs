/**
 * Builds the JavaScript translations (docs/architecture.md 7.8, P6 D5).
 *
 * For each languages/*.po and each script handle, keeps the entries whose
 * reference is under the handle's sources and writes
 * languages/wp-githuber-md-<locale>-<handle>.json in the Jed format
 * WordPress loads for that handle: `githuber-md-editor` (the editor and
 * the feature modules it runs in the preview) and `githuber-md-admin` (the
 * Dashboard and Settings app).
 *
 * Run through `make i18n`, after `wp i18n make-pot` and after the
 * catalogues were updated.
 */
import { readFileSync, readdirSync, writeFileSync } from 'node:fs';
import { resolve } from 'node:path';

import gettextParser from 'gettext-parser';

const DOMAIN = 'wp-githuber-md';

/**
 * Script handle => source folders whose strings it carries.
 *
 * @type {Record<string, string[]>}
 */
export const HANDLES = {
	'githuber-md-editor': [ 'resources/js/editor/', 'resources/js/features/' ],
	'githuber-md-admin': [ 'resources/js/admin/' ],
};

const root = resolve( import.meta.dirname, '..' );
const languages = resolve( root, 'languages' );

/**
 * Whether an entry is used by a script's sources.
 *
 * @param {Object}   entry   Parsed entry.
 * @param {string[]} sources Source folders.
 * @return {boolean} Whether a reference points into one of them.
 */
function usedIn( entry, sources ) {
	const references = entry.comments?.reference || '';

	return references
		.split( /\s+/ )
		.some( ( reference ) =>
			sources.some( ( source ) => reference.startsWith( source ) )
		);
}

/**
 * Jed locale data of a catalogue.
 *
 * @param {Object}   catalogue Parsed .po file.
 * @param {string}   locale    Locale.
 * @param {string[]} sources   Source folders of the script.
 * @return {Object} Jed JSON.
 */
export function jedData(
	catalogue,
	locale,
	sources = HANDLES[ 'githuber-md-editor' ]
) {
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
				! usedIn( entry, sources ) ||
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

		for ( const [ handle, sources ] of Object.entries( HANDLES ) ) {
			const name = `${ DOMAIN }-${ locale }-${ handle }.json`;

			writeFileSync(
				resolve( languages, name ),
				JSON.stringify( jedData( catalogue, locale, sources ) ) + '\n'
			);
			written.push( name );
		}
	}

	return written;
}

if ( import.meta.url === `file://${ process.argv[ 1 ] }` ) {
	for ( const name of build() ) {
		// eslint-disable-next-line no-console
		console.log( `languages/${ name }` );
	}
}
