/**
 * tools/rerun-slow-runner.mjs: CI reruns a failed job by itself only where the job said its runner was too slow, at
 * most twice a run (D-3862, D-3866).
 */
import { readFileSync } from 'node:fs';
import { describe, expect, it } from 'vitest';
import {
	decide,
	FOLLOW,
	jobsOf,
	MARK,
	// @ts-expect-error -- a plain ES module of the tools, with no types of its own.
} from '../../tools/rerun-slow-runner.mjs';

let ids = 100;
const job = (
	name: string,
	conclusion: string | null,
	steps: { name: string; conclusion: string }[] = []
) => ( { id: ++ids, name, conclusion, steps } );
const marked = ( name: string ) =>
	job( name, 'failure', [
		{ name: "Check the runner's speed", conclusion: 'failure' },
		{ name: MARK, conclusion: 'success' },
	] );
const unmarked = ( name: string ) =>
	job( name, 'failure', [
		{
			name: 'The benchmarks at 2,000 parts (Xdebug off)',
			conclusion: 'failure',
		},
		{ name: MARK, conclusion: 'skipped' },
	] );
const follows = ( name: string ) =>
	job( name, 'failure', [
		{
			name: 'Every shard passed, and the shards ran each project’s whole list once',
			conclusion: 'failure',
		},
		{ name: FOLLOW, conclusion: 'success' },
	] );
const passed = job( 'Lint', 'success' );

describe( 'decide', () => {
	it( 'reruns the failed jobs when every one said its runner was too slow', () => {
		const { action, reason } = decide( 1, [
			passed,
			marked( 'Benchmarks' ),
			marked( 'Benchmarks with Redis' ),
		] );
		expect( action ).toBe( 'failed' );
		expect( reason ).toBe(
			'Rerun the failed jobs (attempt 1 of the 3 a run may reach): each of the 2 failed jobs said its runner was too slow (Benchmarks, Benchmarks with Redis).'
		);
	} );

	it( 'counts a browser group whose shard was too slow as following it', () => {
		const { action, reason } = decide( 1, [
			marked( 'Browser shard (newest, chromium-desktop, 2 of 3)' ),
			follows( 'Plugin Check, the zip, browser (newest)' ),
		] );
		expect( action ).toBe( 'failed' );
		expect( reason ).toBe(
			'Rerun the failed jobs (attempt 1 of the 3 a run may reach): each of the 2 failed jobs said its runner was too slow (Browser shard (newest, chromium-desktop, 2 of 3)), or follows a shard that did (Plugin Check, the zip, browser (newest)).'
		);
	} );

	it( 'reruns nothing where only a follower is marked: a group with no slow shard of its own', () => {
		expect(
			decide( 1, [
				follows( 'Plugin Check, the zip, browser (newest)' ),
			] )
		).toEqual( {
			action: 'none',
			reason: 'Not rerun: no failed job said its runner was too slow.',
		} );
	} );

	it( 'reruns the slow job alone where another failed for its own reason, so that red still shows', () => {
		const slow = marked( 'Benchmarks' );
		const decision = decide( 1, [
			slow,
			unmarked( 'Benchmarks with Redis' ),
			job(
				'Browser shard (newest, chromium-desktop, 1 of 3)',
				'failure'
			),
		] );
		expect( decision ).toEqual( {
			action: 'job',
			job: slow.id,
			reason: 'Rerun Benchmarks alone (attempt 1 of the 3 a run may reach): its runner was too slow. Not rerun: the 2 failed jobs that did not say so (Benchmarks with Redis, Browser shard (newest, chromium-desktop, 1 of 3)).',
		} );
	} );

	it( 'reruns one slow job of several where another failed for its own reason, the next on the next attempt', () => {
		const first = marked( 'Benchmarks' );
		const decision = decide( 2, [
			first,
			marked( 'Benchmarks with Redis' ),
			job( 'Suite', 'failure' ),
		] );
		expect( decision.action ).toBe( 'job' );
		expect( decision.job ).toBe( first.id );
		expect( decision.reason ).toContain(
			'The other job whose runner was too slow (Benchmarks with Redis) waits for the next attempt.'
		);
	} );

	it( 'counts a job timed out, cancelled or with no conclusion as failed for its own reason', () => {
		for ( const conclusion of [ 'timed_out', 'cancelled', null ] ) {
			const decision = decide( 1, [
				marked( 'Benchmarks' ),
				job( 'Suite', conclusion ),
			] );
			expect( decision.action ).toBe( 'job' );
			expect( decision.reason ).toContain(
				'Not rerun: the 1 failed jobs'
			);
		}
	} );

	it( 'reruns nothing where no failed job said its runner was too slow', () => {
		expect(
			decide( 1, [ unmarked( 'Benchmarks' ), job( 'Suite', 'failure' ) ] )
		).toEqual( {
			action: 'none',
			reason: 'Not rerun: no failed job said its runner was too slow.',
		} );
	} );

	it( 'reruns on attempts 1 and 2, and nothing on attempt 3 or later, marked or not', () => {
		expect( decide( 2, [ marked( 'Benchmarks' ) ] ).action ).toBe(
			'failed'
		);
		expect( decide( 3, [ marked( 'Benchmarks' ) ] ) ).toEqual( {
			action: 'none',
			reason: 'Not rerun: this is attempt 3, and a run is rerun by itself at most twice.',
		} );
		expect( decide( 4, [ marked( 'Benchmarks' ) ] ).action ).toBe( 'none' );
	} );

	it( 'reruns nothing for an attempt that is not a number, or no failed job', () => {
		expect(
			decide( Number( '' ), [ marked( 'Benchmarks' ) ] ).action
		).toBe( 'none' );
		expect( decide( Number.NaN, [ marked( 'Benchmarks' ) ] ).action ).toBe(
			'none'
		);
		expect( decide( 1.5, [ marked( 'Benchmarks' ) ] ).action ).toBe(
			'none'
		);
		expect( decide( 1, [ passed ] ) ).toEqual( {
			action: 'none',
			reason: 'Not rerun: no job failed.',
		} );
	} );

	it( 'reads a mark only where its step succeeded', () => {
		const half = job( 'Benchmarks', 'failure', [
			{ name: MARK, conclusion: 'failure' },
		] );
		expect( decide( 1, [ half ] ).action ).toBe( 'none' );
	} );
} );

