/**
 * WebXR's half of the AR chunk (M16, D-906, D-907, D-911, D-912): the board turned by the Turn buttons and a drag, never while the session is not visible.
 */
import { describe, expect, it, vi } from 'vitest';
import { DRAG, SLOP } from '../../assets/src/builder/three/ar/held';
import { type WebXr } from '../../assets/src/builder/three/ar/webxr';
import { KEYS } from '../../assets/src/builder/three/steps';
import {
	Session,
	closeSession,
	flush,
	frame,
	open,
	pointer,
	running,
	stands,
} from './support/three-ar-webxr';

closeSession();

describe( 'WebXR', () => {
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
} );
