// @vitest-environment node
import { describe, expect, it } from 'vitest';
import {
	held,
	median,
	MOST,
	REFERENCE,
	scale,
	shared,
} from '../e2e/support/runner-speed';

/**
 * The browser's runner scale (#268, D-2489): the pick's 100 ms is scaled by how much slower than the Mac a shared
 * runner does the fixed work, between 1 and MOST, and held as it is anywhere else.
 */
describe( 'the runner speed', () => {
	it( 'reads the shared runner from CBUILD_BENCHMARK_SHARED=1 alone', () => {
		expect( shared( { CBUILD_BENCHMARK_SHARED: '1' } ) ).toBe( true );
		expect( shared( { CBUILD_BENCHMARK_SHARED: '0' } ) ).toBe( false );
		expect( shared( { CBUILD_BENCHMARK_SHARED: 'true' } ) ).toBe( false );
		expect( shared( {} ) ).toBe( false );
	} );

	it( 'takes the median of the runs after the two that warm it', () => {
		// The warm-ups, slow as a cold page is, are left out; then the middle of 5.
		expect( median( [ 90, 80, 5, 1, 4, 2, 3 ] ) ).toBe( 3 );
		expect( median( [ 0, 0, 7 ] ) ).toBe( 7 );
	} );

	it( 'refuses a timing with no runs past the warm-ups', () => {
		expect( () => median( [ 1, 2 ] ) ).toThrow(
			'The runner was not timed.'
		);
	} );

	it( 'scales by the runner over the Mac, between 1 and the cap', () => {
		expect( REFERENCE ).toBe( 14.9 );
		expect( MOST ).toBe( 1.5 );
		expect( scale( REFERENCE * 1.2 ) ).toBeCloseTo( 1.2, 10 );
		expect( scale( REFERENCE / 2 ) ).toBe( 1 );
		expect( scale( REFERENCE * 3 ) ).toBe( 1.5 );
	} );

	it( 'holds a shared runner to the budget times its scale, and says so', () => {
		const runner = held( 100, REFERENCE * 1.25, true );
		expect( runner.scale ).toBeCloseTo( 1.25, 10 );
		expect( runner.limit ).toBeCloseTo( 125, 10 );
		expect( runner.line ).toBe(
			'the fixed work 18.63 ms here, 14.90 ms on the Mac, scale 1.25; the 100 ms budget held to 125.0 ms'
		);
		expect( held( 100, REFERENCE * 9, true ).limit ).toBe( 150 );
	} );

	it( 'holds anywhere else to the budget itself, however slow', () => {
		const runner = held( 100, REFERENCE * 2, false );
		expect( runner.scale ).toBe( 1 );
		expect( runner.limit ).toBe( 100 );
		expect( runner.line ).toBe(
			'the fixed work 29.80 ms here, 14.90 ms on the Mac, scale 1.00; the 100 ms budget held to 100.0 ms (not a shared runner, so not scaled)'
		);
	} );
} );
