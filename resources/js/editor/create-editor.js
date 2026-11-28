/**
 * The CodeMirror 6 view and its extensions (docs/architecture.md 7.3).
 */
import { Compartment, EditorState } from '@codemirror/state';
import {
	EditorView,
	drawSelection,
	dropCursor,
	highlightActiveLineGutter,
	keymap,
	lineNumbers,
	placeholder,
} from '@codemirror/view';
import {
	defaultKeymap,
	history,
	historyKeymap,
	indentWithTab,
} from '@codemirror/commands';
import { bracketMatching, indentOnInput } from '@codemirror/language';
import { markdown, markdownLanguage } from '@codemirror/lang-markdown';
import { languages } from '@codemirror/language-data';
import { highlightSelectionMatches, searchKeymap } from '@codemirror/search';
import { closeBrackets, closeBracketsKeymap } from '@codemirror/autocomplete';

import { themeExtensions } from './theme.js';
import { __ } from './i18n.js';

/**
 * Create the editor view.
 *
 * @param {Object}                   options             Options.
 * @param {Element}                  options.parent      Where the view goes.
 * @param {string}                   options.doc         Start text.
 * @param {Object}                   options.settings    `editor` part of the configuration.
 * @param {Array}                    options.keys        Own key bindings, before the defaults.
 * @param {(update: Object) => void} options.onUpdate    EditorView update listener.
 * @param {Object}                   options.domHandlers DOM event handlers (paste, drop), or null.
 * @return {Object} Editor API without the layout functions.
 */
export function createEditor( {
	parent,
	doc,
	settings,
	keys,
	onUpdate,
	domHandlers,
} ) {
	const theme = new Compartment();
	const gutter = new Compartment();

	const extensions = [
		history(),
		drawSelection(),
		dropCursor(),
		indentOnInput(),
		bracketMatching(),
		closeBrackets(),
		EditorView.lineWrapping,
		EditorState.tabSize.of( 4 ),
		placeholder( __( 'Happy Markdowning!', 'wp-githuber-md' ) ),
		markdown( { base: markdownLanguage, codeLanguages: languages } ),
		theme.of( themeExtensions( settings.theme ) ),
		gutter.of(
			settings.lineNumbers
				? [ lineNumbers(), highlightActiveLineGutter() ]
				: []
		),
		EditorView.contentAttributes.of( {
			spellcheck: settings.spellCheck ? 'true' : 'false',
			autocapitalize: 'sentences',
		} ),
		keymap.of( [
			...keys,
			...closeBracketsKeymap,
			...defaultKeymap,
			...historyKeymap,
			...searchKeymap,
			indentWithTab,
		] ),
		EditorView.updateListener.of( onUpdate ),
	];

	if ( settings.matchHighlight ) {
		extensions.push( highlightSelectionMatches() );
	}

	if ( domHandlers ) {
		extensions.push( EditorView.domEventHandlers( domHandlers ) );
	}

	const view = new EditorView( {
		parent,
		state: EditorState.create( { doc, extensions } ),
	} );

	return {
		view,
		getValue: () => view.state.doc.toString(),
		setValue: ( text ) =>
			view.dispatch( {
				changes: {
					from: 0,
					to: view.state.doc.length,
					insert: String( text ),
				},
			} ),
		replaceSelection: ( text ) =>
			view.dispatch(
				view.state.update(
					view.state.replaceSelection( String( text ) ),
					{
						scrollIntoView: true,
						userEvent: 'input',
					}
				)
			),
		focus: () => view.focus(),
	};
}
