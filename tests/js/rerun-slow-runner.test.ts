/**
 * tools/rerun-slow-runner.mjs: CI's failed run is rerun once only where every failed job said its runner was too slow
 * (D-3862).
 */
import { readFileSync } from 'node:fs';
import { describe, expect, it } from 'vitest';
import {
	decide,
	jobsOf,
	MARK,
	// @ts-expect-error -- a plain ES module of the tools, with no types of its own.
} from '../../tools/rerun-slow-runner.mjs';

const marked = ( name: string ) => ( {
	name,
	conclusion: 'failure',
	steps: [
		{
			name: 'The benchmarks at 2,000 parts (Xdebug off)',
			conclusion: 'failure',
		},
		{ name: MARK, conclusion: 'success' },
	],
} );
const unmarked = ( name: string ) => ( {
	name,
	conclusion: 'failure',
	steps: [
		{
			name: 'The benchmarks at 2,000 parts (Xdebug off)',
			conclusion: 'failure',
		},
		{ name: MARK, conclusion: 'skipped' },
	],
} );
const passed = { name: 'Lint', conclusion: 'success', steps: [] };

describe( 'decide', () => {
	it( 'reruns when every failed job is marked', () => {
		const { rerun, reason } = decide( 1, [
			passed,
			marked( 'Benchmarks' ),
			marked( 'Benchmarks with Redis' ),
		] );
		expect( rerun ).toBe( true );
		expect( reason ).toBe(
			'Rerun once: each of the 2 failed jobs said its runner was too slow (Benchmarks, Benchmarks with Redis).'
		);
	} );

	it( 'reruns nothing when one failed job is not marked', () => {
		const { rerun, reason } = decide( 1, [
			marked( 'Benchmarks' ),
			unmarked( 'Benchmarks with Redis' ),
			{ name: 'Browser (chromium-desktop, 1)', conclusion: 'failure' },
		] );
		expect( rerun ).toBe( false );
		expect( reason ).toBe(
			'Not rerun: 2 of the 3 failed jobs did not say their runner was too slow (Benchmarks with Redis, Browser (chromium-desktop, 1)).'
		);
	} );

	it( 'counts a job timed out or cancelled as failed and unmarked', () => {
		expect(
			decide( 1, [
				marked( 'Benchmarks' ),
				{ name: 'Suite', conclusion: 'timed_out' },
			] ).rerun
		).toBe( false );
		expect(
			decide( 1, [
				marked( 'Benchmarks' ),
				{ name: 'Suite', conclusion: null },
			] ).rerun
		).toBe( false );
	} );

	it( 'reruns nothing on attempt 2 or later, marked or not', () => {
		expect( decide( 2, [ marked( 'Benchmarks' ) ] ) ).toEqual( {
			rerun: false,
			reason: 'Not rerun: this is attempt 2, and only the first is rerun by itself.',
		} );
		expect( decide( 3, [ marked( 'Benchmarks' ) ] ).rerun ).toBe( false );
	} );

	it( 'reruns nothing for an attempt that is not a number, or no failed job', () => {
		expect( decide( Number( '' ), [ marked( 'Benchmarks' ) ] ).rerun ).toBe(
			false
		);
		expect( decide( Number.NaN, [ marked( 'Benchmarks' ) ] ).rerun ).toBe(
			false
		);
		expect( decide( 1, [ passed ] ) ).toEqual( {
			rerun: false,
			reason: 'Not rerun: no job failed.',
		} );
	} );
} );

describe( 'jobsOf', () => {
	it( 'reads one job a line, blank lines left out', () => {
		expect( jobsOf( '{"name":"a"}\n\n{"name":"b"}\n' ) ).toEqual( [
			{ name: 'a' },
			{ name: 'b' },
		] );
	} );
} );

describe( 'the mark', () => {
	it( 'is the name of a step in ci.yml', () => {
		const ci = readFileSync( '.github/workflows/ci.yml', 'utf8' );
		expect( ci ).toContain( `- name: ${ MARK }\n` );
	} );
} );
