/**
 * The toolbar (docs/architecture.md 7.4): buttons with a Dashicon, a label
 * and the shortcut in the title; arrow keys move between buttons.
 */
import { redo, undo } from '@codemirror/commands';

import { __ } from './i18n.js';
import {
	insertCodeBlock,
	insertLink,
	insertMore,
	insertRule,
	insertTable,
	setHeading,
	toggleBold,
	toggleBulletList,
	toggleInlineCode,
	toggleItalic,
	toggleNumberedList,
	toggleQuote,
	toggleStrike,
} from './commands.js';
import { SHORTCUTS, readableShortcut } from './keymap.js';
import mark from '../../../assets/images/icon.svg?raw';

/**
 * Toolbar items; `separator` groups them.
 *
 * @param {Object} actions Editor actions (view, layout, openMedia).
 * @return {Array<Object|string>} Items.
 */
function items( actions ) {
	const command = ( run ) => () => {
		run( actions.view );
		actions.view.focus();
	};

	return [
		{
			id: 'undo',
			icon: 'undo',
			label: __( 'Undo', 'wp-githuber-md' ),
			run: command( undo ),
		},
		{
			id: 'redo',
			icon: 'redo',
			label: __( 'Redo', 'wp-githuber-md' ),
			run: command( redo ),
		},
		'separator',
		{
			id: 'bold',
			icon: 'editor-bold',
			label: __( 'Bold', 'wp-githuber-md' ),
			run: command( toggleBold ),
		},
		{
			id: 'italic',
			icon: 'editor-italic',
			label: __( 'Italic', 'wp-githuber-md' ),
			run: command( toggleItalic ),
		},
		{
			id: 'strike',
			icon: 'editor-strikethrough',
			label: __( 'Strikethrough', 'wp-githuber-md' ),
			run: command( toggleStrike ),
		},
		{
			id: 'quote',
			icon: 'editor-quote',
			label: __( 'Quote', 'wp-githuber-md' ),
			run: command( toggleQuote ),
		},
		{
			id: 'heading',
			icon: 'heading',
			label: __( 'Heading', 'wp-githuber-md' ),
			menu: [ 1, 2, 3, 4, 5, 6 ].map( ( level ) => ( {
				id: `h${ level }`,
				label: `H${ level }`,
				run: command( setHeading( level ) ),
			} ) ),
		},
		'separator',
		{
			id: 'ul',
			icon: 'editor-ul',
			label: __( 'Bulleted list', 'wp-githuber-md' ),
			run: command( toggleBulletList ),
		},
		{
			id: 'ol',
			icon: 'editor-ol',
			label: __( 'Numbered list', 'wp-githuber-md' ),
			run: command( toggleNumberedList ),
		},
		{
			id: 'rule',
			icon: 'minus',
			label: __( 'Horizontal rule', 'wp-githuber-md' ),
			run: command( insertRule ),
		},
		'separator',
		{
			id: 'link',
			icon: 'admin-links',
			label: __( 'Link', 'wp-githuber-md' ),
			run: command( insertLink ),
		},
		{
			id: 'image',
			icon: 'format-image',
			label: __( 'Image', 'wp-githuber-md' ),
			run: actions.openMedia,
		},
		{
			id: 'code',
			icon: 'editor-code',
			label: __( 'Inline code', 'wp-githuber-md' ),
			run: command( toggleInlineCode ),
		},
		{
			id: 'codeBlock',
			icon: 'media-code',
			label: __( 'Code block', 'wp-githuber-md' ),
			run: command( insertCodeBlock ),
		},
		{
			id: 'table',
			icon: 'editor-table',
			label: __( 'Table', 'wp-githuber-md' ),
			run: command( insertTable ),
		},
		{
			id: 'more',
			icon: 'editor-insertmore',
			label: __( 'Read more', 'wp-githuber-md' ),
			run: command( insertMore ),
		},
		'separator',
		{
			id: 'edit',
			icon: 'edit',
			label: __( 'Edit only', 'wp-githuber-md' ),
			run: () => actions.layout.setMode( 'edit' ),
			mode: 'edit',
		},
		{
			id: 'split',
			icon: 'columns',
			label: __( 'Split', 'wp-githuber-md' ),
			run: () => actions.layout.setMode( 'split' ),
			mode: 'split',
		},
		{
			id: 'preview',
			icon: 'visibility',
			label: __( 'Preview only', 'wp-githuber-md' ),
			run: () => actions.layout.setMode( 'preview' ),
			mode: 'preview',
		},
		{
			id: 'fullscreen',
			icon: 'fullscreen-alt',
			label: __( 'Fullscreen', 'wp-githuber-md' ),
			run: actions.layout.toggleFullscreen,
		},
		{
			id: 'help',
			icon: 'editor-help',
			label: __( 'Keyboard shortcuts', 'wp-githuber-md' ),
			help: true,
		},
	];
}

