/**
 * Multisite smoke test (docs/architecture.md P5 item 8). Runs only through
 * `make test.multisite`: a throwaway subdirectory network at
 * http://localhost (port 80, since multisite refuses a port), the release zip
 * activated network-wide, a second site at /two/.
 */
import { readFileSync } from 'node:fs';
import { resolve } from 'node:path';

import { test, expect } from './utils/test';

import { editor, submitPost } from './utils/editor';
import { logIn } from './utils/login';
import { setSwitch } from './utils/settings';

const PNG = readFileSync(
	resolve( import.meta.dirname, '../php/fixtures/images/image.png' )
);

/**
 * Address of a settings tab of a site.
 *
 * @param {string} site Site path, '/' or '/two/'.
 * @param {string} tab  Tab.
 * @return {string} Path.
 */
const settingsOf = ( site, tab ) =>
	`${ site }wp-admin/admin.php?page=githuber-md-settings&tab=${ tab }`;

/**
 * Tab of each toggle the test uses.
 *
 * @type {Record<string, string>}
 */
const TABS = { disable_revision: 'general', editor_spell_check: 'editor' };

/**
 * A settings switch of a site.
 *
 * @param {import('@playwright/test').Page} page Page.
 * @param {string}                          name Field name.
 * @return {import('@playwright/test').Locator} Switch.
 */
const switchOf = ( page, name ) =>
	page.locator( `#githuber-md-field-${ name } input[role="switch"]` );

/**
 * Read a Markdown settings toggle of a site.
 *
 * @param {import('@playwright/test').Page} page Page.
 * @param {string}                          site Site path, '/' or '/two/'.
 * @param {string}                          name Field name.
 * @return {Promise<boolean>} Whether it is on.
 */
async function toggle( page, site, name ) {
	await page.goto( settingsOf( site, TABS[ name ] ) );

	return switchOf( page, name ).isChecked();
}

/**
 * Set a Markdown settings toggle of a site through its settings page.
 *
 * @param {import('@playwright/test').Page} page Page.
 * @param {string}                          site Site path.
 * @param {string}                          name Field name.
 * @param {boolean}                         on   New value.
 */
async function setToggle( page, site, name, on ) {
	await page.goto( settingsOf( site, TABS[ name ] ) );
	await setSwitch( switchOf( page, name ), on );
	await page.locator( '[data-githuber-md-e2e="save"]' ).click();
	await expect(
		page.locator( '[data-githuber-md-e2e="toast-success"]' )
	).toBeVisible();
}

test.describe( 'multisite network', { tag: '@multisite' }, () => {
	test.use( { storageState: { cookies: [], origins: [] } } );

	test( 'settings are per site; a sub-site edits, uploads and shows a post', async ( {
		page,
	} ) => {
		// Many screens on two sites (P4a round 2 budget rule).
		test.slow();

		await logIn( page, 'admin', 'admin' );

		// Options are per site.
		const mainBefore = await toggle( page, '/', 'disable_revision' );
		const twoBefore = await toggle( page, '/two/', 'editor_spell_check' );

		await setToggle( page, '/', 'disable_revision', ! mainBefore );
		await setToggle( page, '/two/', 'editor_spell_check', ! twoBefore );

		expect( await toggle( page, '/', 'disable_revision' ) ).toBe(
			! mainBefore
		);
		expect( await toggle( page, '/', 'editor_spell_check' ) ).toBe(
			twoBefore
		);
		expect( await toggle( page, '/two/', 'editor_spell_check' ) ).toBe(
			! twoBefore
		);
		expect( await toggle( page, '/two/', 'disable_revision' ) ).toBe(
			mainBefore
		);

		// The network admin shows no notice of the plugin.
		await page.goto( '/wp-admin/network/' );
		await expect(
			page.locator( '.notice', { hasText: /githuber/i } )
		).toHaveCount( 0 );

		// On /two/: paste an image, publish, view.
		await page.goto( '/two/wp-admin/post-new.php' );
		await editor.waitUntilReady( page );
		await page.locator( '#title' ).fill( 'Sub-site post' );

		const content = page.locator( '.githuber-md-editor .cm-content' );

		await content.click();
		await content.evaluate(
			( element, bytes ) => {
				const data = new window.DataTransfer();

				data.items.add(
					new window.File(
						[ new Uint8Array( bytes ) ],
						'ms-paste.png',
						{
							type: 'image/png',
						}
					)
				);
				element.dispatchEvent(
					new window.ClipboardEvent( 'paste', {
						clipboardData: data,
						bubbles: true,
						cancelable: true,
					} )
				);
			},
			[ ...PNG ]
		);
		await expect( page.locator( '#content' ) ).toHaveValue(
			/^!\[ms-paste\]\(http:\/\/localhost\/two\/wp-content\/uploads\/sites\/2\/[^)]+\/ms-paste(-\d+)?\.png\)$/
		);

		const image = await page.locator( '#content' ).inputValue();

		await editor.setContent(
			page,
			`${ image }\n\n# Sub-site\n\n\`\`\`php\necho 1;\n\`\`\`\n`
		);
		const postId = await submitPost( page );

		await page.goto( `/two/?p=${ postId }` );
		await page
			.locator( 'html[data-githuber-md="done"]' )
			.waitFor( { state: 'attached' } );
		await expect(
			page.getByRole( 'heading', { name: 'Sub-site', exact: true } )
		).toHaveCount( 1 );
		await expect(
			page.locator( 'pre code.language-php .token' ).first()
		).toBeVisible();
		await expect(
			page.locator( 'img[src*="/uploads/sites/2/"]' )
		).toHaveCount( 1 );
	} );
} );
