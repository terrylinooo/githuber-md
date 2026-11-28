/**
 * Editing commands of the toolbar and the keymap (docs/architecture.md 7.4).
 *
 * Every command has CodeMirror's command signature: it takes the view (or
 * anything with `state` and `dispatch`), changes the document and returns
 * true.
 */
import { EditorSelection } from '@codemirror/state';

/**
 * How many times `mark` repeats right before `pos`.
 *
 * @param {string} text Document text.
 * @param {number} pos  Position.
 * @param {string} char Character.
 * @return {number} Count.
 */
function runBefore( text, pos, char ) {
	let count = 0;

	while ( pos - count - 1 >= 0 && text[ pos - count - 1 ] === char ) {
		count++;
	}

	return count;
}

/**
 * How many times `char` repeats right after `pos`.
 *
 * @param {string} text Document text.
 * @param {number} pos  Position.
 * @param {string} char Character.
 * @return {number} Count.
 */
function runAfter( text, pos, char ) {
	let count = 0;

	while ( pos + count < text.length && text[ pos + count ] === char ) {
		count++;
	}

	return count;
}

/**
 * Whether a run of marker characters holds the marker: `**` for bold
 * (two or more), `*` for italic only an odd run, so `**bold**` is not
 * italic but `***both***` is.
 *
 * @param {number} count  Run length.
 * @param {string} marker Marker.
 * @return {boolean} Whether the marker is there.
 */
function holds( count, marker ) {
	if ( marker.length > 1 ) {
		return count >= marker.length;
	}

	return count % 2 === 1;
}

/**
 * Wrap each selection in a marker, or remove the marker when the
 * selection is already wrapped (inside or right outside the selection).
 * An empty selection gets an empty pair with the cursor in the middle.
 *
 * @param {string} marker Marker such as `**`.
 * @return {(view: Object) => boolean} Command.
 */
export function toggleWrap( marker ) {
	const char = marker[ 0 ];

	const size = marker.length;

	return ( view ) => {
		const { state } = view;
		const text = state.doc.toString();

		const spec = state.changeByRange( ( range ) => {
			// The marker is right outside the selection: remove it.
			if (
				holds( runBefore( text, range.from, char ), marker ) &&
				holds( runAfter( text, range.to, char ), marker )
			) {
				return {
					changes: [
						{ from: range.from - size, to: range.from },
						{ from: range.to, to: range.to + size },
					],
					range: EditorSelection.range(
						range.from - size,
						range.to - size
					),
				};
			}

			const selected = text.slice( range.from, range.to );

			// The selection includes the marker: remove it.
			if (
				selected.length >= 2 * size &&
				selected.startsWith( marker ) &&
				selected.endsWith( marker ) &&
				holds( runAfter( selected, 0, char ), marker ) &&
				holds( runBefore( selected, selected.length, char ), marker )
			) {
				const inner = selected.slice( size, selected.length - size );

				return {
					changes: { from: range.from, to: range.to, insert: inner },
					range: EditorSelection.range(
						range.from,
						range.from + inner.length
					),
				};
			}

			return {
				changes: [
					{ from: range.from, insert: marker },
					{ from: range.to, insert: marker },
				],
				range: EditorSelection.range(
					range.from + size,
					range.to + size
				),
			};
		} );

		view.dispatch( state.update( spec, { userEvent: 'input' } ) );
		return true;
	};
}

/**
 * Line numbers touched by the selections, each once, in order.
 *
 * @param {Object} state Editor state.
 * @return {number[]} Line numbers.
 */
function selectedLines( state ) {
	const lines = new Set();

	for ( const range of state.selection.ranges ) {
		const first = state.doc.lineAt( range.from ).number;
		let last = state.doc.lineAt( range.to ).number;

		// A selection that ends at the start of a line does not include it.
		if ( last > first && range.to === state.doc.line( last ).from ) {
			last--;
		}

		for ( let number = first; number <= last; number++ ) {
			lines.add( number );
		}
	}

	return [ ...lines ].sort( ( a, b ) => a - b );
}

