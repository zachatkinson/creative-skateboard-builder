/**
 * The 3D view's stage (M14, #139). The renderer is a double that counts its frames; three.js's scene, camera
 * and controls are the real ones.
 * The stage, to the letter.
 */
import { describe, expect, it, vi } from 'vitest';
import {
	DirectionalLight,
	EventDispatcher,
	HemisphereLight,
	PerspectiveCamera,
	Texture,
	type Object3D,
	type Scene as World,
} from 'three';
import { MOVE } from '../../assets/src/builder/three/director';
import { stage } from '../../assets/src/builder/three/stage';
import { scene } from './support/scene';
import {
	drawing,
	frame,
	observed,
	open,
	pointer,
	resized,
	seen,
} from './support/stage';

describe( 'stage, to the letter', () => {
	const long = ( duration = 3000 ) => ( {
		duration,
		pose: ( board: Object3D, progress: number ) => {
			board.position.set( 0, 0, 100 * progress );
		},
	} );
	const settle = async () => {
		for ( let one = 0; one < 4; one++ ) {
			await Promise.resolve();
		}
	};
	const sized = (
		canvas: HTMLCanvasElement,
		width: number,
		height: number
	) => {
		Object.defineProperty( canvas, 'clientWidth', {
			configurable: true,
			value: width,
		} );
		Object.defineProperty( canvas, 'clientHeight', {
			configurable: true,
			value: height,
		} );
	};

	it( 'lights the board with a key light that follows the camera, and the room from above and below', () => {
		const { shown, renderer } = open();
		shown.show( scene(), false );
		frame();
		const { world, camera } = renderer.last! as unknown as {
			world: World;
			camera: PerspectiveCamera;
		};
		const key = camera.children.find(
			( one ) => one instanceof DirectionalLight
		) as DirectionalLight;
		expect( key.color.getHex() ).toBe( 0xffffff );
		expect( key.intensity ).toBe( 1.1 );
		expect( key.position.toArray() ).toEqual( [ 0.4, 1, 0.6 ] );
		const room = world.children.find(
			( one ) => one instanceof HemisphereLight
		) as HemisphereLight;
		expect( room.color.getHex() ).toBe( 0xffffff );
		expect( room.groundColor.getHex() ).toBe( 0x8a8780 );
		expect( room.intensity ).toBe( 0.7 );
		expect( world.children ).toContain( camera );
	} );

	it( 'stands the board in three’s axes, z up turned to y up', () => {
		const { shown, board } = open();
		shown.show( scene(), false );
		frame();
		expect( board().parent!.rotation.x ).toBeCloseTo( -Math.PI / 2, 10 );
	} );

	it( 'pans nothing under a right-button drag', () => {
		const { shown, renderer } = open();
		shown.show( scene(), false );
		frame();
		const before = shown.probe().camera;
		const canvas = renderer.domElement;
		canvas.setPointerCapture = () => {};
		canvas.releasePointerCapture = () => {};
		sized( canvas, 600, 600 );
		resized!();
		frame();
		const press = ( type: string, x: number ) =>
			new PointerEvent( type, {
				pointerId: 1,
				button: 2,
				clientX: x,
				clientY: 100,
				pointerType: 'mouse',
				bubbles: true,
			} );
		canvas.dispatchEvent( press( 'pointerdown', 100 ) );
		canvas.dispatchEvent( press( 'pointermove', 160 ) );
		canvas.dispatchEvent( press( 'pointerup', 160 ) );
		frame();
		expect( shown.probe().camera.slice( 3 ) ).toEqual( before.slice( 3 ) );
	} );

	it( 'opens on a canvas of a page with no window of its own, in the page’s window', () => {
		const page = document.implementation.createHTMLDocument( '' );
		const renderer = drawing();
		const canvas = page.createElement( 'canvas' );
		page.body.append( canvas );
		Object.assign( renderer, { domElement: canvas } );
		const shown = stage( {
			renderer,
			texture: () => null,
			reduced: () => false,
			failed: vi.fn(),
		} );
		expect( observed ).toContain( canvas );
		shown.close();
	} );

	it( 'takes back the frame it asked for, the lighting it waits on and the trick’s timer on close', async () => {
		const asked = open();
		asked.shown.show( scene(), false );
		expect( vi.getTimerCount(), 'the first frame' ).toBe( 1 );
		asked.shown.close();
		expect( vi.getTimerCount() ).toBe( 0 );
		const environment = vi.fn( () => null );
		const lighting = open( { environment } );
		lighting.shown.show( scene(), false );
		frame();
		expect( vi.getTimerCount(), 'the lighting' ).toBe( 1 );
		lighting.shown.close();
		expect( vi.getTimerCount() ).toBe( 0 );
		const waiting = open();
		waiting.renderer.domElement.scrollIntoView = vi.fn();
		waiting.shown.show( scene(), false );
		frame();
		vi.runOnlyPendingTimers();
		seen!( [ { isIntersecting: false } ] );
		const played = waiting.shown.play( long() );
		await settle();
		expect( vi.getTimerCount(), 'the trick’s' ).toBe( 1 );
		waiting.shown.close();
		expect( vi.getTimerCount() ).toBe( 0 );
		await expect( played ).resolves.toBe( false );
	} );

	it( 'keeps a trick waiting off the screen while the view changes or is seen to leave again', async () => {
		const { shown, renderer } = open();
		renderer.domElement.scrollIntoView = vi.fn();
		shown.show( scene(), false );
		frame();
		seen!( [ { isIntersecting: false } ] );
		shown.play( long() );
		await settle();
		const other = scene();
		other.wheels!.part = 304;
		shown.show( other, false );
		expect( shown.probe().playing ).toBe( true );
		seen!( [ { isIntersecting: false } ] );
		expect( shown.probe().playing ).toBe( true );
	} );

	it( 'brings the canvas into view where the browser has no scrolling for it', async () => {
		const { shown, renderer } = open();
		Reflect.deleteProperty( renderer.domElement, 'scrollIntoView' );
		const scrolling = Element.prototype.scrollIntoView;
		Reflect.deleteProperty( Element.prototype, 'scrollIntoView' );
		try {
			shown.show( scene(), false );
			frame();
			seen!( [ { isIntersecting: false } ] );
			const played = shown.play( long( 100 ) );
			await settle();
			expect( shown.probe().playing ).toBe( true );
			vi.advanceTimersByTime( 2000 );
			await expect( played ).resolves.toBe( true );
		} finally {
			if ( scrolling ) {
				Element.prototype.scrollIntoView = scrolling;
			}
		}
	} );

	it( 'starts a trick asked off the screen from the moment it shows, however late, and lets it run past the wait', async () => {
		const { shown, renderer, board } = open();
		renderer.domElement.scrollIntoView = vi.fn();
		shown.show( scene(), false );
		frame();
		vi.advanceTimersByTime( 10000 );
		seen!( [ { isIntersecting: false } ] );
		const played = shown.play( long() );
		await settle();
		vi.advanceTimersByTime( 400 );
		seen!( [ { isIntersecting: true } ] );
		frame();
		vi.advanceTimersByTime( 1200 );
		frame();
		expect( shown.probe().playing, 'past the wait for it to show' ).toBe(
			true
		);
		expect( board().position.z ).toBeGreaterThan( 30 );
		expect( board().position.z ).toBeLessThan( 70 );
		vi.advanceTimersByTime( 2000 );
		frame();
		await expect( played ).resolves.toBe( true );
	} );

	it( 'eases the camera and the point it turns about over the move, however late it starts', () => {
		const { shown, renderer } = open();
		shown.show( scene(), false );
		frame();
		vi.advanceTimersByTime( 10000 );
		const before = shown.probe().camera;
		shown.look( 'graphic' );
		frame();
		vi.advanceTimersByTime( MOVE / 2 );
		frame();
		const midway = shown.probe().camera;
		const camera = renderer.last!.camera as unknown as PerspectiveCamera;
		const looking = camera.clone();
		looking.lookAt( midway[ 3 ]!, midway[ 4 ]!, midway[ 5 ]! );
		expect( camera.quaternion.angleTo( looking.quaternion ) ).toBeLessThan(
			1e-6
		);
		vi.advanceTimersByTime( MOVE );
		frame();
		frame();
		const after = shown.probe().camera;
		expect( midway[ 3 ] ).toBeGreaterThan(
			Math.min( before[ 3 ]!, after[ 3 ]! )
		);
		expect( midway[ 3 ] ).toBeLessThan(
			Math.max( before[ 3 ]!, after[ 3 ]! )
		);
		expect( midway[ 0 ] ).not.toBeCloseTo( after[ 0 ]!, 3 );
	} );

	it( 'turns about the deck’s middle for the close-up, nearer the tail by its share of half the length', () => {
		const { shown } = open();
		shown.show( scene(), false );
		frame();
		shown.look( 'reset' );
		vi.advanceTimersByTime( MOVE * 2 );
		frame();
		frame();
		const middle = shown.probe().camera[ 3 ]!;
		shown.look( 'graphic' );
		vi.advanceTimersByTime( MOVE * 2 );
		frame();
		frame();
		// The fixture's deck is 32″ long: the close-up's point is half of half of it toward the tail.
		expect( shown.probe().camera[ 3 ]! - middle ).toBeCloseTo(
			( 812.8 / 2 ) * -0.5,
			0
		);
	} );

	it( 'fits the lens to a new shape, and draws it even where the shopper has moved the camera', () => {
		const { shown, renderer, frames } = open();
		shown.show( scene(), false );
		frame();
		renderer.domElement.dispatchEvent(
			new KeyboardEvent( 'keydown', { key: 'ArrowLeft' } )
		);
		frame();
		const drawn = frames();
		sized( renderer.domElement, 300, 600 );
		resized!();
		frame();
		expect( frames() ).toBe( drawn + 1 );
		const camera = renderer.last!.camera as unknown as PerspectiveCamera;
		const fresh = new PerspectiveCamera(
			camera.fov,
			0.5,
			camera.near,
			camera.far
		);
		expect( camera.projectionMatrix.elements ).toEqual(
			fresh.projectionMatrix.elements
		);
	} );

	it( 'turns the camera at once for a key, and draws it', () => {
		const { shown, renderer, frames, camera } = open();
		shown.show( scene(), false );
		frame();
		const before = camera();
		const drawn = frames();
		renderer.domElement.dispatchEvent(
			new KeyboardEvent( 'keydown', { key: 'ArrowLeft' } )
		);
		frame();
		expect( frames() ).toBe( drawn + 1 );
		expect( camera().distanceTo( before ) ).toBeGreaterThan( 1 );
	} );

	it( 'draws the shopper’s drag, and fits no new shape over it', () => {
		const { shown, renderer, frames, camera } = open();
		shown.show( scene(), false );
		frame();
		const canvas = renderer.domElement;
		canvas.setPointerCapture = () => {};
		canvas.releasePointerCapture = () => {};
		sized( canvas, 600, 600 );
		resized!();
		frame();
		const drawn = frames();
		canvas.dispatchEvent( pointer( 'pointerdown', 3, 100, 100, 'mouse' ) );
		canvas.dispatchEvent( pointer( 'pointermove', 3, 140, 100, 'mouse' ) );
		canvas.dispatchEvent( pointer( 'pointerup', 3, 140, 100, 'mouse' ) );
		frame();
		expect( frames() ).toBeGreaterThan( drawn );
		const dragged = camera();
		sized( canvas, 300, 600 );
		resized!();
		frame();
		expect( camera().distanceTo( dragged ) ).toBeLessThan( 1e-6 );
	} );

	it( 'takes its listeners off the page and the controls on close', () => {
		const { shown } = open();
		shown.show( scene(), false );
		frame();
		const page = vi.spyOn( document, 'removeEventListener' );
		const controls = vi.spyOn(
			EventDispatcher.prototype,
			'removeEventListener'
		);
		shown.close();
		expect( page ).toHaveBeenCalledWith(
			'visibilitychange',
			expect.any( Function )
		);
		const off = controls.mock.calls.map( ( [ type ] ) => type );
		expect( off ).toContain( 'start' );
		expect( off ).toContain( 'change' );
	} );

	it( 'keeps no part once closed, an empty slot among them, and draws none after', () => {
		const { shown, failed } = open();
		const empty = { ...scene(), wheels: null };
		shown.show( empty, false );
		frame();
		expect( () => shown.close() ).not.toThrow();
		expect( shown.probe().groups ).toEqual( {} );
		shown.show( scene(), false );
		expect( shown.probe().groups ).toEqual( {} );
		expect( failed ).not.toHaveBeenCalled();
	} );

	it( 'takes no view of nothing as a failure', () => {
		const { shown, failed } = open();
		shown.show( null, false );
		expect( failed ).not.toHaveBeenCalled();
		expect( shown.probe().groups ).toEqual( {} );
	} );

	it( 'puts no lighting on a view closed while its shaders compile', async () => {
		let compiled: () => void = () => {};
		const compile = vi.fn(
			() =>
				new Promise< void >( ( done ) => {
					compiled = done;
				} )
		);
		const texture = new Texture();
		const { shown, renderer } = open( {
			compile,
			environment: () => ( { texture, dispose: () => {} } ),
		} );
		shown.show( scene(), false );
		compiled();
		await settle();
		frame();
		vi.advanceTimersByTime( 1 );
		expect( compile ).toHaveBeenCalledTimes( 2 );
		const { world } = renderer.last! as unknown as { world: World };
		shown.close();
		compiled();
		await settle();
		expect( world.environment ).toBeNull();
	} );

	it( 'answers at once under reduced motion, without waiting for the trick before it', async () => {
		const { shown, reduce } = open();
		shown.show( scene(), false );
		frame();
		const first = shown.play( long() );
		await settle();
		frame();
		reduce( true );
		let answer: boolean | undefined;
		shown.play( long() ).then( ( played ) => {
			answer = played;
		} );
		await settle();
		expect( shown.probe().playing ).toBe( true );
		expect( answer ).toBe( false );
		reduce( false );
		vi.advanceTimersByTime( 4000 );
		frame();
		await expect( first ).resolves.toBe( true );
	} );

	it( 'ends a move to where the camera already is, so a new shape fits it again', () => {
		const { shown, renderer, camera } = open();
		shown.show( scene(), false );
		frame();
		shown.look( 'reset' );
		for ( let one = 0; one < 4; one++ ) {
			vi.advanceTimersByTime( MOVE / 2 );
			frame();
		}
		const square = camera().length();
		sized( renderer.domElement, 300, 600 );
		resized!();
		frame();
		expect( camera().length() ).toBeGreaterThan( square * 1.5 );
	} );

	// ALL-L5-2: the board's own parts are read, as well as the console.
	it( 'adds nothing to the board for a slot left empty', () => {
		const said = vi.spyOn( console, 'error' );
		const { shown, board } = open();
		shown.show( { ...scene(), wheels: null }, false );
		frame();
		expect( said ).not.toHaveBeenCalled();
		expect( board().children.map( ( child ) => child.name ) ).toEqual( [
			'deck',
			'trucks',
			'bolts',
		] );
	} );
} );
