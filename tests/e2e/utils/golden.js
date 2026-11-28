/**
 * Read the golden fixtures and snapshots shared with the PHPUnit suite.
 */
import { existsSync, readFileSync } from 'node:fs';
import { resolve } from 'node:path';

const root = resolve( import.meta.dirname, '../../golden' );

/**
 * Markdown source of a fixture.
 *
 * @param {string} name Fixture name without extension.
 * @return {string} Markdown.
 */
export function readFixture( name ) {
	return readFileSync( resolve( root, 'fixtures', `${ name }.md` ), 'utf8' );
}

/**
 * Expected results of saving a fixture under a profile.
 *
 * @param {string} profile Profile name.
 * @param {string} name    Fixture name.
 * @return {{html: string, edit: string|null, resave: string}} Snapshots.
 *         `edit` is null when the editor gets the source back unchanged.
 */
export function readSaveSnapshot( profile, name ) {
	const base = resolve( root, 'expected', 'save', profile, name );
	const read = ( suffix ) =>
		existsSync( base + suffix )
			? readFileSync( base + suffix, 'utf8' )
			: null;

	const html = read( '.html' );

	return {
		html,
		edit: read( '.edit.md' ),
		resave: read( '.resave.html' ) ?? html,
	};
}
