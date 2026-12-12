// @vitest-environment node
import { spawnSync } from 'node:child_process';
import {
	existsSync,
	mkdirSync,
	mkdtempSync,
	readFileSync,
	rmSync,
} from 'node:fs';
import { tmpdir } from 'node:os';
import path from 'node:path';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { firefoxHome, removeFirefoxHomes } from '../e2e/support/firefox-home';

/**
 * Firefox's scratch homes (CFFIXED_USER_HOME, D-1527) go when the run ends (D-2723). macOS gives the Library and
 * Downloads that Firefox makes in one "group:everyone deny delete", so a plain delete failed on them, and six worktree
 * folders refused to go on 9 December. The teardown clears the ACLs on macOS, and only there, then deletes this lane's
 * homes and no other lane's.
 */

let root = '';

beforeEach( () => {
	root = mkdtempSync( path.join( tmpdir(), 'cbuild-firefox-home-' ) );
} );

afterEach( () => {
	if ( 'darwin' === process.platform ) {
		spawnSync( 'chmod', [ '-RN', root ] );
	}
	rmSync( root, { recursive: true, force: true } );
} );

describe( 'firefoxHome', () => {
	it( "makes the lane's and worker's own folder under the checkout's tmp/", () => {
		const home = firefoxHome( root, '8900', '2' );

		expect( home ).toBe( path.join( root, 'tmp', 'firefox-home-8900-2' ) );
		expect( existsSync( home ) ).toBe( true );
	} );
} );

describe( 'removeFirefoxHomes', () => {
	it( "removes this lane's homes and leaves another lane's", () => {
		const ours = firefoxHome( root, '8898', '0' );
		const runner = firefoxHome( root, '8898', 'runner' );
		const theirs = firefoxHome( root, '8900', '0' );

		removeFirefoxHomes( root, '8898', 'linux', vi.fn() );

		expect( existsSync( ours ) ).toBe( false );
		expect( existsSync( runner ) ).toBe( false );
		expect( existsSync( theirs ) ).toBe( true );
	} );

	it( 'clears the ACLs with chmod -RN on macOS, and never calls it elsewhere', () => {
		const home = firefoxHome( root, '8898', '0' );
		const onMac = vi.fn();
		const onLinux = vi.fn();

		removeFirefoxHomes( root, '8898', 'darwin', onMac );
		firefoxHome( root, '8898', '0' );
		removeFirefoxHomes( root, '8898', 'linux', onLinux );

		expect( onMac ).toHaveBeenCalledWith( 'chmod', [ '-RN', home ] );
		expect( onLinux ).not.toHaveBeenCalled();
	} );

	it( 'is no error when there is no tmp/ folder', () => {
		expect( () =>
			removeFirefoxHomes( root, '8898', 'linux', vi.fn() )
		).not.toThrow();
	} );

	it.runIf( 'darwin' === process.platform )(
		"removes a home whose Library carries macOS's deny-delete ACL",
		() => {
			const home = firefoxHome( root, '8898', '0' );
			const library = path.join( home, 'Library' );
			mkdirSync( path.join( library, 'Caches' ), { recursive: true } );
			// ALL-R-8 (D-2964): the ACL is read back, so a volume that takes none fails here and not by passing with a
			// plain delete.
			expect(
				spawnSync( 'chmod', [
					'+a',
					'group:everyone deny delete',
					library,
				] ).status
			).toBe( 0 );
			expect(
				spawnSync( 'ls', [ '-led', library ], { encoding: 'utf8' } )
					.stdout
			).toContain( 'group:everyone deny delete' );

			removeFirefoxHomes( root, '8898' );

			expect( existsSync( home ) ).toBe( false );
		}
	);
} );

describe( 'playwright.config.ts', () => {
	it( 'removes the homes in its global teardown', () => {
		const config = readFileSync(
			path.resolve( __dirname, '../../playwright.config.ts' ),
			'utf8'
		);
		const teardown = readFileSync(
			path.resolve( __dirname, '../e2e/support/global-teardown.ts' ),
			'utf8'
		);

		expect( config ).toContain(
			"globalTeardown: './tests/e2e/support/global-teardown.ts'"
		);
		expect( teardown ).toContain( 'removeFirefoxHomes(' );
	} );
} );
