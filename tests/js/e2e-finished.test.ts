// @vitest-environment node
import { describe, expect, it } from 'vitest';
import { animationsFinished } from '../e2e/support/finished';

interface Fake {
	playState: string;
	finished: Promise< unknown >;
	effect: { getComputedTiming: () => { endTime: number } };
}

/**
 * An animation that runs until `end()` is called, or one already done.
 *
 * @param endTime The animation's end, Infinity for one that never ends.
 */
const animation = ( endTime = 200 ) => {
	let end: () => void = () => undefined;
	let fail: () => void = () => undefined;
	const made: Fake = {
		playState: 'running',
		finished: new Promise( ( resolve, reject ) => {
			end = () => {
				made.playState = 'finished';
				resolve( made );
			};
			fail = () => {
				made.playState = 'idle';
				reject( new Error( 'AbortError' ) );
			};
		} ),
		effect: { getComputedTiming: () => ( { endTime } ) },
	};
	return { made, end: () => end(), cancel: () => fail() };
};

/**
 * An element whose animations are the list given, read again at each ask.
 *
 * @param list What gives the animations running now.
 */
const element = ( list: () => Fake[] ) =>
	( { getAnimations: list } ) as unknown as Element;

/**
 * Whether the promise has settled once the microtasks queued so far have run.
 *
 * @param promise The promise.
 */
const settled = async ( promise: Promise< unknown > ) => {
	let done = false;
	void promise.then( () => ( done = true ) );
	for ( let turn = 0; turn < 10; turn++ ) {
		await Promise.resolve();
	}
	return done;
};

/**
 * The read of a style after its transitions (#309, D-2791): a theme's button can carry a transition on every property,
 * so a colour read when its width has settled can be one between, as the footer's Next ring read 1.51:1 once.
 */
describe( 'the wait for an element’s animations to finish', () => {
	it( 'is done at once where nothing runs', async () => {
		expect(
			await settled( animationsFinished( element( () => [] ) ) )
		).toBe( true );
	} );

	it( 'waits for each running transition, and one that starts as another ends', async () => {
		const first = animation();
		const second = animation();
		let list = [ first.made ];
		const waiting = animationsFinished( element( () => list ) );
		expect( await settled( waiting ), 'the first runs' ).toBe( false );
		list = [ first.made, second.made ];
		first.end();
		expect( await settled( waiting ), 'the second started' ).toBe( false );
		second.end();
		expect( await settled( waiting ) ).toBe( true );
	} );

	it( 'takes a cancelled transition as done, and leaves one that never ends', async () => {
		const cancelled = animation();
		const endless = animation( Infinity );
		const waiting = animationsFinished(
			element( () => [ cancelled.made, endless.made ] )
		);
		expect( await settled( waiting ) ).toBe( false );
		cancelled.cancel();
		expect( await settled( waiting ) ).toBe( true );
	} );
} );
