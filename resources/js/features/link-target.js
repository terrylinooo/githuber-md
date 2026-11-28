/**
 * Opens post links in a new tab (post_link_target_attribute = _blank).
 */

/**
 * Set the target on the links the classifier picked.
 *
 * @param {HTMLAnchorElement[]} links  Links.
 * @param {string}              target Value of the target attribute.
 */
export function render( links, target ) {
	for ( const link of links ) {
		link.setAttribute( 'target', target );
		link.relList.add( 'noopener' );
	}
}
