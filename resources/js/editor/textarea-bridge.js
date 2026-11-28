/**
 * Keeps core's `#content` textarea equal to the editor text
 * (docs/architecture.md 7.5). Core reads the textarea for saving,
 * autosave and the "unsaved changes" check.
 */

/**
 * An update listener that copies the text into the textarea at once and
 * fires one `input` event per animation frame.
 *
 * @param {HTMLTextAreaElement}               textarea Core's textarea.
 * @param {(callback: () => void) => unknown} schedule requestAnimationFrame, or a stand-in.
 * @return {(update: Object) => void} Listener for EditorView.updateListener.
 */
export function textareaBridge( textarea, schedule ) {
	let pending = false;

	return ( update ) => {
		if ( ! update.docChanged ) {
			return;
		}

		textarea.value = update.state.doc.toString();

		if ( pending ) {
			return;
		}

		pending = true;
		schedule( () => {
			pending = false;
			textarea.dispatchEvent(
				new textarea.ownerDocument.defaultView.Event( 'input', {
					bubbles: true,
				} )
			);
		} );
	};
}

/**
 * Let "insert into post" buttons of other plugins reach the editor.
 *
 * @param {Window} win    Window.
 * @param {Object} editor Editor API.
 * @return {() => void} Restores the previous function.
 */
export function installSendToEditor( win, editor ) {
	const previous = win.send_to_editor;

	win.send_to_editor = ( html ) => editor.replaceSelection( String( html ) );

	return () => {
		win.send_to_editor = previous;
	};
}
