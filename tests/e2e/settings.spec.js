/**
 * The Dashboard and Settings pages (docs/architecture.md P6): toggles saved
 * with Save, kept after a reload and stored as expected; the highlighter
 * exclusion; child fields that follow their feature; the unsaved-changes
 * guard; the old address; no access for an author; and the app's styles
 * staying inside its root.
 */
import { test, expect } from './utils/test';

import { logIn } from './utils/login';
import { recordRequests } from './utils/requests';
import {
	adminPath,
	changeSettings,
	flip,
	readSettings,
} from './utils/settings';

/**
 * A card's switch.
 *
 * @param {import('@playwright/test').Page} page Page.
 * @param {string}                          key  Option key.
 * @return {import('@playwright/test').Locator} Switch.
 */
const cardSwitch = ( page, key ) =>
	page.locator( `#githuber-md-card-${ key } input[role="switch"]` );

/**
 * Click Save and wait for the saved state.
 *
 * @param {import('@playwright/test').Page} page Page.
 */
async function save( page ) {
	await page.locator( '[data-githuber-md-e2e="save"]' ).click();
	await expect(
		page.locator( '[data-githuber-md-e2e="toast-success"]' )
	).toBeVisible();
	await expect(
		page.locator( '[data-githuber-md-e2e="save-state"]' )
	).toHaveText( 'All changes saved' );
}

