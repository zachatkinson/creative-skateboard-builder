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

/**
 * A deck scene that lists each of its properties read, by its path.
 *
 * @return The list of what was read, and the scene.
 */
function following(): { read: string[]; placed: object } {
	const read: string[] = [];
	const followed = < T extends object >( value: T, path: string ): T =>
		new Proxy( value, {
			get( target, key, receiver ) {
				const name = `${ path }${ String( key ) }`;
				read.push( name );
				const got: unknown = Reflect.get( target, key, receiver );
				return 'object' === typeof got && null !== got
					? followed( got, `${ name }.` )
					: got;
			},
		} );
	const placed = followed(
		{
			deck: {
				width: 8,
				texture: { top: 'grip.png', bottom: 'graphic.png' },
				art: { x: 0, y: 0, scale: 1, turn: 90 },
			},
		},
		''
	);
	return { read, placed };
}

beforeEach( () => {
	order.length = 0;
	vi.clearAllMocks();
} );

describe( 'threeCallbacks.scene', () => {
	it( 'tells See it at real size which view the 3D view has drawn, once drawn (#267)', () => {
		const view = { scene, picture: { turned: true } };
		const state = { view, three: { open: true } } as unknown as State;
		hold( state );
		threeCallbacks.scene();
		expect( show ).toHaveBeenCalledWith( scene, true );
		expect( arDrawn ).toHaveBeenCalledExactlyOnceWith( state.view );
		expect( order ).toEqual( [ 'show', 'drawn', 'offer' ] );
	} );

	// Cowork's 1.11.0 review, #361 (D-3700): the store's watch follows what it reads. The board's renderer reads none
	// of the scene, and the 3D view opens outside the watch, so on the step where it opened the watch had read only
	// the scene's address, and the graphic the editor placed in the scene was not drawn until the next view.
	it( 'reads the whole scene once the 3D view is open, so a change made in place draws it again (#361)', () => {
		const { read, placed } = following();
		hold( {
			view: { scene: placed },
			three: { open: true },
		} as unknown as State );
		threeCallbacks.scene();
		expect( read ).toEqual(
			expect.arrayContaining( [
				'deck.width',
				'deck.texture.top',
				'deck.texture.bottom',
				'deck.art.turn',
			] )
		);
	} );

	// The 1.12.0 audit's PERF-2 (D-3752): while the 3D view is closed the board's renderer draws nothing, so the watch
	// reads none of the scene and serialises nothing; it reads whether the view is open, and runs again as it opens.
	it( 'reads none of the scene while the 3D view is closed, and hands it on unread', () => {
		const { read, placed } = following();
		hold( {
			view: { scene: placed },
			three: { open: false },
		} as unknown as State );
		threeCallbacks.scene();
		expect( read ).toEqual( [] );
		expect( show ).toHaveBeenCalledWith( placed, false );
	} );

	it( 'draws nothing, and says nothing drawn, for a view with no scene', () => {
		hold( { view: {} } as unknown as State );
		threeCallbacks.scene();
		expect( order ).toEqual( [ 'flatten' ] );
		expect( arDrawn ).not.toHaveBeenCalled();
	} );

	// #376 (D-3825): while the editor holds the stage nothing is drawn or read for the renderer; a total or a link the
	// view brings is still offered.
	it( 'draws nothing while the editor holds the stage, and draws once it does not', () => {
		const { read, placed } = following();
		const view = { scene: placed, picture: { turned: false } };
		const state = {
			view,
			three: { open: true },
			graphicStaged: true,
		} as unknown as State;
		hold( state );
		threeCallbacks.scene();
		expect( show ).not.toHaveBeenCalled();
		expect( arDrawn ).not.toHaveBeenCalled();
		expect( read ).toEqual( [] );
		expect( order ).toEqual( [ 'offer' ] );
		( state as unknown as { graphicStaged: boolean } ).graphicStaged =
			false;
		threeCallbacks.scene();
		expect( show ).toHaveBeenCalledTimes( 1 );
	} );
} );
