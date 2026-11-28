/**
 * Read posts through the REST API with the logged-in session.
 */

/**
 * Raw post_content of a post, as stored in the database.
 *
 * @param {import('@playwright/test').APIRequestContext} request Request context.
 * @param {number}                                       postId  Post ID.
 * @return {Promise<string>} post_content.
 */
export async function getRawContent( request, postId ) {
	const nonceResponse = await request.get(
		'/wp-admin/admin-ajax.php?action=rest-nonce'
	);
	const nonce = await nonceResponse.text();

	const response = await request.get(
		`/?rest_route=/wp/v2/posts/${ postId }&context=edit`,
		{ headers: { 'X-WP-Nonce': nonce } }
	);

	if ( ! response.ok() ) {
		throw new Error(
			`REST request failed: ${ response.status() } ${ await response.text() }`
		);
	}

	return ( await response.json() ).content.raw;
}
