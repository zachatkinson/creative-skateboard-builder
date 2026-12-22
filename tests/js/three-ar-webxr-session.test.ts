/**
 * WebXR's half of the AR chunk (M16, D-906, D-907, D-911, D-912): the session asked for inside the press, the camera declined, and every way a session fails or ends.
 */
import { describe, expect, it, vi } from 'vitest';
import { Group, Mesh, MeshStandardMaterial, type Object3D } from 'three';
import { declined } from '../../assets/src/builder/three/ar/declined';
import { type WebXrNeeds } from '../../assets/src/builder/three/ar/webxr';
import {
	board,
	closeSession,
	flush,
	frame,
	open,
	running,
} from './support/three-ar-webxr';

closeSession();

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
			} satisfies Partial< WebXrNeeds > );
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
				} satisfies Partial< WebXrNeeds > );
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
			} satisfies Partial< WebXrNeeds > );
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
			} satisfies Partial< WebXrNeeds > );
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
			} satisfies Partial< WebXrNeeds > );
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
			} as unknown as WebXrNeeds[ 'xr' ],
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
} );