/**
 * Lines of the help popover.
 *
 * @param {boolean} mac Whether the platform is a Mac.
 * @return {Array<[string, string]>} Label and shortcut.
 */
function helpRows( mac ) {
	const rows = [
		[ __( 'Undo', 'wp-githuber-md' ), SHORTCUTS.undo ],
		[ __( 'Redo', 'wp-githuber-md' ), SHORTCUTS.redo ],
		[ __( 'Bold', 'wp-githuber-md' ), SHORTCUTS.bold ],
		[ __( 'Italic', 'wp-githuber-md' ), SHORTCUTS.italic ],
		[ __( 'Strikethrough', 'wp-githuber-md' ), SHORTCUTS.strike ],
		[ __( 'Quote', 'wp-githuber-md' ), SHORTCUTS.quote ],
		[ __( 'Heading', 'wp-githuber-md' ), SHORTCUTS.heading ],
		[ __( 'Bulleted list', 'wp-githuber-md' ), SHORTCUTS.ul ],
		[ __( 'Numbered list', 'wp-githuber-md' ), SHORTCUTS.ol ],
		[ __( 'Link', 'wp-githuber-md' ), SHORTCUTS.link ],
		[ __( 'Image', 'wp-githuber-md' ), SHORTCUTS.image ],
		[ __( 'Inline code', 'wp-githuber-md' ), SHORTCUTS.code ],
		[ __( 'Code block', 'wp-githuber-md' ), SHORTCUTS.codeBlock ],
		[ __( 'Split', 'wp-githuber-md' ), SHORTCUTS.split ],
		[ __( 'Preview only', 'wp-githuber-md' ), SHORTCUTS.preview ],
		[ __( 'Fullscreen', 'wp-githuber-md' ), SHORTCUTS.fullscreen ],
		[ __( 'Save', 'wp-githuber-md' ), SHORTCUTS.save ],
		[ __( 'Search', 'wp-githuber-md' ), SHORTCUTS.search ],
	];

	return rows.map( ( [ label, keys ] ) => [
		label,
		readableShortcut( keys, mac ),
	] );
}

/**
 * Fill the toolbar.
 *
 * @param {Element} toolbar Toolbar element.
 * @param {Object}  actions Editor actions: view, layout, openMedia.
 * @return {{update: () => void}} Call update() after the mode changed.
 */
