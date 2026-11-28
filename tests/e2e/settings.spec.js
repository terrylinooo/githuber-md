/**
 * The settings page (docs/architecture.md P4a): save and reload, rows that
 * follow their module's switch, no request to another site, and no access
 * for an author. Runs with either editor.
 */
import { test, expect } from './utils/test';

import { logIn } from './utils/login';
import { recordRequests } from './utils/requests';

const PAGE = '/wp-admin/options-general.php?page=githuber-md';

/**
 * The switch of a field, by its option group and key.
 *
 * @param {import('@playwright/test').Page} page  Page.
 * @param {string}                          group Option group.
 * @param {string}                          key   Field.
 * @return {Object} Checkbox and its visible label.
 */
function toggle( page, group, key ) {
	const id = `wpuf-${ group }-${ key }`;

	return {
		box: page.locator( `#${ id }` ),
		label: page.locator( `label[for="${ id }"]` ),
	};
}

/**
 * Click "Save Changes" of the visible tab and wait for the reload.
 *
 * @param {import('@playwright/test').Page} page Page.
 */
async function save( page ) {
	await Promise.all( [
		page.waitForURL( /settings-updated=true/ ),
		page
			.locator( '.githuber-md-tab:not([hidden]) input[type="submit"]' )
			.click(),
	] );
}

test.describe( 'settings page', () => {
	test( 'shows five tabs at the same address as 1.x', async ( { page } ) => {
		await page.goto( PAGE );

		await expect( page.locator( '.githuber-md-tabs .nav-tab' ) ).toHaveText(
			[ 'Markdown', 'Modules', 'Extensions', 'Preferences', 'About' ]
		);
		await expect(
			page.locator( '.githuber-md-tab:not([hidden])' )
		).toHaveCount( 1 );

		await page.locator( '#githuber_about-tab' ).click();
		await expect( page.locator( '#githuber_about' ) ).toBeVisible();
		await expect( page.locator( '#githuber_markdown' ) ).toBeHidden();
	} );

	// Runs before any test saves the Modules tab: `make test.e2e` applies
	// the all-features profile, which stores both highlighters as on.
	test( 'with both highlighters stored on, only Prism shows on and a save stores that', async ( {
		page,
	} ) => {
		// Several page loads and saves in one test: three times the
		// default budget on a loaded machine (no retry, P4a round 2).
		test.slow();

		const prism = toggle( page, 'githuber_modules', 'support_prism' );
		const hljs = toggle( page, 'githuber_modules', 'support_highlight' );

		await page.goto( `${ PAGE }#githuber_modules` );
		await expect( prism.box ).toBeChecked();
		await expect( hljs.box ).not.toBeChecked();

		await save( page );
		await page.goto( `${ PAGE }#githuber_modules` );
		await expect( prism.box ).toBeChecked();
		await expect( hljs.box ).not.toBeChecked();
	} );

	test( 'a module switched on stays on after saving and reloading', async ( {
		page,
	} ) => {
		// Several page loads and saves in one test: three times the
		// default budget on a loaded machine (no retry, P4a round 2).
		test.slow();

		const katex = toggle( page, 'githuber_modules', 'support_katex' );

		await page.goto( `${ PAGE }#githuber_modules` );
		const before = await katex.box.isChecked();

		await katex.label.click();
		await expect( katex.box ).toBeChecked( { checked: ! before } );
		await save( page );

		await page.goto( `${ PAGE }#githuber_modules` );
		await expect( katex.box ).toBeChecked( { checked: ! before } );

		// Put it back.
		await katex.label.click();
		await save( page );
		await page.goto( `${ PAGE }#githuber_modules` );
		await expect( katex.box ).toBeChecked( { checked: before } );
	} );

	test( 'rows of a module show and hide with its switch', async ( {
		page,
	} ) => {
		const toc = toggle( page, 'githuber_modules', 'support_toc' );
		const rows = page.locator(
			'.githuber-md-row[data-parent="support_toc"]'
		);

		await page.goto( `${ PAGE }#githuber_modules` );
		await expect( rows ).toHaveCount( 4 );

		// Start from "off", whatever is stored.
		await page.evaluate( () => {
			const box = document.getElementById(
				'wpuf-githuber_modules-support_toc'
			);

			box.checked = false;
			box.dispatchEvent( new Event( 'change', { bubbles: true } ) );
		} );
		for ( const row of await rows.all() ) {
			await expect( row ).toBeHidden();
		}

		await toc.label.click();
		for ( const row of await rows.all() ) {
			await expect( row ).toBeVisible();
		}

		await toc.label.click();
		for ( const row of await rows.all() ) {
			await expect( row ).toBeHidden();
		}
	} );

	test( 'switching one highlighter on switches the other off', async ( {
		page,
	} ) => {
		const prism = toggle( page, 'githuber_modules', 'support_prism' );
		const hljs = toggle( page, 'githuber_modules', 'support_highlight' );

		await page.goto( `${ PAGE }#githuber_modules` );
		await page.evaluate( () => {
			for ( const key of [ 'support_prism', 'support_highlight' ] ) {
				document.getElementById(
					`wpuf-githuber_modules-${ key }`
				).checked = false;
			}
		} );

		await prism.label.click();
		await expect( prism.box ).toBeChecked();
		await expect( hljs.box ).not.toBeChecked();

		await hljs.label.click();
		await expect( hljs.box ).toBeChecked();
		await expect( prism.box ).not.toBeChecked();

		await prism.label.click();
		await expect( prism.box ).toBeChecked();
		await expect( hljs.box ).not.toBeChecked();
	} );

	test( 'no request leaves the site', async ( { page, baseURL } ) => {
		const record = await recordRequests( page, baseURL );

		await page.goto( PAGE );
		for ( const tab of await page
			.locator( '.githuber-md-tabs .nav-tab' )
			.all() ) {
			await tab.click();
		}

		// Core's own avatar in the admin bar is the only exception (12.10).
		expect(
			record.external.filter(
				( url ) =>
					! /^https:\/\/secure\.gravatar\.com\/avatar\//.test( url )
			)
		).toEqual( [] );
		expect( record.pluginErrors ).toEqual( [] );
		// The page's own script is the settings build; the 1.x scripts are
		// gone, and no 1.x editor script is added to admin screens (P4b).
		const pluginScripts = record.scripts.filter( ( url ) =>
			url.includes( '/wp-content/plugins/wp-githuber-md/' )
		);

		expect( pluginScripts ).toContainEqual(
			expect.stringMatching( /\/build\/js\/settings-[\w-]+\.js$/ )
		);
		expect(
			pluginScripts.filter( ( url ) =>
				/githuber-md-setting-api|prettify/.test( url )
			)
		).toEqual( [] );
		expect(
			pluginScripts.filter( ( url ) => ! url.includes( '/build/' ) )
		).toEqual( [] );
	} );
} );

