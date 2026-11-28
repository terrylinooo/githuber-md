/**
 * `@wordpress/a11y` for the admin app, from WordPress (`wp-a11y`).
 *
 * @param {string} message      Message.
 * @param {string} [politeness] `polite` or `assertive`.
 */
export function speak( message, politeness ) {
	window.wp?.a11y?.speak?.( message, politeness );
}
