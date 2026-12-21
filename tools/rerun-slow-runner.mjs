/**
 * Whether CI's failed run is rerun once by itself (D-3862): only where every failed job said the failure was its
 * runner's, never on a judgement. A job says so with the step MARK, which ci.yml runs where the runner's own check
 * failed (tools/benchmark-integration.sh, D-3778). The first attempt alone is rerun; a second failure is a person's.
 *
 *   node tools/rerun-slow-runner.mjs <jobs.jsonl> <attempt>
 *
 * <jobs.jsonl> is the attempt's jobs as GitHub's API gives them, one a line (gh api …/attempts/<n>/jobs --jq
 * '.jobs[]'). It prints the reason, writes it to the job's summary, and `rerun=true` or `rerun=false` to
 * $GITHUB_OUTPUT where they are set. It exits 0 whatever it decides.
 */
import { appendFileSync, readFileSync } from 'node:fs';
import path from 'node:path';

/** The step's name in ci.yml that marks a job whose runner said it is too slow. */
export const MARK = 'Runner too slow, marked for one rerun';

/**
 * A job as GitHub's API gives it, with what this reads.
 *
 * @typedef {{name: string, conclusion: string|null, steps?: {name: string, conclusion: string|null}[]}} Job
 */

/** A job's conclusions that are no failure. */
const PASSED = new Set( [ 'success', 'skipped', 'neutral' ] );

/**
 * Whether to rerun the failed jobs, and why.
 *
 * @param {number} attempt The run's attempt, from 1.
 * @param {Job[]}  jobs    The attempt's jobs.
 * @return {{rerun: boolean, reason: string}} The decision.
 */
export function decide( attempt, jobs ) {
	if ( ! Number.isInteger( attempt ) || attempt < 1 ) {
		return {
			rerun: false,
			reason: `Not rerun: the attempt, ${ attempt }, is not a number from 1.`,
		};
	}
	if ( attempt > 1 ) {
		return {
			rerun: false,
			reason: `Not rerun: this is attempt ${ attempt }, and only the first is rerun by itself.`,
		};
	}
	const failed = jobs.filter(
		( job ) => ! PASSED.has( job.conclusion ?? '' )
	);
	if ( failed.length === 0 ) {
		return { rerun: false, reason: 'Not rerun: no job failed.' };
	}
	const unmarked = failed.filter(
		( job ) =>
			! ( job.steps ?? [] ).some(
				( step ) => step.name === MARK && step.conclusion === 'success'
			)
	);
	if ( unmarked.length > 0 ) {
		return {
			rerun: false,
			reason: `Not rerun: ${ unmarked.length } of the ${ failed.length } failed jobs did not say their runner was too slow (${ unmarked
				.map( ( job ) => job.name )
				.join( ', ' ) }).`,
		};
	}
	return {
		rerun: true,
		reason: `Rerun once: each of the ${ failed.length } failed jobs said its runner was too slow (${ failed
			.map( ( job ) => job.name )
			.join( ', ' ) }).`,
	};
}

/**
 * The jobs of a JSON-lines file.
 *
 * @param {string} text The file's text.
 * @return {object[]} The jobs.
 */
export function jobsOf( text ) {
	return text
		.split( '\n' )
		.filter( ( line ) => line.trim() !== '' )
		.map( ( line ) => JSON.parse( line ) );
}

if (
	import.meta.url === `file://${ path.resolve( process.argv[ 1 ] ?? '' ) }`
) {
	const [ file, attempt ] = process.argv.slice( 2 );
	const { rerun, reason } = decide(
		Number( attempt ),
		jobsOf( readFileSync( file, 'utf8' ) )
	);
	console.log( reason );
	if ( process.env.GITHUB_STEP_SUMMARY ) {
		appendFileSync( process.env.GITHUB_STEP_SUMMARY, `${ reason }\n` );
	}
	if ( process.env.GITHUB_OUTPUT ) {
		appendFileSync( process.env.GITHUB_OUTPUT, `rerun=${ rerun }\n` );
	}
}
