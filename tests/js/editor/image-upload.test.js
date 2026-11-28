/**
 * Image paste and drop (docs/architecture.md 7.7).
 */
import { describe, expect, it, vi } from 'vitest';

import {
	imageFiles,
	imageMarkdown,
	placeholder,
	uploadHandlers,
	uploadImages,
} from '../../../resources/js/editor/image-upload.js';
import { stubView } from './view-stub.js';

const file = ( name, type = 'image/png' ) =>
	new window.File( [ 'x' ], name, { type } );

const deferred = () => {
	let resolve;
	let reject;
	const promise = new Promise( ( yes, no ) => {
		resolve = yes;
		reject = no;
	} );

	return { promise, resolve, reject };
};

describe( 'imageFiles', () => {
	it( 'keeps PNG, JPEG, GIF and WebP only', () => {
		const files = [
			file( 'a.png' ),
			file( 'b.jpg', 'image/jpeg' ),
			file( 'c.gif', 'image/gif' ),
			file( 'd.webp', 'image/webp' ),
			file( 'e.svg', 'image/svg+xml' ),
			file( 'f.txt', 'text/plain' ),
		];

		expect( imageFiles( files ).map( ( item ) => item.name ) ).toEqual( [
			'a.png',
			'b.jpg',
			'c.gif',
			'd.webp',
		] );
		expect( imageFiles( null ) ).toEqual( [] );
	} );
} );

describe( 'uploadImages', () => {
	it( 'shows a placeholder, then replaces it with the image', async () => {
		const view = stubView( 'before | after' );
		const upload = deferred();

		const done = uploadImages( view, [ file( 'shot.final.png' ) ], 7, {
			upload: () => upload.promise,
			onError: vi.fn(),
		} );

		expect( view.text() ).toBe(
			`before ${ placeholder( 'shot.final.png' ) } after`
		);
		expect( placeholder( 'shot.final.png' ) ).toBe(
			'![Uploading shot.final.png…]()'
		);

		// The author keeps typing while the file uploads.
		view.dispatch( { changes: { from: 0, insert: 'Typed. ' } } );

		upload.resolve( 'https://example.org/shot.final.png' );
		await done;

		expect( view.text() ).toBe(
			'Typed. before ![shot.final](https://example.org/shot.final.png) after'
		);
	} );

	it( 'removes the placeholder and reports a failure', async () => {
		const view = stubView( 'x|' );
		const onError = vi.fn();
		const error = {
			message: 'Only PNG, JPEG, GIF and WebP images can be uploaded.',
		};

		await uploadImages( view, [ file( 'bad.png' ) ], 1, {
			upload: () => Promise.reject( error ),
			onError,
		} );

		expect( view.text() ).toBe( 'x' );
		expect( onError ).toHaveBeenCalledWith( 'bad.png', error );
	} );

	it( 'handles several files, each on its own', async () => {
		const view = stubView( '|' );
		const first = deferred();
		const second = deferred();
		const onError = vi.fn();
		const uploads = [ first.promise, second.promise ];

		const done = uploadImages(
			view,
			[ file( 'a.png' ), file( 'b.png' ) ],
			0,
			{
				upload: () => uploads.shift(),
				onError,
			}
		);

		expect( view.text() ).toBe(
			`${ placeholder( 'a.png' ) }\n${ placeholder( 'b.png' ) }`
		);

		second.resolve( 'https://example.org/b.png' );
		first.reject( new Error( 'down' ) );
		await done;

		expect( view.text() ).toBe( '\n![b](https://example.org/b.png)' );
		expect( onError ).toHaveBeenCalledTimes( 1 );
	} );

	it( 'imageMarkdown uses the name without its extension', () => {
		expect( imageMarkdown( 'my.photo.jpeg', 'u' ) ).toBe(
			'![my.photo](u)'
		);
		expect( imageMarkdown( 'noext', 'u' ) ).toBe( '![noext](u)' );
	} );
} );

describe( 'uploadHandlers', () => {
	it( 'leaves a paste without images to CodeMirror', () => {
		const handlers = uploadHandlers( {
			upload: vi.fn(),
			onError: vi.fn(),
		} );
		const event = {
			clipboardData: { files: [ file( 'a.txt', 'text/plain' ) ] },
			preventDefault: vi.fn(),
		};

		expect( handlers.paste( event, stubView( '|' ) ) ).toBe( false );
		expect( event.preventDefault ).not.toHaveBeenCalled();
	} );

	it( 'takes a paste with an image at the cursor', () => {
		const upload = vi.fn( () => new Promise( () => {} ) );
		const handlers = uploadHandlers( { upload, onError: vi.fn() } );
		const view = stubView( 'ab|cd' );
		const event = {
			clipboardData: { files: [ file( 'p.png' ) ] },
			preventDefault: vi.fn(),
		};

		expect( handlers.paste( event, view ) ).toBe( true );
		expect( event.preventDefault ).toHaveBeenCalled();
		expect( view.text() ).toBe( `ab${ placeholder( 'p.png' ) }cd` );
		expect( upload ).toHaveBeenCalledTimes( 1 );
	} );

	it( 'takes a drop with an image at the drop position', () => {
		const handlers = uploadHandlers( {
			upload: () => new Promise( () => {} ),
			onError: vi.fn(),
		} );
		const view = stubView( 'abcd|' );

		view.posAtCoords = () => 1;
		handlers.drop(
			{
				dataTransfer: { files: [ file( 'd.png' ) ] },
				preventDefault: vi.fn(),
				clientX: 1,
				clientY: 1,
			},
			view
		);

		expect( view.text() ).toBe( `a${ placeholder( 'd.png' ) }bcd` );
	} );
} );
