/**
 * Markdown editor entry (docs/architecture.md 7): CodeMirror 6 in place of
 * core's `#content` textarea, a server-rendered preview, and the meta box
 * tools. The configuration comes from `window.githuberMdEditorConfig`.
 */
import '../../css/editor.css';
import '../../css/preview.css';

import { run } from '../features/index.js';
import {
	errorMessage,
	htmlToMarkdown,
	renderPreview,
	setMarkdownEnabled,
	uploadImage,
} from './api.js';
import { createEditor } from './create-editor.js';
import {
	installConvertNotice,
	installHtmlToMarkdown,
	looksLikeHtml,
} from './html-to-markdown.js';
import { __, sprintf } from './i18n.js';
import { uploadHandlers } from './image-upload.js';
import { ownKeymap, savePost } from './keymap.js';
import { buildLayout, layoutControls } from './layout.js';
import { installMarkdownSwitch } from './markdown-switch.js';
import { installMediaBridge } from './media-insert.js';
import { createPreview } from './preview.js';
import { createRenderCache } from './render-cache.js';
import { installScrollSync } from './scroll-sync.js';
import { installSendToEditor, textareaBridge } from './textarea-bridge.js';
import { buildToolbar } from './toolbar.js';

const config = window.githuberMdEditorConfig;

/**
 * Show a message in the status line and announce it.
 *
 * @param {Element|null} status  Status line.
 * @param {string}       message Message.
 */
function report( status, message ) {
	if ( status ) {
		status.textContent = message;
	}
	window.wp?.a11y?.speak?.( message, 'assertive' );
}

/**
 * Open the post again without the "leave site?" question of the edit
 * screen; the author already confirmed. On post-new.php a reload would
 * start another new post, so the post's own edit screen is opened.
 */
function reload() {
	window.jQuery?.( window ).off( 'beforeunload.edit-post' );

	if ( window.location.pathname.endsWith( '/post-new.php' ) ) {
		window.location.assign(
			`post.php?post=${ encodeURIComponent( config.postId ) }&action=edit`
		);
		return;
	}

	window.location.reload();
}

/**
 * Start the editor on the edit screen.
 *
 * @param {HTMLTextAreaElement} textarea Core's `#content`.
 * @return {Object} Editor API.
 */
function start( textarea ) {
	const settings = config.editor || {};
	const layout = buildLayout( textarea, {
		mode: settings.livePreview ? 'split' : 'edit',
		theme: settings.theme,
	} );
	const initial = textarea.value;
	let api = null;
	let preview = null;
	let sync = null;
	let toolbar = null;

	const controls = layoutControls( layout, ( mode ) => {
		toolbar?.update();
		if ( mode !== 'edit' && api ) {
			preview.now( api.getValue() );
		}
		api?.view.requestMeasure();
	} );

	const openMedia = () => window.wp?.media?.editor?.open( 'content' );
	const bridge = textareaBridge( textarea, ( callback ) =>
		window.requestAnimationFrame( callback )
	);

	const handlers = config.imageUpload
		? uploadHandlers( {
				upload: ( file ) => uploadImage( config, file ),
				onError: ( name, error ) =>
					report(
						layout.status,
						sprintf(
							/* translators: 1: file name, 2: error message */
							__(
								'Could not upload %1$s: %2$s',
								'wp-githuber-md'
							),
							name,
							errorMessage(
								error,
								__(
									'Error while uploading file.',
									'wp-githuber-md'
								)
							)
						)
					),
			} )
		: null;

	api = createEditor( {
		parent: layout.editorPane,
		doc: textarea.value,
		settings,
		keys: ownKeymap( {
			toggleSplit: controls.toggleSplit,
			togglePreview: controls.togglePreview,
			toggleFullscreen: controls.toggleFullscreen,
			leaveFullscreen: controls.leaveFullscreen,
			openMedia,
			save: () => savePost( document ),
		} ),
		onUpdate: ( update ) => {
			bridge( update );
			if ( update.docChanged && controls.showsPreview() ) {
				preview.schedule( update.state.doc.toString() );
			}
		},
		domHandlers: handlers,
	} );

	preview = createPreview( {
		pane: layout.previewPane,
		render: ( text, signal ) => renderPreview( config, text, signal ),
		draw: ( pane ) =>
			run( pane, {
				features: config.features || {},
				text: config.text || {},
			} ),
		onError: ( error ) =>
			report(
				layout.status,
				errorMessage(
					error,
					__( 'The preview could not be updated.', 'wp-githuber-md' )
				)
			),
		onRendered: () => sync?.refresh(),
		cache: createRenderCache( config.features || {} ),
	} );

	if ( settings.syncScrolling ) {
		sync = installScrollSync(
			api.view,
			layout.previewPane,
			() => controls.mode() === 'split'
		);
	}

	Object.assign( api, {
		setMode: controls.setMode,
		toggleFullscreen: controls.toggleFullscreen,
	} );

	toolbar = buildToolbar( layout.toolbar, {
		view: api.view,
		layout: controls,
		openMedia,
	} );

	installSendToEditor( window, api );

	if ( window.wp?.media?.editor ) {
		installMediaBridge( api, document, window.wp.media );
	}

	const conversion = {
		convert: ( html, stripTags, hardBreak ) =>
			htmlToMarkdown( config, html, stripTags, hardBreak ),
		onError: ( error ) =>
			report(
				layout.status,
				errorMessage(
					error,
					__( 'The HTML could not be converted.', 'wp-githuber-md' )
				)
			),
	};

	if ( config.htmlToMarkdown ) {
		installHtmlToMarkdown( document, api, conversion );
	}

	// The "Convert to Markdown" notice (5.5).
	if (
		config.htmlToMarkdown &&
		looksLikeHtml( initial, config.hasMarkdown )
	) {
		installConvertNotice( document, api, layout.root, {
			...conversion,
			text: {
				message: __(
					'This post is written in HTML. The Markdown editor shows it as it is.',
					'wp-githuber-md'
				),
				button: __( 'Convert to Markdown', 'wp-githuber-md' ),
			},
		} );
	}

	if ( controls.showsPreview() ) {
		preview.now( api.getValue() );
	}

	api.isDirty = () => api.getValue() !== initial;

	return api;
}

if ( config ) {
	window.githuberMd = window.githuberMd || {};

	const textarea = document.getElementById( 'content' );
	const editor = config.editorActive && textarea ? start( textarea ) : null;

	if ( editor ) {
		window.githuberMd.editor = editor;
	}

	if ( config.markdownSwitch ) {
		installMarkdownSwitch( document, {
			save: ( enabled ) => setMarkdownEnabled( config, enabled ),
			isDirty: () => !! editor && editor.isDirty(),
			// eslint-disable-next-line no-alert
			confirm: ( question ) => window.confirm( question ),
			reload,
			onError: ( error ) =>
				// eslint-disable-next-line no-alert
				window.alert(
					errorMessage(
						error,
						__(
							'The setting could not be saved.',
							'wp-githuber-md'
						)
					)
				),
			// Decision A1: a save from the rich editor drops the Markdown.
			question: __(
				'Switching the editor reloads the page. Unsaved changes will be lost. Once the post is saved from the rich editor, its HTML replaces the Markdown source; earlier revisions keep it. Continue?',
				'wp-githuber-md'
			),
		} );
	}
}
