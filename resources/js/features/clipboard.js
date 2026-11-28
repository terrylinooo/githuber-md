/**
 * Copy buttons on code blocks.
 */

/**
 * Copy text: the Clipboard API, or selection and execCommand on pages
 * without a secure context.
 *
 * @param {HTMLElement} element Element whose text is copied.
 * @return {Promise<void>} Settles when copied.
 */
async function copyText( element ) {
	if ( window.isSecureContext && navigator.clipboard ) {
		return navigator.clipboard.writeText( element.textContent );
	}

	const range = element.ownerDocument.createRange();
	const selection = element.ownerDocument.defaultView.getSelection();

	range.selectNodeContents( element );
	selection.removeAllRanges();
	selection.addRange( range );

	const copied = element.ownerDocument.execCommand( 'copy' );
	selection.removeAllRanges();

	if ( ! copied ) {
		throw new Error( 'Copy failed' );
	}
}

/**
 * Wrap each block's `pre` and add a button after it.
 *
 * @param {HTMLElement[]}                  codes Code elements.
 * @param {{copy: string, copied: string}} text  Button labels.
 */
export function render( codes, text ) {
	for ( const code of codes ) {
		const pre = code.parentElement;
		const wrapper = document.createElement( 'div' );
		const button = document.createElement( 'button' );

		wrapper.style.position = 'relative';
		button.type = 'button';
		button.className = 'copy-button';
		button.textContent = text.copy;

		button.addEventListener( 'click', async () => {
			try {
				await copyText( pre );
				button.textContent = text.copied;
				// Screen readers: the editor's preview has wp.a11y; on the
				// front end the button's own text change is what is read.
				window.wp?.a11y?.speak?.( text.copied );
				window.setTimeout( () => {
					button.textContent = text.copy;
				}, 2000 );
			} catch ( error ) {
				// eslint-disable-next-line no-console
				console.error( 'WP Githuber MD:', error );
			}
		} );

		pre.parentNode.replaceChild( wrapper, pre );
		wrapper.append( pre, button );
	}
}
