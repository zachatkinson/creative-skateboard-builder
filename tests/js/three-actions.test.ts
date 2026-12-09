/**
 * The 3D view's scene drawn for each view (1.4.0, #139): what the store's watch hands the renderer, and what it tells
 * See it at real size once the view is drawn (#267, D-2210).
 */
import { beforeEach, describe, expect, it, vi } from 'vitest';
import type { State } from '../../assets/src/builder/shape';

const order: string[] = [];
const show = vi.fn( () => order.push( 'show' ) );
const scene = { deck: {} };

vi.mock( '../../assets/src/builder/three-view', () => ( {
	flatten: vi.fn( () => order.push( 'flatten' ) ),
	renderer: { show },
	rise: vi.fn(),
	solid: vi.fn( () => false ),
	soon: vi.fn(),
	tricks: {},
} ) );

vi.mock( '../../assets/src/builder/picture', () => ( {
	nudgeOf: vi.fn(),
	placeOf: vi.fn(),
	trickOf: vi.fn(),
	scened: vi.fn( ( view: { scene?: unknown } ) => view.scene ?? null ),
} ) );

const arDrawn = vi.fn( () => order.push( 'drawn' ) );
const offerAgain = vi.fn( () => order.push( 'offer' ) );
vi.mock( '../../assets/src/builder/ar-view', () => ( {
	arDrawn,
	offerAgain,
} ) );

const { hold } = await import( '../../assets/src/builder/store-state' );
const { threeCallbacks } =
	await import( '../../assets/src/builder/three-actions' );

beforeEach( () => {
	order.length = 0;
	vi.clearAllMocks();
} );

describe( 'threeCallbacks.scene', () => {
	it( 'tells See it at real size which view the 3D view has drawn, once drawn (#267)', () => {
		const view = { scene, picture: { turned: true } };
		const state = { view } as unknown as State;
		hold( state );
		threeCallbacks.scene();
		expect( show ).toHaveBeenCalledWith( scene, true );
		expect( arDrawn ).toHaveBeenCalledExactlyOnceWith( state.view );
		expect( order ).toEqual( [ 'show', 'drawn', 'offer' ] );
	} );

	it( 'draws nothing, and says nothing drawn, for a view with no scene', () => {
		hold( { view: {} } as unknown as State );
		threeCallbacks.scene();
		expect( order ).toEqual( [ 'flatten' ] );
		expect( arDrawn ).not.toHaveBeenCalled();
	} );
} );
