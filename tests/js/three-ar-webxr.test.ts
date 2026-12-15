/**
 * WebXR's half of the AR chunk (M16, D-906, D-907, D-911, D-912): the session asked for inside the press with the
 * features D-906 names and never the camera's images or light; the stage's renderer lent and given back; the board
 * placed at once by a tap where the floor is hit, held by an anchor where one is offered, and turned by the Turn
 * buttons and a drag, never while the session is not visible; and every way a session ends giving back the loop,
 * the listeners and the focus.
 */
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import {
	BoxGeometry,
	DirectionalLight,
	Group,
	HemisphereLight,
	Matrix4,
	Mesh,
	MeshStandardMaterial,
	Vector3,
	type Object3D,
} from 'three';
import { declined } from '../../assets/src/builder/three/ar/declined';
import { DRAG, SLOP } from '../../assets/src/builder/three/ar/held';
import {
	webXr,
	type Needs,
	type WebXr,
} from '../../assets/src/builder/three/ar/webxr';
import { KEYS } from '../../assets/src/builder/three/steps';

/**
 * A pose at a place on the floor, in metres, as a hit or an anchor gives it.
 * @param x
 * @param y
 * @param z
 */
function pose( x: number, y: number, z: number ) {
	return {
		transform: {
			matrix: new Matrix4().makeTranslation( x, y, z ).toArray(),
		},
	};
}

/** The session the stub grants: an event target with the parts the module reads. */
class Session extends EventTarget {
	visibilityState: 'visible' | 'visible-blurred' | 'hidden' = 'visible';
	domOverlayState: { type: string } | null = { type: 'screen' };
	ended = 0;
	source = { cancel: vi.fn() };
	hitTest = vi.fn( async () => this.source );
	space = vi.fn( async () => ( { viewer: true } ) );
	requestReferenceSpace = this.space;
	requestHitTestSource:
		( ( init: unknown ) => Promise< unknown > ) | undefined = this.hitTest;
	end = vi.fn( async () => {
		if ( 0 === this.ended++ ) {
			this.dispatchEvent( new Event( 'end' ) );
		}
	} );
	/**
	 * The page's visibility changes, as the system says.
	 * @param state
	 */
	show( state: Session[ 'visibilityState' ] ): void {
		this.visibilityState = state;
		this.dispatchEvent( new Event( 'visibilitychange' ) );
	}
	/** A tap on the floor, outside the overlay's controls. */
	tap(): void {
		this.dispatchEvent( new Event( 'select' ) );
	}
}

/** The renderer lent: three's WebGLRenderer's XR parts, recorded. */
function lent() {
	const canvas = document.createElement( 'canvas' );
	const floor = { floor: true };
	const made = {
		domElement: canvas,
		loop: null as ( ( time: number, frame?: unknown ) => void ) | null,
		rendered: [] as Object3D[],
		ends: 0,
		xr: {
			enabled: false,
			setReferenceSpaceType: vi.fn(),
			setSession: vi.fn( async ( session: Session ) => {
				// Three listens for the end itself, before the module does.
				session.addEventListener( 'end', () => made.ends++ );
			} ),
			getReferenceSpace: vi.fn( () => floor ),
		},
		setAnimationLoop: vi.fn(
			( run: ( ( time: number, frame?: unknown ) => void ) | null ) => {
				made.loop = run;
			}
		),
		render: vi.fn( ( scene: Object3D ) => {
			made.rendered.push( scene );
		} ),
	};
	return { made, floor };
}

/**
 * A frame whose hit test finds the floor at a place, or nowhere, and whose anchors stand where the test says.
 * @param at
 * @param anchor
 * @param anchor.space
 * @param anchor.at
 */
function frame(
	at: [ number, number, number ] | null,
	anchor?: { space: object; at: [ number, number, number ] | null }
) {
	const anchored = vi.fn( async () => ( {
		anchorSpace: anchor?.space,
		delete: vi.fn(),
	} ) );
	return {
		anchored,
		getHitTestResults: vi.fn( () =>
			at
				? [
						{
							getPose: () => pose( ...at ),
							...( anchor ? { createAnchor: anchored } : {} ),
						},
					]
				: []
		),
		getPose: vi.fn( () => ( anchor?.at ? pose( ...anchor.at ) : null ) ),
	};
}

/** The board the 3D view draws, in millimetres and z up, a deck whose graphic did not arrive. */
function board(): Group {
	const made = new Group();
	made.name = 'board';
	const deck = new Group();
	deck.userData.slot = 'deck';
	const material = new MeshStandardMaterial();
	material.userData.texture = '/graphic.png';
	deck.add( new Mesh( new BoxGeometry( 800, 200, 10 ), material ) );
	made.add( deck );
	return made;
}

/** The server's overlay (templates/builder/three-ar.php): its controls and its live region. */
function overlay(): HTMLElement {
	document.body.innerHTML = `<div class="cbuild-3d__ar-overlay" hidden>
		<p class="cbuild-3d__ar-live" role="status"></p>
		<button type="button" class="cbuild-3d__ar-turn">Turn left</button>
		<button type="button" class="cbuild-3d__ar-exit">Exit</button>
	</div>`;
	return document.querySelector( '.cbuild-3d__ar-overlay' ) as HTMLElement;
}

