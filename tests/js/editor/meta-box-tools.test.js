/**
 * The HTML to Markdown and per-post switch meta boxes
 * (docs/architecture.md 5.5).
 */
import { beforeEach, describe, expect, it, vi } from 'vitest';

import { installHtmlToMarkdown } from '../../../resources/js/editor/html-to-markdown.js';
import { installMarkdownSwitch } from '../../../resources/js/editor/markdown-switch.js';

const flush = () => new Promise( ( resolve ) => setTimeout( resolve, 0 ) );

describe( 'installHtmlToMarkdown', () => {
	beforeEach( () => {
		document.body.innerHTML = `
			<input type="radio" name="h2m_strip_tags" value="yes" checked>
			<input type="radio" name="h2m_strip_tags" value="no">
			<input type="radio" name="h2m_line_break" value="yes" checked>
			<input type="radio" name="h2m_line_break" value="no">
			<button id="btn-html2markdown" type="button">Convert</button>`;
	} );

	it( 'sends both radio values as they are at each click', async () => {
		const editor = { getValue: () => '<b>x</b>', setValue: vi.fn() };
		const convert = vi.fn( () => Promise.resolve( '**x**' ) );

		expect(
			installHtmlToMarkdown( document, editor, {
				convert,
				onError: vi.fn(),
			} )
		).toBe( true );

		const button = document.getElementById( 'btn-html2markdown' );

		button.click();
		await flush();
		document.querySelector(
			'input[name="h2m_strip_tags"][value="no"]'
		).checked = true;
		button.click();
		await flush();
		document.querySelector(
			'input[name="h2m_line_break"][value="no"]'
		).checked = true;
		button.click();
		await flush();

		expect( convert.mock.calls ).toEqual( [
			[ '<b>x</b>', true, true ],
			[ '<b>x</b>', false, true ],
			[ '<b>x</b>', false, false ],
		] );
		expect( editor.setValue ).toHaveBeenCalledWith( '**x**' );
		expect( button.disabled ).toBe( false );
	} );

	it( 'reports a failure and keeps the text', async () => {
		const editor = { getValue: () => 'x', setValue: vi.fn() };
		const onError = vi.fn();
		const error = { message: 'nope' };

		installHtmlToMarkdown( document, editor, {
			convert: () => Promise.reject( error ),
			onError,
		} );
		document.getElementById( 'btn-html2markdown' ).click();
		await flush();

		expect( onError ).toHaveBeenCalledWith( error );
		expect( editor.setValue ).not.toHaveBeenCalled();
	} );

	it( 'does nothing without the meta box', () => {
		document.body.innerHTML = '';
		expect(
			installHtmlToMarkdown(
				document,
				{},
				{ convert: vi.fn(), onError: vi.fn() }
			)
		).toBe( false );
	} );
} );

describe( 'installMarkdownSwitch', () => {
	beforeEach( () => {
		document.body.innerHTML =
			'<input type="checkbox" id="markdown-switch" checked>';
	} );

	const options = ( overrides ) => ( {
		save: vi.fn( () => Promise.resolve() ),
		isDirty: () => false,
		confirm: vi.fn( () => true ),
		reload: vi.fn(),
		onError: vi.fn(),
		question: 'Sure?',
		...overrides,
	} );

	const toggle = () => {
		const input = document.getElementById( 'markdown-switch' );

		input.checked = ! input.checked;
		input.dispatchEvent( new window.Event( 'change' ) );
		return input;
	};

	it( 'stores the choice, then reloads', async () => {
		const settings = options();

		installMarkdownSwitch( document, settings );
		toggle();
		await flush();

		expect( settings.save ).toHaveBeenCalledWith( false );
		expect( settings.confirm ).not.toHaveBeenCalled();
		expect( settings.reload ).toHaveBeenCalledTimes( 1 );
	} );

	it( 'asks first when the editor has unsaved changes', async () => {
		const settings = options( {
			isDirty: () => true,
			confirm: vi.fn( () => false ),
		} );

		installMarkdownSwitch( document, settings );
		const input = toggle();
		await flush();

		expect( settings.confirm ).toHaveBeenCalledWith( 'Sure?' );
		expect( settings.save ).not.toHaveBeenCalled();
		expect( input.checked ).toBe( true );
	} );

	it( 'puts the switch back when saving fails', async () => {
		const error = { message: 'off' };
		const settings = options( { save: () => Promise.reject( error ) } );

		installMarkdownSwitch( document, settings );
		const input = toggle();
		await flush();

		expect( input.checked ).toBe( true );
		expect( input.disabled ).toBe( false );
		expect( settings.onError ).toHaveBeenCalledWith( error );
		expect( settings.reload ).not.toHaveBeenCalled();
	} );
} );
