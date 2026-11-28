/**
 * Textarea bridge (docs/architecture.md 7.5).
 */
import { describe, expect, it, vi } from 'vitest';
import { EditorState } from '@codemirror/state';

import {
	installSendToEditor,
	textareaBridge,
} from '../../../resources/js/editor/textarea-bridge.js';

const update = ( text, docChanged = true ) => ( {
	docChanged,
	state: EditorState.create( { doc: text } ),
} );

describe( 'textareaBridge', () => {
	it( 'copies the text at once and fires one input event per frame', () => {
		document.body.innerHTML = '<textarea id="content"></textarea>';
		const textarea = document.getElementById( 'content' );
		const frames = [];
		const inputs = vi.fn();

		textarea.addEventListener( 'input', inputs );

		const bridge = textareaBridge( textarea, ( callback ) =>
			frames.push( callback )
		);

		bridge( update( 'a' ) );
		expect( textarea.value ).toBe( 'a' );
		bridge( update( 'ab' ) );
		expect( textarea.value ).toBe( 'ab' );

		expect( frames ).toHaveLength( 1 );
		expect( inputs ).not.toHaveBeenCalled();

		frames.shift()();
		expect( inputs ).toHaveBeenCalledTimes( 1 );
		expect( inputs.mock.calls[ 0 ][ 0 ].bubbles ).toBe( true );

		bridge( update( 'abc' ) );
		expect( frames ).toHaveLength( 1 );
		frames.shift()();
		expect( inputs ).toHaveBeenCalledTimes( 2 );
	} );

	it( 'ignores updates that do not change the text', () => {
		document.body.innerHTML = '<textarea id="content">kept</textarea>';
		const textarea = document.getElementById( 'content' );
		const schedule = vi.fn();

		textareaBridge( textarea, schedule )( update( 'other', false ) );

		expect( textarea.value ).toBe( 'kept' );
		expect( schedule ).not.toHaveBeenCalled();
	} );

	it( 'keeps line feeds; the browser turns them into CRLF on submit', () => {
		document.body.innerHTML = '<textarea id="content"></textarea>';
		const textarea = document.getElementById( 'content' );

		textareaBridge( textarea, () => {} )( update( 'a\nb' ) );
		expect( textarea.value ).toBe( 'a\nb' );
	} );
} );

describe( 'installSendToEditor', () => {
	it( 'routes send_to_editor to the editor and restores it', () => {
		const previous = vi.fn();
		const win = { send_to_editor: previous };
		const editor = { replaceSelection: vi.fn() };

		const restore = installSendToEditor( win, editor );

		win.send_to_editor( '<b>x</b>' );
		expect( editor.replaceSelection ).toHaveBeenCalledWith( '<b>x</b>' );

		restore();
		expect( win.send_to_editor ).toBe( previous );
	} );
} );
