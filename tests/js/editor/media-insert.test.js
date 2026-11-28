/**
 * Media modal insert of the new editor: the shared contract of
 * tests/js/fixtures/media-insert-cases.js and the mode handling of the
 * 1.x editor (docs/architecture.md 7.7).
 */
import { beforeEach, describe, expect, it, vi } from 'vitest';

import {
	htmlModeCases,
	markdownModeCases,
} from '../fixtures/media-insert-cases';
import {
	installMediaBridge,
	mediaHtmlToMarkdown,
} from '../../../resources/js/editor/media-insert.js';

describe( 'mediaHtmlToMarkdown', () => {
	it.each( markdownModeCases )( 'Markdown mode: $name', ( testCase ) => {
		expect( mediaHtmlToMarkdown( testCase.html, 'markdown' ) ).toBe(
			testCase.expected
		);
	} );

	it.each( htmlModeCases )( 'HTML mode: $name', ( testCase ) => {
		expect( mediaHtmlToMarkdown( testCase.html, 'html' ) ).toBe(
			testCase.expected
		);
	} );

	it( 'returns null for anything else', () => {
		expect( mediaHtmlToMarkdown( 'plain text', 'markdown' ) ).toBeNull();
		expect( mediaHtmlToMarkdown( '<p>x</p>', 'html' ) ).toBeNull();
	} );

	it( 'a shortcode stays as it is in HTML mode too', () => {
		expect( mediaHtmlToMarkdown( '[gallery ids="1"]', 'html' ) ).toBe(
			'[gallery ids="1"]'
		);
	} );
} );

describe( 'installMediaBridge', () => {
	let editor;
	let media;

	beforeEach( () => {
		document.body.innerHTML = `
			<select class="githuber_image_insert">
				<option value="markdown">Markdown</option>
				<option value="html">HTML</option>
			</select>`;
		editor = { replaceSelection: vi.fn() };
		media = { editor: { insert: vi.fn() } };
		installMediaBridge( editor, document, media );
	} );

	const chooseInsertType = ( type ) => {
		const select = document.querySelector( '.githuber_image_insert' );

		select.value = type;
		select.dispatchEvent( new window.Event( 'change', { bubbles: true } ) );
	};

	it.each( markdownModeCases )( 'inserts Markdown: $name', ( testCase ) => {
		media.editor.insert( testCase.html );
		expect( editor.replaceSelection ).toHaveBeenCalledWith(
			testCase.expected
		);
	} );

	it.each( htmlModeCases )(
		'inserts the HTML as it is: $name',
		( testCase ) => {
			chooseInsertType( 'html' );
			media.editor.insert( testCase.html );
			expect( editor.replaceSelection ).toHaveBeenCalledWith(
				testCase.expected
			);
		}
	);

	it( 'returns to Markdown mode after one HTML image insert', () => {
		chooseInsertType( 'html' );
		media.editor.insert( '<img src="a.png" alt="A" />' );
		media.editor.insert( '<img src="b.png" alt="B" />' );

		expect( editor.replaceSelection ).toHaveBeenNthCalledWith(
			1,
			'<img src="a.png" alt="A" />'
		);
		expect( editor.replaceSelection ).toHaveBeenLastCalledWith(
			'![B](b.png)'
		);
	} );

	it( 'returns to Markdown mode after a linked image too', () => {
		chooseInsertType( 'html' );
		media.editor.insert(
			'<a href="f.png"><img src="a.png" alt="A" /></a>'
		);
		media.editor.insert( '<img src="b.png" alt="B" />' );

		expect( editor.replaceSelection ).toHaveBeenLastCalledWith(
			'![B](b.png)'
		);
	} );

	it( 'keeps HTML mode after a file link, as the legacy editor does', () => {
		chooseInsertType( 'html' );
		media.editor.insert( '<a href="d.pdf">D</a>' );
		media.editor.insert( '<img src="b.png" alt="B" />' );

		expect( editor.replaceSelection ).toHaveBeenLastCalledWith(
			'<img src="b.png" alt="B" />'
		);
	} );

	it( 'ignores content it does not recognise', () => {
		media.editor.insert( 'plain text' );
		expect( editor.replaceSelection ).not.toHaveBeenCalled();
	} );

	it( 'ignores change events of other fields', () => {
		document.body.insertAdjacentHTML(
			'beforeend',
			'<select class="other"><option value="html">h</option></select>'
		);
		const other = document.querySelector( '.other' );

		other.value = 'html';
		other.dispatchEvent( new window.Event( 'change', { bubbles: true } ) );
		media.editor.insert( '<img src="b.png" alt="B" />' );

		expect( editor.replaceSelection ).toHaveBeenCalledWith( '![B](b.png)' );
	} );

	it( 'can be removed again', () => {
		const original = vi.fn();
		const other = { editor: { insert: original } };
		const remove = installMediaBridge( editor, document, other );

		remove();
		expect( other.editor.insert ).toBe( original );
	} );
} );
