/**
 * The editor's DOM (docs/architecture.md 7.2): wrapper, toolbar, panes,
 * status line; modes and fullscreen.
 */

export const MODES = [ 'edit', 'split', 'preview' ];

/**
 * Build the wrapper in front of core's textarea and hide the textarea
 * (it is still submitted).
 *
 * @param {HTMLTextAreaElement} textarea      Core's `#content`.
 * @param {Object}              options       Options.
 * @param {string}              options.mode  Start mode.
 * @param {string}              options.theme `light` or `dark`.
 * @return {Object} Elements: root, toolbar, editorPane, previewPane, status.
 */
export function buildLayout( textarea, { mode, theme } ) {
	const document = textarea.ownerDocument;
	const element = ( tag, className, attributes = {} ) => {
		const node = document.createElement( tag );

		node.className = className;
		for ( const [ name, value ] of Object.entries( attributes ) ) {
			node.setAttribute( name, value );
		}
		return node;
	};

	const root = element( 'div', 'githuber-md-editor', {
		'data-mode': MODES.includes( mode ) ? mode : 'split',
		'data-theme': theme === 'dark' ? 'dark' : 'light',
	} );
	const toolbar = element( 'div', 'githuber-md-toolbar', {
		role: 'toolbar',
	} );
	const panes = element( 'div', 'githuber-md-panes' );
	const editorPane = element( 'div', 'githuber-md-pane-editor' );
	const previewPane = element(
		'div',
		'githuber-md-pane-preview githuber-md-preview',
		{ 'aria-live': 'polite', 'aria-busy': 'false' }
	);
	const status = element( 'div', 'githuber-md-status', {
		role: 'status',
	} );

	panes.append( editorPane, previewPane );
	root.append( toolbar, panes, status );
	textarea.before( root );
	textarea.classList.add( 'githuber-md-source' );
	textarea.setAttribute( 'aria-hidden', 'true' );
	textarea.tabIndex = -1;

	return { root, toolbar, editorPane, previewPane, status };
}

/**
 * Modes and fullscreen of a layout.
 *
 * @param {Object}                 layout   From buildLayout().
 * @param {(mode: string) => void} onChange Called after the mode changed.
 * @return {Object} Controls.
 */
export function layoutControls( layout, onChange ) {
	const { root } = layout;
	const body = root.ownerDocument.body;
	let beforePreview =
		root.dataset.mode === 'preview' ? 'split' : root.dataset.mode;

	const setMode = ( mode ) => {
		if ( ! MODES.includes( mode ) ) {
			return;
		}
		if ( mode !== 'preview' ) {
			beforePreview = mode;
		}
		root.dataset.mode = mode;
		onChange( mode );
	};

	const isFullscreen = () => root.classList.contains( 'is-fullscreen' );

	const toggleFullscreen = () => {
		const on = ! isFullscreen();

		root.classList.toggle( 'is-fullscreen', on );
		body.classList.toggle( 'githuber-md-fullscreen', on );
		onChange( root.dataset.mode );
	};

	// Esc anywhere in the editor leaves fullscreen and gives the focus back
	// to the fullscreen button, so keyboard users land where they started.
	root.addEventListener(
		'keydown',
		( event ) => {
			if ( event.key !== 'Escape' || ! isFullscreen() ) {
				return;
			}

			event.preventDefault();
			event.stopPropagation();
			toggleFullscreen();
			root.querySelector( '.githuber-md-button-fullscreen' )?.focus();
		},
		true
	);

	return {
		mode: () => root.dataset.mode,
		setMode,
		showsPreview: () => root.dataset.mode !== 'edit',
		toggleSplit: () =>
			setMode( root.dataset.mode === 'split' ? 'edit' : 'split' ),
		togglePreview: () =>
			setMode(
				root.dataset.mode === 'preview' ? beforePreview : 'preview'
			),
		isFullscreen,
		toggleFullscreen,
		leaveFullscreen: () => {
			if ( ! isFullscreen() ) {
				return false;
			}
			toggleFullscreen();
			return true;
		},
	};
}
