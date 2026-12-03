/**
 * Editor adapter.
 *
 * The specs talk to the Markdown editor (CodeMirror 6, the only editor
 * since P4b) through this module, except editor-cm6.spec.js, which tests the
 * editor itself.
 */
import { expect } from '@playwright/test';

/**
 * Wait until the CodeMirror 6 preview shows the editor's current text
 * (rendered and drawn), when the layout shows the preview at all.
 *
 * @param {import('@playwright/test').Page} page  Page.
 * @param {string|undefined}                after `data-rendered` value to wait past.
 */
async function waitForCm6Preview( page, after ) {
	await page.waitForFunction( ( previous ) => {
		const root = document.querySelector( '.githuber-md-editor' );

		if ( ! root || root.dataset.mode === 'edit' ) {
			return true;
		}

		const pane = document.querySelector( '.githuber-md-preview' );

		return (
			pane.getAttribute( 'aria-busy' ) === 'false' &&
			pane.dataset.rendered !== undefined &&
			pane.dataset.rendered !== previous &&
			Array.from( pane.querySelectorAll( 'img' ) ).every(
				( image ) => image.complete
			)
		);
	}, after );
}

export const editor = {
	async waitUntilReady( page ) {
		await page.locator( '.githuber-md-editor .cm-content' ).waitFor();
		await page.waitForFunction( () => window.githuberMd?.editor );
		await waitForCm6Preview( page );
	},

	async setContent( page, markdown ) {
		const before = await page.evaluate(
			() =>
				document.querySelector( '.githuber-md-preview' )?.dataset
					.rendered
		);

		await page.evaluate(
			( value ) => window.githuberMd.editor.setValue( value ),
			markdown
		);
		await page.waitForFunction(
			( value ) => document.getElementById( 'content' ).value === value,
			markdown
		);

		// Leave the page only once the preview has settled: the preview runs
		// the post's HTML, and a dialog it opens (an `onerror` handler, for
		// example) while page.goto() is in flight makes Chromium abort the
		// navigation (net::ERR_ABORTED).
		const changed = await page.evaluate(
			( value ) => value !== undefined,
			before
		);
		await waitForCm6Preview( page, changed ? before : undefined );
	},

	async getContent( page ) {
		return page.evaluate( () => window.githuberMd.editor.getValue() );
	},
};

/**
 * Open the "Add New Post" screen with the editor ready.
 *
 * @param {import('@playwright/test').Page} page Page.
 */
export async function openNewPost( page ) {
	await page.goto( '/wp-admin/post-new.php' );
	await editor.waitUntilReady( page );
}

/**
 * Open the edit screen of a post with the editor ready.
 *
 * @param {import('@playwright/test').Page} page   Page.
 * @param {number}                          postId Post ID.
 */
export async function openPost( page, postId ) {
	await page.goto( `/wp-admin/post.php?post=${ postId }&action=edit` );
	await editor.waitUntilReady( page );
}

/**
 * Click Publish or Update and wait for the reloaded edit screen and its
 * editor.
 *
 * @param {import('@playwright/test').Page} page Page.
 * @return {Promise<number>} Post ID.
 */
export async function submitPost( page ) {
	// While an autosave runs (on a new post one starts when the title loses
	// focus), post.js marks the submit buttons `.disabled` and ignores
	// clicks on them, so the form would never be sent. Stop new autosaves
	// first, as submitting the form does itself: one could otherwise start
	// between the check below and the click. Then wait out a running one.
	await page.evaluate( () => window.wp?.autosave?.server.suspend() );
	await expect( page.locator( '#publish' ) ).not.toHaveClass(
		/(^|\s)disabled(\s|$)/
	);
	await Promise.all( [
		page.waitForURL( /post\.php\?post=\d+&action=edit/ ),
		page.locator( '#publish' ).click(),
	] );
	await page.locator( '#message.updated' ).waitFor();

	// The reloaded screen is an edit screen; leave it only once its editor
	// has loaded (see the adapter's waitUntilReady()).
	await editor.waitUntilReady( page );

	return Number( new URL( page.url() ).searchParams.get( 'post' ) );
}