/*
 * Run 50820762248's first attempt, as GitHub's API gave its jobs (tests/Fixtures/ci-runs/: each job's id, name,
 * conclusion and attempt, and the steps that ran of a job that failed). Its benchmarks' runner was 2.7 times the
 * calibration, over the 2.5 cap, and the job carries the mark; the branch's POT was behind, so Plugin Check's job and
 * its group were red at the strict i18n check (D-922). D-3862 reran nothing here, and the red sat three hours.
 */
describe( 'a recorded run', () => {
	const recorded = jobsOf(
		readFileSync(
			'tests/Fixtures/ci-runs/50820762248-attempt-1.jsonl',
			'utf8'
		)
	);

	it( 'reruns its slow benchmarks alone and leaves the i18n red as it is', () => {
		expect( decide( 1, recorded ) ).toEqual( {
			action: 'job',
			job: 156842800563,
			reason: 'Rerun The benchmarks at 2,000 parts (newest) alone (attempt 1 of the 3 a run may reach): its runner was too slow. Not rerun: the 2 failed jobs that did not say so (Plugin Check, the zip and the update (newest), Plugin Check, the zip, browser (newest)).',
		} );
	} );

	it( 'and nothing on its third attempt', () => {
		expect( decide( 3, recorded ).action ).toBe( 'none' );
	} );

	it( 'reruns nothing once the benchmarks pass and only the strict i18n check is red', () => {
		const after = recorded.map( ( each: { id: number } ) =>
			each.id === 156842800563
				? { ...each, conclusion: 'success', steps: [] }
				: each
		);
		expect( decide( 2, after ) ).toEqual( {
			action: 'none',
			reason: 'Not rerun: no failed job said its runner was too slow.',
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

describe( 'the marks', () => {
	const ci = readFileSync( '.github/workflows/ci.yml', 'utf8' );
	const steps = ( name: string ) =>
		ci.split( `- name: ${ name }\n` ).length - 1;

	it( 'mark each job that checks its runner: the benchmarks, the shards and the browser parts', () => {
		expect( steps( MARK ) ).toBe( 3 );
	} );

	it( 'and a browser group follows its shards', () => {
		expect( steps( FOLLOW ) ).toBe( 1 );
	} );
} );
