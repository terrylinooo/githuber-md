/**
 * Records every request and response of a page, so a spec can prove that
 * nothing left the site and that the plugin's files exist.
 */

/**
 * Start recording. Requests to other hosts are also aborted, so a page
 * renders the same on every run; they stay in the record.
 *
 * @param {import('@playwright/test').Page} page    Page.
 * @param {string}                          baseURL Site URL.
 * @return {Promise<Object>} Live record: requests, external, externalEmbeds, pluginErrors, scripts.
 */
export async function recordRequests( page, baseURL ) {
	const record = {
		requests: [],
		external: [],
		externalEmbeds: [],
		pluginErrors: [],
		scripts: [],
	};

	await page.route(
		( url ) => ! url.href.startsWith( baseURL ),
		( route ) => route.abort()
	);

	page.on( 'request', ( request ) => {
		const url = request.url();

		if ( url.startsWith( 'data:' ) || url.startsWith( 'blob:' ) ) {
			return;
		}

		record.requests.push( url );

		if ( ! url.startsWith( baseURL ) ) {
			record.external.push( url );

			if ( [ 'image', 'document' ].includes( request.resourceType() ) ) {
				record.externalEmbeds.push( url );
			}
		}

		if ( request.resourceType() === 'script' ) {
			record.scripts.push( url );
		}
	} );

	page.on( 'response', ( response ) => {
		if (
			response.status() >= 400 &&
			response.url().includes( '/wp-content/plugins/wp-githuber-md/' )
		) {
			record.pluginErrors.push(
				`${ response.status() } ${ response.url() }`
			);
		}
	} );

	return record;
}

/**
 * Wait until the plugin's loader has finished on the page.
 *
 * @param {import('@playwright/test').Page} page Page.
 */
export async function waitForLoader( page ) {
	await page.locator( 'html[data-githuber-md="done"]' ).waitFor( {
		state: 'attached',
	} );
}

/**
 * Images and embeds the post content itself references (`<img src>` and
 * `<iframe src>` written by the author, such as an [embed] of a video).
 * They may point anywhere; the plugin does not add them.
 *
 * @param {import('@playwright/test').Page} page Page.
 * @return {Promise<string[]>} Absolute URLs.
 */
export function contentEmbeds( page ) {
	return page.evaluate( () =>
		Array.from(
			document.querySelectorAll(
				'.githuber-md-content img[src], .githuber-md-content iframe[src]'
			),
			( element ) => element.src
		)
	);
}

/**
 * External requests the page made, minus the images and embeds of the post
 * content.
 *
 * @param {Object}   record  Record from recordRequests().
 * @param {string[]} allowed URLs from contentEmbeds().
 * @return {string[]} URLs.
 */
export function externalRequests( record, allowed ) {
	return record.external.filter(
		( url ) =>
			! (
				record.externalEmbeds.includes( url ) && allowed.includes( url )
			)
	);
}