test.describe( 'admin pages', () => {
	test( 'menu, pages and tabs', async ( { page } ) => {
		await page.goto( adminPath() );

		await expect(
			page.locator( '#toplevel_page_githuber-md' )
		).toContainText( 'Githuber MD' );
		await expect(
			page.locator( '[data-githuber-md-e2e="dashboard"]' )
		).toBeVisible();
		await expect(
			page.locator( '[data-githuber-md-e2e="card"]' )
		).toHaveCount( 18 );

		// Settings without a reload; the admin menu follows.
		await page.locator( '[data-githuber-md-e2e="page-settings"]' ).click();
		await expect( page ).toHaveURL( /page=githuber-md-settings/ );
		await expect( page.getByRole( 'tab' ) ).toHaveText( [
			'General',
			'Editor',
			'Code',
			'Math & diagrams',
			'Content',
			'About',
		] );
		await expect(
			page.locator(
				'#toplevel_page_githuber-md .wp-submenu li.current a'
			)
		).toHaveText( 'Settings' );

		await page.getByRole( 'tab', { name: 'About' } ).click();
		await expect( page ).toHaveURL( /tab=about/ );
		await expect( page.getByRole( 'tabpanel' ) ).toContainText( 'Version' );

		await page.goBack();
		await expect(
			page.getByRole( 'tab', { name: 'General' } )
		).toHaveAttribute( 'aria-selected', 'true' );
	} );

	test( 'the old address opens the dashboard', async ( { page } ) => {
		await page.goto( '/wp-admin/options-general.php?page=githuber-md' );

		await expect( page ).toHaveURL( /admin\.php\?page=githuber-md$/ );
		await expect(
			page.locator( '[data-githuber-md-e2e="dashboard"]' )
		).toBeVisible();
	} );

	test( 'a card turned on stays on after saving and reloading, and only that key is stored', async ( {
		page,
	} ) => {
		test.slow();

		const before = await readSettings( page.request );
		const was = before.values.githuber_modules.support_flowchart;
		const flipped = { yes: 'no', no: 'yes' }[ was ];

		await page.goto( adminPath() );
		await flip( cardSwitch( page, 'support_flowchart' ) );
		await expect(
			page.locator( '[data-githuber-md-e2e="save-state"]' )
		).toHaveText( 'You have unsaved changes.' );
		await save( page );

		await page.reload();
		await expect( cardSwitch( page, 'support_flowchart' ) ).toBeChecked( {
			checked: 'yes' === flipped,
		} );

		// Only that key was written.
		expect( ( await readSettings( page.request ) ).stored ).toEqual( {
			...before.stored,
			githuber_modules: {
				...before.stored.githuber_modules,
				support_flowchart: flipped,
			},
		} );

		await changeSettings( page.request, {
			githuber_modules: { support_flowchart: was },
		} );
	} );

	test( 'turning one highlighter on turns the other off, on both pages', async ( {
		page,
	} ) => {
		test.slow();

		const previous = await changeSettings( page.request, {
			githuber_modules: { support_prism: 'yes', support_highlight: 'no' },
		} );

		try {
			await page.goto( adminPath() );
			await flip( cardSwitch( page, 'support_highlight' ) );

			await expect(
				cardSwitch( page, 'support_prism' )
			).not.toBeChecked();
			await expect(
				page.locator( '#githuber-md-card-support_prism' )
			).toContainText(
				'Only one highlighter runs. Syntax Highlight: Prism.js was switched off.'
			);

			await page
				.locator( '[data-githuber-md-e2e="page-settings"]' )
				.click();
			await page.getByRole( 'tab', { name: 'Code' } ).click();
			await expect(
				page.locator(
					'#githuber-md-field-support_prism input[role="switch"]'
				)
			).not.toBeChecked();
			await expect(
				page.locator(
					'#githuber-md-field-support_highlight input[role="switch"]'
				)
			).toBeChecked();

			await save( page );
			const stored = ( await readSettings( page.request ) ).stored
				.githuber_modules;

			expect( stored.support_prism ).toBe( 'no' );
			expect( stored.support_highlight ).toBe( 'yes' );
		} finally {
			await changeSettings( page.request, previous );
		}
	} );

	test( 'child fields follow their feature and keep their values', async ( {
		page,
	} ) => {
		const previous = await changeSettings( page.request, {
			githuber_modules: { support_toc: 'no', post_toc_float: 'left' },
		} );

		try {
			await page.goto( adminPath( 'content' ) );
			const float = page.locator(
				'#githuber-md-field-post_toc_float fieldset'
			);

			await expect( float.getByLabel( 'left' ) ).toBeDisabled();
			await expect( float.getByLabel( 'left' ) ).toBeChecked();

			await flip(
				page.locator(
					'#githuber-md-field-support_toc input[role="switch"]'
				)
			);
			await expect( float.getByLabel( 'left' ) ).toBeEnabled();
			await expect( float.getByLabel( 'left' ) ).toBeChecked();
		} finally {
			await changeSettings( page.request, previous );
		}
	} );

	test( 'the dashboard opens a feature on its settings tab', async ( {
		page,
	} ) => {
		await page.goto( adminPath() );
		await page
			.locator( '#githuber-md-card-support_toc' )
			.getByRole( 'button', { name: /Settings/ } )
			.click();

		await expect( page ).toHaveURL( /tab=content/ );
		await expect(
			page.locator( '#githuber-md-section-toc' )
		).toBeFocused();
	} );

	test( 'leaving with unsaved changes asks first', async ( { page } ) => {
		await page.goto( adminPath() );
		await flip( cardSwitch( page, 'support_mermaid' ) );

		let asked = false;

		page.once( 'dialog', async ( dialog ) => {
			asked = 'beforeunload' === dialog.type();
			await dialog.dismiss();
		} );

		await page.locator( '#adminmenu a[href="edit.php"]' ).first().click();
		await expect.poll( () => asked ).toBe( true );
		await expect( page ).toHaveURL( /page=githuber-md/ );
	} );

	test( 'turning "delete all settings on uninstall" on asks for confirmation', async ( {
		page,
	} ) => {
		await page.goto( adminPath( 'general' ) );
		const toggle = page.locator(
			'#githuber-md-field-clear_all_settings input[role="switch"]'
		);

		await expect( toggle ).not.toBeChecked();
		await flip( toggle );
		await expect( page.getByRole( 'dialog' ) ).toBeVisible();

		await page.keyboard.press( 'Escape' );
		await expect( page.getByRole( 'dialog' ) ).toHaveCount( 0 );
		await expect( toggle ).not.toBeChecked();
		await expect( toggle ).toBeFocused();

		await flip( toggle );
		await page.locator( '[data-githuber-md-e2e="confirm-clear"]' ).click();
		await expect( toggle ).toBeChecked();
	} );

	test( 'loads only the app and asks no other site', async ( {
		page,
		baseURL,
	} ) => {
		const record = await recordRequests( page, baseURL );

		await page.goto( adminPath() );
		await page.locator( '[data-githuber-md-e2e="page-settings"]' ).click();
		for ( const tab of await page.getByRole( 'tab' ).all() ) {
			await tab.click();
		}

		const pluginScripts = record.scripts.filter( ( url ) =>
			url.includes( '/wp-content/plugins/wp-githuber-md/' )
		);

		expect( pluginScripts ).toEqual( [
			expect.stringMatching( /\/build\/js\/admin-[\w-]+\.js$/ ),
		] );
	} );
} );

