/**
 * Which URLs from a post's text may become a link.
 */
import { describe, expect, it } from 'vitest';

import { isSafeUrl } from '../../../resources/js/features/safe-url.js';

describe( 'isSafeUrl', () => {
	it.each( [
		'https://example.com/a?b=c#d',
		'HTTP://example.com',
		'mailto:someone@example.com',
		'tel:+123',
		'/path',
		'path/to?time=12:30',
		'?q=a:b',
		'#section:1',
		'',
	] )( 'accepts %j', ( url ) => {
		expect( isSafeUrl( url ) ).toBe( true );
	} );

	it.each( [
		'probe:value',
		'PROBE:value',
		' probe:value',
		'pro\tbe:value',
		'pro\nbe:value',
		'data:text/html,x',
		'file:///etc/hosts',
		'not a scheme:value',
		'：:value',
	] )( 'refuses %j', ( url ) => {
		expect( isSafeUrl( url ) ).toBe( false );
	} );
} );
