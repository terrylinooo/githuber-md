/**
 * A stand-in for EditorView in unit tests: holds a state and applies what
 * a command dispatches, without a DOM.
 */
import { EditorSelection, EditorState, Transaction } from '@codemirror/state';

/**
 * A view with a document and a selection.
 *
 * `|` marks the cursor; `[` and `]` mark a selection. Without marks the
 * cursor is at the end.
 *
 * @param {string} marked Text with marks.
 * @return {{state: EditorState, dispatch: (spec: Object) => void, text: () => string, marked: () => string}} View.
 */
export function stubView( marked ) {
	let doc = marked;
	let selection;
	const open = doc.indexOf( '[' );

	if ( open >= 0 ) {
		const close = doc.indexOf( ']' );

		doc =
			doc.slice( 0, open ) +
			doc.slice( open + 1, close ) +
			doc.slice( close + 1 );
		selection = EditorSelection.single( open, close - 1 );
	} else if ( doc.includes( '|' ) ) {
		const at = doc.indexOf( '|' );

		doc = doc.replace( '|', '' );
		selection = EditorSelection.single( at );
	} else {
		selection = EditorSelection.single( doc.length );
	}

	const view = {
		state: EditorState.create( {
			doc,
			selection,
			extensions: EditorState.allowMultipleSelections.of( true ),
		} ),
		dispatch( spec ) {
			const transaction =
				spec instanceof Transaction ? spec : view.state.update( spec );

			view.state = transaction.state;
		},
		text: () => view.state.doc.toString(),
		/**
		 * The text with the main selection marked as stubView() reads it.
		 *
		 * @return {string} Marked text.
		 */
		marked() {
			const { from, to } = view.state.selection.main;
			const text = view.state.doc.toString();

			return from === to
				? text.slice( 0, from ) + '|' + text.slice( from )
				: text.slice( 0, from ) +
						'[' +
						text.slice( from, to ) +
						']' +
						text.slice( to );
		},
	};

	return view;
}
