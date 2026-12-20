// @vitest-environment node
import { spawnSync } from 'node:child_process';
import {
	existsSync,
	mkdirSync,
	mkdtempSync,
	readdirSync,
	rmSync,
	writeFileSync,
} from 'node:fs';
import { tmpdir } from 'node:os';
import path from 'node:path';
import { afterEach, beforeEach, describe, expect, it } from 'vitest';
import { holdAlone, holdShared } from '../e2e/support/quiet';

/**
 * A timed test's runner to itself (D-3788): with two workers on one runner, every test holds the run's quiet lock
 * shared, and a test tagged `@quiet` holds it alone, so no other worker's test runs while it measures.
 */

let dir = '';

beforeEach( () => {
	dir = mkdtempSync( path.join( tmpdir(), 'cbuild-quiet-' ) );
} );

afterEach( () => {
	rmSync( dir, { recursive: true, force: true } );
} );

/** A process ID that no longer runs. */
const deadPid = (): number => spawnSync( 'true' ).pid ?? 0;

/**
 * Whether a promise is still waiting after a while.
 *
 * @param waiting The promise.
 * @param ms      How long to give it.
 */
async function stillWaiting( waiting: Promise< unknown >, ms = 150 ) {
	const timeout = Symbol( 'waiting' );
	const won = await Promise.race( [
		waiting,
		new Promise( ( done ) => setTimeout( () => done( timeout ), ms ) ),
	] );
	return won === timeout;
}

describe( 'the quiet lock', () => {
	it( 'lets shared holders in together', async () => {
		const one = await holdShared( dir );
		const two = await holdShared( dir );
		expect( readdirSync( path.join( dir, 'shared' ) ) ).toHaveLength( 2 );
		one();
		two();
		expect( readdirSync( path.join( dir, 'shared' ) ) ).toHaveLength( 0 );
	} );

	it( 'holds a test alone until the shared holder before it lets go', async () => {
		const shared = await holdShared( dir );
		const alone = holdAlone( dir );
		expect( await stillWaiting( alone ) ).toBe( true );
		shared();
		const release = await alone;
		release();
		expect( existsSync( path.join( dir, 'alone' ) ) ).toBe( false );
	} );

	it( 'keeps a shared holder out while a test holds it alone', async () => {
		const release = await holdAlone( dir );
		const shared = holdShared( dir );
		expect( await stillWaiting( shared ) ).toBe( true );
		expect( readdirSync( path.join( dir, 'shared' ) ) ).toHaveLength( 0 );
		release();
		( await shared )();
	} );

	it( 'lets one test at a time hold it alone', async () => {
		const first = await holdAlone( dir );
		const second = holdAlone( dir );
		expect( await stillWaiting( second ) ).toBe( true );
		first();
		( await second )();
	} );

	it( 'clears what a worker that died held, shared or alone', async () => {
		mkdirSync( path.join( dir, 'shared' ), { recursive: true } );
		writeFileSync( path.join( dir, 'shared', `${ deadPid() }-gone` ), '' );
		( await holdAlone( dir ) )();
		mkdirSync( path.join( dir, 'alone' ) );
		writeFileSync(
			path.join( dir, 'alone', 'owner' ),
			`${ deadPid() } gone`
		);
		( await holdShared( dir ) )();
		expect( readdirSync( path.join( dir, 'shared' ) ) ).toHaveLength( 0 );
		expect( existsSync( path.join( dir, 'alone' ) ) ).toBe( false );
	} );
} );
