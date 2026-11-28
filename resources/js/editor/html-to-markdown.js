/**
 * The "HTML to Markdown" meta box (docs/architecture.md 5.5): converts the
 * editor's text on the server and puts the Markdown in the editor; nothing
 * is stored until the post is saved.
 */

/**
 * Whether the radio button of a group that is checked says "yes".
 *
 * @param {Document} document Document.
 * @param {string}   name     Radio group.
 * @return {boolean} Value.
 */
export function radioIsYes( document, name ) {
	const checked = document.querySelector( `input[name="${ name }"]:checked` );

	return !! checked && checked.value === 'yes';
}

/**
 * Wire the Convert button.
 *
 * @param {Document}                                                                  document        Document.
 * @param {Object}                                                                    editor          Editor API.
 * @param {Object}                                                                    options         Options.
 * @param {(html: string, stripTags: boolean, hardBreak: boolean) => Promise<string>} options.convert Server call.
 * @param {(error: unknown) => void}                                                  options.onError Status line.
 * @return {boolean} Whether the button exists.
 */
export function installHtmlToMarkdown(
	document,
	editor,
	{ convert, onError }
) {
	const button = document.getElementById( 'btn-html2markdown' );

	if ( ! button ) {
		return false;
	}

	button.addEventListener( 'click', () => {
		// Read the choices at click time; the legacy script read them once.
		const stripTags = radioIsYes( document, 'h2m_strip_tags' );
		const hardBreak = radioIsYes( document, 'h2m_line_break' );

		button.disabled = true;

		convert( editor.getValue(), stripTags, hardBreak )
			.then( ( markdown ) => editor.setValue( markdown ), onError )
			.finally( () => {
				button.disabled = false;
			} );
	} );

	return true;
}

/**
 * Whether the editor opened HTML that is worth converting: a post without
 * the Markdown flag whose content starts with an HTML tag.
 *
 * @param {string}  content     Content the editor opened with.
 * @param {boolean} hasMarkdown Whether the post has the Markdown flag.
 * @return {boolean} Whether to offer the conversion.
 */
export function looksLikeHtml( content, hasMarkdown ) {
	return ! hasMarkdown && /^\s*<[a-z!]/i.test( content );
}

/**
 * The "Convert to Markdown" notice above the editor (docs/architecture.md
 * 5.5). Its button converts as the meta box does, with the meta box's
 * choices when the box is on the screen and its defaults ("Yes") when it is
 * not; the notice goes once the editor holds the Markdown.
 *
 * @param {Document}                                                                  document        Document.
 * @param {Object}                                                                    editor          Editor API.
 * @param {Element}                                                                   before          Element the notice goes before.
 * @param {Object}                                                                    options         Options.
 * @param {(html: string, stripTags: boolean, hardBreak: boolean) => Promise<string>} options.convert Server call.
 * @param {(error: unknown) => void}                                                  options.onError Status line.
 * @param {{message: string, button: string}}                                         options.text    Translated text.
 * @return {HTMLElement} The notice.
 */
export function installConvertNotice(
	document,
	editor,
	before,
	{ convert, onError, text }
) {
	const notice = document.createElement( 'div' );
	const message = document.createElement( 'p' );
	const button = document.createElement( 'button' );

	notice.className = 'notice notice-info inline githuber-md-convert-notice';
	message.textContent = text.message + ' ';
	button.type = 'button';
	button.className = 'button button-secondary';
	button.textContent = text.button;
	message.append( button );
	notice.append( message );
	before.before( notice );

	const choice = ( name ) =>
		document.querySelector( `input[name="${ name }"]` )
			? radioIsYes( document, name )
			: true;

	button.addEventListener( 'click', () => {
		button.disabled = true;

		convert(
			editor.getValue(),
			choice( 'h2m_strip_tags' ),
			choice( 'h2m_line_break' )
		)
			.then( ( markdown ) => {
				editor.setValue( markdown );
				notice.remove();
			}, onError )
			.finally( () => {
				button.disabled = false;
			} );
	} );

	return notice;
}
