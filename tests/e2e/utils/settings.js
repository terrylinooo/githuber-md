/**
 * The plugin's settings in E2E specs (docs/architecture.md P6): the admin
 * pages' addresses, and reading or changing options through the settings
 * REST route as the admin app does.
 */

/**
 * Address of the Dashboard or of a Settings tab.
 *
 * @param {string} [tab] Settings tab; the Dashboard when omitted.
 * @return {string} Path.
 */
export function adminPath( tab ) {
	return tab
		? `/wp-admin/admin.php?page=githuber-md-settings&tab=${ tab }`
		: '/wp-admin/admin.php?page=githuber-md';
}

/**
 * REST nonce of the logged-in session.
 *
 * @param {import('@playwright/test').APIRequestContext} request Request context.
 * @return {Promise<string>} Nonce.
 */
async function nonce( request ) {
	return (
		await request.get( '/wp-admin/admin-ajax.php?action=rest-nonce' )
	).text();
}

/**
 * The settings as the route returns them.
 *
 * @param {import('@playwright/test').APIRequestContext} request Request context.
 * @return {Promise<Object>} { values, stored, schema, choices }.
 */
export async function readSettings( request ) {
	const response = await request.get(
		'/?rest_route=/githuber-md/v1/settings',
		{
			headers: { 'X-WP-Nonce': await nonce( request ) },
		}
	);

	if ( ! response.ok() ) {
		throw new Error( `Settings: ${ response.status() }` );
	}

	return response.json();
}

/**
 * Change options and return what they were, for restoring.
 *
 * @param {import('@playwright/test').APIRequestContext} request Request context.
 * @param {Object<string, Object<string, string>>}       values  Group => key => value.
 * @return {Promise<Object>} The previous values of the same keys.
 */
export async function changeSettings( request, values ) {
	const before = await readSettings( request );
	const previous = {};

	// What is stored, else what the key acts with (the route cannot unset
	// a key; the E2E run applies its profile again at the start).
	for ( const [ group, keys ] of Object.entries( values ) ) {
		previous[ group ] = {};
		for ( const key of Object.keys( keys ) ) {
			previous[ group ][ key ] =
				key in before.stored[ group ]
					? before.stored[ group ][ key ]
					: before.values[ group ][ key ];
		}
	}

	const response = await request.post(
		'/?rest_route=/githuber-md/v1/settings',
		{
			headers: { 'X-WP-Nonce': await nonce( request ) },
			data: { values },
		}
	);

	if ( ! response.ok() ) {
		throw new Error(
			`Settings: ${ response.status() } ${ await response.text() }`
		);
	}

	return previous;
}

/**
 * Flip a switch of the admin app: its checkbox is visually hidden, so the
 * click goes to its label, as a pointer user's does.
 *
 * @param {import('@playwright/test').Locator} input The switch.
 */
export async function flip( input ) {
	await input.locator( 'xpath=ancestor::label[1]' ).click();
}

/**
 * Set a switch of the admin app to a state.
 *
 * @param {import('@playwright/test').Locator} input The switch.
 * @param {boolean}                            on    New state.
 */
export async function setSwitch( input, on ) {
	if ( ( await input.isChecked() ) !== on ) {
		await flip( input );
	}
}