/**
 * Toggle a prefix on every selected line: remove it when every line has
 * it, else add it where it is missing.
 *
 * @param {RegExp}                    pattern Matches the prefix at the start of a line.
 * @param {(index: number) => string} prefix  Prefix for the n-th selected line.
 * @return {(view: Object) => boolean} Command.
 */
function toggleLinePrefix( pattern, prefix ) {
	return ( view ) => {
		const { state } = view;
		const lines = selectedLines( state ).map( ( number ) =>
			state.doc.line( number )
		);
		const all = lines.every( ( line ) => pattern.test( line.text ) );
		const changes = [];

		lines.forEach( ( line, index ) => {
			const match = line.text.match( pattern );

			if ( all ) {
				changes.push( {
					from: line.from,
					to: line.from + match[ 0 ].length,
				} );
			} else if ( ! match ) {
				changes.push( { from: line.from, insert: prefix( index ) } );
			}
		} );

		view.dispatch( { changes, userEvent: 'input' } );
		return true;
	};
}

export const toggleQuote = toggleLinePrefix( /^> ?/, () => '> ' );
export const toggleBulletList = toggleLinePrefix( /^[-*+] /, () => '- ' );
export const toggleNumberedList = toggleLinePrefix(
	/^\d+\. /,
	( index ) => `${ index + 1 }. `
);

/**
 * Set the heading level of the selected lines; the same level again
 * removes it.
 *
 * @param {number} level 1 to 6.
 * @return {(view: Object) => boolean} Command.
 */
export function setHeading( level ) {
	const marks = '#'.repeat( level ) + ' ';

	return ( view ) => {
		const { state } = view;
		const changes = selectedLines( state ).map( ( number ) => {
			const line = state.doc.line( number );
			const match = line.text.match( /^#{1,6}\s+/ );
			const current = match ? match[ 0 ] : '';
			const same = match && match[ 0 ].trim().length === level;

			return {
				from: line.from,
				to: line.from + current.length,
				insert: same ? '' : marks,
			};
		} );

		view.dispatch( { changes, userEvent: 'input' } );
		return true;
	};
}

/**
 * Insert text in place of the main selection, cursor after it.
 *
 * @param {string} text Text.
 * @return {(view: Object) => boolean} Command.
 */
export function insertText( text ) {
	return ( view ) => {
		view.dispatch(
			view.state.update( view.state.replaceSelection( text ), {
				userEvent: 'input',
			} )
		);
		return true;
	};
}

export const insertRule = insertText( '\n---\n' );
export const insertMore = insertText( '\n<!--more-->\n' );
// WordPress splits a post into pages at this tag (wp_link_pages()).
export const insertPageBreak = insertText( '\n<!--nextpage-->\n' );
export const insertTable = insertText(
	'\n| Column | Column |\n| ------ | ------ |\n|        |        |\n|        |        |\n'
);

/**
 * `[selection](url)` with the cursor between the parentheses.
 *
 * @param {Object} view Editor view.
 * @return {boolean} True.
 */
export function insertLink( view ) {
	const { state } = view;

	view.dispatch(
		state.update(
			state.changeByRange( ( range ) => {
				const text = state.sliceDoc( range.from, range.to );
				const insert = `[${ text }]()`;

				return {
					changes: { from: range.from, to: range.to, insert },
					range: EditorSelection.cursor(
						range.from + insert.length - 1
					),
				};
			} ),
			{ userEvent: 'input' }
		)
	);
	return true;
}

/**
 * A fenced code block around the selection, cursor after the opening
 * fence (where the language goes).
 *
 * @param {Object} view Editor view.
 * @return {boolean} True.
 */
export function insertCodeBlock( view ) {
	const { state } = view;

	view.dispatch(
		state.update(
			state.changeByRange( ( range ) => {
				const text = state.sliceDoc( range.from, range.to );
				const insert = '```\n' + text + '\n```';

				return {
					changes: { from: range.from, to: range.to, insert },
					range: EditorSelection.cursor( range.from + 3 ),
				};
			} ),
			{ userEvent: 'input' }
		)
	);
	return true;
}

export const toggleBold = toggleWrap( '**' );
export const toggleItalic = toggleWrap( '*' );
export const toggleStrike = toggleWrap( '~~' );
export const toggleInlineCode = toggleWrap( '`' );
