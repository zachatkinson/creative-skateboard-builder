/**
 * tools/lhci-runner.mjs: a Lighthouse job red on LCP or TBT, on a runner whose median benchmarkIndex is under the floor,
 * is marked for the rerun a slow runner gets (D-3866, D-4198); a red on a runner at normal speed stays red, unmarked.
 */
import { mkdirSync, mkdtempSync, readFileSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import path from 'node:path';
import { describe, expect, it } from 'vitest';
import {
	FLOOR,
	gates,
	runsOf,
	verdict,
	// @ts-expect-error -- a plain ES module of the tools, with no types of its own.
} from '../../tools/lhci-runner.mjs';

type Page = { lcp: number[]; tbt: number[] };

/**
 * Five runs of a page, each at the values given.
 *
 * @param lcp Each run's LCP, in ms.
 * @param tbt Each run's TBT, in ms.
 */
const page = ( lcp: number, tbt = 10 ): Page => ( {
	lcp: Array( 5 ).fill( lcp ),
	tbt: Array( 5 ).fill( tbt ),
} );

const limits = { lcp: 2500, tbt: 200 };

describe( 'verdict', () => {
	it( 'marks a red on LCP on a slow runner, saying its index and the floor (run 52435527889)', () => {
		const result = verdict( {
			outcome: 'failure',
			indexes: [ 2000.5, 2243, 2531, 2100, 2400 ],
			pages: { twentytwentyfive: page( 2603, 105 ) },
			gates: limits,
			runner: 'GitHub-Actions-12',
		} );
		expect( result.marked ).toBe( true );
		expect( result.summary ).toBe(
			`Runner: Lighthouse's benchmarkIndex, the median of 5 runs, is 2,243, under the floor of ${ FLOOR.toLocaleString(
				'en-US'
			) } (D-4198).`
		);
		expect( result.mark ).toBe(
			`Runner GitHub-Actions-12 is slow for Lighthouse's timings: its benchmarkIndex, the median of 5 runs, is 2,243, under the floor of ${ FLOOR.toLocaleString(
				'en-US'
			) }, and twentytwentyfive's LCP is over its gate: rerun the job (D-4198).`
		);
	} );

	it( 'marks a red on TBT alone on a slow runner', () => {
		const result = verdict( {
			outcome: 'failure',
			indexes: [ 2300 ],
			pages: { kadence: page( 2000, 260 ) },
			gates: limits,
			runner: '',
		} );
		expect( result.marked ).toBe( true );
		expect( result.mark ).toContain( "kadence's TBT is over its gate" );
	} );

	it( 'leaves a red on a runner at normal speed unmarked (run 50707049199, index 2,528, LCP 2,504 ms)', () => {
		const result = verdict( {
			outcome: 'failure',
			indexes: [ 2110.5, 2528, 2583.5, 2550, 2500 ],
			pages: { twentytwentyfive: page( 2504, 27 ) },
			gates: limits,
			runner: 'GitHub-Actions-3',
		} );
		expect( result.marked ).toBe( false );
		expect( result.mark ).toBeUndefined();
		expect( result.summary ).toBe(
			`Runner: Lighthouse's benchmarkIndex, the median of 5 runs, is 2,528, at or over the floor of ${ FLOOR.toLocaleString(
				'en-US'
			) } (D-4198).`
		);
	} );

	it( 'leaves a job whose Lighthouse step passed unmarked, however slow its runner and whatever its medians', () => {
		const result = verdict( {
			outcome: 'success',
			indexes: [ 1500 ],
			pages: { kadence: page( 2603, 250 ) },
			gates: limits,
			runner: '',
		} );
		expect( result.marked ).toBe( false );
		expect( result.summary ).toContain( 'is 1,500, under the floor' );
	} );

	it( 'leaves a slow runner unmarked where no timing is over its gate: the job failed some other way', () => {
		expect(
			verdict( {
				outcome: 'failure',
				indexes: [ 1500 ],
				pages: { kadence: page( 2400, 150 ) },
				gates: limits,
				runner: '',
			} ).marked
		).toBe( false );
	} );

	it( 'says so where there is no report, and marks nothing', () => {
		expect(
			verdict( {
				outcome: 'failure',
				indexes: [],
				pages: {},
				gates: limits,
				runner: '',
			} )
		).toEqual( {
			marked: false,
			summary:
				"Runner: no Lighthouse report gave a benchmarkIndex, so the runner's speed is not known (D-4198).",
		} );
	} );
} );

describe( 'gates', () => {
	it( "reads LCP's and TBT's limits from lighthouserc.cjs", () => {
		expect( gates() ).toEqual( { lcp: 2500, tbt: 200 } );
	} );
} );

describe( 'runsOf', () => {
	it( "reads each report's benchmarkIndex, LCP and TBT by page", () => {
		const dir = mkdtempSync( path.join( tmpdir(), 'lhci-runner-' ) );
		mkdirSync( path.join( dir, 'kadence' ) );
		const report = ( index: number, lcp: number ) =>
			JSON.stringify( {
				environment: { benchmarkIndex: index },
				audits: {
					'largest-contentful-paint': { numericValue: lcp },
					'total-blocking-time': { numericValue: 4 },
				},
			} );
		writeFileSync(
			path.join( dir, 'kadence', 'a.report.json' ),
			report( 2600, 2300 )
		);
		writeFileSync(
			path.join( dir, 'kadence', 'b.report.json' ),
			report( 2700, 2310 )
		);
		writeFileSync( path.join( dir, 'kadence', 'a.report.html' ), '<p>' );
		writeFileSync( path.join( dir, 'manifest.json' ), '[]' );
		expect( runsOf( dir ) ).toEqual( {
			indexes: [ 2600, 2700 ],
			pages: { kadence: { lcp: [ 2300, 2310 ], tbt: [ 4, 4 ] } },
		} );
		expect(
			readFileSync( path.join( dir, 'manifest.json' ), 'utf8' )
		).toBe( '[]' );
	} );

	it( 'reads nothing from a folder that is not there', () => {
		expect( runsOf( '/nonexistent/lhci' ) ).toEqual( {
			indexes: [],
			pages: {},
		} );
	} );
} );
