/**
 * The plugin's own catalogues with the site language set to zh_TW
 * (docs/architecture.md P4b item 9): a toolbar label of the editor (the
 * JavaScript translations) and a settings field (the PHP catalogue).
 *
 * bin/e2e-fixtures.php makes zh_TW an installed language (an empty core
 * catalogue), so core text stays English; the site language is set through
 * the REST settings route and put back afterwards.
 */
import { test, expect } from './utils/test';

import { editor, openNewPost } from './utils/editor';
import { adminPath } from './utils/settings';

/**
 * Read or change the site language through /wp/v2/settings.
 *
 * @param {import('@playwright/test').APIRequestContext} request  Request context.
 * @param {string}                                       [locale] New locale; read only when omitted.
 * @return {Promise<string>} The site language after the call.
 */
async function siteLanguage( request, locale ) {
	const nonce = await (
		await request.get( '/wp-admin/admin-ajax.php?action=rest-nonce' )
	).text();
	const options = { headers: { 'X-WP-Nonce': nonce } };
	const response =
		locale === undefined
			? await request.get( '/?rest_route=/wp/v2/settings', options )
			: await request.post( '/?rest_route=/wp/v2/settings', {
					...options,
					data: { language: locale },
				} );

	expect( response.ok() ).toBe( true );
	return ( await response.json() ).language;
}

test( 'with the site language zh_TW the editor and the settings page are translated', async ( {
	page,
}, testInfo ) => {
	// Two screens and two settings changes (P4a round 2 budget rule).
	test.slow();

	const before = await siteLanguage( page.request );

	expect( await siteLanguage( page.request, 'zh_TW' ) ).toBe( 'zh_TW' );

	try {
		await openNewPost( page );
		await expect(
			page.locator( '.githuber-md-button-bold' )
		).toHaveAttribute( 'aria-label', '粗體' );
		await editor.setContent( page, '# 標題\n\n**粗體**文字。' );
		await testInfo.attach( 'zh_TW edit screen', {
			body: await page.screenshot( { fullPage: true } ),
			contentType: 'image/png',
		} );

		// The dashboard: a translated card (PHP texts) and the app's chrome
		// (JavaScript translations of githuber-md-admin).
		await page.goto( adminPath() );
		await expect(
			page.locator( '#githuber-md-card-support_mermaid' )
		).toContainText( '繪製以 Mermaid 語法撰寫的圖表' );
		await expect(
			page.locator( '[data-githuber-md-e2e="save"]' )
		).toHaveText( '儲存變更' );
		await testInfo.attach( 'zh_TW dashboard', {
			body: await page.screenshot( { fullPage: true } ),
			contentType: 'image/png',
		} );

		await page.goto( adminPath( 'editor' ) );
		await expect(
			page.locator( '#githuber-md-field-editor_live_preview' )
		).toContainText( '即時預覽' );
		await expect( page.getByRole( 'tab', { name: '一般' } ) ).toBeVisible();
		await testInfo.attach( 'zh_TW settings page', {
			body: await page.screenshot( { fullPage: true } ),
			contentType: 'image/png',
		} );
	} finally {
		await siteLanguage( page.request, before === 'en_US' ? '' : before );
	}

	expect( [ '', 'en_US' ] ).toContain( await siteLanguage( page.request ) );
} );
