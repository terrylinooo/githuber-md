/**
 * Paste and drop of images (docs/architecture.md 7.7).
 */

/**
 * Image types the server accepts.
 *
 * @type {string[]}
 */
export const IMAGE_TYPES = [
	'image/png',
	'image/jpeg',
	'image/gif',
	'image/webp',
];

/**
 * Image files among the given ones.
 *
 * @param {FileList|File[]|null} files Files of the event.
 * @return {File[]} Images.
 */
export function imageFiles( files ) {
	return Array.from( files || [] ).filter( ( file ) =>
		IMAGE_TYPES.includes( file.type )
	);
}

/**
 * Placeholder shown while a file uploads.
 *
 * @param {string} name File name.
 * @return {string} Markdown.
 */
export function placeholder( name ) {
	return `![Uploading ${ name }…]()`;
}

/**
 * Markdown of an uploaded image: the file name without its extension as
 * the alt text.
 *
 * @param {string} name File name.
 * @param {string} url  URL.
 * @return {string} Markdown.
 */
export function imageMarkdown( name, url ) {
	return `![${ name.replace( /\.[^.]*$/, '' ) }](${ url })`;
}

/**
 * Replace the first occurrence of a text in the document.
 *
 * @param {Object} view Editor view.
 * @param {string} from Text to find.
 * @param {string} to   Replacement.
 * @return {boolean} Whether the text was found.
 */
function replaceText( view, from, to ) {
	const index = view.state.doc.toString().indexOf( from );

	if ( index < 0 ) {
		return false;
	}

	view.dispatch( {
		changes: { from: index, to: index + from.length, insert: to },
	} );
	return true;
}

/**
 * Insert a placeholder for each image at `pos`, upload, then replace each
 * placeholder with the image, or remove it and report the error.
 *
 * @param {Object}                                    view            Editor view.
 * @param {File[]}                                    files           Images.
 * @param {number}                                    pos             Insert position.
 * @param {Object}                                    options         Callbacks.
 * @param {(file: File) => Promise<string>}           options.upload  Upload, resolves with the URL.
 * @param {(message: string, error: unknown) => void} options.onError Report a failure.
 * @return {Promise<void>} Settles when every upload has finished.
 */
export function uploadImages( view, files, pos, { upload, onError } ) {
	const holders = files.map( ( file ) => placeholder( file.name ) );

	view.dispatch( {
		changes: { from: pos, insert: holders.join( '\n' ) },
		selection: { anchor: pos + holders.join( '\n' ).length },
	} );

	return Promise.all(
		files.map( ( file, index ) =>
			upload( file ).then(
				( url ) => {
					replaceText(
						view,
						holders[ index ],
						imageMarkdown( file.name, url )
					);
				},
				( error ) => {
					replaceText( view, holders[ index ], '' );
					onError( file.name, error );
				}
			)
		)
	).then( () => undefined );
}

/**
 * CodeMirror DOM handlers for paste and drop; other content is left to
 * CodeMirror.
 *
 * @param {Object} options Same as uploadImages().
 * @return {Object} Handlers for EditorView.domEventHandlers().
 */
export function uploadHandlers( options ) {
	return {
		paste( event, view ) {
			const files = imageFiles( event.clipboardData?.files );

			if ( ! files.length ) {
				return false;
			}

			event.preventDefault();
			uploadImages(
				view,
				files,
				view.state.selection.main.head,
				options
			);
			return true;
		},
		drop( event, view ) {
			const files = imageFiles( event.dataTransfer?.files );

			if ( ! files.length ) {
				return false;
			}

			event.preventDefault();

			const pos =
				view.posAtCoords( { x: event.clientX, y: event.clientY } ) ??
				view.state.selection.main.head;

			uploadImages( view, files, pos, options );
			return true;
		},
	};
}
