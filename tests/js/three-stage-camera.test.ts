/**
 * The 3D view's stage (M14, #139). The renderer is a double that counts its frames; three.js's scene, camera
 * and controls are the real ones.
 * The camera: fitted to the shape, its places by step and kit, the keys, the buttons, zoom and pan.
 */
import { afterEach, describe, expect, it, vi } from 'vitest';
import { Vector3 } from 'three';
import { MOVE } from '../../assets/src/builder/three/director';
import { KEYS } from '../../assets/src/builder/three/steps';
import { type Needs } from '../../assets/src/builder/three/needs';
import { scene } from './support/scene';
import { frame, open, resized } from './support/stage';

describe( 'stage', () => {
	it( 'fits the camera to a new shape, unless the shopper has moved it', () => {
		const { renderer, shown, camera } = open();
		shown.show( scene(), false );
		frame();
		const square = camera().length();
		Object.defineProperty( renderer.domElement, 'clientWidth', {
			configurable: true,
			value: 300,
		} );
		Object.defineProperty( renderer.domElement, 'clientHeight', {
			configurable: true,
			value: 600,
		} );
		resized!();
		frame();
		// A tall canvas is narrow: the camera stands back to fit the deck across it.
		const tall = camera().length();
		expect( tall ).toBeGreaterThan( square * 1.5 );
		renderer.domElement.dispatchEvent(
			new KeyboardEvent( 'keydown', { key: '+' } )
		);
		frame();
		const zoomed = camera();
		Object.defineProperty( renderer.domElement, 'clientWidth', {
			configurable: true,
			value: 600,
		} );
		resized!();
		frame();
		expect( camera().distanceTo( zoomed ) ).toBeLessThan( 1e-6 );
		shown.look( 'top' );
		vi.advanceTimersByTime( MOVE * 2 );
		frame();
		frame();
		const top = camera();
		Object.defineProperty( renderer.domElement, 'clientWidth', {
			configurable: true,
			value: 300,
		} );
		resized!();
		frame();
		expect( camera().y ).toBeGreaterThan( 0 );
		expect( camera().length() ).toBeGreaterThan( top.length() * 1.5 );
	} );

	it( 'lets a vertical swipe scroll the page, and pans nothing', () => {
		const { renderer } = open();
		expect( renderer.domElement.style.touchAction ).toBe( 'pan-y' );
	} );

	it( 'opens on the step’s side at once, and turns to a new side over its move', () => {
		const { shown, frames, camera } = open();
		shown.show( scene(), false );
		frame();
		expect( camera().y ).toBeLessThan( 0 );
		// From the -x side, so the nose (+x) is on the screen's left (F43, D-583).
		expect( camera().x ).toBeLessThan( 0 );
		shown.show( scene(), true );
		frame();
		const first = camera();
		vi.advanceTimersByTime( MOVE / 2 );
		frame();
		const half = camera();
		vi.advanceTimersByTime( MOVE );
		frame();
		expect( camera().y ).toBeGreaterThan( 0 );
		expect( half.y ).toBeGreaterThan( first.y );
		expect( half.y ).toBeLessThan( camera().y );
		const done = frames();
		frame();
		expect( frames() ).toBe( done );
	} );

	// The options audit's T2 (D-660): the view opens on the place the kit names, at once, where the buttons send it; a
	// step that turns the board sends it to the build's place, as before.
	it( 'opens on the place the kit names, at once, and turns to the build’s place with the step', () => {
		for ( const place of [ 'graphic', 'top' ] as const ) {
			const { shown, camera, frames } = open( { opens: place } );
			const named = open();
			named.reduce( true );
			named.shown.show( scene(), false );
			frame();
			named.shown.look( place );
			frame();
			shown.show( scene(), false );
			frame();
			expect( frames() ).toBe( 1 );
			expect( camera().distanceTo( named.camera() ) ).toBeLessThan(
				1e-6
			);
			shown.show( scene(), true );
			vi.advanceTimersByTime( MOVE * 2 );
			frame();
			frame();
			const reset = open();
			reset.shown.show( scene(), true );
			frame();
			expect( camera().distanceTo( reset.camera() ) ).toBeLessThan(
				1e-6
			);
		}
	} );

	it( 'turns at once under reduced motion', () => {
		const { shown, frames, camera, reduce } = open();
		shown.show( scene(), false );
		frame();
		reduce( true );
		shown.show( scene(), true );
		frame();
		expect( camera().y ).toBeGreaterThan( 0 );
		expect( frames() ).toBe( 2 );
		frame();
		expect( frames() ).toBe( 2 );
	} );

	it( 'sends the camera to the top, the underside, the close-up and back', () => {
		const { shown, camera, reduce } = open();
		reduce( true );
		shown.show( scene(), false );
		frame();
		const reset = camera();
		shown.look( 'top' );
		frame();
		expect( camera().y ).toBeGreaterThan( 1000 );
		expect( Math.abs( camera().x ) ).toBeLessThan( 1 );
		shown.look( 'under' );
		frame();
		expect( camera().y ).toBeLessThan( -1000 );
		shown.look( 'graphic' );
		frame();
		expect( camera().length() ).toBeLessThan( reset.length() );
		// Close up stands a little above the deck's top (D-2136), and nearer than the reset.
		expect( camera().y ).toBeGreaterThan( 0 );
		shown.look( 'reset' );
		frame();
		expect( camera().distanceTo( reset ) ).toBeLessThan( 1e-6 );
	} );

	it( 'sends the camera to the side, level with the point it turns about, and the probe reads it (#171)', () => {
		const { shown, camera, reduce } = open();
		reduce( true );
		shown.show( scene(), true );
		frame();
		shown.look( 'side' );
		frame();
		const [ x, y, z, tx, ty, tz ] = shown.probe().camera;
		expect( [ x, y, z ] ).toEqual( camera().toArray() );
		expect( [ tx, ty, tz ] ).toEqual( [ 0, -20, 0 ] );
		expect( y ).toBeCloseTo( -20, 6 );
		expect( z ).toBeLessThan( -1000 );
		expect( x! / z! ).toBeCloseTo( 0.3, 6 );
	} );

	it( 'ends the camera’s move once the shopper takes it', () => {
		const { shown, camera, renderer } = open();
		shown.show( scene(), false );
		frame();
		shown.look( 'top' );
		frame();
		renderer.domElement.dispatchEvent(
			new KeyboardEvent( 'keydown', { key: 'ArrowLeft' } )
		);
		frame();
		const held = camera();
		vi.advanceTimersByTime( MOVE );
		frame();
		expect( camera().distanceTo( held ) ).toBeLessThan( 1e-6 );
	} );

	it( 'turns with the arrow keys, and zooms with + and −', () => {
		const { shown, camera, renderer, frames } = open();
		shown.show( scene(), false );
		frame();
		const keys = ( key: string, more: KeyboardEventInit = {} ) => {
			const event = new KeyboardEvent( 'keydown', {
				key,
				cancelable: true,
				...more,
			} );
			renderer.domElement.dispatchEvent( event );
			frame();
			return event.defaultPrevented;
		};
		const centre = new Vector3( 0, -20, 0 );
		const away = () => camera().distanceTo( centre );
		const start = camera();
		const far = away();
		expect( keys( 'ArrowLeft' ) ).toBe( true );
		const left = camera();
		expect( left.distanceTo( start ) ).toBeGreaterThan( 1 );
		expect( left.distanceTo( centre ) ).toBeCloseTo( far, 3 );
		expect( keys( 'ArrowRight' ) ).toBe( true );
		expect( camera().distanceTo( start ) ).toBeLessThan( 1e-3 );
		const before = camera().y;
		expect( keys( 'ArrowUp' ) ).toBe( true );
		expect( camera().y ).not.toBeCloseTo( before, 3 );
		expect( keys( 'ArrowDown' ) ).toBe( true );
		expect( camera().y ).toBeCloseTo( before, 3 );
		expect( keys( '+' ) ).toBe( true );
		expect( away() ).toBeCloseTo( far / KEYS.zoom, 3 );
		expect( keys( '-' ) ).toBe( true );
		expect( away() ).toBeCloseTo( far, 3 );
		expect( keys( '=' ) ).toBe( true );
		expect( away() ).toBeCloseTo( far / KEYS.zoom, 3 );
		expect( keys( '−' ) ).toBe( true );
		expect( away() ).toBeCloseTo( far, 3 );
		const drawn = frames();
		expect( keys( 'a' ) ).toBe( false );
		expect( keys( 'ArrowLeft', { ctrlKey: true } ) ).toBe( false );
		expect( keys( 'ArrowLeft', { metaKey: true } ) ).toBe( false );
		expect( keys( 'ArrowLeft', { altKey: true } ) ).toBe( false );
		expect( frames() ).toBe( drawn );
	} );

	// L1-7 (D-1951, D-1859): the kit's zoom and pan. A view that names neither zooms and doesn't pan, as 1.7.0's did.
	describe( 'the kit’s zoom and pan', () => {
		const keyed = ( moves?: Needs[ 'moves' ] ) => {
			const opened = open( moves ? { moves } : {} );
			opened.shown.show( scene(), false );
			frame();
			const canvas = opened.renderer.domElement;
			// The controls measure a pan's pixels by the canvas's height, which a page lays out and a test gives.
			Object.defineProperty( canvas, 'clientHeight', {
				value: 600,
				configurable: true,
			} );
			canvas.tabIndex = 0;
			document.body.append( canvas );
			canvas.focus();
			const keys = ( key: string, more: KeyboardEventInit = {} ) => {
				const event = new KeyboardEvent( 'keydown', {
					key,
					cancelable: true,
					...more,
				} );
				canvas.dispatchEvent( event );
				frame();
				return event.defaultPrevented;
			};
			const roll = () => {
				const event = new WheelEvent( 'wheel', {
					deltaY: 100,
					cancelable: true,
				} );
				canvas.dispatchEvent( event );
				frame();
				return event.defaultPrevented;
			};
			// The point the camera turns about, and how far the camera is from it.
			const target = () => opened.shown.probe().camera.slice( 3 );
			const away = () => {
				const [ x, y, z, tx, ty, tz ] = opened.shown.probe().camera;
				return Math.hypot( x! - tx!, y! - ty!, z! - tz! );
			};
			return { ...opened, keys, roll, target, away, canvas };
		};
		afterEach( () => {
			document.body.replaceChildren();
		} );

		it( 'moves the board with Shift and the arrow keys where the kit offers pan', () => {
			const { keys, target, shown, reduce } = keyed( {
				zoom: true,
				pan: true,
			} );
			const start = target();
			expect( keys( 'ArrowLeft', { shiftKey: true } ) ).toBe( true );
			const left = target();
			expect( Math.abs( left[ 0 ]! - start[ 0 ]! ) ).toBeGreaterThan( 1 );
			expect( left[ 1 ] ).toBeCloseTo( start[ 1 ]!, 3 );
			expect( keys( 'ArrowRight', { shiftKey: true } ) ).toBe( true );
			expect( target()[ 0 ] ).toBeCloseTo( start[ 0 ]!, 3 );
			expect( keys( 'ArrowUp', { shiftKey: true } ) ).toBe( true );
			const up = target();
			expect( Math.abs( up[ 1 ]! - start[ 1 ]! ) ).toBeGreaterThan( 1 );
			expect( keys( 'ArrowDown', { shiftKey: true } ) ).toBe( true );
			expect( target()[ 1 ] ).toBeCloseTo( start[ 1 ]!, 3 );
			// The board moves the way the arrow points, as a drag carries it: where the board's middle was is then left
			// of the camera's middle, or above it.
			const onScreen = () => {
				const [ x, y, z, tx, ty, tz ] = shown.probe().camera;
				const at = new Vector3( x, y, z );
				const ahead = new Vector3( tx, ty, tz ).sub( at ).normalize();
				const right = ahead.clone().cross( new Vector3( 0, 1, 0 ) );
				const above = right.clone().cross( ahead );
				const middle = new Vector3( ...start ).sub( at );
				return [ middle.dot( right ), middle.dot( above ) ];
			};
			keys( 'ArrowLeft', { shiftKey: true } );
			expect( onScreen()[ 0 ] ).toBeLessThan( -1 );
			keys( 'ArrowRight', { shiftKey: true } );
			keys( 'ArrowUp', { shiftKey: true } );
			expect( onScreen()[ 1 ] ).toBeGreaterThan( 1 );
			keys( 'ArrowDown', { shiftKey: true } );
			expect( onScreen()[ 0 ] ).toBeCloseTo( 0, 3 );
			expect( onScreen()[ 1 ] ).toBeCloseTo( 0, 3 );
			// Reset view brings the board back to the middle.
			keys( 'ArrowLeft', { shiftKey: true } );
			expect( target() ).not.toEqual( start );
			reduce( true );
			shown.look( 'reset' );
			frame();
			expect( target() ).toEqual( start );
		} );

		// The controls measure a pixel by the canvas's height: one with none would send the camera to NaN.
		it( 'moves nothing on a canvas with no height', () => {
			const { keys, target, canvas } = keyed( { zoom: true, pan: true } );
			Object.defineProperty( canvas, 'clientHeight', { value: 0 } );
			const start = target();
			expect( keys( 'ArrowLeft', { shiftKey: true } ) ).toBe( true );
			expect( target() ).toEqual( start );
			expect( target().every( Number.isFinite ) ).toBe( true );
		} );

		it( 'turns with Shift and the arrow keys where it doesn’t, and never moves the board', () => {
			for ( const moves of [ undefined, { zoom: true, pan: false } ] ) {
				const { keys, target, camera } = keyed( moves );
				const start = target();
				const from = camera();
				expect( keys( 'ArrowLeft', { shiftKey: true } ) ).toBe( true );
				expect( target() ).toEqual( start );
				expect( camera().distanceTo( from ) ).toBeGreaterThan( 1 );
				document.body.replaceChildren();
			}
		} );

		it( 'zooms by neither the keys nor the wheel where the kit turns zoom off, and the page keeps the wheel', () => {
			const on = keyed( { zoom: true, pan: false } );
			const far = on.away();
			expect( on.keys( '+' ) ).toBe( true );
			expect( on.away() ).toBeCloseTo( far / KEYS.zoom, 3 );
			expect( on.roll() ).toBe( true );
			document.body.replaceChildren();
			const off = keyed( { zoom: false, pan: true } );
			const kept = off.away();
			for ( const key of [ '+', '=', '-', '−' ] ) {
				expect( off.keys( key ) ).toBe( false );
			}
			expect( off.roll(), 'the wheel is the page’s' ).toBe( false );
			expect( off.away() ).toBeCloseTo( kept, 3 );
			// The turn still is the view's.
			expect( off.keys( 'ArrowLeft' ) ).toBe( true );
		} );
	} );

	// F49 (D-589): the turn and zoom buttons make the keys' own steps, and none while a trick plays or once closed.
	it( 'moves a step from the turn and zoom buttons, as the keys do', () => {
		const { shown, camera, frames } = open();
		shown.show( scene(), false );
		frame();
		const centre = new Vector3( 0, -20, 0 );
		const away = () => camera().distanceTo( centre );
		const start = camera();
		const far = away();
		shown.nudge( 'left' );
		frame();
		expect( camera().distanceTo( start ) ).toBeGreaterThan( 1 );
		expect( away() ).toBeCloseTo( far, 3 );
		shown.nudge( 'right' );
		frame();
		expect( camera().distanceTo( start ) ).toBeLessThan( 1e-3 );
		shown.nudge( 'in' );
		frame();
		expect( away() ).toBeCloseTo( far / KEYS.zoom, 3 );
		shown.nudge( 'out' );
		frame();
		expect( away() ).toBeCloseTo( far, 3 );
		const drawn = frames();
		shown.close();
		shown.nudge( 'in' );
		frame();
		expect( frames() ).toBe( drawn );
	} );

	// F51 (D-589): the wheel reaches the controls only once the canvas has focus, or with Ctrl or ⌘ held.
	it( 'keeps the wheel from the controls until the canvas has focus', () => {
		const { shown, renderer } = open();
		shown.show( scene(), false );
		frame();
		const canvas = renderer.domElement;
		const heard = vi.fn();
		canvas.addEventListener( 'wheel', heard );
		const roll = ( more: WheelEventInit = {} ) =>
			canvas.dispatchEvent(
				new WheelEvent( 'wheel', { deltaY: 100, ...more } )
			);
		roll();
		expect( heard ).not.toHaveBeenCalled();
		roll( { ctrlKey: true } );
		roll( { metaKey: true } );
		expect( heard ).toHaveBeenCalledTimes( 2 );
		canvas.tabIndex = 0;
		document.body.append( canvas );
		canvas.focus();
		roll();
		expect( heard ).toHaveBeenCalledTimes( 3 );
		shown.close();
		canvas.blur();
		roll();
		expect( heard ).toHaveBeenCalledTimes( 4 );
	} );

	it( 'turns by the keys’ angles', () => {
		const { shown, camera, renderer, reduce } = open();
		reduce( true );
		shown.show( scene(), false );
		shown.look( 'top' );
		frame();
		shown.look( 'reset' );
		frame();
		const start = camera();
		renderer.domElement.dispatchEvent(
			new KeyboardEvent( 'keydown', { key: 'ArrowLeft' } )
		);
		frame();
		const flat = ( point: Vector3 ) => Math.atan2( point.x, point.z );
		expect( flat( camera() ) - flat( start ) ).toBeCloseTo( -KEYS.turn, 3 );
	} );
} );
