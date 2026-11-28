/**
 * The "Convert to Markdown" notice (docs/architecture.md 5.5, P4b item 8).
 */
import { beforeEach, describe, expect, it, vi } from 'vitest';

import {
	installConvertNotice,
	looksLikeHtml,
} from '../../../resources/js/editor/html-to-markdown.js';

const flush = () => new Promise( ( resolve ) => setTimeout( resolve, 0 ) );

const TEXT = { message: 'This post is HTML.', button: 'Convert to Markdown' };

describe( 'looksLikeHtml', () => {
	it.each( [
		[ '<p>Hello</p>', false, true ],
		[ '\n  <!-- wp:paragraph -->\n<p>x</p>', false, true ],
		[ '<DIV>x</DIV>', false, true ],
		[ '<p>Hello</p>', true, false ],
		[ '# Title', false, false ],
		[ 'Text <b>bold</b>', false, false ],
		[ '', false, false ],
		[ '   ', false, false ],
		[ '< not a tag', false, false ],
	] )( '%j, flag %s: %s', ( content, hasMarkdown, expected ) => {
		expect( looksLikeHtml( content, hasMarkdown ) ).toBe( expected );
	} );
} );

describe( 'installConvertNotice', () => {
	let before;

	beforeEach( () => {
		document.body.innerHTML = '<div id="editor"></div>';
		before = document.getElementById( 'editor' );
	} );

	it( 'shows the notice before the editor', () => {
		const notice = installConvertNotice( document, {}, before, {
			convert: vi.fn(),
			onError: vi.fn(),
			text: TEXT,
		} );

		expect( notice.nextElementSibling ).toBe( before );
		expect( notice.classList.contains( 'notice' ) ).toBe( true );
		expect( notice.textContent ).toContain( 'This post is HTML.' );
		expect( notice.querySelector( 'button' ).textContent ).toBe(
			'Convert to Markdown'
		);
	} );

	it( 'converts with the meta box choices, then goes', async () => {
		document.body.insertAdjacentHTML(
			'beforeend',
			`<input type="radio" name="h2m_strip_tags" value="yes">
			<input type="radio" name="h2m_strip_tags" value="no" checked>
			<input type="radio" name="h2m_line_break" value="yes" checked>
			<input type="radio" name="h2m_line_break" value="no">`
		);
		const editor = { getValue: () => '<b>x</b>', setValue: vi.fn() };
		const convert = vi.fn( () => Promise.resolve( '**x**' ) );
		const notice = installConvertNotice( document, editor, before, {
			convert,
			onError: vi.fn(),
			text: TEXT,
		} );

		notice.querySelector( 'button' ).click();
		await flush();

		expect( convert ).toHaveBeenCalledWith( '<b>x</b>', false, true );
		expect( editor.setValue ).toHaveBeenCalledWith( '**x**' );
		expect( notice.isConnected ).toBe( false );
	} );

	it( 'uses the meta box defaults without the meta box', async () => {
		const convert = vi.fn( () => Promise.resolve( 'x' ) );
		const notice = installConvertNotice(
			document,
			{ getValue: () => '<p>x</p>', setValue: vi.fn() },
			before,
			{ convert, onError: vi.fn(), text: TEXT }
		);

		notice.querySelector( 'button' ).click();
		await flush();

		expect( convert ).toHaveBeenCalledWith( '<p>x</p>', true, true );
	} );

	it( 'keeps the notice and the text when the conversion fails', async () => {
		const error = { message: 'nope' };
		const onError = vi.fn();
		const editor = { getValue: () => '<p>x</p>', setValue: vi.fn() };
		const notice = installConvertNotice( document, editor, before, {
			convert: () => Promise.reject( error ),
			onError,
			text: TEXT,
		} );
		const button = notice.querySelector( 'button' );

		button.click();
		expect( button.disabled ).toBe( true );
		await flush();

		expect( onError ).toHaveBeenCalledWith( error );
		expect( editor.setValue ).not.toHaveBeenCalled();
		expect( notice.isConnected ).toBe( true );
		expect( button.disabled ).toBe( false );
	} );
} );
