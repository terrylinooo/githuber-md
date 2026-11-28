/**
 * Checks that `make i18n` is reproducible (P4a item 0).
 *
 * Usage: node bin/check-i18n.mjs <snapshot folder>
 *
 * `make i18n.check` copies the committed POT and JSON files into the
 * snapshot folder, runs `make i18n`, then runs this script, which compares
 * the regenerated files with the snapshot (ignoring the POT-Creation-Date
 * line), puts the snapshot back so the tree is unchanged, removes the
 * snapshot, and exits 1 when anything differed.
 */
import {
	copyFileSync,
	readFileSync,
	readdirSync,
	rmSync,
	unlinkSync,
} from 'node:fs';
import { resolve } from 'node:path';

const root = resolve( import.meta.dirname, '..' );
const languages = resolve( root, 'languages' );
const snapshot = resolve( root, process.argv[ 2 ] || 'build/i18n-check' );

const FILES = /^wp-githuber-md(\.pot|-.+-githuber-md-(editor|admin)\.json)$/;

/**
 * File text without the POT creation date.
 *
 * @param {string} path File.
 * @return {string} Text.
 */
function comparable( path ) {
	return readFileSync( path, 'utf8' )
		.split( '\n' )
		.filter( ( line ) => ! line.startsWith( '"POT-Creation-Date:' ) )
		.join( '\n' );
}

const before = readdirSync( snapshot ).filter( ( name ) => FILES.test( name ) );
const after = readdirSync( languages ).filter( ( name ) => FILES.test( name ) );
const problems = [];

for ( const name of after ) {
	if ( ! before.includes( name ) ) {
		problems.push( `languages/${ name } is new` );
		unlinkSync( resolve( languages, name ) );
	}
}

for ( const name of before ) {
	const current = resolve( languages, name );

	if ( ! after.includes( name ) ) {
		problems.push( `languages/${ name } was not written` );
	} else if (
		comparable( current ) !== comparable( resolve( snapshot, name ) )
	) {
		problems.push(
			`languages/${ name } differs from what make i18n writes`
		);
	}

	copyFileSync( resolve( snapshot, name ), current );
}

rmSync( snapshot, { recursive: true } );

if ( problems.length ) {
	// eslint-disable-next-line no-console
	console.error(
		problems.map( ( line ) => `i18n.check: ${ line }` ).join( '\n' )
	);
	process.exit( 1 );
}

// eslint-disable-next-line no-console
console.log( 'i18n.check: make i18n reproduces the committed files.' );
