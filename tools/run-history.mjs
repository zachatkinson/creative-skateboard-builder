#!/usr/bin/env node
/**
 * One line of /verify's and the handback's history (M22 item 7, D-3779): what each run cost and what it ran, appended
 * to tmp/verify/history.jsonl, so tests per commit, a run's time and the runs a landing needed again can be measured
 * against an earlier milestone's. It reads the run's step list and their logs, and prints nothing.
 *
 *   node tools/run-history.mjs <tool> <steps.tsv> <started> <ended> <exit code>
 *
 * <steps.tsv> holds a line a step: <name><TAB><ok|FAILED|skipped><TAB><seconds><TAB><its log, or nothing>. <started>
 * and <ended> are Unix seconds. The line: the tool, the commit, whether the tree had changes, the lane (from
 * CBUILD_PORT), the start and end in UTC, the exit code, each step's status and seconds, and the tests counted in the
 * logs: PHPUnit's summaries under PHPUnit 13 (unit) or 9.6 (integration), Vitest's, the browser tests focused.sh's
 * plan picked ("  browser " lines) and Playwright's summaries (run). CBUILD_HISTORY stands in for the file.
 */
import { appendFileSync, existsSync, mkdirSync, readFileSync } from 'node:fs';
import { dirname } from 'node:path';
import { execFileSync } from 'node:child_process';

const [ tool, stepsFile, started, ended, code ] = process.argv.slice( 2 );
const out = process.env.CBUILD_HISTORY || 'tmp/verify/history.jsonl';
const lanes = { 8898: 1, 8900: 2, 8902: 3 };

const git = ( ...args ) => {
	try {
		return execFileSync( 'git', args, { encoding: 'utf8' } ).trim();
	} catch {
		return '';
	}
};

/**
 * The tests one log's summaries count.
 *
 * @param {string} text The log.
 * @return {{unit: number, integration: number, vitest: number, browserPicked: number, browserRun: number}} Counts.
 */
function counted( text ) {
	const tally = {
		unit: 0,
		integration: 0,
		vitest: 0,
		browserPicked: 0,
		browserRun: 0,
	};
	let major = 13;
	for ( const line of text.split( '\n' ) ) {
		const banner = line.match( /PHPUnit (\d+)\./ );
		if ( banner ) {
			major = Number( banner[ 1 ] );
		}
		const phpunit =
			line.match( /^OK \((\d+) tests?,/ ) ||
			line.match( /^Tests: (\d+),/ );
		if ( phpunit ) {
			tally[ major < 10 ? 'integration' : 'unit' ] += Number(
				phpunit[ 1 ]
			);
		}
		const vitest = line.match(
			/^\s*Tests\s+(?:(\d+) failed \| )?(\d+) passed/
		);
		if ( vitest ) {
			tally.vitest += Number( vitest[ 1 ] || 0 ) + Number( vitest[ 2 ] );
		}
		if ( /^ {2}browser[ ,]/.test( line ) ) {
			tally.browserPicked += 1;
		}
		const playwright = line.match(
			/^\s*(\d+) (passed|failed|flaky)( \(|$)/
		);
		if ( playwright ) {
			tally.browserRun += Number( playwright[ 1 ] );
		}
	}
	return tally;
}

if ( tool ) {
	const tests = {
		unit: 0,
		integration: 0,
		vitest: 0,
		browserPicked: 0,
		browserRun: 0,
	};
	const steps = [];
	const lines = existsSync( stepsFile )
		? readFileSync( stepsFile, 'utf8' ).split( '\n' )
		: [];
	for ( const line of lines.filter( Boolean ) ) {
		const [ name, status, seconds, log ] = line.split( '\t' );
		steps.push( { name, status, seconds: Number( seconds ) || 0 } );
		if ( log && existsSync( log ) ) {
			const found = counted( readFileSync( log, 'utf8' ) );
			for ( const key of Object.keys( tests ) ) {
				tests[ key ] += found[ key ];
			}
		}
	}
	const port = process.env.CBUILD_PORT || '8898';
	const record = {
		tool,
		commit: git( 'rev-parse', 'HEAD' ),
		dirty: '' !== git( 'status', '--porcelain', '--', '.', ':!tmp' ),
		lane: lanes[ port ] ?? `:${ port }`,
		started: new Date( Number( started ) * 1000 ).toISOString(),
		ended: new Date( Number( ended ) * 1000 ).toISOString(),
		exit: Number( code ),
		steps,
		tests,
	};
	mkdirSync( dirname( out ), { recursive: true } );
	appendFileSync( out, JSON.stringify( record ) + '\n' );
}
