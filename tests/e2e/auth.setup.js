/**
 * Log in once and share the session with every test.
 */
import { test as setup, expect } from '@playwright/test';

import { logIn } from './utils/login';

setup( 'log in as admin', async ( { page } ) => {
	await logIn( page, 'admin', 'admin' );

	const cookies = await page.context().cookies();

	expect(
		cookies.some( ( cookie ) =>
			cookie.name.startsWith( 'wordpress_logged_in_' )
		)
	).toBe( true );

	await page.context().storageState( {
		path: 'test-results/.auth/admin.json',
	} );
} );
