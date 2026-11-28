/**
 * Log in through wp-login.php, deterministically.
 *
 * A login used to stall for 30 s now and then (P4a review, E1). Cause: the
 * first admin request after WordPress's 12-hour update checks expire runs
 * them while it loads (wp_version_check(), wp_update_plugins(),
 * wp_update_themes() on admin_init), and the dashboard adds the
 * browse-happy and PHP version checks; each is a blocking request to
 * api.wordpress.org. When that host is slow, the redirect after the login
 * POST takes as long as their timeouts (29 s measured with the host
 * unreachable). bin/e2e-fixtures.php marks the update checks as done before
 * every run; logins land on the posts list, which asks no other site (the
 * dashboard and profile.php do: browse-happy, PHP version, translations);
 * a warm-up request loads the login screen once before the form is used.
 */
import { expect } from '@playwright/test';

/**
 * Log in and wait until the admin screen has loaded as that user.
 *
 * @param {import('@playwright/test').Page} page     Page.
 * @param {string}                          user     User login.
 * @param {string}                          password Password.
 */
export async function logIn( page, user, password ) {
	const target = '/wp-admin/edit.php';

	// Warm-up: a cold PHP worker compiles the login screen here, not
	// during the form post.
	await page.request.get( '/wp-login.php' );

	await page.goto(
		`/wp-login.php?redirect_to=${ encodeURIComponent( target ) }`
	);
	// The login screen loads more scripts after `load` (zxcvbn through
	// zxcvbn-async.js, password tools). A click on "Log In" while they ran
	// once submitted nothing (P6 gate run 4: no POST reached the server).
	// Use the form only once the page is quiet.
	await page.waitForFunction(
		() =>
			'complete' === document.readyState &&
			( ! document.querySelector( 'script[src*="zxcvbn-async"]' ) ||
				'function' === typeof window.zxcvbn )
	);
	await page.getByLabel( 'Username or Email Address' ).fill( user );
	await page.getByLabel( 'Password', { exact: true } ).fill( password );
	await expect( page.getByLabel( 'Password', { exact: true } ) ).toHaveValue(
		password
	);

	await Promise.all( [
		page.waitForURL( /\/wp-admin\/edit\.php/ ),
		page.getByRole( 'button', { name: 'Log In' } ).click(),
	] );

	// Logged in: the admin bar shows the account of this user.
	await expect(
		page.locator( '#wp-admin-bar-my-account .display-name' ).first()
	).toHaveText( user );
}
