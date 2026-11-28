/**
 * `@wordpress/api-fetch` for the admin app, from WordPress (`wp-api-fetch`):
 * it sends the REST nonce.
 *
 * @param {Object} options Request options.
 * @return {Promise<unknown>} Response.
 */
export default function apiFetch( options ) {
	return window.wp.apiFetch( options );
}
