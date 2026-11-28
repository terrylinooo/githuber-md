/**
 * URLs that come from a post's text (a flowchart node's link, for example)
 * and end up in an `href`.
 */

/**
 * Whether a URL is relative or uses a scheme a link may use.
 *
 * Browsers ignore control characters and whitespace in a scheme, so they
 * are removed before looking at it.
 *
 * @param {unknown} url URL.
 * @return {boolean} True when it is safe as a link target.
 */
export function isSafeUrl( url ) {
	const plain = String( url ).replace( /[\u0000- ]+/g, '' );

	if ( /^[a-z][a-z0-9+.-]*:/i.test( plain ) ) {
		return /^(?:https?|mailto|tel):/i.test( plain );
	}

	// No scheme. A ":" before any "/", "?" or "#" is not a relative URL.
	return ! /^[^/?#]*:/.test( plain );
}