export function buildToolbar( toolbar, actions ) {
	const document = toolbar.ownerDocument;
	const mac = /Mac|iP(hone|ad|od)/.test(
		document.defaultView.navigator.platform || ''
	);
	const buttons = [];
	const modeButtons = [];
	let fullscreenButton = null;

	const button = ( item ) => {
		const element = document.createElement( 'button' );
		const shortcut = SHORTCUTS[ item.id ];

		element.type = 'button';
		element.className = `githuber-md-button githuber-md-button-${ item.id }`;
		element.setAttribute( 'aria-label', item.label );
		element.title = shortcut
			? `${ item.label } (${ readableShortcut( shortcut, mac ) })`
			: item.label;
		element.tabIndex = buttons.length ? -1 : 0;
		element.innerHTML = `<span class="dashicons dashicons-${ item.icon }" aria-hidden="true"></span>`;
		buttons.push( element );
		return element;
	};

	const popover = ( anchor, content ) => {
		const panel = document.createElement( 'div' );

		panel.className = 'githuber-md-popover';
		panel.hidden = true;
		panel.append( content );
		anchor.after( panel );
		anchor.setAttribute( 'aria-expanded', 'false' );

		const toggle = ( open = panel.hidden ) => {
			panel.hidden = ! open;
			anchor.setAttribute( 'aria-expanded', String( open ) );
		};

		anchor.addEventListener( 'click', () => toggle() );
		document.addEventListener( 'click', ( event ) => {
			if (
				! panel.hidden &&
				! panel.contains( event.target ) &&
				! anchor.contains( event.target )
			) {
				toggle( false );
			}
		} );

		return toggle;
	};

	for ( const item of items( actions ) ) {
		if ( item === 'separator' ) {
			const separator = document.createElement( 'span' );

			separator.className = 'githuber-md-separator';
			separator.setAttribute( 'role', 'separator' );
			toolbar.append( separator );
			continue;
		}

		const element = button( item );
		const group = document.createElement( 'span' );

		group.className = 'githuber-md-group';
		group.append( element );
		toolbar.append( group );

		if ( item.menu ) {
			const list = document.createElement( 'div' );

			list.className = 'githuber-md-menu';
			list.setAttribute( 'role', 'menu' );

			const toggle = popover( element, list );

			for ( const entry of item.menu ) {
				const option = document.createElement( 'button' );

				option.type = 'button';
				option.className = `githuber-md-menu-item githuber-md-button-${ entry.id }`;
				option.setAttribute( 'role', 'menuitem' );
				option.textContent = entry.label;
				option.addEventListener( 'click', () => {
					toggle( false );
					entry.run();
				} );
				list.append( option );
			}
		} else if ( item.help ) {
			const table = document.createElement( 'dl' );

			table.className = 'githuber-md-help';
			for ( const [ label, keys ] of helpRows( mac ) ) {
				const term = document.createElement( 'dt' );
				const definition = document.createElement( 'dd' );

				term.textContent = label;
				definition.textContent = keys;
				table.append( term, definition );
			}
			popover( element, table );
		} else {
			element.addEventListener( 'click', () => item.run() );
		}

		if ( item.mode ) {
			element.dataset.mode = item.mode;
			modeButtons.push( element );
		}
		if ( item.id === 'fullscreen' ) {
			fullscreenButton = element;
		}
	}

	// The plugin mark at the far end: says which editor this is.
	const brand = document.createElement( 'span' );

	brand.className = 'githuber-md-brand';
	brand.setAttribute( 'role', 'img' );
	brand.setAttribute( 'aria-label', 'Githuber MD' );
	brand.title = 'Githuber MD';
	brand.innerHTML = mark;
	toolbar.append( brand );

	// Roving tabindex: one stop in the tab order, arrows move inside.
	toolbar.addEventListener( 'keydown', ( event ) => {
		const index = buttons.indexOf( event.target );

		if ( index < 0 ) {
			return;
		}

		const moves = {
			ArrowRight: index + 1,
			ArrowLeft: index - 1,
			Home: 0,
			End: buttons.length - 1,
		};

		if ( ! ( event.key in moves ) ) {
			return;
		}

		event.preventDefault();

		const next =
			buttons[ ( moves[ event.key ] + buttons.length ) % buttons.length ];

		event.target.tabIndex = -1;
		next.tabIndex = 0;
		next.focus();
	} );

	const update = () => {
		const mode = actions.layout.mode();

		for ( const element of modeButtons ) {
			element.setAttribute(
				'aria-pressed',
				String( element.dataset.mode === mode )
			);
		}

		if ( fullscreenButton ) {
			const on = actions.layout.isFullscreen();

			fullscreenButton.setAttribute( 'aria-pressed', String( on ) );
			fullscreenButton.firstElementChild.className = `dashicons dashicons-${ on ? 'fullscreen-exit-alt' : 'fullscreen-alt' }`;
		}
	};

	update();

	return { update };
}
