/**
 * Smoke test of the release zip on a clean WordPress (docs/architecture.md
 * P5 item 4). Runs only through `make test.dist`, which installs and
 * activates dist/wp-githuber-md-<version>.zip on a throwaway site and checks
 * debug.log and uninstall afterwards; the spec turns Prism, copy buttons and
 * Mermaid on through the Dashboard. The request check of utils/test.js runs as everywhere.
 */
import { test, expect } from './utils/test';

import { editor, openNewPost, submitPost } from './utils/editor';
import { logIn } from './utils/login';
import { adminPath, setSwitch } from './utils/settings';

const MARKDOWN = [
	'# Release check',
	'',
	'```php',
	"echo 'Hello';",
	'```',
	'',
	'```mermaid',
	'graph LR',
	'  A --> B',
	'```',
].join( '\n' );

test.describe( 'release zip', { tag: '@dist' }, () => {
	// The throwaway site has its own users: log in here, not from the dev
	// site's saved session.
	test.use( { storageState: { cookies: [], origins: [] } } );

	test( 'activates, edits, saves and shows a post', async ( { page } ) => {
		// Several screens and a save on a fresh site (P4a round 2 budget rule).
		test.slow();

		await logIn( page, 'admin', 'admin' );

		await page.goto( '/wp-admin/plugins.php' );
		await expect(
			page.locator( 'tr.active[data-slug="wp-githuber-md"]' )
		).toHaveCount( 1 );

		// Turn Prism, copy buttons and Mermaid on through the dashboard.
		await page.goto( adminPath() );
		for ( const key of [
			'support_prism',
			'support_clipboard',
			'support_mermaid',
		] ) {
			await setSwitch(
				page.locator(
					`#githuber-md-card-${ key } input[role="switch"]`
				),
				true
			);
		}
		await page.locator( '[data-githuber-md-e2e="save"]' ).click();
		await expect(
			page.locator( '[data-githuber-md-e2e="toast-success"]' )
		).toBeVisible();

		await page.goto( adminPath( 'code' ) );
		await expect(
			page.locator(
				'#githuber-md-field-support_prism input[role="switch"]'
			)
		).toBeChecked();

		await openNewPost( page );
		await page.locator( '#title' ).fill( 'Release check' );
		await editor.setContent( page, MARKDOWN );
		const postId = await submitPost( page );

		// A fresh site has plain permalinks.
		await page.goto( `/?p=${ postId }` );
		await page
			.locator( 'html[data-githuber-md="done"]' )
			.waitFor( { state: 'attached' } );

		await expect(
			page.locator( 'pre code.language-php .token' ).first()
		).toBeVisible();
		await expect( page.locator( '.copy-button' ).first() ).toBeAttached();
		await expect( page.locator( '.mermaid svg' ) ).toBeVisible();
	} );
} );
