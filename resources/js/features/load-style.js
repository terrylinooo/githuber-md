/**
 * Adds a stylesheet once and tells when it has loaded.
 */

const pending = new Map();

/**
 * Add `<link rel="stylesheet">` for a URL unless it was added before.
 *
 * @param {string} href Stylesheet URL.
 * @return {Promise<void>} Settles when the stylesheet has loaded or failed.
 */
export function loadStyle( href ) {
	if ( ! pending.has( href ) ) {
		pending.set(
			href,
			new Promise( ( resolve, reject ) => {
				const link = document.createElement( 'link' );

				link.rel = 'stylesheet';
				link.href = href;
				link.addEventListener( 'load', () => resolve() );
				link.addEventListener( 'error', () =>
					reject( new Error( `Could not load ${ href }` ) )
				);
				document.head.append( link );
			} )
		);
	}

	return pending.get( href );
}

const reported = new Set();

/**
 * Like loadStyle(), but a stylesheet that fails is logged once and the
 * promise still resolves: highlighting without the theme beats none.
 *
 * @param {string} href Stylesheet URL.
 * @return {Promise<void>} Settles when the stylesheet has loaded or failed.
 */
export function loadStyleOrWarn( href ) {
	return loadStyle( href ).catch( ( error ) => {
		if ( ! reported.has( href ) ) {
			reported.add( href );
			// eslint-disable-next-line no-console
			console.error( 'WP Githuber MD:', error );
		}
	} );
}
