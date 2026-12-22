/**
 * tools/e2e-failures.mjs: a browser shard's failed tests on the job's summary page (D-3861).
 */
import { mkdtempSync, rmSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import path from 'node:path';
import { afterEach, describe, expect, it } from 'vitest';
import {
	cell,
	summary,
	// @ts-expect-error -- a plain ES module of the tools, with no types of its own.
} from '../../tools/e2e-failures.mjs';

const dirs: string[] = [];

/**
 * A report written to a folder of its own.
 *
 * @param text The report's text.
 * @return The report's path.
 */
function written( text: string ): string {
	const dir = mkdtempSync( path.join( tmpdir(), 'e2e-failures-' ) );
	dirs.push( dir );
	const file = path.join( dir, 'report.json' );
	writeFileSync( file, text );
	return file;
}

afterEach( () => {
	for ( const dir of dirs.splice( 0 ) ) {
		rmSync( dir, { recursive: true, force: true } );
	}
} );

const report = {
	suites: [
		{
			title: 'graphic.spec.ts',
			file: 'graphic.spec.ts',
			specs: [
				{
					title: 'moves the graphic with the arrows',
					file: 'graphic.spec.ts',
					line: 12,
					tests: [
						{
							projectName: 'firefox-desktop',
							status: 'unexpected',
							results: [
								{
									status: 'failed',
									error: {
										message:
											'\u001b[31mError: expect(received).toBe(expected)\u001b[39m\n\nExpected: 4\nReceived: 0',
									},
								},
							],
						},
						{
							projectName: 'chromium-desktop',
							status: 'expected',
							results: [ { status: 'passed' } ],
						},
					],
				},
			],
			suites: [
				{
					title: 'The editor',
					file: 'graphic.spec.ts',
					specs: [
						{
							title: 'pinches | scales',
							file: 'graphic.spec.ts',
							line: 40,
							tests: [
								{
									projectName: 'webkit-phone',
									status: 'unexpected',
									results: [
										{
											status: 'failed',
											error: { message: 'first' },
										},
										{
											status: 'timedOut',
											error: {
												message:
													'Test timeout of 30000ms exceeded.',
											},
										},
									],
								},
								{
									projectName: 'firefox-phone',
									status: 'flaky',
									results: [
										{ status: 'failed' },
										{ status: 'passed' },
									],
								},
							],
						},
					],
				},
			],
		},
	],
	errors: [],
};

describe( 'summary', () => {
	it( 'writes a row for each failed test: project, file:line, titles and the error’s first line', () => {
		const out = summary( written( JSON.stringify( report ) ) );
		expect( out.split( '\n' ) ).toEqual( [
			'### 2 failed tests',
			'',
			'| Project | File | Test | Error |',
			'| --- | --- | --- | --- |',
			'| firefox-desktop | graphic.spec.ts:12 | moves the graphic with the arrows | Error: expect(received).toBe(expected) |',
			'| webkit-phone | graphic.spec.ts:40 | The editor > pinches \\| scales | Test timeout of 30000ms exceeded. |',
			'',
		] );
	} );

	it( 'says there is no failed test in a passing report', () => {
		const passing = {
			suites: [ { ...report.suites[ 0 ], specs: [], suites: [] } ],
			errors: [],
		};
		expect( summary( written( JSON.stringify( passing ) ) ) ).toBe(
			'No failed test in report.json.\n'
		);
	} );

	it( 'lists an error outside a test, as a global setup’s', () => {
		const out = summary(
			written(
				JSON.stringify( {
					suites: [],
					errors: [ { message: 'Error: login failed\n at x' } ],
				} )
			)
		);
		expect( out ).toBe(
			'### Errors outside a test\n\n- Error: login failed\n'
		);
	} );

	it( 'says in one line that the report is missing', () => {
		expect( summary( '/nowhere/report.json' ) ).toBe(
			'No Playwright report at /nowhere/report.json: the job failed before its tests ended.\n'
		);
	} );

	it( 'says in one line that the report is not JSON', () => {
		const file = written( '{"suites": [' );
		expect( summary( file ) ).toBe(
			`The Playwright report at ${ file } is not JSON: the run stopped while writing it.\n`
		);
	} );
} );

describe( 'cell', () => {
	it( 'cuts a long line to 200 characters', () => {
		expect( cell( 'x'.repeat( 300 ) ) ).toHaveLength( 200 );
	} );

	it( 'is empty for no text', () => {
		expect( cell( undefined ) ).toBe( '' );
	} );
} );
