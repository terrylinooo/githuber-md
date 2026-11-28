/**
 * The per-post "Enable Markdown" switch (docs/architecture.md 5.5): stores
 * the choice, then reloads so the screen opens with the chosen editor.
 */

/**
 * Wire the switch.
 *
 * @param {Document}                               document         Document.
 * @param {Object}                                 options          Options.
 * @param {(enabled: boolean) => Promise<unknown>} options.save     Server call.
 * @param {() => boolean}                          options.isDirty  Whether the editor has unsaved changes.
 * @param {(message: string) => boolean}           options.confirm  Ask before losing changes.
 * @param {() => void}                             options.reload   Reload the page.
 * @param {(error: unknown) => void}               options.onError  Report a failure.
 * @param {string}                                 options.question Confirmation text.
 * @return {boolean} Whether the switch exists.
 */
export function installMarkdownSwitch(
	document,
	{ save, isDirty, confirm, reload, onError, question }
) {
	const input = document.getElementById( 'markdown-switch' );

	if ( ! input ) {
		return false;
	}

	input.addEventListener( 'change', () => {
		const enabled = input.checked;

		if ( isDirty() && ! confirm( question ) ) {
			input.checked = ! enabled;
			return;
		}

		input.disabled = true;

		save( enabled ).then( reload, ( error ) => {
			input.checked = ! enabled;
			input.disabled = false;
			onError( error );
		} );
	} );

	return true;
}
