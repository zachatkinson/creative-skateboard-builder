/**
 * Lighthouse's runner check (D-4198, amending D-3866): after `npm run lhci`, the median of the reports'
 * `environment.benchmarkIndex`, Lighthouse's own measure of the machine's speed (higher is faster), printed for the job's
 * summary either way, and the job marked for the rerun a slow runner gets where three things hold: the Lighthouse step
 * failed, a page's median LCP or TBT is over its gate in lighthouserc.cjs, and the runner's median index is under FLOOR.
 * A red on a runner at normal speed, and a red on CLS or SEO alone, stay red and unmarked. The mark is the file the
 * benchmarks' and the browser jobs' runner checks write (tools/runner-slow-mark.sh, tools/rerun-slow-runner.mjs).
 *
 *   node tools/lhci-runner.mjs <tmp/lhci> <the Lighthouse step's outcome>
 *
 * It prints the summary line, writes the runner's words to $CBUILD_RUNNER_SLOW_FILE (tmp/runner-slow.txt) where the
 * job is marked, and exits 0 whatever it decides: the Lighthouse step's own result is the job's.
 */
import { createRequire } from 'node:module';
import {
	appendFileSync,
	existsSync,
	mkdirSync,
	readdirSync,
	readFileSync,
	statSync,
} from 'node:fs';
import path from 'node:path';

/**
 * The median benchmarkIndex under which a runner is slow for Lighthouse's timings, set from CI's 44 lighthouse-newest
 * artifacts of 19 to 29 Dec 2026 (D-4198). The 40 jobs whose median was 2,553 or more never had Twenty Twenty-Five's
 * median LCP over 2,500 ms (at most 2,489); the two at 2,517 and 2,528 sat at 2,490 and 2,504 ms; the two under 2,500
 * (2,389 and 2,243) were red at 2,561 and 2,603 ms. The floor is under every ordinary runner, so their reds stay red.
 */
export const FLOOR = 2500;

/**
 * The median of a list of numbers.
 *
 * @param {number[]} values The values, at least one.
 * @return {number} Their median.
 */
const median = ( values ) => {
	const sorted = [ ...values ].sort( ( a, b ) => a - b );
	const mid = Math.floor( sorted.length / 2 );
	return sorted.length % 2 === 1
		? sorted[ mid ]
		: ( sorted[ mid - 1 ] + sorted[ mid ] ) / 2;
};

/**
 * A number as the summary writes it.
 *
 * @param {number} value The number.
 * @return {string} It, rounded, with its thousands marked.
 */
const shown = ( value ) => Math.round( value ).toLocaleString( 'en-US' );

/**
 * LCP's and TBT's gates, as lighthouserc.cjs sets them.
 *
 * @return {{lcp: number, tbt: number}} Each one's limit, in ms.
 */
export function gates() {
	const { assertions } = createRequire( import.meta.url )(
		'../lighthouserc.cjs'
	).ci.assert;
	return {
		lcp: assertions[ 'largest-contentful-paint' ][ 1 ].maxNumericValue,
		tbt: assertions[ 'total-blocking-time' ][ 1 ].maxNumericValue,
	};
}

/**
 * The reports' benchmarkIndex, and each page's LCP and TBT, from the folder lhci's upload writes, a folder a page.
 *
 * @param {string} dir The folder, tmp/lhci.
 * @return {{indexes: number[], pages: Record<string, {lcp: number[], tbt: number[]}>}} What they say.
 */
export function runsOf( dir ) {
	/** @type {number[]} */
	const indexes = [];
	/** @type {Record<string, {lcp: number[], tbt: number[]}>} */
	const pages = {};
	if ( ! existsSync( dir ) ) {
		return { indexes, pages };
	}
	for ( const page of readdirSync( dir ).sort() ) {
		const folder = path.join( dir, page );
		if ( ! statSync( folder ).isDirectory() ) {
			continue;
		}
		for ( const file of readdirSync( folder ).sort() ) {
			if ( ! file.endsWith( '.report.json' ) ) {
				continue;
			}
			const report = JSON.parse(
				readFileSync( path.join( folder, file ), 'utf8' )
			);
			indexes.push( report.environment.benchmarkIndex );
			pages[ page ] ??= { lcp: [], tbt: [] };
			pages[ page ].lcp.push(
				report.audits[ 'largest-contentful-paint' ].numericValue
			);
			pages[ page ].tbt.push(
				report.audits[ 'total-blocking-time' ].numericValue
			);
		}
	}
	return { indexes, pages };
}

/**
 * Whether the job is marked for a slow runner's rerun, and the words for its summary and its mark.
 *
 * @param {{outcome: string, indexes: number[], pages: Record<string, {lcp: number[], tbt: number[]}>, gates: {lcp: number, tbt: number}, runner: string}} run What the job measured.
 * @return {{marked: boolean, summary: string, mark?: string}} The verdict.
 */
export function verdict( { outcome, indexes, pages, gates: limits, runner } ) {
	if ( indexes.length === 0 ) {
		return {
			marked: false,
			summary:
				"Runner: no Lighthouse report gave a benchmarkIndex, so the runner's speed is not known (D-4198).",
		};
	}
	const index = median( indexes );
	const slow = index < FLOOR;
	const measured = `the median of ${ indexes.length } runs, is ${ shown(
		index
	) }, ${ slow ? 'under' : 'at or over' } the floor of ${ shown( FLOOR ) }`;
	const summary = `Runner: Lighthouse's benchmarkIndex, ${ measured } (D-4198).`;
	const over = Object.entries( pages ).flatMap( ( [ page, values ] ) =>
		[
			[ 'LCP', median( values.lcp ) > limits.lcp ],
			[ 'TBT', median( values.tbt ) > limits.tbt ],
		]
			.filter( ( [ , isOver ] ) => isOver )
			.map( ( [ metric ] ) => `${ page }'s ${ metric }` )
	);
	if ( outcome !== 'failure' || ! slow || over.length === 0 ) {
		return { marked: false, summary };
	}
	const who = runner === '' ? 'This runner' : `Runner ${ runner }`;
	return {
		marked: true,
		summary,
		mark: `${ who } is slow for Lighthouse's timings: its benchmarkIndex, ${ measured }, and ${ over.join(
			', '
		) } ${ over.length === 1 ? 'is' : 'are' } over ${
			over.length === 1 ? 'its gate' : 'their gates'
		}: rerun the job (D-4198).`,
	};
}

if (
	import.meta.url === `file://${ path.resolve( process.argv[ 1 ] ?? '' ) }`
) {
	const [ dir = 'tmp/lhci', outcome = '' ] = process.argv.slice( 2 );
	const { marked, summary, mark } = verdict( {
		outcome,
		...runsOf( dir ),
		gates: gates(),
		runner: process.env.RUNNER_NAME ?? '',
	} );
	console.log( `\n${ summary }` );
	if ( marked ) {
		const file =
			process.env.CBUILD_RUNNER_SLOW_FILE || 'tmp/runner-slow.txt';
		mkdirSync( path.dirname( file ), { recursive: true } );
		appendFileSync( file, `${ mark }\n` );
		console.error( mark );
	}
}
