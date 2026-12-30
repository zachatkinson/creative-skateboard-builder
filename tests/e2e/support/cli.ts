import { execSync } from 'node:child_process';
import { userInfo } from 'node:os';
import { withLock } from './lock';
import { siteOf, siteTmp, type Site } from './site';

/**
 * The one way the browser tests reach the browser site's command line (D-422). Every `wp-env run` reads wp-env's cache
 * file, changes a key and writes the file back, not atomically (@wordpress/env 12, lib/cache.js, setCache()), and a
 * read that meets a file mid-write gives an empty cache. Two at once, from two of Playwright's workers, can write back
 * a cache with only the WordPress version left in it, and every `wp-env run` after says the site was never started.
 * So one runs at a time, in every worker: the lock is a directory in the site's checkout's tmp/, which is the lane's
 * own; a run with two sites (CBUILD_E2E_SITES, D-3766) has a wp-env cache and a lock for each.
 *
 * @param site The site, this worker's by default.
 */
export const lockOf = ( site: Site = siteOf() ): string =>
	siteTmp( 'wp-env-run.lock', site );

/**
 * What wp-env says when it lost its connection to api.wordpress.org while loading its config, before the command ran:
 * every `wp-env run` asks there for the latest WordPress version, pinned versions or not (@wordpress/env 12,
 * lib/wordpress.js, getLatestWordPressVersion()). CI run 46120019654 lost one test to it (D-575).
 */
export const DROPPED =
	/ERR_SOCKET_CLOSED_BEFORE_CONNECTION|ECONNRESET|ETIMEDOUT|EAI_AGAIN|socket hang up/;

/**
 * Waits, holding the thread: the helpers are synchronous, as `execSync` is.
 *
 * @param ms How long, in milliseconds.
 */
function pause( ms: number ): void {
	// Fixed wait: the span between tries is the caller's, and there is no signal to wait on.
	Atomics.wait( new Int32Array( new SharedArrayBuffer( 4 ) ), 0, 0, ms );
}

/**
 * Where a site's commands run: in its checkout, with its port, as tools/e2e-site.sh and wp-env read them there. The
 * run's own checkout and port need nothing.
 *
 * @param site The site.
 */
function placeOf( site: Site ): { cwd?: string; env?: NodeJS.ProcessEnv } {
	if ( site.root === process.cwd() ) {
		return {};
	}
	return {
		cwd: site.root,
		env: { ...process.env, CBUILD_PORT: site.port },
	};
}

/**
 * Runs a shell command on the host and gives back what it printed, trimmed. A try that failed on a lost connection,
 * having printed nothing on stdout, so before the command ran, is tried again after each pause; any other failure
 * throws at once. A failure throws with what it said on stderr and stdout, which wp-env and WP-CLI print their reasons
 * to: the tests' helpers used to throw stderr away. A command a signal ended is said to be, by the signal's name.
 *
 * @param command The command.
 * @param pauses  The waits before each try after the first, in milliseconds: so its tries are one more.
 * @param site    The site whose checkout and port it runs with, this worker's by default.
 */
export function retried(
	command: string,
	pauses: readonly number[] = [ 2000, 5000 ],
	site: Site = siteOf()
): string {
	for ( let at = 0; ; at++ ) {
		try {
			return execSync( command, {
				stdio: [ 'ignore', 'pipe', 'pipe' ],
				encoding: 'utf8',
				...placeOf( site ),
			} ).trim();
		} catch ( error ) {
			const failed = error as {
				status?: number | null;
				signal?: string | null;
				stderr?: string;
				stdout?: string;
			};
			const again =
				at < pauses.length &&
				! failed.stdout?.trim() &&
				DROPPED.test( failed.stderr ?? '' );
			if ( again ) {
				pause( pauses[ at ] ?? 0 );
				continue;
			}
			const tried = at > 0 ? ` after ${ at + 1 } tries` : '';
			// A command a signal ended has no exit code: its signal says why (#248).
			const ended = failed.signal
				? `was ended by the signal ${ failed.signal }`
				: `failed with exit code ${ failed.status }`;
			throw new Error(
				[
					`${ command } ${ ended }${ tried }.`,
					failed.stderr?.trim(),
					failed.stdout?.trim(),
				]
					.filter( Boolean )
					.join( '\n' )
			);
		}
	}
}

/**
 * Runs a shell command on the host under the site's lock, in its checkout, tried again where wp-env lost its
 * connection (retried()).
 *
 * @param command The command.
 * @param site    The site, this worker's by default.
 */
export function locked( command: string, site: Site = siteOf() ): string {
	return withLock( lockOf( site ), () =>
		retried( command, undefined, site )
	);
}

/**
 * The docker command: CBUILD_DOCKER stands in for it in tests/js/e2e-cli.test.ts, as in tools/docker-retry.sh.
 */
const docker = (): string => process.env.CBUILD_DOCKER || 'docker';

/**
 * What docker says of a container that has gone since it was found: a site restarted mid-run has new ones.
 */
