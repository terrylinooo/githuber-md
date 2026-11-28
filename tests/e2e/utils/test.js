/**
 * The `test` every spec uses: Playwright's, with the request check of
 * docs/architecture.md 11.3 switched on for each test.
 *
 * The check records every request and response of the test's page. Requests
 * to other hosts are aborted (so a page renders the same on every run) and
 * fail the test, as does a failed request for one of the plugin's files or
 * a 404 from its REST routes (`githuber-md/v1`). Two kinds of request to
 * another host are allowed:
 *
 * - `https://secure.gravatar.com/avatar/…` while logged in: core's admin
 *   bar shows the user's avatar (round 13). A logged-out visitor gets no
 *   such exception.
 * - Images and embeds the post content itself references: an image, media
 *   or frame request whose URL is a `src` in an HTML page or a preview
 *   response the site sent during the test. The plugin's scripts cannot add
 *   such a URL without being caught, since they are not in those responses.
 */
import { test as base, expect } from '@playwright/test';

/**
 * The only request to another host a logged-in page may make.
 *
 * @type {RegExp}
 */
const GRAVATAR = /^https:\/\/secure\.gravatar\.com\/avatar\//;

/**
 * Path of the plugin's own files.
 *
 * @type {string}
 */
const PLUGIN_PATH = '/wp-content/plugins/wp-githuber-md/';

/**
 * The plugin's REST routes.
 *
 * @type {RegExp}
 */
const PLUGIN_ROUTE = /githuber-md\/v1(\/|$|&)/;

/**
 * Request types a post's content can cause on another host.
 *
 * @type {string[]}
 */
const EMBED_TYPES = [ 'image', 'media', 'document' ];

/**
 * Forms a URL takes in a response body: as written, HTML-escaped, and
 * JSON-escaped.
 *
 * @param {string} url URL.
 * @return {string[]} Forms.
 */
function forms( url ) {
	// The browser adds the slash of an origin written without a path.
	const written =
		url.endsWith( '/' ) && new URL( url ).pathname === '/'
			? [ url, url.slice( 0, -1 ) ]
			: [ url ];
	const escaped = written.flatMap( ( form ) => [
		form,
		form.replaceAll( '&', '&amp;' ),
		form.replaceAll( '&', '&#038;' ),
	] );

	return escaped.flatMap( ( form ) => [
		form,
		// JSON, also with the slashes PHP's json_encode() escapes.
		JSON.stringify( form ).slice( 1, -1 ),
		JSON.stringify( form ).slice( 1, -1 ).replaceAll( '/', '\\/' ),
	] );
}

/**
 * Whether a response body references a URL as a `src` attribute, quoted
 * either way, plain or inside a JSON string.
 *
 * @param {string} body Response bodies.
 * @param {string} url  URL.
 * @return {boolean} Whether it does.
 */
function referenced( body, url ) {
	return forms( url ).some( ( form ) =>
		[ '"', "'", '\\"' ].some( ( quote ) =>
			body.includes( `src=${ quote }${ form }${ quote }` )
		)
	);
}

export const test = base.extend( {
	requestCheck: [
		async ( { page, baseURL }, use ) => {
			const origins = [ baseURL ];
			const external = [];
			const pluginErrors = [];
			const bodies = [];
			const loggedIn = ( await page.context().cookies() ).some(
				( cookie ) => cookie.name.startsWith( 'wordpress_logged_in_' )
			);
			const ours = ( url ) =>
				origins.some( ( origin ) => url.startsWith( origin ) );

			await page.route(
				( url ) => ! ours( url.href ),
				( route ) => route.abort()
			);

			page.on( 'request', ( request ) => {
				const url = request.url();

				if (
					ours( url ) ||
					url.startsWith( 'data:' ) ||
					url.startsWith( 'blob:' ) ||
					( loggedIn && GRAVATAR.test( url ) )
				) {
					return;
				}

				external.push( { url, type: request.resourceType() } );
			} );

			page.on( 'response', ( response ) => {
				const url = response.url();

				if ( ! ours( url ) ) {
					return;
				}

				const file = new URL( url ).pathname.includes( PLUGIN_PATH );
				const route = PLUGIN_ROUTE.test( decodeURIComponent( url ) );

				if (
					( file && response.status() >= 400 ) ||
					( route && response.status() === 404 )
				) {
					pluginErrors.push( `${ response.status() } ${ url }` );
				}

				const type = response.headers()[ 'content-type' ] || '';

				if (
					type.includes( 'text/html' ) ||
					( route && type.includes( 'json' ) )
				) {
					bodies.push( response.text().catch( () => '' ) );
				}
			} );

			await use( {
				/**
				 * Treat another origin as the site, for a spec that serves
				 * the site under a second host name.
				 *
				 * @param {string} origin Origin, such as http://insecure.test.
				 */
				alias( origin ) {
					origins.push( origin );
				},
			} );

			const sent = ( await Promise.all( bodies ) ).join( '\n' );
			const unexpected = external
				.filter(
					( { url, type } ) =>
						! (
							EMBED_TYPES.includes( type ) &&
							referenced( sent, url )
						)
				)
				.map( ( { url } ) => url );

			expect( unexpected, 'Requests to other hosts' ).toEqual( [] );
			expect( pluginErrors, 'Failed requests for plugin files' ).toEqual(
				[]
			);
		},
		{ auto: true },
	],
} );

export { expect };
