/**
 * The plugin's REST routes (docs/architecture.md 5.7), through
 * `wp.apiFetch`, which sends the `X-WP-Nonce` header.
 */

/**
 * Call a route of the namespace.
 *
 * @param {Object} config  Editor configuration.
 * @param {string} route   Route below the namespace, starting with '/'.
 * @param {Object} options apiFetch options besides path and method.
 * @return {Promise<Object>} Response data.
 */
function post( config, route, options ) {
	return window.wp.apiFetch( {
		path: `/${ config.restNamespace }${ route }`,
		method: 'POST',
		...options,
	} );
}

/**
 * Render the preview on the server.
 *
 * @param {Object}      config   Editor configuration.
 * @param {string}      markdown Markdown.
 * @param {AbortSignal} signal   Cancels the request.
 * @return {Promise<string>} Display HTML.
 */
export async function renderPreview( config, markdown, signal ) {
	const data = await post( config, '/preview', {
		data: { post_id: config.postId, markdown },
		signal,
	} );

	return data.html;
}

/**
 * Upload one image.
 *
 * @param {Object} config Editor configuration.
 * @param {File}   file   Image.
 * @return {Promise<string>} URL of the stored image.
 */
export async function uploadImage( config, file ) {
	const body = new window.FormData();

	body.append( 'post_id', String( config.postId ) );
	body.append( 'file', file, file.name );

	const data = await post( config, '/images', { body } );

	return data.url;
}

/**
 * Convert HTML to Markdown.
 *
 * @param {Object}  config    Editor configuration.
 * @param {string}  html      HTML.
 * @param {boolean} stripTags Remove tags without a Markdown equivalent.
 * @param {boolean} hardBreak Turn line breaks into hard breaks.
 * @return {Promise<string>} Markdown.
 */
export async function htmlToMarkdown( config, html, stripTags, hardBreak ) {
	const data = await post( config, '/html-to-markdown', {
		data: {
			post_id: config.postId,
			html,
			strip_tags: stripTags,
			hard_break: hardBreak,
		},
	} );

	return data.markdown;
}

/**
 * Store the per-post Markdown switch.
 *
 * @param {Object}  config  Editor configuration.
 * @param {boolean} enabled Whether the post uses Markdown.
 * @return {Promise<Object>} Response data.
 */
export function setMarkdownEnabled( config, enabled ) {
	return post( config, `/posts/${ config.postId }/markdown`, {
		data: { enabled },
	} );
}

/**
 * The message of a failed request, for the status line.
 *
 * @param {unknown} error    What apiFetch rejected with.
 * @param {string}  fallback Message when the error has none.
 * @return {string} Message.
 */
export function errorMessage( error, fallback ) {
	if ( error && typeof error.message === 'string' && error.message ) {
		return error.message;
	}

	return fallback;
}