/** Let the promises run. */
async function flush(): Promise< void > {
	for ( let i = 0; i < 10; i++ ) {
		await Promise.resolve();
	}
}

/**
 * A pointer event on the overlay, at a place across the page.
 * @param type
 * @param x
 * @param on
 */
function pointer( type: string, x: number, on: Element ): void {
	const event = new MouseEvent( type, { bubbles: true, clientX: x } );
	on.dispatchEvent( event );
}

let opened: ReturnType< typeof open > | undefined;

/**
 * Open WebXR's half with a stub system that grants, refuses or waits.
 * @param more
 */
function open( more: Partial< Needs > = {} ) {
	const root = overlay();
	const { made, floor } = lent();
	const session = new Session();
	let grant: ( given: Session ) => void = () => undefined;
	let refuse: ( why: unknown ) => void = () => undefined;
	const requestSession = vi.fn(
		() =>
			new Promise< Session >( ( resolve, reject ) => {
				grant = resolve;
				refuse = reject;
			} )
	);
	const back = vi.fn();
	const lend = vi.fn( () => back );
	const needs = {
		xr: { requestSession },
		overlay: root,
		renderer: made,
		board: vi.fn( (): Object3D | null => board() ),
		lend,
		ready: vi.fn(),
		opened: vi.fn(),
		said: vi.fn(),
		failed: vi.fn(),
		denied: vi.fn(),
		ended: vi.fn(),
		...more,
	};
	const xr = webXr( needs as unknown as Needs );
	const made2 = {
		xr,
		needs,
		root,
		made,
		floor,
		session,
		requestSession,
		lend,
		back,
		grant: async ( given: Session = session ) => {
			grant( given );
			await flush();
		},
		refuse: async ( why: unknown ) => {
			refuse( why );
			await flush();
		},
		/**
		 * Draw a frame the session gives.
		 * @param given
		 */
		draw: async ( given: ReturnType< typeof frame > ) => {
			made.loop?.( 0, given );
			await flush();
		},
		/** The placed board's holder: the root's parent in the scene drawn last. */
		placed: () =>
			made.rendered.at( -1 )?.getObjectByName( 'cbuild-ar' )?.parent ??
			null,
	};
	opened = made2;
	return made2;
}

/**
 * Open, press and grant: a session running, its first frame not drawn.
 * @param more
 */
async function running( more: Partial< Needs > = {} ) {
	const made = open( more );
	made.xr.press();
	await made.grant();
	return made;
}

/**
 * Where the holder stands, in metres.
 * @param holder
 */
function stands( holder: Object3D | null ): number[] {
	holder?.updateMatrixWorld( true );
	return new Vector3()
		.setFromMatrixPosition( holder!.matrixWorld )
		.toArray()
		.map( ( n ) => Math.round( n * 1000 ) / 1000 );
}

beforeEach( () => {
	document.body.innerHTML = '';
} );

afterEach( () => {
	opened?.xr.close();
	opened = undefined;
} );

