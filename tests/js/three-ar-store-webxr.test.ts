/**
 * The store's side of See it at real size (M16): WebXR's session, as the store hands it the page's overlay and the board.
 */
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import {
	back,
	board,
	gl,
	loaded,
	opened,
	route,
	session,
} from './support/three-ar-mocks';
import { reset } from '../../assets/src/builder/reset';
import { putBack } from './support/put-back';
import {
	actions,
	hear,
	page,
	resetStore,
	settle,
	state,
	xrNeeds,
} from './support/three-ar-store';

resetStore();

describe( 'See it at real size', () => {
	describe( 'with WebXR', () => {
		const xr = { requestSession: vi.fn() };

		beforeEach( () => {
			route.offered.mockResolvedValue( 'webxr' );
			Object.defineProperty( window.navigator, 'xr', {
				value: xr,
				configurable: true,
			} );
		} );

		afterEach( () => {
			delete ( window.navigator as { xr?: unknown } ).xr;
		} );

		it( 'gives WebXR the browser’s system, the server’s overlay, the 3D view’s renderer, its lend and its board (D-906)', async () => {
			page();
			await actions.three();
			await settle();
			expect( loaded.quickLook ).not.toHaveBeenCalled();
			expect( loaded.webXr ).toHaveBeenCalledTimes( 1 );
			expect( xrNeeds().xr ).toBe( xr );
			expect( xrNeeds().overlay ).toBe(
				document.querySelector( '.cbuild-3d__ar-overlay' )
			);
			expect( xrNeeds().renderer ).toBe( gl );
			expect( xrNeeds().lend() ).toBe( back );
			expect( xrNeeds().board() ).toBe( board );
			expect( state.ar.ready ).toBe( false );
			xrNeeds().ready( [] );
			expect( state.ar ).toMatchObject( { ready: true, plain: false } );
		} );

		it( 'says the deck is plain only where its texture is missing and its graphic is on another site (D-905)', async () => {
			page();
			opened.source.mockReturnValue( { url: '', foreign: true } );
			await actions.three();
			await settle();
			xrNeeds().ready( [ 'deck' ] );
			expect( state.ar.plain ).toBe( true );
			xrNeeds().ready( [] );
			expect( state.ar.plain ).toBe( false );
		} );

		it( 'tells WebXR when the view changes, through the 3D view’s own hook', async () => {
			page();
			await actions.three();
			await settle();
			opened.open.mock.calls[ 0 ]![ 0 ].changed();
			expect( session.changed ).toHaveBeenCalledTimes( 1 );
		} );

		it( 'asks for the session inside the press, before anything is awaited, and never the QR code', () => {
			page();
			return actions.three().then( async () => {
				await settle();
				state.ar.desk = true;
				const pressed = actions.ar();
				expect( session.press ).toHaveBeenCalledTimes( 1 );
				await pressed;
				expect(
					HTMLDialogElement.prototype.showModal
				).not.toHaveBeenCalled();
			} );
		} );

		it( 'turns the board and exits through the overlay’s buttons, and does nothing before a session can be', async () => {
			expect( () => {
				actions.arTurnLeft();
				actions.arTurnRight();
				actions.arExit();
			} ).not.toThrow();
			page();
			await actions.three();
			await settle();
			actions.arTurnLeft();
			actions.arTurnRight();
			actions.arExit();
			expect( session.turn.mock.calls ).toEqual( [ [ 1 ], [ -1 ] ] );
			expect( session.exit ).toHaveBeenCalledTimes( 1 );
			// Closed, the view gives its session back, and AR's opening, still loaded, holds none to turn or end.
			await actions.three();
			expect( state.three.open ).toBe( false );
			expect( () => {
				actions.arTurnLeft();
				actions.arExit();
			} ).not.toThrow();
			expect( session.turn ).toHaveBeenCalledTimes( 2 );
			expect( session.exit ).toHaveBeenCalledTimes( 1 );
		} );

		it( 'says what the live region says, and nothing once the session ends', async () => {
			page();
			await actions.three();
			await settle();
			xrNeeds().said( 'floor' );
			expect( state.ar.said ).toBe( 'floor' );
			expect( [ state.arPointing, state.arPlaced ] ).toEqual( [
				true,
				false,
			] );
			xrNeeds().said( 'placed' );
			expect( state.ar.said ).toBe( 'placed' );
			expect( [ state.arPointing, state.arPlaced ] ).toEqual( [
				false,
				true,
			] );
			xrNeeds().said( null );
			expect( state.ar.said ).toBe( '' );
			expect( [ state.arPointing, state.arPlaced ] ).toEqual( [
				false,
				false,
			] );
		} );

		it( 'tells the page the session opened and failed, as WebXR, and hides the button with its line on a failure (D-911, D-912)', async () => {
			const heard = hear();
			page();
			await actions.three();
			await settle();
			xrNeeds().ready( [] );
			xrNeeds().opened();
			expect( heard ).toEqual( [
				{ kit: 77, mode: 'webxr', outcome: 'opened' },
			] );
			xrNeeds().failed();
			expect( heard[ 1 ] ).toEqual( {
				kit: 77,
				mode: 'webxr',
				outcome: 'failed',
			} );
			expect( state.ar ).toMatchObject( { ready: false, failed: true } );
		} );

		it( 'keeps the failure through the next change, as the device refused the session, until the view closes', async () => {
			vi.spyOn( console, 'warn' ).mockImplementation( () => undefined );
			page();
			await actions.three();
			await settle();
			xrNeeds().ready( [] );
			xrNeeds().failed( new Error( 'refused' ) );
			xrNeeds().ready( [] );
			expect( state.ar.failed ).toBe( true );
			expect( state.arShown ).toBe( false );
			await actions.three();
			expect( state.ar.failed ).toBe( false );
		} );

		it( 'takes the focus from the overlay to the canvas where the session fails, and the end that follows leaves it there', async () => {
			vi.spyOn( console, 'warn' ).mockImplementation( () => undefined );
			page();
			await actions.three();
			await settle();
			xrNeeds().ready( [] );
			document
				.querySelector< HTMLElement >(
					'.cbuild-3d__ar-overlay button'
				)!
				.focus();
			xrNeeds().failed( new Error( 'cbuild-ar-hit-test' ) );
			const canvas = document.querySelector( '.cbuild-3d__canvas' )!;
			expect( canvas.ownerDocument.activeElement ).toBe( canvas );
			xrNeeds().ended();
			expect( canvas.ownerDocument.activeElement ).toBe( canvas );
		} );

		// The milestone 16 review, A5: a shopper who declines the camera keeps the button, and is told how to go on.
		it( 'says to allow the camera where the shopper declined it, keeps the button, tells the page nothing, and forgets it on the next press', async () => {
			const heard = hear();
			page();
			const permissions = { query: vi.fn() };
			putBack( window.navigator, 'permissions' );
			Object.defineProperty( window.navigator, 'permissions', {
				configurable: true,
				value: permissions,
			} );
			await actions.three();
			await settle();
			expect( xrNeeds().permissions ).toBe( permissions );
			xrNeeds().ready( [] );
			const button = document.querySelector< HTMLElement >(
				'.cbuild-3d__ar-button'
			)!;
			button.focus();
			xrNeeds().denied();
			expect( state.ar ).toMatchObject( {
				denied: true,
				failed: false,
				ready: true,
			} );
			expect( state.arShown ).toBe( true );
			expect( state.status ).toBe(
				'Allow this site to use the camera to see the board at real size, then try again.'
			);
			expect( button.ownerDocument.activeElement ).toBe( button );
			expect( heard ).toEqual( [] );
			await actions.ar();
			expect( state.ar.denied ).toBe( false );
			expect( session.press ).toHaveBeenCalledTimes( 1 );
			xrNeeds().denied();
			await actions.three();
			expect( state.ar.denied ).toBe( false );
		} );

		it( 'says nothing where the page has no line for a declined camera', async () => {
			page();
			await actions.three();
			await settle();
			document.querySelector( '.cbuild-3d__ar-denied' )!.remove();
			state.status = 'Before.';
			xrNeeds().denied();
			expect( state.status ).toBe( '' );
			expect( state.ar.denied ).toBe( true );
			// Told once the builder has gone, it throws nothing.
			reset();
			expect( () => xrNeeds().denied() ).not.toThrow();
		} );

		// S9-11: a polite region says nothing when its words are set to what it holds, so the camera declined a
		// second time empties it and says the words again on the next frame.
		it( 'says to allow the camera again where the shopper declines it a second time', async () => {
			const frames: FrameRequestCallback[] = [];
			const frame = vi
				.spyOn( window, 'requestAnimationFrame' )
				.mockImplementation( ( run ) => frames.push( run ) );
			page();
			await actions.three();
			await settle();
			xrNeeds().denied();
			const words =
				'Allow this site to use the camera to see the board at real size, then try again.';
			expect( state.status ).toBe( words );
			xrNeeds().denied();
			expect(
				state.status,
				'emptied, so the region hears a change'
			).toBe( '' );
			frames.forEach( ( run ) => run( 0 ) );
			expect( state.status ).toBe( words );
			frame.mockRestore();
		} );

		it( 'gives the focus back to the button when the session ends', async () => {
			page();
			await actions.three();
			await settle();
			xrNeeds().ended();
			const button = document.querySelector( '.cbuild-3d__ar-button' )!;
			expect( button.ownerDocument.activeElement ).toBe( button );
		} );

		it( 'gives the focus to nothing once the builder or its button has gone', async () => {
			page();
			await actions.three();
			await settle();
			const { ended } = xrNeeds();
			document.querySelector( '.cbuild-3d__ar-button' )!.remove();
			ended();
			expect(
				document.body.ownerDocument.activeElement,
				'the button has gone, so nothing takes the focus'
			).toBe( document.body );
			reset();
			ended();
			expect(
				document.body.ownerDocument.activeElement,
				'the builder has gone, so nothing takes the focus'
			).toBe( document.body );
		} );

		it( 'closes WebXR when the view closes, and answers nothing from it after', async () => {
			const heard = hear();
			page();
			await actions.three();
			await settle();
			const { opened: open, failed, said, ended } = xrNeeds();
			state.ar.said = 'placed';
			await actions.three();
			expect( session.close ).toHaveBeenCalledTimes( 1 );
			expect( state.ar.said ).toBe( '' );
			reset();
			expect( () => {
				open();
				failed();
				said( 'floor' );
				ended();
			} ).not.toThrow();
			expect( heard ).toEqual( [] );
		} );

		it( 'offers nothing where the page has no overlay', async () => {
			page();
			document.querySelector( '.cbuild-3d__ar-overlay' )!.remove();
			await actions.three();
			await settle();
			expect( opened.ar ).not.toHaveBeenCalled();
			expect( loaded.webXr ).not.toHaveBeenCalled();
		} );

		it( 'says so, with no button, where AR’s chunk does not load', async () => {
			const heard = hear();
			page();
			opened.ar.mockRejectedValueOnce( new Error( 'offline' ) );
			await actions.three();
			await settle();
			expect( state.ar.failed ).toBe( true );
			expect( heard ).toEqual( [
				{ kit: 77, mode: 'webxr', outcome: 'failed' },
			] );
		} );

		it( 'starts nothing where the view closed while the chunk loaded', async () => {
			page();
			let arrive: ( given: unknown ) => void = () => undefined;
			opened.ar.mockReturnValueOnce(
				new Promise( ( resolve ) => {
					arrive = resolve;
				} )
			);
			await actions.three();
			await settle();
			await actions.three();
			arrive( loaded );
			await settle();
			expect( loaded.webXr ).not.toHaveBeenCalled();
		} );
	} );
} );
