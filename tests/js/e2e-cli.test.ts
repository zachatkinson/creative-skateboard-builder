// @vitest-environment node
import {
	chmodSync,
	mkdirSync,
	mkdtempSync,
	readFileSync,
	rmSync,
	writeFileSync,
} from 'node:fs';
import { tmpdir, userInfo } from 'node:os';
import path from 'node:path';
import { afterEach, beforeEach, describe, expect, it } from 'vitest';
import { cli, cliContainer, lockOf, retried } from '../e2e/support/cli';

/**
 * The browser tests' commands (D-575): every `wp-env run` loads wp-env's config, which asks api.wordpress.org for the
 * latest WordPress version even where the versions are pinned (@wordpress/env 12, lib/wordpress.js). A connection
 * dropped there fails the command before it runs, so such a failure is tried again, twice; any other is not.
 */

let dir = '';
let tries = '';

beforeEach( () => {
	dir = mkdtempSync( path.join( tmpdir(), 'cbuild-cli-' ) );
	tries = path.join( dir, 'tries' );
	writeFileSync( tries, '' );
} );

afterEach( () => {
	rmSync( dir, { recursive: true, force: true } );
} );

/**
 * A command that counts its tries, fails the first `failing` with what it is given on stderr, and prints `done` after.
 *
 * @param failing How many tries fail.
 * @param stderr  What a failed try prints on stderr.
 * @param stdout  What a failed try prints on stdout.
 */
function command( failing: number, stderr: string, stdout = '' ): string {
	return `printf x >> '${ tries }'; if [ "$(wc -c < '${ tries }')" -le ${ failing } ]; then printf '%s' '${ stdout }'; printf '%s\\n' '${ stderr }' >&2; exit 1; fi; echo done`;
}

const count = () => readFileSync( tries, 'utf8' ).length;

const dropped =
	'Error [ERR_SOCKET_CLOSED_BEFORE_CONNECTION]: Socket closed before the connection was established\n    at TLSSocket.onClose (node:net:1305:10)';

describe( 'retried', () => {
	it( 'tries a command again when wp-env lost its connection before running it, and gives what the try that worked printed', () => {
		expect( retried( command( 2, dropped ), [ 0, 0 ] ) ).toBe( 'done' );
		expect( count() ).toBe( 3 );
	} );

	it( 'gives up after three tries, saying so, with the last try’s words', () => {
		expect( () => retried( command( 9, dropped ), [ 0, 0 ] ) ).toThrow(
			/failed with exit code 1 after 3 tries\.\n.*ERR_SOCKET_CLOSED_BEFORE_CONNECTION/
		);
		expect( count() ).toBe( 3 );
	} );

	it( 'tries every other failure once', () => {
		expect( () =>
			retried(
				command( 1, 'Error: The site was never started.' ),
				[ 0, 0 ]
			)
		).toThrow(
			/failed with exit code 1\.\nError: The site was never started\./
		);
		expect( count() ).toBe( 1 );
	} );

	it( 'tries once a command that printed anything, since it ran', () => {
		expect( () =>
			retried( command( 1, dropped, 'Success: half of it' ), [ 0, 0 ] )
		).toThrow( /Success: half of it/ );
		expect( count() ).toBe( 1 );
	} );

	it( 'knows a reset, a timeout and a failed lookup as a lost connection too', () => {
		for ( const code of [
			'ECONNRESET',
			'ETIMEDOUT',
			'EAI_AGAIN',
			'socket hang up',
		] ) {
			writeFileSync( tries, '' );
			expect( retried( command( 1, `Error: ${ code }` ), [ 0 ] ) ).toBe(
				'done'
			);
			expect( count() ).toBe( 2 );
		}
	} );

	// #248: a test's first WP-CLI call ended with "exit code null" on lane 3, which is a signal's end with its name left out.
	it( 'names the signal that ended a command, which has no exit code', () => {
		// The shell that runs the command ends itself: a nested `sh -c` ended by the signal is reported by Linux's dash
		// as its own exit code 143, where macOS's sh hands its last command the process and reports the signal.
		expect( () => retried( 'kill -TERM $$', [ 0 ] ) ).toThrow(
			/^kill -TERM \$\$ was ended by the signal SIGTERM\./
		);
		expect( () => retried( 'exit 3', [ 0 ] ) ).toThrow(
			/^exit 3 failed with exit code 3\.$/
		);
	} );
} );