const GONE = /No such container|is not running/;

/**
 * Runs a docker command, giving what it printed, or nothing where it failed.
 *
 * @param args The command after `docker`.
 */
function ask( args: string ): string {
	try {
		return execSync( `${ docker() } ${ args }`, {
			stdio: [ 'ignore', 'pipe', 'ignore' ],
			encoding: 'utf8',
		} ).trim();
	} catch {
		return '';
	}
}

/**
 * The browser site's cli container, as tools/wp-env-site.sh finds the integration site's: the Compose project of the
 * wordpress container that serves `port` and mounts `here`, and that project's cli service. Nothing where none is
 * running, or docker can't be asked.
 *
 * @param port The site's port: CBUILD_PORT, which picks the lane's site.
 * @param here The checkout the site mounts.
 */
export function cliContainer( port: string, here: string ): string {
	for ( const id of ask(
		`ps -q --filter label=com.docker.compose.service=wordpress --filter publish=${ port }`
	)
		.split( '\n' )
		.filter( Boolean ) ) {
		const [ project = '', ...mounts ] = ask(
			`inspect ${ id } --format '{{index .Config.Labels "com.docker.compose.project"}}{{range .Mounts}}{{println}}{{.Source}}{{end}}'`
		).split( '\n' );
		if ( '' !== project && mounts.includes( here ) ) {
			return (
				ask(
					`ps -q --filter label=com.docker.compose.project=${ project } --filter label=com.docker.compose.service=cli`
				).split( '\n' )[ 0 ] ?? ''
			);
		}
	}
	return '';
}

/**
 * The cli container this worker found for each site, by its port, looked for on its first command and again after one
 * that had gone; nothing where none was found.
 */
const found = new Map< string, string >();

/**
 * Forget the containers found, so the next command looks again: the unit tests' fake docker is another for each
 * test, and a container one found must not answer for the next (TJS-29).
 */
export function forgetContainers(): void {
	found.clear();
}

/**
 * Runs a command in the browser site's cli container, under the lock (D-422), tried again where the channel lost its
 * connection (retried()). It goes straight to the container with `docker exec`, as `wp-env run` does through
 * `docker compose exec` (@wordpress/env 12, lib/runtime/docker/index.js, _spawnCommandDirectly()): in /var/www/html,
 * as the host's user. That skips the second or so wp-env takes to load its config and ask api.wordpress.org for
 * WordPress's latest version on every call (1.4 s a call on CI, D-3762). Where the container can't be found, or has
 * gone since, the command goes through `npx wp-env run cli` as before.
 *
 * @param command The command, after `wp-env run cli --`.
 * @param site    The site, this worker's by default (D-3766).
 */
export function cli( command: string, site: Site = siteOf() ): string {
	return withLock( lockOf( site ), () => {
		const container =
			found.get( site.port ) ?? cliContainer( site.port, site.root );
		found.set( site.port, container );
		const viaWpEnv = () =>
			retried( `npx wp-env run cli -- ${ command }`, undefined, site );
		if ( '' === container ) {
			return viaWpEnv();
		}
		const { uid, gid } = userInfo();
		try {
			return retried(
				`${ docker() } exec -w /var/www/html -u ${ uid }:${ gid } ${ container } ${ command }`,
				undefined,
				site
			);
		} catch ( error ) {
			if ( ! GONE.test( ( error as Error ).message ) ) {
				throw error;
			}
			found.delete( site.port );
			return viaWpEnv();
		}
	} );
}

/**
 * Runs WP-CLI in the browser site.
 *
 * @param command The command, after `wp`.
 * @param site    The site, this worker's by default.
 */
export function wp( command: string, site: Site = siteOf() ): string {
	return cli( `wp ${ command }`, site );
}

/**
 * Opens every box of the product editor for the administrator, as a test that opens it expects (#282, D-2454). A
 * click that lands on a box's heading, as one on webkit-phone did when the page moved under it (CI run 48152508532),
 * shuts the box, and WordPress keeps that for the user: every test after it found Product data shut and its tabs
 * hidden. So each test that opens the editor starts with none shut or hidden.
 *
 * @param fixture A file of tests/e2e/fixtures to run in the same call, by its name without `.php`: the product the
 *                test edits, written again as the fixture makes it, so the test starts from that whatever the one
 *                before it saved (ALL-K-3, D-3000). One call, as each `wp-env run` costs a second or two.
 * @param more    PHP of the test's own to run in the same call, after the rest, for the same reason (D-3762).
 */
export function openProductBoxes( fixture = '', more = '' ): void {
	const again =
		'' === fixture
			? ''
			: ` require WP_PLUGIN_DIR . '/creative-skateboard-builder/tests/e2e/fixtures/${ fixture }.php';`;
	wp(
		`eval "delete_user_meta( 1, 'closedpostboxes_product' ); delete_user_meta( 1, 'metaboxhidden_product' );${ again }${
			'' === more ? '' : ` ${ more }`
		}"`
	);
}
