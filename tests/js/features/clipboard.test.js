/**
 * Copy buttons.
 */
import { afterEach, describe, expect, it, vi } from 'vitest';

import { render } from '../../../resources/js/features/clipboard.js';

const TEXT = {
	copy: 'Copy',
	copied: 'Copied',
	copyError: 'Error',
	copyLabel: 'Copy code',
	copyErrorLabel: 'Copy error',
};

function block() {
	document.body.innerHTML =
		'<div id="c"><pre><code class="language-php">echo 1;</code></pre></div>';
	return document.querySelector( 'code' );
}

afterEach( () => {
	vi.useRealTimers();
	vi.unstubAllGlobals();
	vi.restoreAllMocks();
} );

describe( 'clipboard', () => {
	it( 'wraps the pre and adds a button after it', () => {
		const code = block();

		render( [ code ], TEXT );

		const wrapper = document.querySelector( '#c > div' );
		expect( wrapper.style.position ).toBe( 'relative' );
		expect( wrapper.firstElementChild ).toBe( code.parentElement );

		const button = wrapper.lastElementChild;
		expect( button.tagName ).toBe( 'BUTTON' );
		expect( button.type ).toBe( 'button' );
		expect( button.className ).toBe( 'copy-button' );
		expect( button.textContent ).toBe( 'Copy' );
		expect( button.getAttribute( 'aria-label' ) ).toBe( 'Copy code' );
	} );

	it( 'copies with the Clipboard API, shows Copied, then Copy again', async () => {
		vi.useFakeTimers();
		const writeText = vi.fn( () => Promise.resolve() );
		vi.stubGlobal( 'isSecureContext', true );
		Object.defineProperty( navigator, 'clipboard', {
			value: { writeText },
			configurable: true,
		} );
		const code = block();

		render( [ code ], TEXT );
		const button = document.querySelector( '.copy-button' );
		button.click();
		await vi.waitFor( () => expect( button.textContent ).toBe( 'Copied' ) );

		expect( button.getAttribute( 'aria-label' ) ).toBe( 'Copied' );
		expect( writeText ).toHaveBeenCalledWith( 'echo 1;' );

		vi.advanceTimersByTime( 2000 );
		expect( button.textContent ).toBe( 'Copy' );
		expect( button.getAttribute( 'aria-label' ) ).toBe( 'Copy code' );
	} );

	it( 'shows Error and resets when copying fails', async () => {
		vi.useFakeTimers();
		const writeText = vi.fn( () =>
			Promise.reject( new Error( 'denied' ) )
		);
		const consoleError = vi
			.spyOn( console, 'error' )
			.mockImplementation( () => {} );
		const speak = vi.fn();
		vi.stubGlobal( 'isSecureContext', true );
		vi.stubGlobal( 'wp', { a11y: { speak } } );
		Object.defineProperty( navigator, 'clipboard', {
			value: { writeText },
			configurable: true,
		} );
		const code = block();

		render( [ code ], TEXT );
		const button = document.querySelector( '.copy-button' );
		button.click();
		await vi.waitFor( () => expect( button.textContent ).toBe( 'Error' ) );

		expect( button.getAttribute( 'aria-label' ) ).toBe( 'Copy error' );
		expect( speak ).toHaveBeenCalledWith( 'Copy error' );
		expect( consoleError ).toHaveBeenCalledTimes( 1 );

		vi.advanceTimersByTime( 2000 );
		expect( button.textContent ).toBe( 'Copy' );
		expect( button.getAttribute( 'aria-label' ) ).toBe( 'Copy code' );
	} );

	it( 'falls back to selection and execCommand without a secure context', async () => {
		vi.stubGlobal( 'isSecureContext', false );
		document.execCommand = vi.fn( () => true );
		const code = block();

		render( [ code ], TEXT );
		document.querySelector( '.copy-button' ).click();

		await vi.waitFor( () =>
			expect( document.querySelector( '.copy-button' ).textContent ).toBe(
				'Copied'
			)
		);
		expect( document.execCommand ).toHaveBeenCalledWith( 'copy' );
	} );
} );
