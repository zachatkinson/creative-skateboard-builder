/**
 * Which of CI's failed jobs are rerun by themselves (D-3862, D-3866): only a job that said its runner was too slow,
 * never one on a judgement. A job says so with the step MARK, which ci.yml runs where the runner's own check failed
 * with its verdict (tools/runner-check.php, the benchmarks' by tools/benchmark-integration.sh), where Lighthouse was red
 * on its timings on a slow runner (tools/lhci-runner.mjs, D-4198), and nowhere else. A
 * browser group's job whose shard said so carries FOLLOW instead: it failed because the shard did, and is rerun
 * with it. A run is rerun by itself at most twice: attempts 1 and 2 may be, attempt 3 is a person's.
 *
 * - Every failed job marked, or following: `gh run rerun <id> --failed`, the whole red in one attempt.
 * - A failed job that is neither, beside a marked one: the marked job alone (`gh run rerun --job <id>`), so the
 *   other red is never rerun and still shows. The API reruns one job a request, its dependents with it, and the run
 *   is in progress until that attempt ends, so a second marked job
 *   waits for the next attempt.
 * - No marked job: nothing.
 *
 *   node tools/rerun-slow-runner.mjs <jobs.jsonl> <attempt>
 *
 * <jobs.jsonl> is the run's jobs, the latest attempt of each, as GitHub's API gives them, one a line (gh api
 * …/runs/<id>/jobs?filter=latest --jq '.jobs[]'). It prints the reason, writes it to the job's summary, and
 * `action=none|failed|job` and `job=<id>` to $GITHUB_OUTPUT where they are set. It exits 0 whatever it decides.
 */
import { appendFileSync, readFileSync } from 'node:fs';
import path from 'node:path';

/** The step's name in ci.yml that marks a job whose runner said it is too slow. */
export const MARK = 'Runner too slow, marked for one rerun';

/** The step's name in ci.yml that marks a browser group's job whose shard said its runner was too slow. */
export const FOLLOW = "A shard's runner too slow, marked to follow its rerun";

/** The last attempt that is rerun by itself. */
const LAST = 2;

/**
 * A job as GitHub's API gives it, with what this reads.
 *
 * @typedef {{id: number, name: string, conclusion: string|null, steps?: {name: string, conclusion: string|null}[]}} Job
 */

/** A job's conclusions that are no failure. */
const PASSED = new Set( [ 'success', 'skipped', 'neutral' ] );

/**
 * Whether a job ran the step named, and it succeeded.
 *
 * @param {Job}    job  The job.
 * @param {string} name The step's name.
 * @return {boolean} Whether it did.
 */
const carries = ( job, name ) =>
	( job.steps ?? [] ).some(
		( step ) => step.name === name && step.conclusion === 'success'
	);

/**
 * The jobs' names, for a reason.
 *
 * @param {Job[]} jobs The jobs.
 * @return {string} Their names.
 */
const names = ( jobs ) => jobs.map( ( job ) => job.name ).join( ', ' );

/**
 * What to rerun, and why.
 *
 * @param {number} attempt The run's attempt, from 1.
 * @param {Job[]}  jobs    The run's jobs, the latest attempt of each.
 * @return {{action: 'none'|'failed'|'job', job?: number, reason: string}} The decision.
 */
export function decide( attempt, jobs ) {
	if ( ! Number.isInteger( attempt ) || attempt < 1 ) {
		return {
			action: 'none',
			reason: `Not rerun: the attempt, ${ attempt }, is not a number from 1.`,
		};
	}
	if ( attempt > LAST ) {
		return {
			action: 'none',
			reason: `Not rerun: this is attempt ${ attempt }, and a run is rerun by itself at most twice.`,
		};
	}
	const failed = jobs.filter(
		( job ) => ! PASSED.has( job.conclusion ?? '' )
	);
	if ( failed.length === 0 ) {
		return { action: 'none', reason: 'Not rerun: no job failed.' };
	}
	const marked = failed.filter( ( job ) => carries( job, MARK ) );
	if ( marked.length === 0 ) {
		return {
			action: 'none',
			reason: 'Not rerun: no failed job said its runner was too slow.',
		};
	}
	const following = failed.filter(
		( job ) => ! marked.includes( job ) && carries( job, FOLLOW )
	);
	const own = failed.filter(
		( job ) => ! marked.includes( job ) && ! following.includes( job )
	);
	const which = `attempt ${ attempt } of the ${ LAST + 1 } a run may reach`;
	if ( own.length === 0 ) {
		const follows =
			following.length > 0
				? `, or follows a shard that did (${ names( following ) })`
				: '';
		return {
			action: 'failed',
			reason: `Rerun the failed jobs (${ which }): each of the ${ failed.length } failed jobs said its runner was too slow (${ names( marked ) })${ follows }.`,
		};
	}
	const [ first, ...rest ] = marked;
	const waiting =
		rest.length > 0
			? ` The other job whose runner was too slow (${ names( rest ) }) waits for the next attempt.`
			: '';
	return {
		action: 'job',
		job: first.id,
		reason: `Rerun ${ first.name } alone (${ which }): its runner was too slow. Not rerun: the ${ own.length } failed jobs that did not say so (${ names( own ) }).${ waiting }`,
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
	const { action, job, reason } = decide(
		Number( attempt ),
		jobsOf( readFileSync( file, 'utf8' ) )
	);
	console.log( reason );
	if ( process.env.GITHUB_STEP_SUMMARY ) {
		appendFileSync( process.env.GITHUB_STEP_SUMMARY, `${ reason }\n` );
	}
	if ( process.env.GITHUB_OUTPUT ) {
		appendFileSync(
			process.env.GITHUB_OUTPUT,
			`action=${ action }\njob=${ job ?? '' }\n`
		);
	}
}
