/**
 * Shortcuts of the editor (docs/architecture.md 7.4).
 */
import {
	insertCodeBlock,
	insertLink,
	setHeading,
	toggleBold,
	toggleBulletList,
	toggleInlineCode,
	toggleItalic,
	toggleNumberedList,
	toggleQuote,
	toggleStrike,
} from './commands.js';

/**
 * Click the post's save button: "Save Draft" when there is one, else
 * "Publish" or "Update".
 *
 * @param {Document} document Document.
 * @return {boolean} Whether a button was found.
 */
export function savePost( document ) {
	const button =
		document.getElementById( 'save-post' ) ||
		document.getElementById( 'publish' );

	if ( ! button ) {
		return false;
	}

	button.click();
	return true;
}

/**
 * The plugin's own key bindings.
 *
 * @param {Object}        actions                  Layout actions.
 * @param {() => void}    actions.toggleSplit      F9.
 * @param {() => void}    actions.togglePreview    F10.
 * @param {() => void}    actions.toggleFullscreen F11.
 * @param {() => boolean} actions.leaveFullscreen  Esc; false when not in fullscreen.
 * @param {() => void}    actions.openMedia        Mod-Shift-i.
 * @param {() => void}    actions.save             Mod-s.
 * @return {Array<Object>} Key bindings.
 */
export function ownKeymap( actions ) {
	const run = ( action ) => () => {
		action();
		return true;
	};
	const headings = [ 1, 2, 3, 4, 5, 6 ].map( ( level ) => ( {
		key: `Mod-Alt-${ level }`,
		run: setHeading( level ),
		preventDefault: true,
	} ) );

	return [
		{ key: 'Mod-b', run: toggleBold, preventDefault: true },
		{ key: 'Mod-i', run: toggleItalic, preventDefault: true },
		{ key: 'Mod-Shift-s', run: toggleStrike, preventDefault: true },
		{ key: 'Mod-Shift-q', run: toggleQuote, preventDefault: true },
		...headings,
		{ key: 'Mod-Shift-u', run: toggleBulletList, preventDefault: true },
		{ key: 'Mod-Shift-o', run: toggleNumberedList, preventDefault: true },
		{ key: 'Mod-k', run: insertLink, preventDefault: true },
		{
			key: 'Mod-Shift-i',
			run: run( actions.openMedia ),
			preventDefault: true,
		},
		{ key: 'Mod-e', run: toggleInlineCode, preventDefault: true },
		{ key: 'Mod-Alt-c', run: insertCodeBlock, preventDefault: true },
		{ key: 'Mod-s', run: run( actions.save ), preventDefault: true },
		{ key: 'F9', run: run( actions.toggleSplit ), preventDefault: true },
		{ key: 'F10', run: run( actions.togglePreview ), preventDefault: true },
		{
			key: 'F11',
			run: run( actions.toggleFullscreen ),
			preventDefault: true,
		},
		{ key: 'Escape', run: () => actions.leaveFullscreen() },
	];
}

/**
 * Shortcut texts for the help popover and button titles.
 *
 * @type {Record<string, string>}
 */
export const SHORTCUTS = {
	undo: 'Mod-z',
	redo: 'Mod-Shift-z',
	bold: 'Mod-b',
	italic: 'Mod-i',
	strike: 'Mod-Shift-s',
	quote: 'Mod-Shift-q',
	heading: 'Mod-Alt-1 … 6',
	ul: 'Mod-Shift-u',
	ol: 'Mod-Shift-o',
	link: 'Mod-k',
	image: 'Mod-Shift-i',
	code: 'Mod-e',
	codeBlock: 'Mod-Alt-c',
	split: 'F9',
	preview: 'F10',
	fullscreen: 'F11',
	save: 'Mod-s',
	search: 'Mod-f',
};

/**
 * A shortcut as the platform writes it.
 *
 * @param {string}  shortcut Shortcut with `Mod`.
 * @param {boolean} mac      Whether the platform is a Mac.
 * @return {string} Readable shortcut.
 */
export function readableShortcut( shortcut, mac ) {
	return shortcut
		.replace( /Mod/g, mac ? '⌘' : 'Ctrl' )
		.replace( /Alt/g, mac ? '⌥' : 'Alt' )
		.replace( /-/g, '+' );
}
