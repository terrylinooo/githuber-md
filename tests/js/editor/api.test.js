/**
 * The REST wrappers of the editor (P4a item 0, D4).
 */
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

import {
	errorMessage,
	htmlToMarkdown,
	renderPreview,
	setMarkdownEnabled,
	uploadImage,
} from '../../../resources/js/editor/api.js';

const config = { postId: 42, restNamespace: 'githuber-md/v1' };

describe( 'api', () => {
	let apiFetch;

	beforeEach( () => {
		apiFetch = vi.fn();
		window.wp = { apiFetch };
	} );

	afterEach( () => {
		delete window.wp;
	} );

	it( 'renderPreview posts the Markdown with the abort signal', async () => {
		const signal = new window.AbortController().signal;

		apiFetch.mockResolvedValue( { html: '<p>x</p>' } );

		await expect( renderPreview( config, '**x**', signal ) ).resolves.toBe(
			'<p>x</p>'
		);
		expect( apiFetch ).toHaveBeenCalledWith( {
			path: '/githuber-md/v1/preview',
			method: 'POST',
			data: { post_id: 42, markdown: '**x**' },
			signal,
		} );
	} );

	it( 'uploadImage posts a form with the file and the post ID', async () => {
		const file = new window.File( [ 'x' ], 'shot.png', {
			type: 'image/png',
		} );

		apiFetch.mockResolvedValue( { url: 'https://example.org/shot.png' } );

		await expect( uploadImage( config, file ) ).resolves.toBe(
			'https://example.org/shot.png'
		);

		const [ options ] = apiFetch.mock.calls[ 0 ];

		expect( options.path ).toBe( '/githuber-md/v1/images' );
		expect( options.method ).toBe( 'POST' );
		expect( options.data ).toBeUndefined();
		expect( options.body ).toBeInstanceOf( window.FormData );
		expect( options.body.get( 'post_id' ) ).toBe( '42' );
		expect( options.body.get( 'file' ).name ).toBe( 'shot.png' );
	} );

	it( 'htmlToMarkdown posts the HTML and both options', async () => {
		apiFetch.mockResolvedValue( { markdown: '**x**' } );

		await expect(
			htmlToMarkdown( config, '<b>x</b>', true, false )
		).resolves.toBe( '**x**' );
		expect( apiFetch ).toHaveBeenCalledWith( {
			path: '/githuber-md/v1/html-to-markdown',
			method: 'POST',
			data: {
				post_id: 42,
				html: '<b>x</b>',
				strip_tags: true,
				hard_break: false,
			},
		} );
	} );

	it( 'setMarkdownEnabled posts to the post route', async () => {
		apiFetch.mockResolvedValue( { post_id: 42, enabled: false } );

		await expect( setMarkdownEnabled( config, false ) ).resolves.toEqual( {
			post_id: 42,
			enabled: false,
		} );
		expect( apiFetch ).toHaveBeenCalledWith( {
			path: '/githuber-md/v1/posts/42/markdown',
			method: 'POST',
			data: { enabled: false },
		} );
	} );

	it( 'passes a failure on to the caller', async () => {
		const error = { code: 'githuber_md_feature_disabled', message: 'Off.' };

		apiFetch.mockRejectedValue( error );

		await expect( renderPreview( config, 'x' ) ).rejects.toBe( error );
	} );

	it( 'errorMessage uses the server message or the fallback', () => {
		expect(
			errorMessage( { message: 'Server says no.' }, 'Fallback' )
		).toBe( 'Server says no.' );
		expect( errorMessage( { message: '' }, 'Fallback' ) ).toBe(
			'Fallback'
		);
		expect( errorMessage( null, 'Fallback' ) ).toBe( 'Fallback' );
	} );
} );
