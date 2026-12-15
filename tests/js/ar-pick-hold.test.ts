/**
 * See it at real size holds Quick Look from a pick until its answer is in (#257, D-2170): the store's half, which hands
 * the pick and the answer to the Quick Look that is open, and to none where none is.
 */
import { afterEach, describe, expect, it, vi } from 'vitest';
import {
	arAnswered,
	arAtRest,
	arDrawn,
	arPicked,
	real,
	unreal,
} from '../../assets/src/builder/ar-view';
import { rooted } from '../../assets/src/builder/root';
import type { State } from '../../assets/src/builder/shape';

vi.mock( '../../assets/src/builder/ar-offered', () => ( {
	offered: vi.fn( async () => 'quicklook' ),
} ) );

/**
 * The 3D view's AR opened on Quick Look, with a double of Quick Look's half.
 */
async function opened() {
	const root = document.createElement( 'div' );
	root.innerHTML =
		'<a class="cbuild-3d__ar-anchor" rel="ar" hidden><img alt=""></a>';
	rooted( root );
	const quick = {
		changed: vi.fn(),
		hold: vi.fn(),
		answered: vi.fn(),
		offer: vi.fn(),
		press: vi.fn( () => false ),
		close: vi.fn(),
	};
	const state = {
		view: { three: { ar: true } },
		ar: arAtRest(),
	} as unknown as State;
	const given: { needs?: { behind?: () => boolean } } = {};
	arDrawn( state.view );
	await real(
		state,
		{
			ar: async () => ( {
				quickLook: ( needs: { behind?: () => boolean } ) => {
					given.needs = needs;
					return quick;
				},
			} ),
		} as never,
		() => true,
		{} as never
	);
	opens.push( state );
	return { quick, state, given };
}

/**
 * Each state a test opened Quick Look on, closed after it, passed or not (ALL-L4-1).
 */
const opens: State[] = [];

afterEach( () => {
	opens.splice( 0 ).forEach( ( state ) => unreal( state ) );
	rooted( null );
} );

describe( 'See it at real size and a pick (#257)', () => {
	it( 'holds the open Quick Look when a pick is sent, and hands it the answer', async () => {
		const { quick, state } = await opened();
		arPicked();
		expect( quick.hold ).toHaveBeenCalledOnce();
		expect( quick.answered ).not.toHaveBeenCalled();
		arAnswered();
		expect( quick.answered ).toHaveBeenCalledOnce();
		unreal( state );
		arPicked();
		arAnswered();
		expect( quick.hold ).toHaveBeenCalledOnce();
		expect( quick.answered ).toHaveBeenCalledOnce();
	} );

	// #267: the store has the answer's view at once, and the 3D view draws it a frame later.
	it( 'tells Quick Look the board is behind from a new view until the 3D view has drawn it', async () => {
		const { state, given } = await opened();
		expect( given.needs?.behind?.() ).toBe( false );
		state.view = { three: { ar: true } } as unknown as State[ 'view' ];
		expect( given.needs?.behind?.() ).toBe( true );
		arDrawn( state.view );
		expect( given.needs?.behind?.() ).toBe( false );
	} );

	// ALL-L4-9: a Quick Look closed is no longer handed the pick or its answer.
	it( 'does nothing where no Quick Look is open', async () => {
		const { quick, state } = await opened();
		unreal( state );
		arPicked();
		arAnswered();
		expect( quick.hold ).not.toHaveBeenCalled();
		expect( quick.answered ).not.toHaveBeenCalled();
	} );
} );
