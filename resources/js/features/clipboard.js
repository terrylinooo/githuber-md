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
 * @param {HTMLElement[]} codes Code elements.
 * @param {Object}        text  Button labels.
 */
export function render( codes, text ) {
	const copyLabel = text.copyLabel || text.copy;
	const errorText = text.copyError || 'Error';
	const errorLabel = text.copyErrorLabel || errorText;

	for ( const code of codes ) {
		const pre = code.parentElement;
		const wrapper = document.createElement( 'div' );
		const button = document.createElement( 'button' );
		let resetTimer;

		wrapper.style.position = 'relative';
		button.type = 'button';
		button.className = 'copy-button';
		button.textContent = text.copy;
		button.setAttribute( 'aria-label', copyLabel );

		const scheduleReset = () => {
			window.clearTimeout( resetTimer );
			resetTimer = window.setTimeout( () => {
				button.textContent = text.copy;
				button.setAttribute( 'aria-label', copyLabel );
			}, 2000 );
		};

		button.addEventListener( 'click', async () => {
			try {
				await copyText( pre );
				button.textContent = text.copied;
				button.setAttribute( 'aria-label', text.copied );
				// Screen readers: the editor's preview has wp.a11y; on the
				// front end the button's own text change is what is read.
				window.wp?.a11y?.speak?.( text.copied );
			} catch ( error ) {
				// eslint-disable-next-line no-console
				console.error( 'WP Githuber MD:', error );
				button.textContent = errorText;
				button.setAttribute( 'aria-label', errorLabel );
				window.wp?.a11y?.speak?.( errorLabel );
			}

			scheduleReset();
		} );

		pre.parentNode.replaceChild( wrapper, pre );
		wrapper.append( pre, button );
	}
}
