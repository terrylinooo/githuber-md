/**
 * The copy button on a page without a secure context (plain http on a real
 * host name): navigator.clipboard does not exist there, and the button falls
 * back to selecting the code and document.execCommand( 'copy' ).
 *
 * The site answers on localhost, which browsers treat as secure. The test
 * serves the same site under http://insecure.test by routing every request
 * of that origin to localhost and rewriting the site URL in the HTML.
 */
import { test, expect } from './utils/test';

const INSECURE = 'http://insecure.test';

test.describe( 'copy button without a secure context', () => {
	test.use( {
		storageState: { cookies: [], origins: [] },
		permissions: [ 'clipboard-read', 'clipboard-write' ],
	} );

	test( 'copies with execCommand', async ( {
		page,
		context,
		baseURL,
		requestCheck,
	} ) => {
		const site = new URL( baseURL ).origin;

		requestCheck.alias( INSECURE );

		await page.route( `${ INSECURE }/**`, async ( route ) => {
			const response = await route.fetch( {
				url: route.request().url().replace( INSECURE, site ),
			} );
			const type = response.headers()[ 'content-type' ] || '';
			const body = type.includes( 'text/html' )
				? ( await response.text() ).replaceAll( site, INSECURE )
				: await response.body();

			await route.fulfill( { response, body } );
		} );

		await page.goto( `${ INSECURE }/e2e-code-page/` );
		await page
			.locator( 'html[data-githuber-md="done"]' )
			.waitFor( { state: 'attached' } );

		expect( await page.evaluate( () => window.isSecureContext ) ).toBe(
			false
		);
		expect( await page.evaluate( () => 'clipboard' in navigator ) ).toBe(
			false
		);

		const button = page
			.locator( 'pre:has(code.language-php) + .copy-button' )
			.first();
		await button.click();
		await expect( button ).toHaveText( 'Copied' );

		// Read the clipboard from a secure page of the same browser.
		const reader = await context.newPage();
		await reader.goto( '/e2e-plain-page/' );
		expect(
			await reader.evaluate( () => navigator.clipboard.readText() )
		).toBe( "<?php\necho 'Hello';" );
	} );
} );
