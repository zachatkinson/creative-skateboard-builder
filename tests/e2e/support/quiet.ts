import { randomUUID } from 'node:crypto';
import {
	mkdirSync,
	readFileSync,
	readdirSync,
	rmSync,
	writeFileSync,
} from 'node:fs';
import path from 'node:path';

/**
 * A timed test's runner to itself (D-3788). With two sites, two Playwright workers run on one CI runner (D-3766), and
 * a test that times the page, as the motion gate times each interaction under a CPU slowed four times, measured the
 * other worker's browser and site as well, it was thought, from run 50565298547's chromium-phone shard, whose deck
 * moment took 232 ms over the 200 the test holds. The deck is the test's first press, and #437 found what the first
 * press also carried: the page's first pointer input held Chromium's next frame 33 to 44 ms, at any CPU rate, until
 * the tests put the pointer in the page first (support/interactions.ts, D-4236). A second worker still slows what is
 * timed, so every test holds the run's quiet lock shared, and a test tagged `@quiet` holds it alone: it waits for the
 * other worker's test in hand to end, and the other worker's next test waits for it.
 *
 * The lock is a folder: `shared/` holds a file a shared holder, and `alone/` is made, atomically, by the test that
 * holds it alone, with its holder written in it. Each side writes first and looks second, so of a shared holder and a
 * test that would be alone, at least one sees the other and waits. A holder whose process has died is cleared.
 */

const OWNER = 'owner';

/** How long a waiter waits between looks, in milliseconds. */
const LOOK = 50;

const pause = ( ms: number ) =>
	// Fixed wait: the pause between two looks at a lock other processes hold, which send this one no signal.
	new Promise< void >( ( done ) => setTimeout( done, ms ) );

/**
 * Whether a process is still running. EPERM is a process that runs as another user: alive.
 *
 * @param pid The process ID.
 */
function alive( pid: number ): boolean {
	if ( ! ( pid > 0 ) ) {
		return false;
	}
	try {
		process.kill( pid, 0 );
		return true;
	} catch ( error ) {
		return 'EPERM' === ( error as NodeJS.ErrnoException ).code;
	}
}

/**
 * Whether a test holds the lock alone. A holder that died is cleared, and one between its `mkdir` and its write
 * counts as holding.
 *
 * @param dir The lock's folder.
 */
function heldAlone( dir: string ): boolean {
	const alone = path.join( dir, 'alone' );
	let owner: string;
	try {
		owner = readFileSync( path.join( alone, OWNER ), 'utf8' );
	} catch ( error ) {
		if ( 'ENOENT' !== ( error as NodeJS.ErrnoException ).code ) {
			throw error;
		}
		try {
			readdirSync( alone );
			return true;
		} catch {
			return false;
		}
	}
	if ( alive( Number( owner.split( ' ' )[ 0 ] ) ) ) {
		return true;
	}
	rmSync( alone, { recursive: true, force: true } );
	return false;
}

/**
 * The shared holders other than `mine` whose process still runs; the files of those that died are removed.
 *
 * @param shared The `shared/` folder.
 * @param mine   A file of this process's own, left out.
 */
function others( shared: string, mine = '' ): string[] {
	return readdirSync( shared ).filter( ( name ) => {
		if ( name === mine ) {
			return false;
		}
		if ( alive( Number( name.split( '-' )[ 0 ] ) ) ) {
			return true;
		}
		rmSync( path.join( shared, name ), { force: true } );
		return false;
	} );
}

/**
 * Holds the lock shared, once no test holds it alone.
 *
 * @param dir The lock's folder.
 * @return What lets it go.
 */
export async function holdShared( dir: string ): Promise< () => void > {
	const shared = path.join( dir, 'shared' );
	mkdirSync( shared, { recursive: true } );
	const mine = path.join( shared, `${ process.pid }-${ randomUUID() }` );
	for (;;) {
		if ( ! heldAlone( dir ) ) {
			writeFileSync( mine, '' );
			if ( ! heldAlone( dir ) ) {
				return () => rmSync( mine, { force: true } );
			}
			rmSync( mine, { force: true } );
		}
		await pause( LOOK );
	}
}

/**
 * Holds the lock alone: first the `alone/` folder, which keeps new shared holders out, then until no other shared
 * holder is left.
 *
 * @param dir The lock's folder.
 * @return What lets it go.
 */
export async function holdAlone( dir: string ): Promise< () => void > {
	const shared = path.join( dir, 'shared' );
	const alone = path.join( dir, 'alone' );
	mkdirSync( shared, { recursive: true } );
	const me = `${ process.pid } ${ randomUUID() }`;
	for (;;) {
		try {
			mkdirSync( alone );
			writeFileSync( path.join( alone, OWNER ), me );
			break;
		} catch ( error ) {
			if ( 'EEXIST' !== ( error as NodeJS.ErrnoException ).code ) {
				throw error;
			}
		}
		heldAlone( dir );
		await pause( LOOK );
	}
	while ( others( shared ).length > 0 ) {
		await pause( LOOK );
	}
	return () => rmSync( alone, { recursive: true, force: true } );
}
