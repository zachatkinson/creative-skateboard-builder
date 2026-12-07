/**
 * See it at real size holds Quick Look from a pick until its answer is in (#257, D-2170): the store's half, which hands
 * the pick and the answer to the Quick Look that is open, and to none where none is.
 */
import { afterEach, describe, expect, it, vi } from 'vitest';
import {
	arAnswered,
	arAtRest,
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
	await real(
		state,
		{ ar: async () => ( { quickLook: () => quick } ) } as never,
		() => true,
		{} as never
	);
	return { quick, state };
}

afterEach( () => {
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

	it( 'does nothing where no Quick Look is open', () => {
		expect( () => {
			arPicked();
			arAnswered();
		} ).not.toThrow();
	} );
} );
