/**
 * A page without code, math, diagrams, emoji or links downloads the loader
 * and nothing else from the plugin.
 * Runs under the all-features profile on both themes.
 */
import { test, expect } from './utils/test';

import { recordRequests, waitForLoader } from './utils/requests';
import { PLUGIN_PATH } from './utils/theme';

test.describe( 'plain page', { tag: '@frontend' }, () => {
	test.use( { storageState: { cookies: [], origins: [] } } );

	test( 'downloads exactly one plugin script, the loader', async ( {
		page,
		baseURL,
	} ) => {
		const record = await recordRequests( page, baseURL );

		await page.goto( '/e2e-plain-page/' );
		await waitForLoader( page );

		const pluginScripts = record.scripts.filter( ( url ) =>
			url.includes( PLUGIN_PATH )
		);

		expect( pluginScripts ).toEqual( [
			expect.stringMatching(
				/\/wp-content\/plugins\/wp-githuber-md\/build\/js\/frontend-[\w-]+\.js$/
			),
		] );
		expect(
			record.requests.filter( ( url ) => url.includes( PLUGIN_PATH ) )
		).toEqual( pluginScripts );
		expect( record.external ).toEqual( [] );
	} );
} );