test.describe( 'styles stay inside the app', () => {
	/**
	 * Computed styles of wp-admin elements outside the app's root.
	 *
	 * @param {import('@playwright/test').Page} page Page.
	 * @return {Promise<Object>} Styles.
	 */
	const outside = ( page ) =>
		page.evaluate( () => {
			const pick = ( selector ) => {
				const element = document.querySelector( selector );
				const style = element && window.getComputedStyle( element );

				return style
					? [
							'font-family',
							'font-size',
							'color',
							'background-color',
							'border-top-width',
							'margin-top',
							'padding-top',
							'box-sizing',
							'line-height',
						].map( ( name ) => style.getPropertyValue( name ) )
					: null;
			};

			return {
				menu: pick( '#adminmenu li.menu-top > a' ),
				adminBar: pick( '#wpadminbar' ),
				footer: pick( '#wpfooter' ),
			};
		} );

	test( 'wp-admin elements look the same with and without the stylesheet', async ( {
		page,
	} ) => {
		await page.goto( adminPath() );
		await page.locator( '[data-githuber-md-e2e="dashboard"]' ).waitFor();

		const withSheet = await outside( page );

		await page.evaluate( () => {
			for ( const link of document.querySelectorAll(
				'link[rel="stylesheet"]'
			) ) {
				if (
					link.href.includes( '/wp-githuber-md/build/assets/admin-' )
				) {
					link.disabled = true;
				}
			}
		} );

		expect( await outside( page ) ).toEqual( withSheet );
		expect( withSheet.menu ).not.toBeNull();
	} );

	test( 'the edit screen does not load the app', async ( {
		page,
		baseURL,
	} ) => {
		const record = await recordRequests( page, baseURL );

		await page.goto( '/wp-admin/post-new.php' );
		await page.locator( '.githuber-md-editor .cm-content' ).waitFor();

		expect(
			record.requests.filter( ( url ) =>
				/\/build\/(js|assets)\/admin-/.test( url )
			)
		).toEqual( [] );
	} );
} );

test.describe( 'admin pages for an author', () => {
	test.use( { storageState: { cookies: [], origins: [] } } );

	test( 'cannot open the pages or save through the route', async ( {
		page,
		browser,
	} ) => {
		test.slow();

		const admin = await browser.newContext( {
			storageState: 'test-results/.auth/admin.json',
		} );
		const adminPage = await admin.newPage();
		const before = ( await readSettings( adminPage.request ) ).values
			.githuber_modules.support_katex;

		await logIn( page, 'e2e-author', 'e2e-author' );

		for ( const path of [ adminPath(), adminPath( 'general' ) ] ) {
			const response = await page.goto( path );

			expect( response.status() ).toBe( 403 );
		}

		const nonce = await (
			await page.request.get(
				'/wp-admin/admin-ajax.php?action=rest-nonce'
			)
		).text();
		const post = await page.request.post(
			'/?rest_route=/githuber-md/v1/settings',
			{
				headers: { 'X-WP-Nonce': nonce },
				data: {
					values: {
						githuber_modules: {
							support_katex: { yes: 'no', no: 'yes' }[ before ],
						},
					},
				},
			}
		);

		expect( post.status() ).toBe( 403 );
		expect(
			( await readSettings( adminPage.request ) ).values.githuber_modules
				.support_katex
		).toBe( before );

		await admin.close();
	} );
} );