test.describe( 'settings page for an author', () => {
	test.use( { storageState: { cookies: [], origins: [] } } );

	test( 'cannot open the page or save through options.php', async ( {
		page,
		browser,
	} ) => {
		// Several page loads and saves in one test: three times the
		// default budget on a loaded machine (no retry, P4a round 2).
		test.slow();

		// What an administrator sees before and after the attempt.
		const admin = await browser.newContext( {
			storageState: 'test-results/.auth/admin.json',
		} );
		const adminPage = await admin.newPage();
		const katexIsOn = async () => {
			await adminPage.goto( `${ PAGE }#githuber_modules` );
			return toggle(
				adminPage,
				'githuber_modules',
				'support_katex'
			).box.isChecked();
		};
		const before = await katexIsOn();

		await logIn( page, 'e2e-author', 'e2e-author' );

		const response = await page.goto( PAGE );

		expect( response.status() ).toBe( 403 );
		await expect( page.locator( 'body' ) ).toContainText(
			'Sorry, you are not allowed to access this page.'
		);

		const post = await page.request.post( '/wp-admin/options.php', {
			form: {
				option_page: 'githuber_modules',
				action: 'update',
				'githuber_modules[support_katex]': before ? 'no' : 'yes',
			},
		} );

		expect( post.status() ).toBeGreaterThanOrEqual( 400 );
		expect( await katexIsOn() ).toBe( before );

		await admin.close();
	} );
} );
