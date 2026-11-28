/**
 * Language classes of code elements.
 */
import { describe, expect, it } from 'vitest';

import {
	languageOf,
	renderedFeatureOf,
} from '../../../resources/js/features/languages.js';

function code( className ) {
	const element = document.createElement( 'code' );
	element.className = className;
	return element;
}

describe( 'languageOf', () => {
	it( 'returns the first language-* class', () => {
		expect( languageOf( code( 'x language-php language-js' ) ) ).toBe(
			'php'
		);
	} );

	it( 'ignores a bare language- class', () => {
		expect( languageOf( code( 'language-' ) ) ).toBeNull();
		expect( languageOf( code( 'language- language-py' ) ) ).toBe( 'py' );
		expect( languageOf( code( '' ) ) ).toBeNull();
	} );
} );

describe( 'renderedFeatureOf', () => {
	it( 'finds a rendered language among any of the classes', () => {
		expect(
			renderedFeatureOf( code( 'language-php language-seq' ), {
				sequence: true,
			} )
		).toBe( 'sequence' );
	} );

	it( 'needs the feature to be on', () => {
		expect( renderedFeatureOf( code( 'language-seq' ), {} ) ).toBeNull();
	} );

	it( 'ignores inherited object keys', () => {
		expect(
			renderedFeatureOf( code( 'language-constructor' ), {
				constructor: true,
			} )
		).toBeNull();
	} );
} );
