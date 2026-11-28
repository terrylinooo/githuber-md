/**
 * The preview pane (docs/architecture.md 7.6): the server renders the
 * Markdown through the save pipeline, then the front end's feature loader
 * draws code, math and diagrams in the pane. With a render cache, math and
 * diagrams whose source did not change are not drawn again.
 */

/**
 * Create the preview scheduler.
 *
 * @param {Object}                                                    options
 * @param {Element}                                                   options.pane       Preview pane.
 * @param {(text: string, signal: AbortSignal) => Promise<string>}    options.render     Server render.
 * @param {(pane: Element) => Promise<void>}                          options.draw       Runs the features on the pane.
 * @param {(message: string) => void}                                 options.onError    Status line.
 * @param {() => void}                                                options.onRendered After a preview is drawn.
 * @param {number}                                                    options.delay      Debounce in ms.
 * @param {ReturnType<import('./render-cache.js').createRenderCache>} [options.cache]    Render cache.
 * @return {{schedule: (text: string) => void, now: (text: string) => Promise<void>}} Controls.
 */
export function createPreview( {
	pane,
	render,
	draw,
	onError,
	onRendered,
	delay = 400,
	cache = null,
} ) {
	let timer = null;
	let controller = null;
	let sequence = 0;

	const now = ( text ) => {
		window.clearTimeout( timer );
		timer = null;

		controller?.abort();
		controller = new window.AbortController();

		const id = ++sequence;
		const { signal } = controller;

		pane.setAttribute( 'aria-busy', 'true' );

		return render( text, signal )
			.then( ( html ) => {
				// A response for older text arrived late: drop it.
				if ( id !== sequence ) {
					return false;
				}

				const kept = cache ? cache.keep( pane ) : null;

				pane.innerHTML = html;

				const fresh = cache ? cache.reuse( pane, kept ) : [];

				return draw( pane ).then( () => {
					cache?.commit( fresh );
					return true;
				} );
			} )
			.then(
				( drawn ) => {
					if ( drawn && id === sequence ) {
						pane.setAttribute( 'aria-busy', 'false' );
						pane.dataset.rendered = String( id );
						onRendered();
					}
				},
				( error ) => {
					if ( signal.aborted || id !== sequence ) {
						return;
					}

					// Keep the last good preview.
					pane.setAttribute( 'aria-busy', 'false' );
					onError( error );
				}
			);
	};

	return {
		now,
		schedule( text ) {
			window.clearTimeout( timer );
			timer = window.setTimeout( () => now( text ), delay );
		},
	};
}