/**
 * A docker that answers as two sites' containers would, the second of them this checkout's on :8900, and writes each
 * call it is given to `calls`: CBUILD_DOCKER stands in for docker (D-3762).
 *
 * @param here The checkout the second site mounts.
 */
function fakeDocker( here: string ): string {
	const bin = path.join( dir, 'docker' );
	writeFileSync(
		bin,
		`#!/bin/sh
echo "$*" >> '${ path.join( dir, 'calls' ) }'
case "$*" in
	*"service=wordpress --filter publish=8900") printf 'aaa\\nbbb\\n' ;;
	*"service=wordpress --filter publish=8904") printf 'ccc\\n' ;;
	*"service=wordpress"*) ;;
	"inspect aaa "*) printf 'other-lane\\n/elsewhere\\n' ;;
	"inspect bbb "*) printf 'this-lane\\n/x\\n${ here }\\n' ;;
	"inspect ccc "*) printf 'second-site\\n${ path.join( dir, 'second' ) }\\n' ;;
	*"project=this-lane"*) printf 'cli9\\n' ;;
	*"project=second-site"*) printf 'cli7\\n' ;;
	"exec "*) echo "ran in the container" ;;
	*) exit 1 ;;
esac
`
	);
	chmodSync( bin, 0o755 );
	return bin;
}

describe( 'cliContainer', () => {
	afterEach( () => {
		delete process.env.CBUILD_DOCKER;
	} );

	it( 'finds the cli container of the site that serves the port and mounts this checkout', () => {
		process.env.CBUILD_DOCKER = fakeDocker( '/the/checkout' );
		expect( cliContainer( '8900', '/the/checkout' ) ).toBe( 'cli9' );
	} );

	it( 'finds none where no site on the port mounts this checkout, or none serves it', () => {
		process.env.CBUILD_DOCKER = fakeDocker( '/the/checkout' );
		expect( cliContainer( '8900', '/another/checkout' ) ).toBe( '' );
		expect( cliContainer( '8902', '/the/checkout' ) ).toBe( '' );
	} );

	it( 'finds none where docker can\u2019t be asked', () => {
		process.env.CBUILD_DOCKER = path.join( dir, 'no-docker' );
		expect( cliContainer( '8900', '/the/checkout' ) ).toBe( '' );
	} );
} );

describe( 'cli', () => {
	afterEach( () => {
		delete process.env.CBUILD_DOCKER;
		delete process.env.CBUILD_PORT;
		delete process.env.CBUILD_E2E_SITES;
		delete process.env.TEST_PARALLEL_INDEX;
	} );

	it( 'runs a worker\u2019s command in its own site\u2019s container, under a lock in that site\u2019s checkout (D-3766)', () => {
		const second = path.join( dir, 'second' );
		mkdirSync( path.join( second, 'tmp' ), { recursive: true } );
		process.env.CBUILD_DOCKER = fakeDocker( process.cwd() );
		process.env.CBUILD_E2E_SITES = `8900:${ process.cwd() } 8904:${ second }`;
		process.env.TEST_PARALLEL_INDEX = '1';
		expect( cli( 'wp option get blogname' ) ).toBe(
			'ran in the container'
		);
		const calls = readFileSync( path.join( dir, 'calls' ), 'utf8' );
		expect( calls ).toContain( 'publish=8904' );
		expect( calls ).not.toContain( 'publish=8900' );
		expect( calls ).toMatch( / cli7 wp option get blogname$/m );
		expect( lockOf() ).toBe(
			path.join( second, 'tmp', 'wp-env-run.lock' )
		);
	} );

	it( 'runs the command in the container with docker exec, in /var/www/html as the host\u2019s user, and looks the container up once', () => {
		process.env.CBUILD_DOCKER = fakeDocker( process.cwd() );
		process.env.CBUILD_PORT = '8900';
		expect( cli( 'wp option get blogname' ) ).toBe(
			'ran in the container'
		);
		expect( cli( 'wp option get siteurl' ) ).toBe( 'ran in the container' );
		const { uid, gid } = userInfo();
		const calls = readFileSync( path.join( dir, 'calls' ), 'utf8' )
			.trim()
			.split( '\n' );
		expect(
			calls.filter( ( call ) => call.startsWith( 'exec ' ) )
		).toEqual( [
			`exec -w /var/www/html -u ${ uid }:${ gid } cli9 wp option get blogname`,
			`exec -w /var/www/html -u ${ uid }:${ gid } cli9 wp option get siteurl`,
		] );
		expect(
			calls.filter( ( call ) => call.startsWith( 'ps ' ) )
		).toHaveLength( 2 );
	} );
} );
