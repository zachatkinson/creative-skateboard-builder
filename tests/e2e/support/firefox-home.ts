import { execFileSync } from 'node:child_process';
import fs from 'node:fs';
import path from 'node:path';

/**
 * Firefox's scratch home on macOS (CFFIXED_USER_HOME, D-1527).
 *
 * macOS 27 protects ~/Library/Application Support/Firefox, which Playwright's Firefox build still reads for
 * profiles.ini even when given its own profile, so every launch died with "Could not find profile folder"
 * (microsoft/playwright#42768). Pointing CFFIXED_USER_HOME at a scratch directory makes Core Foundation resolve the
 * home, and that lookup, inside a folder the test run owns (Creative Search's D-022).
 *
 * One folder for each lane and parallel worker, under the checkout's tmp/: workers that run at once never share one
 * (TEST_PARALLEL_INDEX runs from 0 to the worker count, and the runner's own load has none). The run's global teardown
 * removes the lane's folders once the run ends (D-2723), so none is left to stop a worktree's removal.
 *
 * @param root  The checkout.
 * @param port  The lane's browser site's port, CBUILD_PORT.
 * @param index The worker's TEST_PARALLEL_INDEX, or "runner".
 * @return The folder, made.
 */
export function firefoxHome( root: string, port: string, index: string ) {
	const home = path.join( root, 'tmp', `firefox-home-${ port }-${ index }` );
	fs.mkdirSync( home, { recursive: true } );
	return home;
}

type Run = ( command: string, args: string[] ) => unknown;

/**
 * The lane's scratch homes removed, another lane's left (D-2723). macOS gives the Library and Downloads Firefox makes in
 * one "group:everyone deny delete" ACL, which refused every delete, a worktree's removal included, so the ACLs are
 * cleared first with `chmod -RN`. Linux's chmod has no -N, and Firefox there sets no ACL, so it is never called there.
 *
 * @param root     The checkout.
 * @param port     The lane's browser site's port, CBUILD_PORT.
 * @param platform The platform, process.platform's.
 * @param run      Runs a command, execFileSync's.
 */
export function removeFirefoxHomes(
	root: string,
	port: string,
	platform: string = process.platform,
	run: Run = execFileSync
) {
	const tmp = path.join( root, 'tmp' );
	const prefix = `firefox-home-${ port }-`;
	const homes = fs.existsSync( tmp )
		? fs
				.readdirSync( tmp )
				.filter( ( name ) => name.startsWith( prefix ) )
				.map( ( name ) => path.join( tmp, name ) )
		: [];
	for ( const home of homes ) {
		if ( 'darwin' === platform ) {
			run( 'chmod', [ '-RN', home ] );
		}
		fs.rmSync( home, { recursive: true, force: true } );
	}
}
