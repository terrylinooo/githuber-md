/**
 * The globals the sequence diagram library reads.
 */
import { beforeEach, describe, expect, it, vi } from 'vitest';

vi.mock( 'raphael', () => ( { default: { stub: 'raphael' } } ) );
vi.mock( 'underscore', () => ( { default: { stub: 'underscore' } } ) );

beforeEach( () => {
	vi.resetModules();
	delete window.Raphael;
	delete window._;
} );

describe( 'sequence-globals', () => {
	it( 'sets Raphael and underscore when the page has none', async () => {
		await import( '../../../resources/js/features/sequence-globals.js' );

		expect( window.Raphael ).toEqual( { stub: 'raphael' } );
		expect( window._ ).toEqual( { stub: 'underscore' } );
	} );

	it( 'keeps an underscore the page already has (WordPress core)', async () => {
		const core = { core: true };
		window._ = core;

		await import( '../../../resources/js/features/sequence-globals.js' );

		expect( window._ ).toBe( core );
		expect( window.Raphael ).toEqual( { stub: 'raphael' } );
	} );
} );
