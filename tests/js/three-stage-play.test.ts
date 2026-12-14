/**
 * The 3D view's stage (M14, #139). The renderer is a double that counts its frames; three.js's scene, camera
 * and controls are the real ones.
 * The tricks: the board posed through each, the camera held, and a trick asked off the screen.
 */
import { describe, expect, it, vi } from 'vitest';
import { type Object3D } from 'three';
import { MOVE } from '../../assets/src/builder/three/director';
import { SWIPE } from '../../assets/src/builder/three/input';
import { scene } from './support/scene';
import { frame, open, pointer, seen } from './support/stage';

describe( 'play', () => {
	const trick = ( duration = 900 ) => {
		const poses: number[] = [];
		return {
			poses,
			trick: {
				duration,
				pose: ( board: Object3D, progress: number ) => {
					poses.push( progress );
					board.position.set( 0, 0, 100 * progress );
					board.rotation.set( progress, 0, 0 );
				},
			},
		};
	};

	it( 'poses the board through the trick, then puts it back at rest', async () => {
		const { shown, board } = open();
		shown.show( scene(), false );
		frame();
		const { trick: ollie, poses } = trick();
		const played = shown.play( ollie );
		await Promise.resolve();
		await Promise.resolve();
		frame();
		vi.advanceTimersByTime( 450 );
		frame();
		expect( board().position.z ).toBeGreaterThan( 0 );
		vi.advanceTimersByTime( 900 );
		frame();
		await expect( played ).resolves.toBe( true );
		expect( poses[ 0 ] ).toBeGreaterThanOrEqual( 0 );
		expect( poses.at( -1 ) ).toBe( 1 );
		expect( poses.some( ( at ) => at > 0.4 && at < 0.6 ) ).toBe( true );
		expect( board().position.toArray() ).toEqual( [ 0, 0, 0 ] );
		expect( board().rotation.x ).toBe( 0 );
	} );

	it( 'waits for the trick before it', async () => {
		const { shown } = open();
		shown.show( scene(), false );
		frame();
		const log: string[] = [];
		const logged = ( name: string ) => ( {
			duration: 100,
			pose: ( _board: Object3D, progress: number ) =>
				log.push( `${ name } ${ progress }` ),
		} );
		const one = shown.play( logged( 'one' ) );
		const two = shown.play( logged( 'two' ) );
		for ( let at = 0; at < 10; at++ ) {
			await Promise.resolve();
			vi.advanceTimersByTime( 30 );
			frame();
		}
		await expect( one ).resolves.toBe( true );
		await expect( two ).resolves.toBe( true );
		const ended = log.indexOf( 'one 1' );
		expect( ended ).toBeGreaterThan( 0 );
		expect( log.findIndex( ( line ) => line.startsWith( 'two' ) ) ).toBe(
			ended + 1
		);
		expect( log.at( -1 ) ).toBe( 'two 1' );
	} );

	it( 'plays nothing under reduced motion, or once closed', async () => {
		const { shown, frames, reduce } = open();
		shown.show( scene(), false );
		frame();
		reduce( true );
		const { trick: ollie, poses } = trick();
		await expect( shown.play( ollie ) ).resolves.toBe( false );
		frame();
		expect( frames() ).toBe( 1 );
		expect( poses ).toEqual( [] );
		reduce( false );
		shown.close();
		await expect( shown.play( ollie ) ).resolves.toBe( false );
	} );

	it( 'ends a trick that is playing, or waiting, when the stage closes', async () => {
		const { shown, reduce } = open();
		shown.show( scene(), false );
		frame();
		const one = shown.play( trick().trick );
		const two = shown.play( trick().trick );
		await Promise.resolve();
		await Promise.resolve();
		frame();
		shown.close();
		await expect( one ).resolves.toBe( false );
		await expect( two ).resolves.toBe( false );
		const fresh = open();
		fresh.shown.show( scene(), false );
		const first = fresh.shown.play( trick( 10 ).trick );
		const later = fresh.shown.play( trick( 10 ).trick );
		await Promise.resolve();
		frame();
		vi.advanceTimersByTime( 20 );
		frame();
		reduce( true );
		fresh.reduce( true );
		await first;
		await expect( later ).resolves.toBe( false );
	} );

	/**
	 * Start a trick and let its first frame draw.
	 *
	 * @param shown    The stage.
	 * @param duration How long it lasts.
	 */
	const started = async (
		shown: ReturnType< typeof open >[ 'shown' ],
		duration = 900
	) => {
		const played = shown.play( trick( duration ).trick );
		await Promise.resolve();
		await Promise.resolve();
		frame();
		// Wrapped, or the async function would wait for the trick itself.
		return { played };
	};

	it( 'holds a camera button pressed during a trick until the board lands, then goes', async () => {
		const { shown, camera, reduce } = open();
		shown.show( scene(), false );
		frame();
		const before = camera();
		const { played } = await started( shown );
		reduce( true );
		shown.look( 'top' );
		frame();
		expect( camera().distanceTo( before ) ).toBeLessThan( 1e-6 );
		reduce( false );
		vi.advanceTimersByTime( 900 );
		frame();
		await expect( played ).resolves.toBe( true );
		vi.advanceTimersByTime( MOVE );
		frame();
		frame();
		expect( camera().y ).toBeGreaterThan( 1000 );
	} );

	it( 'goes to the last camera button pressed during a trick', async () => {
		const { shown, camera, reduce } = open();
		reduce( false );
		shown.show( scene(), false );
		frame();
		const { played } = await started( shown, 100 );
		shown.look( 'top' );
		shown.look( 'under' );
		reduce( true );
		vi.advanceTimersByTime( 100 );
		frame();
		await played;
		frame();
		expect( camera().y ).toBeLessThan( -1000 );
	} );

	it( 'turns nothing by drag or key while a trick plays, and lets the camera’s move finish', async () => {
		const { shown, camera, renderer } = open();
		shown.show( scene(), false );
		frame();
		shown.look( 'top' );
		frame();
		const { played } = await started( shown, 2 * MOVE );
		const canvas = renderer.domElement as HTMLCanvasElement & {
			setPointerCapture: () => void;
			releasePointerCapture: () => void;
		};
		canvas.setPointerCapture = () => undefined;
		canvas.releasePointerCapture = () => undefined;
		canvas.dispatchEvent(
			new PointerEvent( 'pointerdown', {
				pointerId: 1,
				button: 0,
				clientX: 10,
				clientY: 10,
				pointerType: 'mouse',
			} )
		);
		const key = new KeyboardEvent( 'keydown', {
			key: 'ArrowLeft',
			cancelable: true,
		} );
		canvas.dispatchEvent( key );
		// The key is the canvas's still, so the page does not scroll under it.
		expect( key.defaultPrevented ).toBe( true );
		vi.advanceTimersByTime( MOVE );
		frame();
		frame();
		// The camera's move went on to the top: neither the drag nor the key took it.
		expect( camera().y ).toBeGreaterThan( 1000 );
		expect( Math.abs( camera().x ) ).toBeLessThan( 1 );
		vi.advanceTimersByTime( 2 * MOVE );
		frame();
		await expect( played ).resolves.toBe( true );
		// Landed, the keys turn the camera again.
		const landed = camera();
		canvas.dispatchEvent(
			new KeyboardEvent( 'keydown', { key: 'ArrowDown' } )
		);
		frame();
		expect( camera().distanceTo( landed ) ).toBeGreaterThan( 1 );
	} );

	// F14: Chrome hands the controls a swipe's first moves before it takes the page's pan.
	it( 'turns the camera about its upright alone under one finger, and freely under two or a mouse', () => {
		const { shown, camera, renderer } = open();
		shown.show( scene(), false );
		frame();
		const canvas = renderer.domElement as HTMLCanvasElement & {
			setPointerCapture: () => void;
			releasePointerCapture: () => void;
		};
		canvas.setPointerCapture = () => undefined;
		canvas.releasePointerCapture = () => undefined;
		// The controls turn by a drag's share of the canvas's height.
		Object.defineProperty( canvas, 'clientHeight', { value: 600 } );
		const send = (
			type: string,
			pointerId: number,
			x: number,
			y: number,
			pointerType = 'touch'
		) =>
			canvas.dispatchEvent(
				pointer( type, pointerId, x, y, pointerType )
			);
		const height = (): number => camera().y;
		// One finger, down with a little drift sideways, as Chrome's swipe gives: the page's. The camera holds, its
		// turn as well as its pitch, from the first move under `SWIPE` pixels to the last.
		const before = height();
		const still = camera();
		send( 'pointerdown', 1, 100, 100 );
		send( 'pointermove', 1, 101, 100 + SWIPE - 1 );
		frame();
		expect( camera().distanceTo( still ) ).toBeLessThan( 1e-9 );
		send( 'pointermove', 1, 103, 160 );
		send( 'pointermove', 1, 160, 160 );
		frame();
		expect( camera().distanceTo( still ) ).toBeLessThan( 1e-9 );
		send( 'pointerup', 1, 160, 160 );
		// A finger that goes sideways first turns the board about its upright, at the same height, and up or down
		// after that still tilts nothing.
		send( 'pointerdown', 2, 100, 100 );
		send( 'pointermove', 2, 100 + SWIPE, 100 );
		send( 'pointermove', 2, 160, 130 );
		frame();
		expect( camera().distanceTo( still ) ).toBeGreaterThan( 1 );
		expect( height() ).toBeCloseTo( before, 6 );
		const turned = camera();
		send( 'pointermove', 2, 160, 190 );
		frame();
		expect( camera().distanceTo( turned ) ).toBeLessThan( 1e-6 );
		send( 'pointerup', 2, 160, 190 );
		// Under `SWIPE` pixels a drag is still no one's, whichever way it began, and a drag as far one way as the other
		// is the page's.
		send( 'pointerdown', 6, 100, 100 );
		send( 'pointermove', 6, 100, 102 );
		send( 'pointermove', 6, 130, 102 );
		frame();
		expect( camera().distanceTo( turned ) ).toBeGreaterThan( 1 );
		send( 'pointerup', 6, 130, 102 );
		const diagonal = camera();
		send( 'pointerdown', 7, 100, 100 );
		send( 'pointermove', 7, 100 + SWIPE, 100 + SWIPE );
		send( 'pointermove', 7, 160, 110 );
		frame();
		expect( camera().distanceTo( diagonal ) ).toBeLessThan( 1e-9 );
		send( 'pointerup', 7, 160, 110 );
		send( 'pointerdown', 1, 160, 160 );
		// The browser took the pan: the finger is gone, and a mouse's drag tilts again.
		send( 'pointercancel', 1, 160, 160 );
		send( 'pointerdown', 3, 100, 100, 'mouse' );
		send( 'pointermove', 3, 100, 160, 'mouse' );
		send( 'pointerup', 3, 100, 160, 'mouse' );
		frame();
		expect( Math.abs( height() - before ) ).toBeGreaterThan( 1 );
		// A finger lifted lets the pitch go too.
		const tilted = height();
		send( 'pointerdown', 4, 100, 100 );
		send( 'pointerup', 4, 100, 100 );
		send( 'pointerdown', 5, 100, 100, 'mouse' );
		send( 'pointermove', 5, 100, 40, 'mouse' );
		send( 'pointerup', 5, 100, 40, 'mouse' );
		frame();
		expect( Math.abs( height() - tilted ) ).toBeGreaterThan( 1 );
	} );

	it( 'lets two fingers pinch the camera in, as before', () => {
		const { shown, camera, renderer } = open();
		shown.show( scene(), false );
		frame();
		const canvas = renderer.domElement as HTMLCanvasElement & {
			setPointerCapture: () => void;
			releasePointerCapture: () => void;
		};
		canvas.setPointerCapture = () => undefined;
		canvas.releasePointerCapture = () => undefined;
		// The controls turn by a drag's share of the canvas's height.
		Object.defineProperty( canvas, 'clientHeight', { value: 600 } );
		const send = (
			type: string,
			pointerId: number,
			x: number,
			y: number
		) => canvas.dispatchEvent( pointer( type, pointerId, x, y, 'touch' ) );
		// Spread up and down, which one finger's drag would leave to the page.
		const before = camera().length();
		send( 'pointerdown', 1, 100, 150 );
		send( 'pointerdown', 2, 100, 250 );
		send( 'pointermove', 1, 100, 100 );
		send( 'pointermove', 2, 100, 300 );
		frame();
		expect( camera().length() ).toBeLessThan( before - 1 );
	} );

	it( 'lets a drag turn the camera again once the board has landed', async () => {
		const { shown, camera, renderer } = open();
		shown.show( scene(), false );
		frame();
		const { played } = await started( shown, 100 );
		vi.advanceTimersByTime( 100 );
		frame();
		await played;
		shown.look( 'top' );
		frame();
		const canvas = renderer.domElement as HTMLCanvasElement & {
			setPointerCapture: () => void;
		};
		canvas.setPointerCapture = () => undefined;
		canvas.dispatchEvent(
			new PointerEvent( 'pointerdown', {
				pointerId: 1,
				button: 0,
				clientX: 10,
				clientY: 10,
				pointerType: 'mouse',
			} )
		);
		// The drag took the camera, so its move to the top stopped where it was.
		const held = camera();
		vi.advanceTimersByTime( MOVE );
		frame();
		expect( camera().distanceTo( held ) ).toBeLessThan( 1e-6 );
		expect( camera().y ).toBeLessThan( 1000 ); // The drag is still held: closed, so its controls leave the page alone for the tests after.
		shown.close();
	} );

	// CI's webkit-phone (D-602): with the turn and zoom row, a trick's button could sit where the canvas is out of
	// sight, and a trick asked there landed at once, unseen.
	it( 'brings the canvas into view for a trick asked off the screen, and plays it once it shows', async () => {
		const { shown, renderer, board } = open();
		const scrolled = vi.fn();
		renderer.domElement.scrollIntoView = scrolled;
		shown.show( scene(), false );
		frame();
		seen!( [ { isIntersecting: false } ] );
		const played = shown.play( trick().trick );
		await Promise.resolve();
		await Promise.resolve();
		expect( scrolled ).toHaveBeenCalledWith( {
			block: 'nearest',
			behavior: 'smooth',
		} );
		expect( shown.probe().playing ).toBe( true );
		vi.advanceTimersByTime( 400 );
		seen!( [ { isIntersecting: true } ] );
		frame();
		vi.advanceTimersByTime( 450 );
		frame();
		expect(
			board().position.z,
			'from its start, once seen'
		).toBeGreaterThan( 0 );
		expect( board().position.z ).toBeLessThan( 100 );
		vi.advanceTimersByTime( 900 );
		frame();
		await expect( played ).resolves.toBe( true );
	} );

	// #238 (D-2009): the observer says the canvas left the screen only at the browser's next frame. A trick pressed
	// before then started out of sight, landed unplayed once the observer said so, and left the canvas off the screen.
	it.each( [
		[ 'above the screen', { top: -300, bottom: 0, left: 0, right: 300 } ],
		[ 'below the screen', { top: 768, bottom: 1068, left: 0, right: 300 } ],
		[ 'left of the screen', { top: 0, bottom: 300, left: -300, right: 0 } ],
		[
			'right of the screen',
			{ top: 0, bottom: 300, left: 1024, right: 1324 },
		],
	] )(
		'brings the canvas into view for a trick asked just after it went %s, before the observer says so',
		async ( _where, box ) => {
			const { shown, renderer, board } = open();
			const scrolled = vi.fn();
			renderer.domElement.scrollIntoView = scrolled;
			shown.show( scene(), false );
			frame();
			renderer.domElement.getBoundingClientRect = () =>
				( { ...box, width: 300, height: 300 } ) as DOMRect;
			const played = shown.play( trick().trick );
			await Promise.resolve();
			await Promise.resolve();
			expect( scrolled ).toHaveBeenCalledWith( {
				block: 'nearest',
				behavior: 'smooth',
			} );
			seen!( [ { isIntersecting: false } ] );
			expect(
				shown.probe().playing,
				'still waiting to be seen once the observer says it is off'
			).toBe( true );
			vi.advanceTimersByTime( 400 );
			seen!( [ { isIntersecting: true } ] );
			frame();
			vi.advanceTimersByTime( 450 );
			frame();
			expect(
				board().position.z,
				'from its start, once seen'
			).toBeGreaterThan( 0 );
			vi.advanceTimersByTime( 900 );
			frame();
			await expect( played ).resolves.toBe( true );
		}
	);

	// CI's WebKit on Linux (#238, D-2039): the smooth scroll brought the canvas back before the observer next looked, so
	// it never said the canvas left or came back, and the trick waited to be seen until its timer landed it unplayed.
	// The frames look at the canvas's box themselves while a trick waits.
	it( 'plays a trick asked off the screen once its box is back, though the observer never says it left', async () => {
		const { shown, renderer, board } = open();
		renderer.domElement.scrollIntoView = vi.fn();
		shown.show( scene(), false );
		frame();
		const box = { top: -300, bottom: 0, left: 0, right: 300 };
		renderer.domElement.getBoundingClientRect = () =>
			( { ...box, width: 300, height: 300 } ) as DOMRect;
		const played = shown.play( trick().trick );
		await Promise.resolve();
		await Promise.resolve();
		frame();
		vi.advanceTimersByTime( 450 );
		frame();
		expect( shown.probe().playing, 'waits while it is off' ).toBe( true );
		expect( board().position.z, 'not started out of sight' ).toBe( 0 );
		Object.assign( box, { top: 0, bottom: 300 } );
		frame();
		vi.advanceTimersByTime( 450 );
		frame();
		expect(
			board().position.z,
			'from its start, once its box shows'
		).toBeGreaterThan( 0 );
		vi.advanceTimersByTime( 900 );
		frame();
		await expect( played ).resolves.toBe( true );
	} );

	it( 'stops looking at the box once a trick asked off the screen has waited its time, or the view closes', async () => {
		const away = () =>
			( {
				top: -300,
				bottom: 0,
				left: 0,
				right: 300,
				width: 300,
				height: 300,
			} ) as DOMRect;
		const unseen = open();
		unseen.renderer.domElement.scrollIntoView = vi.fn();
		unseen.shown.show( scene(), false );
		frame();
		unseen.renderer.domElement.getBoundingClientRect = away;
		unseen.shown.play( trick().trick );
		await Promise.resolve();
		await Promise.resolve();
		vi.advanceTimersByTime( 1600 );
		expect( unseen.board().position.z, 'never seen, never played' ).toBe(
			0
		);
		expect( vi.getTimerCount(), 'no look left' ).toBe( 0 );
		unseen.shown.close();

		const closing = open();
		closing.renderer.domElement.scrollIntoView = vi.fn();
		closing.shown.show( scene(), false );
		frame();
		closing.renderer.domElement.getBoundingClientRect = away;
		closing.shown.play( trick().trick );
		await Promise.resolve();
		await Promise.resolve();
		closing.shown.close();
		expect( vi.getTimerCount(), 'the look taken back' ).toBe( 0 );
	} );

	it.each( [
		[ 'on the screen', { top: 0, bottom: 1, left: 0, right: 1 }, 300, 300 ],
		[
			'on the screen at its far edges',
			{ top: 767, bottom: 1067, left: 1023, right: 1323 },
			300,
			300,
		],
		[
			'off it with no width to measure',
			{ top: -300, bottom: 0, left: 0, right: 300 },
			0,
			300,
		],
		[
			'off it with no height to measure',
			{ top: -300, bottom: 0, left: 0, right: 300 },
			300,
			0,
		],
	] )(
		'plays a trick at once where the canvas is %s, as the observer last said',
		async ( _where, box, width, height ) => {
			const { shown, renderer, board } = open();
			const scrolled = vi.fn();
			renderer.domElement.scrollIntoView = scrolled;
			shown.show( scene(), false );
			frame();
			renderer.domElement.getBoundingClientRect = () =>
				( { ...box, width, height } ) as DOMRect;
			shown.play( trick().trick );
			await Promise.resolve();
			await Promise.resolve();
			vi.advanceTimersByTime( 450 );
			frame();
			expect( scrolled ).not.toHaveBeenCalled();
			expect( board().position.z ).toBeGreaterThan( 0 );
		}
	);

	it( 'lands a trick asked off the screen that never comes into view', async () => {
		const { shown, renderer, board } = open();
		renderer.domElement.scrollIntoView = vi.fn();
		shown.show( scene(), false );
		frame();
		seen!( [ { isIntersecting: false } ] );
		const played = shown.play( trick().trick );
		await Promise.resolve();
		await Promise.resolve();
		vi.advanceTimersByTime( 2000 );
		await expect( played ).resolves.toBe( true );
		expect( shown.probe().playing ).toBe( false );
		expect( board().position.toArray() ).toEqual( [ 0, 0, 0 ] );
	} );

	it( 'leaves the page where it is for a turn or zoom off the screen, which waits to be seen', () => {
		const { shown, renderer, frames } = open();
		const scrolled = vi.fn();
		renderer.domElement.scrollIntoView = scrolled;
		shown.show( scene(), false );
		frame();
		seen!( [ { isIntersecting: false } ] );
		const drawn = frames();
		shown.nudge( 'in' );
		frame();
		expect( scrolled ).not.toHaveBeenCalled();
		expect( frames() ).toBe( drawn );
		seen!( [ { isIntersecting: true } ] );
		frame();
		expect( frames() ).toBe( drawn + 1 );
	} );

	it( 'lands a trick at rest once the canvas leaves the screen, and draws no more', async () => {
		const { shown, frames, board } = open();
		shown.show( scene(), false );
		frame();
		const { played } = await started( shown );
		vi.advanceTimersByTime( 300 );
		frame();
		expect( board().position.z ).toBeGreaterThan( 0 );
		seen!( [ { isIntersecting: false } ] );
		await expect( played ).resolves.toBe( true );
		expect( board().position.toArray() ).toEqual( [ 0, 0, 0 ] );
		const off = frames();
		vi.advanceTimersByTime( 1000 );
		frame();
		frame();
		expect( frames() ).toBeLessThanOrEqual( off + 1 );
		const last = frames();
		frame();
		expect( frames() ).toBe( last );
		seen!( [ { isIntersecting: true } ] );
		frame();
		expect( frames() ).toBe( last + 1 );
	} );

	it( 'draws nothing again for leaving the screen and coming back with nothing changed', () => {
		const { shown, frames } = open();
		shown.show( scene(), false );
		frame();
		const drawn = frames();
		seen!( [ { isIntersecting: false } ] );
		seen!( [ { isIntersecting: true } ] );
		frame();
		expect( frames() ).toBe( drawn );
	} );

	it( 'sends the camera nowhere once closed', () => {
		const { shown, camera, reduce } = open();
		shown.show( scene(), false );
		frame();
		const was = camera();
		shown.close();
		// Reduced, a camera that moved would be there at once.
		reduce( true );
		shown.look( 'top' );
		expect( camera().distanceTo( was ) ).toBeLessThan( 1e-6 );
	} );

	it( 'lands a trick at rest once the tab hides', async () => {
		const { shown, board } = open();
		shown.show( scene(), false );
		frame();
		const { played } = await started( shown );
		vi.advanceTimersByTime( 300 );
		frame();
		Object.defineProperty( document, 'hidden', {
			configurable: true,
			get: () => true,
		} );
		document.dispatchEvent( new Event( 'visibilitychange' ) );
		await expect( played ).resolves.toBe( true );
		expect( board().position.toArray() ).toEqual( [ 0, 0, 0 ] );
		expect( board().rotation.x ).toBe( 0 );
	} );

	it( 'lands a trick at rest where a frame finds the canvas gone', async () => {
		const { shown, board } = open();
		shown.show( scene(), false );
		frame();
		const { played } = await started( shown );
		vi.advanceTimersByTime( 300 );
		// Seen already, but no observer has said so before the frame asks for the next.
		Object.defineProperty( document, 'hidden', {
			configurable: true,
			get: () => true,
		} );
		frame();
		await expect( played ).resolves.toBe( true );
		expect( board().position.toArray() ).toEqual( [ 0, 0, 0 ] );
	} );

	it( 'holds a trick’s pose for a test’s picture, and puts the board back', async () => {
		const { shown, board, frames } = open();
		shown.show( scene(), false );
		frame();
		const { trick: ollie, poses } = trick();
		shown.hold( ollie, 0.5 );
		frame();
		expect( poses ).toEqual( [ 0.5 ] );
		expect( board().position.z ).toBe( 50 );
		expect( frames() ).toBe( 2 );
		shown.hold( null, 0 );
		frame();
		expect( board().position.toArray() ).toEqual( [ 0, 0, 0 ] );
		expect( frames() ).toBe( 3 );
		// While a trick plays, or once closed, nothing is held.
		const { played } = await started( shown, 100 );
		shown.hold( ollie, 0.25 );
		expect( poses ).toEqual( [ 0.5 ] );
		vi.advanceTimersByTime( 100 );
		frame();
		await played;
		shown.close();
		shown.hold( ollie, 0.25 );
		expect( poses ).toEqual( [ 0.5 ] );
	} );
} );
