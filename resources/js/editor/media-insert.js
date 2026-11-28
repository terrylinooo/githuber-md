/**
 * Inserting from the media modal (docs/architecture.md 7.7): the HTML the
 * modal produces becomes Markdown, or stays HTML when the author picked
 * "HTML" in the "Code type" field. Contract: tests/js/fixtures/media-insert-cases.js.
 */

/**
 * First element of an HTML fragment.
 *
 * @param {string} html HTML.
 * @return {Element|null} Element.
 */
function firstElement( html ) {
	const document = new window.DOMParser().parseFromString(
		html,
		'text/html'
	);

	return document.body.firstElementChild;
}

/**
 * What to insert for the media modal's HTML.
 *
 * @param {string}            html HTML from the media modal.
 * @param {'markdown'|'html'} mode Code type.
 * @return {{text: string, image: boolean}|null} Text, and whether it was an
 *                                                image (the mode then resets);
 *                                                null to insert nothing.
 */
export function mediaInsertion( html, mode ) {
	const asHtml = mode === 'html';

	if ( html.startsWith( '<img' ) ) {
		const image = firstElement( html );

		return {
			text: asHtml
				? html
				: `![${ image.getAttribute( 'alt' ) ?? '' }](${ image.getAttribute( 'src' ) ?? '' })`,
			image: true,
		};
	}

	if ( html.startsWith( '<a href' ) && html.includes( '<img' ) ) {
		const link = firstElement( html );
		const image = link.querySelector( 'img' );

		return {
			text: asHtml
				? html
				: `[![${ image.getAttribute( 'alt' ) ?? '' }](${ image.getAttribute( 'src' ) ?? '' })](${ link.getAttribute( 'href' ) ?? '' })`,
			image: true,
		};
	}

	if ( html.startsWith( '[' ) && html.endsWith( ']' ) ) {
		return { text: html, image: false };
	}

	if ( html.startsWith( '<a href' ) ) {
		const link = firstElement( html );
		const text = link.textContent;

		return {
			text: asHtml
				? html
				: `[${ text }](${ link.getAttribute( 'href' ) ?? '' } "${ text }")`,
			image: false,
		};
	}

	return null;
}

/**
 * Markdown (or HTML) for the media modal's HTML; null when nothing is
 * inserted.
 *
 * @param {string}            html HTML from the media modal.
 * @param {'markdown'|'html'} mode Code type.
 * @return {string|null} Text to insert.
 */
export function mediaHtmlToMarkdown( html, mode ) {
	const insertion = mediaInsertion( html, mode );

	return insertion ? insertion.text : null;
}

/**
 * Route the media modal's "Insert into post" to the editor. The code type
 * comes from the `.githuber_image_insert` select and goes back to Markdown
 * after an image, as in the legacy editor.
 *
 * @param {Object}   editor   Editor API (replaceSelection).
 * @param {Document} document Document.
 * @param {Object}   media    `wp.media`.
 * @return {() => void} Removes the bridge.
 */
export function installMediaBridge( editor, document, media ) {
	let mode = 'markdown';

	const onChange = ( event ) => {
		if ( event.target.matches?.( '.githuber_image_insert' ) ) {
			mode = event.target.value === 'html' ? 'html' : 'markdown';
		}
	};

	document.addEventListener( 'change', onChange );

	const original = media.editor.insert;

	media.editor.insert = ( html ) => {
		const insertion = mediaInsertion( String( html ), mode );

		if ( ! insertion ) {
			return;
		}

		editor.replaceSelection( insertion.text );

		if ( insertion.image ) {
			mode = 'markdown';
		}
	};

	return () => {
		document.removeEventListener( 'change', onChange );
		media.editor.insert = original;
	};
}
