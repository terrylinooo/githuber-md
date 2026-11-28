/**
 * Shared steps of the diagram features.
 */
import { afterEach, describe, expect, it, vi } from 'vitest';

import {
	ERROR_CLASS,
	drawEach,
	prepareDiagram,
} from '../../../resources/js/features/diagram-block.js';

afterEach( () => {
	vi.restoreAllMocks();
} );

describe( 'prepareDiagram', () => {
	it( 'swaps the language classes for the renderer class and centres the pre', () => {
		document.body.innerHTML =
			'<pre><code class="x language-flow language-flowchart">st=&gt;start</code></pre>';
		const code = document.querySelector( 'code' );

		const source = prepareDiagram(
			code,
			[ 'flow', 'flowchart' ],
			'flowchart'
		);

		expect( source ).toBe( 'st=>start' );
		expect( code.className ).toBe( 'x flowchart' );
		expect( code.parentElement.style.textAlign ).toBe( 'center' );
		expect( code.parentElement.style.background ).toBe( 'none' );
	} );

	it( 'leaves a parent that is not a pre alone', () => {
		document.body.innerHTML =
			'<div><code class="language-seq">A-&gt;B: x</code></div>';
		const code = document.querySelector( 'code' );

		prepareDiagram( code, [ 'seq' ], 'sequence-diagram' );

		expect( code.parentElement.getAttribute( 'style' ) ).toBeNull();
	} );
} );

describe( 'drawEach', () => {
	it( 'marks a failing block, logs it and draws the others', async () => {
		const error = vi
			.spyOn( console, 'error' )
			.mockImplementation( () => {} );
		document.body.innerHTML =
			'<code id="a"></code><code id="b"></code><code id="c"></code>';
		const blocks = Array.from( document.querySelectorAll( 'code' ) );
		const drawn = [];

		await drawEach( blocks, async ( block ) => {
			if ( block.id === 'b' ) {
				throw new Error( 'bad source' );
			}
			drawn.push( block.id );
		} );

		expect( drawn ).toEqual( [ 'a', 'c' ] );
		expect(
			blocks.map( ( block ) => block.classList.contains( ERROR_CLASS ) )
		).toEqual( [ false, true, false ] );
		expect( ERROR_CLASS ).toBe( 'githuber-md-error' );
		expect( error ).toHaveBeenCalledTimes( 1 );
	} );
} );
