/**
 * tools/wc-pick.mjs: the WooCommerce version the weekly canary tests (the 1.9.0 audit's ALL-H2-8, D-2325).
 */
import { describe, expect, it } from 'vitest';
// @ts-expect-error -- a plain ES module of the tools, with no types of its own.
import { compare, pick } from '../../tools/wc-pick.mjs';

describe( 'pick', () => {
	it( 'takes the release once it ships, not its release candidate', () => {
		expect(
			pick( [ '11.3.1', '11.4.0-beta.1', '11.4.0-rc.2', '11.4.0' ] )
		).toBe( '11.4.0' );
	} );

	it( 'takes a pre-release of the next version while there is one', () => {
		expect( pick( [ '11.3.1', '11.4.0-rc.1', '11.4.0-rc.2' ] ) ).toBe(
			'11.4.0-rc.2'
		);
	} );

	it( 'reads the numbers as numbers and leaves out any other name', () => {
		expect(
			pick( [ '9.9.9', '11.10.0', '11.9.0', 'trunk', '11.11' ] )
		).toBe( '11.10.0' );
	} );
} );

describe( 'compare', () => {
	it( 'puts a pre-release below its release, a beta below a release candidate, and rc.10 above rc.2', () => {
		expect( compare( '11.4.0-rc.2', '11.4.0' ) ).toBeLessThan( 0 );
		expect( compare( '11.4.0', '11.4.0-rc.2' ) ).toBeGreaterThan( 0 );
		expect( compare( '11.4.0-beta.3', '11.4.0-rc.1' ) ).toBeLessThan( 0 );
		expect( compare( '11.4.0-rc.10', '11.4.0-rc.2' ) ).toBeGreaterThan( 0 );
		expect( compare( '11.4.0', '11.4.0' ) ).toBe( 0 );
		expect( compare( '11.3.1', '11.4.0-beta.1' ) ).toBeLessThan( 0 );
	} );
} );