describe( 'WebXR', () => {
	it( 'asks for the session inside the press, with hit-test and the overlay required and anchors offered, and never the camera’s images or light (D-906)', () => {
		const { xr, requestSession, root } = open();
		expect( xr.press() ).toBe( true );
		// Asked before the press returns: nothing is awaited before it, so the browser counts the shopper's activation.
		expect( requestSession ).toHaveBeenCalledTimes( 1 );
		expect( requestSession ).toHaveBeenCalledWith( 'immersive-ar', {
			requiredFeatures: [ 'hit-test', 'dom-overlay' ],
			optionalFeatures: [ 'anchors' ],
			domOverlay: { root },
		} );
		const init = JSON.stringify(
			( requestSession.mock.calls[ 0 ] as unknown[] )[ 1 ]
		);
		expect( init ).not.toContain( 'camera-access' );
		expect( init ).not.toContain( 'light-estimation' );
	} );

	it( 'asks once while it waits for an answer and while a session runs', async () => {
		const { xr, requestSession, grant } = open();
		xr.press();
		expect( xr.press() ).toBe( false );
		await grant();
		expect( xr.press() ).toBe( false );
		expect( requestSession ).toHaveBeenCalledTimes( 1 );
	} );

	it( 'says a refused session failed, once, lends nothing, and lets the shopper ask again', async () => {
		const { xr, needs, refuse, requestSession, lend } = open();
		xr.press();
		const why = new DOMException( 'no', 'NotSupportedError' );
		await refuse( why );
		expect( needs.failed ).toHaveBeenCalledTimes( 1 );
		expect( needs.failed ).toHaveBeenCalledWith( why );
		expect( needs.opened ).not.toHaveBeenCalled();
		expect( lend ).not.toHaveBeenCalled();
		expect( xr.press() ).toBe( true );
		expect( requestSession ).toHaveBeenCalledTimes( 2 );
	} );

	// The milestone 16 review, A5: a shopper who declines the camera was told the device can't show the board.
	describe( 'where the shopper declines the camera', () => {
		/**
		 * A permission as the browser gives it: an event target with its name and state, so the doubles are typed as
		 * the API is, with no cast (ALL-L5-9).
		 *
		 * @param name  The permission's name.
		 * @param state Its state.
		 */
		const status = ( name: string, state: PermissionState ) =>
			Object.assign( new EventTarget(), { name, state, onchange: null } );
		/**
		 * The browser's Permissions API, answering the camera's state.
		 *
		 * @param state What it answers, or a throw.
		 */
		const permissions = ( state: PermissionState | Error ) => ( {
			query: vi.fn( async ( asked: PermissionDescriptor ) => {
				if ( state instanceof Error ) {
					throw state;
				}
				return status( asked.name, state );
			} ),
		} );

		it( 'says declined, not failed, where the browser refuses with NotAllowedError, and lets the shopper ask again', async () => {
			const { xr, needs, refuse, requestSession } = open();
			xr.press();
			await refuse( new DOMException( 'denied', 'NotAllowedError' ) );
			expect( needs.denied ).toHaveBeenCalledTimes( 1 );
			expect( needs.failed ).not.toHaveBeenCalled();
			expect( xr.press() ).toBe( true );
			expect( requestSession ).toHaveBeenCalledTimes( 2 );
		} );

		it( 'says declined where the session is refused as not supported and the camera is denied, as Chrome reports a refusal', async () => {
			const asked = permissions( 'denied' );
			const { xr, needs, refuse } = open( {
				permissions: asked,
			} satisfies Partial< Needs > );
			xr.press();
			await refuse( new DOMException( 'no', 'NotSupportedError' ) );
			expect( asked.query ).toHaveBeenCalledWith( { name: 'camera' } );
			expect( needs.denied ).toHaveBeenCalledTimes( 1 );
			expect( needs.failed ).not.toHaveBeenCalled();
		} );

		for ( const state of [
			'granted',
			'prompt',
			new Error( 'no camera permission here' ),
		] as const ) {
			it( `says failed where the session is refused as not supported and the camera reads ${
				state instanceof Error ? 'as a throw' : state
			}`, async () => {
				const { xr, needs, refuse } = open( {
					permissions: permissions( state ),
				} satisfies Partial< Needs > );
				xr.press();
				const why = new DOMException( 'no', 'NotSupportedError' );
				await refuse( why );
				expect( needs.failed ).toHaveBeenCalledWith( why );
				expect( needs.denied ).not.toHaveBeenCalled();
			} );
		}

		it( 'asks the camera only of a refusal as not supported, and says failed for another', async () => {
			const asked = permissions( 'denied' );
			const { xr, needs, refuse } = open( {
				permissions: asked,
			} satisfies Partial< Needs > );
			xr.press();
			const why = new DOMException( 'policy', 'SecurityError' );
			await refuse( why );
			expect( asked.query ).not.toHaveBeenCalled();
			expect( needs.failed ).toHaveBeenCalledWith( why );
			expect( needs.denied ).not.toHaveBeenCalled();
		} );

		it( 'says failed where the browser has no Permissions API, or a refusal is no DOMException', async () => {
			const bare = open();
			bare.xr.press();
			const why = new DOMException( 'no', 'NotSupportedError' );
			await bare.refuse( why );
			expect( bare.needs.failed ).toHaveBeenCalledWith( why );
			const odd = open( {
				permissions: permissions( 'denied' ),
			} satisfies Partial< Needs > );
			odd.xr.press();
			const thrown = { name: 'NotSupportedError' };
			await odd.refuse( thrown );
			expect( odd.needs.failed ).toHaveBeenCalledWith( thrown );
			expect( odd.needs.denied ).not.toHaveBeenCalled();
		} );

		it( 'answers false, not nothing, where the browser can’t say the camera’s state', async () => {
			await expect(
				declined(
					new DOMException( 'no', 'NotSupportedError' ),
					permissions( new Error( 'no camera permission here' ) )
				)
			).resolves.toBe( false );
		} );

		it( 'says nothing once closed while the camera was asked', async () => {
			let answer: ( state: PermissionStatus ) => void = () => undefined;
			const { xr, needs, refuse } = open( {
				permissions: {
					query: vi.fn(
						() =>
							new Promise< PermissionStatus >( ( done ) => {
								answer = done;
							} )
					),
				},
			} satisfies Partial< Needs > );
			xr.press();
			await refuse( new DOMException( 'no', 'NotSupportedError' ) );
			xr.close();
			answer( status( 'camera', 'denied' ) );
			await flush();
			expect( needs.denied ).not.toHaveBeenCalled();
			expect( needs.failed ).not.toHaveBeenCalled();
		} );
	} );

	// S5-3: the browser's navigator.xr is read as it is, so a page whose browser has none says it failed, as a throw does.
	it( 'says failed where the browser has no XR, and asks nothing', () => {
		const { xr, needs, requestSession } = open( { xr: undefined } );
		expect( xr.press() ).toBe( false );
		expect( needs.failed ).toHaveBeenCalledExactlyOnceWith(
			new Error( 'cbuild-ar-xr' )
		);
		expect( requestSession ).not.toHaveBeenCalled();
	} );

	it( 'says a session asked for where the system throws failed, and lets the shopper ask again', () => {
		const why = new TypeError( 'gone' );
		const { xr, needs } = open( {
			xr: {
				requestSession: vi.fn( () => {
					throw why;
				} ),
			} as unknown as Needs[ 'xr' ],
		} );
		expect( xr.press() ).toBe( false );
		expect( needs.failed ).toHaveBeenCalledWith( why );
		expect( xr.press() ).toBe( false );
		expect( needs.failed ).toHaveBeenCalledTimes( 2 );
	} );

	it( 'ends a session granted without its overlay and says it failed, as one without the controls fails WCAG (D-906)', async () => {
		const { xr, needs, session, grant, lend } = open();
		session.domOverlayState = null;
		xr.press();
		await grant();
		expect( session.end ).toHaveBeenCalledTimes( 1 );
		expect( needs.failed ).toHaveBeenCalledTimes( 1 );
		expect( needs.opened ).not.toHaveBeenCalled();
		expect( lend ).not.toHaveBeenCalled();
		expect( needs.ended ).not.toHaveBeenCalled();
	} );

	it( 'ends a session and says it failed where the view has no board', async () => {
		const { needs, session, lend } = await running( {
			board: () => null,
		} );
		expect( session.end ).toHaveBeenCalledTimes( 1 );
		expect( needs.failed ).toHaveBeenCalledTimes( 1 );
		expect( lend ).not.toHaveBeenCalled();
	} );

	it( 'starts a granted session on the lent renderer, its own loop, and says to point at the floor (D-906, D-907)', async () => {
		const { needs, made, session, lend } = await running();
		expect( lend ).toHaveBeenCalledTimes( 1 );
		expect( made.xr.enabled ).toBe( true );
		expect( made.xr.setReferenceSpaceType ).toHaveBeenCalledWith( 'local' );
		expect( made.xr.setSession ).toHaveBeenCalledWith( session );
		expect( session.space ).toHaveBeenCalledWith( 'viewer' );
		expect( session.hitTest ).toHaveBeenCalledWith( {
			space: { viewer: true },
		} );
		expect( made.loop ).toBeTypeOf( 'function' );
		expect( needs.opened ).toHaveBeenCalledTimes( 1 );
		expect( needs.failed ).not.toHaveBeenCalled();
	} );

	// S9-8: a live region is read when its words change while it is shown; the overlay shows once the session runs,
	// so the first line waits for the session's first frame.
	it( 'says to point at the floor at the first frame, once, after the overlay shows', async () => {
		const { needs, draw } = await running();
		expect( needs.said ).not.toHaveBeenCalledWith( 'floor' );
		await draw( frame( null ) );
		expect( needs.said ).toHaveBeenLastCalledWith( 'floor' );
		await draw( frame( null ) );
		expect( needs.said ).toHaveBeenCalledTimes( 1 );
	} );

	it( 'draws each frame the session gives, and nothing for a call with no frame', async () => {
		const { made, draw } = await running();
		made.loop?.( 0 );
		expect( made.render ).not.toHaveBeenCalled();
		await draw( frame( null ) );
		expect( made.render ).toHaveBeenCalledTimes( 1 );
	} );

	it( 'shows the reticle where the floor is hit, and places the board there at real size on a tap (D-907)', async () => {
		const { needs, session, draw, made, placed } = await running();
		await draw( frame( null ) );
		const scene = made.rendered.at( -1 )!;
		const reticle = scene.getObjectByName( 'cbuild-ar-reticle' )!;
		expect( reticle.visible ).toBe( false );
		expect( placed()?.visible ).toBe( false );
		// No floor yet: a tap places nothing.
		session.tap();
		expect( placed()?.visible ).toBe( false );
		await draw( frame( [ 0.5, -1.2, -2 ] ) );
		expect( reticle.visible ).toBe( true );
		expect(
			new Vector3().setFromMatrixPosition( reticle.matrix ).toArray()
		).toEqual( [ 0.5, -1.2, -2 ] );
		session.tap();
		await draw( frame( [ 0.5, -1.2, -2 ] ) );
		expect( placed()?.visible ).toBe( true );
		expect( stands( placed() ) ).toEqual( [ 0.5, -1.2, -2 ] );
		// At real size: the export's root, in metres.
		expect(
			placed()?.getObjectByName( 'cbuild-ar' )?.scale.toArray()
		).toEqual( [ 0.001, 0.001, 0.001 ] );
		expect( needs.said ).toHaveBeenLastCalledWith( 'placed' );
		// A tap elsewhere moves it.
		await draw( frame( [ 1, -1.2, -3 ] ) );
		session.tap();
		await draw( frame( [ 1, -1.2, -3 ] ) );
		expect( stands( placed() ) ).toEqual( [ 1, -1.2, -3 ] );
	} );

	it( 'holds the board by an anchor where the device offers one, and where the hit offers none, where it was put', async () => {
		const space = { anchor: true };
		const { session, draw, placed } = await running();
		const anchoring = frame( [ 0, -1, -1 ], { space, at: null } );
		await draw( anchoring );
		session.tap();
		await flush();
		expect( anchoring.anchored ).toHaveBeenCalledTimes( 1 );
		// The anchor has moved with the device's better sense of the floor.
		await draw( frame( null, { space, at: [ 0.1, -1.05, -1 ] } ) );
		expect( stands( placed() ) ).toEqual( [ 0.1, -1.05, -1 ] );
		// A frame where the anchor isn't tracked leaves the board where it was.
		await draw( frame( null, { space, at: null } ) );
		expect( stands( placed() ) ).toEqual( [ 0.1, -1.05, -1 ] );
	} );

	it( 'keeps the board where it was put where the anchor is refused', async () => {
		const { session, draw, placed } = await running();
		const refusing = frame( [ 0, -1, -1 ], {
			space: {},
			at: [ 9, 9, 9 ],
		} );
		refusing.anchored.mockRejectedValueOnce( new Error( 'no anchor' ) );
		await draw( refusing );
		session.tap();
		await flush();
		await draw( frame( null ) );
		expect( stands( placed() ) ).toEqual( [ 0, -1, -1 ] );
	} );

	it( 'gives back the anchor it held when the board is placed again, and on the end', async () => {
		const space = { anchor: true };
		const { session, draw } = await running();
		const first = frame( [ 0, -1, -1 ], { space, at: null } );
		await draw( first );
		session.tap();
		await flush();
		const held = await first.anchored.mock.results[ 0 ]!.value;
		const second = frame( [ 1, -1, -1 ], { space, at: null } );
		await draw( second );
		session.tap();
		await flush();
		expect( held.delete ).toHaveBeenCalledTimes( 1 );
		const next = await second.anchored.mock.results[ 0 ]!.value;
		await session.end();
		expect( next.delete ).toHaveBeenCalledTimes( 1 );
	} );

	it( 'gives back an anchor that arrives after the board was placed again', async () => {
		const space = { anchor: true };
		const { session, draw } = await running();
		const first = frame( [ 0, -1, -1 ], { space, at: null } );
		let arrive: ( anchor: unknown ) => void = () => undefined;
		const late = { anchorSpace: space, delete: vi.fn() };
		first.anchored.mockReturnValueOnce(
			new Promise( ( resolve ) => {
				arrive = resolve;
			} ) as never
		);
		await draw( first );
		session.tap();
		await draw( frame( [ 1, -1, -1 ] ) );
		session.tap();
		arrive( late );
		await flush();
		expect( late.delete ).toHaveBeenCalledTimes( 1 );
	} );

	it( 'turns the board by 15° a step, left and right, beside the drag (D-907)', async () => {
		const { xr, session, draw, placed } = await running();
		await draw( frame( [ 0, -1, -1 ] ) );
		session.tap();
		await draw( frame( null ) );
		expect( KEYS.turn ).toBeCloseTo( Math.PI / 12 );
		xr.turn( 1 );
		expect( placed()?.rotation.y ).toBeCloseTo( KEYS.turn );
		xr.turn( 1 );
		xr.turn( -1 );
		xr.turn( -1 );
		xr.turn( -1 );
		expect( placed()?.rotation.y ).toBeCloseTo( -KEYS.turn );
	} );

	it( 'turns the board by a drag across the overlay, and a drag places nothing', async () => {
		const { needs, session, draw, placed, root } = await running();
		await draw( frame( [ 0, -1, -1 ] ) );
		session.tap();
		await draw( frame( [ 2, -1, -1 ] ) );
		const said = vi.mocked( needs.said ).mock.calls.length;
		const status = root.querySelector( '.cbuild-3d__ar-live' )!;
		pointer( 'pointerdown', 100, status );
		pointer( 'pointermove', 100 + SLOP / 2, status );
		expect( placed()?.rotation.y ).toBe( 0 );
		pointer( 'pointermove', 160, status );
		expect( placed()?.rotation.y ).toBeCloseTo( -60 * DRAG );
		pointer( 'pointerup', 160, status );
		session.tap();
		await draw( frame( [ 2, -1, -1 ] ) );
		expect( stands( placed() ) ).toEqual( [ 0, -1, -1 ] );
		expect(
			needs.said,
			'the tap a drag kept says nothing'
		).toHaveBeenCalledTimes( said );
		// The next tap, no drag before it, places again; a move with no press turns nothing.
		pointer( 'pointermove', 400, status );
		expect( placed()?.rotation.y ).toBeCloseTo( -60 * DRAG );
		pointer( 'pointerdown', 100, status );
		pointer( 'pointerup', 101, status );
		session.tap();
		await draw( frame( null ) );
		expect( stands( placed() ) ).toEqual( [ 2, -1, -1 ] );
	} );

	it( 'keeps a tap on the overlay’s buttons from placing the board, and a tap on its words placing it', () => {
		const { root } = open();
		const button = root.querySelector( 'button' )!;
		const onButton = new Event( 'beforexrselect', {
			bubbles: true,
			cancelable: true,
		} );
		button.dispatchEvent( onButton );
		expect( onButton.defaultPrevented ).toBe( true );
		const onWords = new Event( 'beforexrselect', {
			bubbles: true,
			cancelable: true,
		} );
		root.querySelector( 'p' )!.dispatchEvent( onWords );
		expect( onWords.defaultPrevented ).toBe( false );
	} );

	it( 'does nothing for a turn, a drag or a tap while the session is not visible, and places once it is again', async () => {
		const { xr, needs, session, draw, placed, root } = await running();
		const said = () =>
			vi
				.mocked( needs.said )
				.mock.calls.filter( ( [ line ] ) => 'placed' === line ).length;
		await draw( frame( [ 0, -1, -1 ] ) );
		session.tap();
		await draw( frame( [ 3, -1, -1 ] ) );
		expect( said() ).toBe( 1 );
		for ( const state of [ 'visible-blurred', 'hidden' ] as const ) {
			session.show( state );
			xr.turn( 1 );
			pointer( 'pointerdown', 0, root );
			pointer( 'pointermove', 200, root );
			pointer( 'pointerup', 200, root );
			session.tap();
			// Placement waits: no hit is read while it is not visible.
			await draw( frame( [ 5, -1, -1 ] ) );
			expect( stands( placed() ) ).toEqual( [ 0, -1, -1 ] );
			expect( placed()?.rotation.y ).toBe( 0 );
			// Nor is the tap said to place it.
			expect( said() ).toBe( 1 );
		}
		// A press while it is not visible starts no drag that turns it once it is again.
		pointer( 'pointerdown', 0, root );
		session.show( 'visible' );
		pointer( 'pointermove', 200, root );
		expect( placed()?.rotation.y ).toBe( 0 );
		await draw( frame( [ 3, -1, -1 ] ) );
		session.tap();
		await draw( frame( null ) );
		expect( stands( placed() ) ).toEqual( [ 3, -1, -1 ] );
	} );

	it.each( [
		[ 'Exit', ( xr: WebXr ) => xr.exit() ],
		[
			'the system',
			( _xr: WebXr, session: Session ) => void session.end(),
		],
		[
			'a lost context',
			( _xr: WebXr, _session: Session, canvas: HTMLCanvasElement ) =>
				canvas.dispatchEvent( new Event( 'webglcontextlost' ) ),
		],
	] )(
		'gives back the loop, the renderer, the hit test and the focus once when the session ends by %s (D-906)',
		async ( _by, end ) => {
			const { xr, needs, session, made, back, draw, placed } =
				await running();
			await draw( frame( [ 0, -1, -1 ] ) );
			session.tap();
			await draw( frame( null ) );
			end( xr, session, made.domElement );
			await flush();
			expect( session.end ).toHaveBeenCalledTimes( 1 );
			expect( made.setAnimationLoop ).toHaveBeenLastCalledWith( null );
			expect( made.xr.enabled ).toBe( false );
			expect( back ).toHaveBeenCalledTimes( 1 );
			expect( session.source.cancel ).toHaveBeenCalledTimes( 1 );
			expect( needs.said ).toHaveBeenLastCalledWith( null );
			expect( needs.ended ).toHaveBeenCalledTimes( 1 );
			expect( needs.failed ).not.toHaveBeenCalled();
			// Three restored the canvas's size before the stage sized it again.
			expect( made.ends ).toBe( 1 );
			// Nothing answers after the end.
			const turned = placed()?.rotation.y;
			xr.turn( 1 );
			session.tap();
			expect( placed()?.rotation.y ).toBe( turned );
			xr.exit();
			made.domElement.dispatchEvent( new Event( 'webglcontextlost' ) );
			await flush();
			expect( session.end ).toHaveBeenCalledTimes( 1 );
			expect( back ).toHaveBeenCalledTimes( 1 );
			// And a new press asks again.
			expect( xr.press() ).toBe( true );
		}
	);

	it( 'gives back the export’s copies on the end and leaves the 3D view its own textures', async () => {
		const shown = board();
		const material = ( shown.children[ 0 ]!.children[ 0 ] as Mesh )
			.material as MeshStandardMaterial;
		const kept = vi.spyOn( material, 'dispose' );
		const { session, made } = await running( { board: () => shown } );
		await made.loop?.( 0, frame( null ) );
		const copy = made.rendered
			.at( -1 )!
			.getObjectByName( 'cbuild-ar' )!
			.getObjectByProperty( 'type', 'Mesh' ) as Mesh;
		const disposed = vi.spyOn(
			copy.material as MeshStandardMaterial,
			'dispose'
		);
		await session.end();
		expect( disposed ).toHaveBeenCalledTimes( 1 );
		expect( kept ).not.toHaveBeenCalled();
	} );

	it( 'ends the session and says it failed where setting it up fails', async () => {
		const why = new Error( 'no layer' );
		const made = open();
		made.made.xr.setSession.mockRejectedValueOnce( why );
		made.xr.press();
		await made.grant();
		expect( made.session.end ).toHaveBeenCalledTimes( 1 );
		expect( made.needs.failed ).toHaveBeenCalledWith( why );
		expect( made.needs.opened ).not.toHaveBeenCalled();
		expect( made.back ).toHaveBeenCalledTimes( 1 );
		expect( made.made.xr.enabled ).toBe( false );
		expect( made.needs.ended ).toHaveBeenCalledTimes( 1 );
	} );

	// S5-11: a throw while the granted session is set up, before three has it, ends the session and says why.
	it( 'ends the session and says it failed where the board can’t be copied into its room', async () => {
		const why = new Error( 'no clone' );
		const shown = board();
		shown.clone = () => {
			throw why;
		};
		const made = open( { board: () => shown } );
		made.xr.press();
		await made.grant();
		expect( made.session.end ).toHaveBeenCalledTimes( 1 );
		expect( made.needs.failed ).toHaveBeenCalledWith( why );
		expect( made.needs.opened ).not.toHaveBeenCalled();
		expect( made.made.xr.enabled ).toBe( false );
		expect( made.xr.press() ).toBe( true );
	} );

	it( 'ends the session and says it failed where the browser gives no hit test', async () => {
		const made = open();
		made.session.requestHitTestSource = undefined;
		made.xr.press();
		await made.grant();
		expect( made.session.end ).toHaveBeenCalledTimes( 1 );
		expect( made.needs.failed ).toHaveBeenCalledTimes( 1 );
	} );

	it( 'gives back a hit test that arrives after the session has ended', async () => {
		const made = open();
		let arrive: ( source: unknown ) => void = () => undefined;
		made.session.hitTest.mockReturnValueOnce(
			new Promise( ( resolve ) => {
				arrive = resolve;
			} ) as never
		);
		made.xr.press();
		await made.grant();
		await made.session.end();
		const late = { cancel: vi.fn() };
		arrive( late );
		await flush();
		expect( late.cancel ).toHaveBeenCalledTimes( 1 );
		expect( made.needs.opened ).not.toHaveBeenCalled();
		expect( made.needs.failed ).not.toHaveBeenCalled();
	} );

	it( 'says what the board leaves out as it opens and at each change, for the line beside the button (D-912)', () => {
		let shown: Object3D | null = board();
		const { xr, needs } = open( { board: () => shown } );
		expect( needs.ready ).toHaveBeenCalledTimes( 1 );
		expect( needs.ready ).toHaveBeenLastCalledWith( [ 'deck' ] );
		shown = new Group();
		xr.changed();
		expect( needs.ready ).toHaveBeenLastCalledWith( [] );
		shown = null;
		xr.changed();
		expect( needs.ready ).toHaveBeenLastCalledWith( [] );
		xr.close();
		xr.changed();
		expect( needs.ready ).toHaveBeenCalledTimes( 3 );
	} );

	it( 'ends a running session on close, and one granted after it at once, lending nothing', async () => {
		const first = await running();
		first.xr.close();
		await flush();
		expect( first.session.end ).toHaveBeenCalledTimes( 1 );
		expect( first.back ).toHaveBeenCalledTimes( 1 );
		expect( first.xr.press() ).toBe( false );
		const second = open();
		second.xr.press();
		second.xr.close();
		await second.grant();
		expect( second.session.end ).toHaveBeenCalledTimes( 1 );
		expect( second.lend ).not.toHaveBeenCalled();
		expect( second.needs.opened ).not.toHaveBeenCalled();
		expect( second.needs.failed ).not.toHaveBeenCalled();
		const third = open();
		third.xr.press();
		third.xr.close();
		await third.refuse( new Error( 'late' ) );
		expect( third.needs.failed ).not.toHaveBeenCalled();
	} );

	it( 'turns half a degree a CSS pixel once a drag passes 10 px, and keeps turning by each move after (D-1049)', async () => {
		expect( DRAG ).toBeCloseTo( Math.PI / 360 );
		expect( SLOP ).toBe( 10 );
		const { session, draw, placed, root } = await running();
		await draw( frame( [ 0, -1, -1 ] ) );
		session.tap();
		await draw( frame( null ) );
		pointer( 'pointerdown', 100, root );
		pointer( 'pointermove', 100 + SLOP, root );
		expect( placed()?.rotation.y ).toBeCloseTo( -SLOP * DRAG );
		pointer( 'pointermove', 102 + SLOP, root );
		expect( placed()?.rotation.y ).toBeCloseTo( -( SLOP + 2 ) * DRAG );
		// A cancelled press ends the drag, as a lifted one does.
		pointer( 'pointercancel', 102 + SLOP, root );
		pointer( 'pointermove', 300, root );
		expect( placed()?.rotation.y ).toBeCloseTo( -( SLOP + 2 ) * DRAG );
	} );

	it( 'places on the tap after the one a drag kept, with no new press between', async () => {
		const { session, draw, placed, root } = await running();
		await draw( frame( [ 0, -1, -1 ] ) );
		session.tap();
		await draw( frame( [ 2, -1, -1 ] ) );
		pointer( 'pointerdown', 0, root );
		pointer( 'pointermove', 100, root );
		pointer( 'pointerup', 100, root );
		session.tap();
		await draw( frame( [ 2, -1, -1 ] ) );
		expect( stands( placed() ) ).toEqual( [ 0, -1, -1 ] );
		session.tap();
		await draw( frame( null ) );
		expect( stands( placed() ) ).toEqual( [ 2, -1, -1 ] );
	} );

	it( 'turns nothing and throws nothing before a session, and takes its listeners off the page on close', () => {
		const { xr, root, made } = open();
		expect( () => {
			xr.turn( 1 );
			pointer( 'pointerdown', 0, root );
			pointer( 'pointermove', 100, root );
			pointer( 'pointerup', 100, root );
			made.domElement.dispatchEvent( new Event( 'webglcontextlost' ) );
		} ).not.toThrow();
		xr.close();
		const onButton = new Event( 'beforexrselect', {
			bubbles: true,
			cancelable: true,
		} );
		root.querySelector( 'button' )!.dispatchEvent( onButton );
		expect( onButton.defaultPrevented ).toBe( false );
	} );

	it( 'gives back an anchor that arrives after the session has ended', async () => {
		const { session, draw } = await running();
		const first = frame( [ 0, -1, -1 ], { space: {}, at: null } );
		let arrive: ( anchor: unknown ) => void = () => undefined;
		const late = { anchorSpace: {}, delete: vi.fn() };
		first.anchored.mockReturnValueOnce(
			new Promise( ( resolve ) => {
				arrive = resolve;
			} ) as never
		);
		await draw( first );
		session.tap();
		await session.end();
		arrive( late );
		await flush();
		expect( late.delete ).toHaveBeenCalledTimes( 1 );
	} );

	it( 'says nothing failed where the session ends while it is set up', async () => {
		const made = open();
		let refuse: ( why: unknown ) => void = () => undefined;
		made.session.hitTest.mockReturnValueOnce(
			new Promise( ( _resolve, reject ) => {
				refuse = reject;
			} ) as never
		);
		made.xr.press();
		await made.grant();
		await made.session.end();
		refuse( new Error( 'ended' ) );
		await flush();
		expect( made.needs.failed ).not.toHaveBeenCalled();
		expect( made.session.end ).toHaveBeenCalledTimes( 1 );
		expect( made.needs.ended ).toHaveBeenCalledTimes( 1 );
	} );

	it( 'names why it refused a session it ends itself', async () => {
		const bare = open();
		bare.session.domOverlayState = null;
		bare.xr.press();
		await bare.grant();
		expect( bare.needs.failed ).toHaveBeenCalledWith(
			new Error( 'cbuild-ar-overlay' )
		);
		bare.xr.close();
		const none = await running( { board: () => null } );
		expect( none.needs.failed ).toHaveBeenCalledWith(
			new Error( 'cbuild-ar-board' )
		);
		none.xr.close();
		const blind = open();
		blind.session.requestHitTestSource = undefined;
		blind.xr.press();
		await blind.grant();
		expect( blind.needs.failed ).toHaveBeenCalledWith(
			new Error( 'cbuild-ar-hit-test' )
		);
	} );

	it( 'lights the board from above and lays the reticle flat, facing up, in the hit’s whole pose', async () => {
		const { draw, made } = await running();
		const turned = new Matrix4()
			.makeRotationY( 0.5 )
			.setPosition( 0.2, -1, -1 )
			.toArray();
		const tilted = frame( [ 0, 0, 0 ] );
		tilted.getHitTestResults.mockReturnValue( [
			{ getPose: () => ( { transform: { matrix: turned } } ) },
		] as never );
		await draw( tilted );
		const scene = made.rendered.at( -1 )!;
		expect(
			scene.children.filter( ( one ) => one instanceof HemisphereLight )
		).toHaveLength( 1 );
		const sun = scene.children.find(
			( one ) => one instanceof DirectionalLight
		)!;
		// Above and in front of the board, as the 3D view's key light stands.
		expect( sun.position.toArray() ).toEqual( [ 0.5, 2, 1 ] );
		const reticle = scene.getObjectByName( 'cbuild-ar-reticle' ) as Mesh;
		const normal = reticle.geometry.getAttribute( 'normal' );
		expect( [
			normal.getX( 0 ),
			normal.getY( 0 ),
			normal.getZ( 0 ),
		] ).toEqual( [ 0, 1, expect.closeTo( 0 ) ] );
		scene.updateMatrixWorld( true );
		expect( reticle.matrix.toArray() ).toEqual( turned );
	} );

	it( 'shows no reticle and moves no anchored board in a frame with no floor, and draws it all the same', async () => {
		const space = {};
		const { session, draw, made, placed } = await running();
		await draw( frame( [ 0, -1, -1 ], { space, at: null } ) );
		session.tap();
		await flush();
		made.xr.getReferenceSpace.mockReturnValue( null as never );
		const drawn = made.render.mock.calls.length;
		await draw( frame( [ 4, -1, -1 ], { space, at: [ 4, -1, -1 ] } ) );
		expect( made.render.mock.calls.length ).toBe( drawn + 1 );
		const reticle = made.rendered
			.at( -1 )!
			.getObjectByName( 'cbuild-ar-reticle' )!;
		expect( reticle.visible ).toBe( false );
		expect( stands( placed() ) ).toEqual( [ 0, -1, -1 ] );
		session.tap();
		expect( stands( placed() ) ).toEqual( [ 0, -1, -1 ] );
	} );

	it( 'forgets the floor while the session is not visible, so a tap as it comes back places nothing', async () => {
		const { session, draw, placed } = await running();
		await draw( frame( [ 0, -1, -1 ] ) );
		session.tap();
		await draw( frame( [ 3, -1, -1 ] ) );
		session.show( 'hidden' );
		await draw( frame( [ 5, -1, -1 ] ) );
		session.show( 'visible' );
		session.tap();
		await draw( frame( null ) );
		expect( stands( placed() ) ).toEqual( [ 0, -1, -1 ] );
	} );

	it( 'gives back the reticle on the end', async () => {
		const { session, draw, made } = await running();
		await draw( frame( null ) );
		const reticle = made.rendered
			.at( -1 )!
			.getObjectByName( 'cbuild-ar-reticle' ) as Mesh<
			BoxGeometry,
			MeshStandardMaterial
		>;
		const geometry = vi.spyOn( reticle.geometry, 'dispose' );
		const material = vi.spyOn( reticle.material, 'dispose' );
		await session.end();
		expect( geometry ).toHaveBeenCalledTimes( 1 );
		expect( material ).toHaveBeenCalledTimes( 1 );
	} );
} );
