/**
 * The 3D view's stage (M14, #139). The renderer is a double that counts its frames; three.js's scene, camera
 * and controls are the real ones.
 * What the stage draws and when: a frame on demand, a part's group swapped alone, paused off the screen and in a
 * hidden tab, sized to the canvas; its textures, the renderer lent to AR, what the probe reads, and everything given
 * back on close.
 */
import { describe, expect, it, vi } from 'vitest';
import {
	Group,
	Mesh,
	MeshStandardMaterial,
	Texture,
	type Object3D,
	type Scene as World,
} from 'three';
import { COLOURS } from '../../assets/src/builder/three/materials';
import { scene } from './support/scene';
import { putBack } from './support/put-back';
import {
	disconnected,
	frame,
	observed,
	open,
	resized,
	seen,
} from './support/stage';

describe( 'stage', () => {
	it( 'paints no ground of its own: the frame’s shows through', () => {
		const { shown, renderer } = open();
		shown.show( scene(), false );
		frame();
		expect( ( renderer.last!.world as World ).background ).toBeNull();
	} );

	// D-2121: the floor's shadow, the world's and not the board's, laid under each view's scene and given back.
	it( 'lays the floor’s shadow under the scene in the world, off the board, and gives it back on closing', () => {
		const { shown, renderer } = open();
		shown.show( scene(), false );
		frame();
		const world = renderer.last!.world;
		const shadow = world.getObjectByName( 'floor' ) as Mesh;
		expect( shadow.visible ).toBe( true );
		expect( shadow.position.z ).toBeCloseTo( -90.5, 9 );
		expect(
			world.getObjectByName( 'board' )!.getObjectByName( 'floor' )
		).toBeUndefined();
		const taller = scene();
		taller.wheels!.diameter = 60000;
		shown.show( taller, false );
		expect( shadow.position.z ).toBeCloseTo( -93.5, 9 );
		const given = vi.spyOn( shadow.geometry, 'dispose' );
		shown.close();
		expect( given ).toHaveBeenCalledOnce();
		expect( world.getObjectByName( 'floor' ) ).toBeUndefined();
	} );

	it( 'draws one frame for a scene, and none at rest', () => {
		const { shown, frames } = open();
		expect( frames() ).toBe( 0 );
		shown.show( scene(), false );
		shown.show( scene(), false );
		frame();
		expect( frames() ).toBe( 1 );
		vi.advanceTimersByTime( 5000 );
		for ( let at = 0; at < 300; at++ ) {
			frame();
		}
		expect( frames() ).toBe( 1 );
	} );

	it( 'draws nothing for a view whose scene is the same, or none', () => {
		const { shown, frames } = open();
		shown.show( scene(), false );
		frame();
		shown.show( scene(), false );
		shown.show( null, false );
		shown.show( undefined, true );
		frame();
		expect( frames() ).toBe( 1 );
	} );

	it( 'draws each part as a group of its own, and leaves an empty slot out', () => {
		const { shown, board } = open();
		shown.show( scene(), false );
		frame();
		expect( board().children.map( ( child ) => child.name ) ).toEqual( [
			'deck',
			'trucks',
			'wheels',
			'bolts',
		] );
		expect( Object.keys( shown.probe().groups ) ).toEqual( [
			'deck',
			'trucks',
			'wheels',
			'bolts',
		] );
	} );

	it( 'swaps a changed part’s group alone', () => {
		const { shown, frames, board } = open();
		shown.show( scene(), false );
		frame();
		const before = shown.probe().groups;
		const old = board().getObjectByName( 'wheels' ) as Group;
		const given = vi.spyOn(
			( old.children[ 0 ] as Mesh ).geometry,
			'dispose'
		);
		const after = scene();
		after.wheels!.part = 304;
		after.wheels!.diameter = 56000;
		shown.show( after, false );
		frame();
		const now = shown.probe().groups;
		expect( now.wheels ).not.toBe( before.wheels );
		expect( now.deck ).toBe( before.deck );
		expect( now.trucks ).toBe( before.trucks );
		expect( now.bolts ).toBe( before.bolts );
		expect( given ).toHaveBeenCalled();
		expect( frames() ).toBe( 2 );
		expect( board().children ).toHaveLength( 4 );
	} );

	// F13: the bolts stand on the deck's sizes alone, so a grip or a graphic changed redraws the deck and not them.
	it( 'keeps the bolts’ group when the grip or the deck’s textures change', () => {
		const { shown } = open();
		shown.show( scene(), false );
		frame();
		const before = shown.probe().groups;
		const gripped = scene();
		gripped.grip = { part: 9001, texture: '/grip.png' };
		gripped.deck.texture = { top: '/grip.png', bottom: '/graphic.png' };
		shown.show( gripped, false );
		frame();
		const now = shown.probe().groups;
		expect( now.deck ).not.toBe( before.deck );
		expect( now.bolts ).toBe( before.bolts );
		// The deck's own sizes still move them.
		const thicker = scene();
		thicker.deck.concave += 1000;
		shown.show( thicker, false );
		frame();
		expect( shown.probe().groups.bolts ).not.toBe( now.bolts );
	} );

	it( 'takes a part out, and keeps an empty slot empty without drawing', () => {
		const { shown, frames } = open();
		shown.show( scene(), false );
		frame();
		shown.show( { ...scene(), wheels: null }, false );
		frame();
		expect( shown.probe().groups.wheels ).toBeUndefined();
		expect( frames() ).toBe( 2 );
		shown.show( { ...scene(), wheels: null }, false );
		frame();
		expect( frames() ).toBe( 2 );
	} );

	it( 'waits while the tab is hidden, and draws once it shows', () => {
		const { shown, frames } = open();
		Object.defineProperty( document, 'hidden', {
			configurable: true,
			get: () => true,
		} );
		shown.show( scene(), false );
		frame();
		expect( frames() ).toBe( 0 );
		document.dispatchEvent( new Event( 'visibilitychange' ) );
		frame();
		expect( frames() ).toBe( 0 );
		Object.defineProperty( document, 'hidden', {
			configurable: true,
			get: () => false,
		} );
		document.dispatchEvent( new Event( 'visibilitychange' ) );
		frame();
		expect( frames() ).toBe( 1 );
		document.dispatchEvent( new Event( 'visibilitychange' ) );
		frame();
		expect( frames() ).toBe( 1 );
	} );

	it( 'waits while the canvas is off the screen, and draws once it is on', () => {
		const { shown, frames, renderer } = open();
		expect( observed ).toContain( renderer.domElement );
		seen!( [ { isIntersecting: false } ] );
		shown.show( scene(), false );
		frame();
		expect( frames() ).toBe( 0 );
		seen!( [] );
		frame();
		expect( frames() ).toBe( 0 );
		seen!( [ { isIntersecting: true } ] );
		frame();
		expect( frames() ).toBe( 1 );
	} );

	it( 'stops a move that is under way while off the screen, and goes on once back', () => {
		const { shown, frames } = open();
		shown.show( scene(), false );
		frame();
		shown.look( 'top' );
		frame();
		const moving = frames();
		seen!( [ { isIntersecting: false } ] );
		vi.advanceTimersByTime( 100 );
		frame();
		frame();
		expect( frames() ).toBe( moving + 1 );
		seen!( [ { isIntersecting: true } ] );
		frame();
		expect( frames() ).toBe( moving + 2 );
	} );

	it( 'sizes the drawing to the canvas, at the capped ratio', () => {
		const { renderer } = open( { memory: 2 } );
		expect( renderer.sizes.at( -1 ) ).toEqual( [ 1, 1, false ] );
		Object.defineProperty( renderer.domElement, 'clientWidth', {
			value: 400,
		} );
		Object.defineProperty( renderer.domElement, 'clientHeight', {
			value: 300,
		} );
		putBack( window, 'devicePixelRatio' );
		Object.defineProperty( window, 'devicePixelRatio', {
			configurable: true,
			value: 3,
		} );
		resized!();
		expect( renderer.sizes.at( -1 ) ).toEqual( [ 400, 300, false ] );
		expect( renderer.ratios.at( -1 ) ).toBe( 1.5 );
	} );

	it( 'sizes nothing again for a size that has not changed', () => {
		const { renderer, shown, frames } = open();
		shown.show( scene(), false );
		frame();
		const sized = renderer.sizes.length;
		resized!();
		resized!();
		frame();
		expect( renderer.sizes ).toHaveLength( sized );
		expect( frames() ).toBe( 1 );
	} );

	it( 'loads a part’s texture, and draws once it arrives', () => {
		let arrived: ( () => void ) | undefined;
		const pending = new Texture();
		const texture = vi.fn( ( _url: string, done: () => void ) => {
			arrived = done;
			return pending;
		} );
		const { shown, frames, board } = open( { texture } );
		const textured = scene();
		textured.deck.texture = { top: null, bottom: '/graphic.png' };
		shown.show( textured, false );
		frame();
		expect( texture ).toHaveBeenCalledTimes( 1 );
		expect( texture.mock.calls[ 0 ]![ 0 ] ).toBe( '/graphic.png' );
		// F1: until the image arrives, the deck's bottom is its colour, with no map to draw black.
		const bottom = ( board().getObjectByName( 'deck' ) as Group )
			.children[ 1 ] as Mesh;
		const paint = bottom.material as MeshStandardMaterial;
		expect( paint.map ).toBeNull();
		expect( paint.color.getHexString() ).toBe( 'dcbf8f' );
		arrived!();
		frame();
		expect( frames() ).toBe( 2 );
		expect( paint.map ).toBe( pending );
		expect( paint.color.getHexString() ).toBe( 'ffffff' );
	} );

	// AR (M16, D-1038): Quick Look's USDZ is made from the stage's own board, once the view has changed: a part's
	// group swapped, or a texture arrived. A view that changes nothing, a camera move and a trick tell nothing.
	it( 'lends its renderer to AR, drawing nothing while lent and once given back, and gives it back once only (D-906)', () => {
		const { shown, frames, renderer } = open();
		shown.show( scene(), false );
		frame();
		expect( frames() ).toBe( 1 );
		const back = shown.lend();
		shown.look( 'top' );
		shown.nudge( 'left' );
		vi.advanceTimersByTime( 5000 );
		expect( frames() ).toBe( 1 );
		// The session sized the canvas for its own layer; given back, the stage sizes it again and draws.
		const sized = renderer.sizes.length;
		back();
		expect( renderer.sizes.length ).toBe( sized + 1 );
		frame();
		expect( frames() ).toBe( 2 );
		back();
		vi.advanceTimersByTime( 5000 );
		expect( frames() ).toBe( 2 );
		expect( renderer.sizes.length ).toBe( sized + 1 );
		shown.close();
		const late = shown.lend();
		late();
		expect( frames() ).toBe( 2 );
	} );

	// The 1.11.0 final lane (D-3525): the viewport's change while WebXR presents resized the canvas, and three refused
	// the size and warned. While lent, the renderer's size is the session's; given back, the stage sizes it once more.
	it( 'sizes nothing while its renderer is lent, and sizes it at the canvas’s last size once given back (D-3525)', () => {
		const { shown, renderer } = open();
		shown.show( scene(), false );
		frame();
		const back = shown.lend();
		const sized = renderer.sizes.length;
		Object.defineProperty( renderer.domElement, 'clientWidth', {
			value: 320,
		} );
		Object.defineProperty( renderer.domElement, 'clientHeight', {
			value: 480,
		} );
		resized!();
		expect( renderer.sizes ).toHaveLength( sized );
		back();
		expect( renderer.sizes ).toHaveLength( sized + 1 );
		expect( renderer.sizes.at( -1 ) ).toEqual( [ 320, 480, false ] );
	} );

	it( 'sizes nothing and draws nothing for a renderer given back after the stage has closed (D-906, C-14)', () => {
		const { shown, frames, renderer } = open();
		shown.show( scene(), false );
		frame();
		const back = shown.lend();
		shown.close();
		const sized = renderer.sizes.length;
		back();
		frame();
		expect( renderer.sizes ).toHaveLength( sized );
		expect( frames() ).toBe( 1 );
	} );

	it( 'draws no frame already asked for once its renderer is lent (D-906)', () => {
		const { shown, frames } = open();
		shown.show( scene(), false );
		shown.lend();
		vi.advanceTimersByTime( 5000 );
		expect( frames() ).toBe( 0 );
	} );

	it( 'tells AR when the board changes, a part swapped or a texture arrived, and nothing else', () => {
		let arrived: ( () => void ) | undefined;
		const texture = vi.fn( ( _url: string, done: () => void ) => {
			arrived = done;
			return new Texture();
		} );
		const changed = vi.fn();
		const { shown, board } = open( { texture, changed } );
		const textured = scene();
		textured.deck.texture = { top: null, bottom: '/graphic.png' };
		shown.show( textured, false );
		frame();
		expect( changed ).toHaveBeenCalledTimes( 1 );
		expect( shown.board() ).toBe( board() );
		expect( shown.board().getObjectByName( 'deck' ) ).toBeDefined();
		shown.show( textured, false );
		shown.look( 'top' );
		shown.nudge( 'left' );
		frame();
		expect( changed ).toHaveBeenCalledTimes( 1 );
		arrived!();
		expect( changed ).toHaveBeenCalledTimes( 2 );
		const other = scene();
		other.deck.texture = { top: null, bottom: '/graphic.png' };
		other.wheels = null;
		shown.show( other, false );
		expect( changed ).toHaveBeenCalledTimes( 3 );
		shown.close();
		arrived!();
		expect( changed ).toHaveBeenCalledTimes( 3 );
	} );

	it( 'keeps a part’s colour where its image never arrives, and gives the texture back', () => {
		const pending = new Texture();
		const given = vi.spyOn( pending, 'dispose' );
		const { shown, board } = open( { texture: () => pending } );
		const textured = scene();
		textured.deck.texture = { top: null, bottom: '/missing.png' };
		shown.show( textured, false );
		frame();
		const bottom = ( board().getObjectByName( 'deck' ) as Group )
			.children[ 1 ] as Mesh;
		const paint = bottom.material as MeshStandardMaterial;
		expect( paint.map ).toBeNull();
		expect( paint.color.getHexString() ).toBe( 'dcbf8f' );
		shown.close();
		expect( given ).toHaveBeenCalledTimes( 1 );
	} );

	it( 'asks for the deck underside’s graphic where it lies, and every other texture as before (D-2162)', () => {
		const texture = vi.fn( () => new Texture() );
		const { shown } = open( { texture } );
		const placed = scene();
		placed.deck.texture = { top: '/top.png', bottom: '/graphic.png' };
		placed.deck.art = { x: 1, y: 2, width: 3, height: 4, turn: 5 };
		shown.show( placed, false );
		frame();
		const asked = texture.mock.calls as unknown[][];
		const top = asked.find( ( call ) => '/top.png' === call[ 0 ] );
		const bottom = asked.find( ( call ) => '/graphic.png' === call[ 0 ] );
		expect( top ).toHaveLength( 4 );
		expect( bottom?.[ 4 ] ).toEqual( {
			x: 1,
			y: 2,
			width: 3,
			height: 4,
			turn: 5,
			across: placed.deck.width,
			along: placed.deck.length,
		} );
		shown.close();
	} );

	// D-2364 (D-2178's cause): a loader that has the image already, and says so before it returns, puts it on the part
	// as one that answers later does. Read inside its own callback, the texture threw "Cannot access 'texture' before
	// initialization", and the view fell to 2D at the grip.
	it( 'puts a texture on its part when the loader says it arrived before it returns', () => {
		const ready = new Texture();
		const { shown, board, frames } = open( {
			texture: ( _url: string, done: () => void ) => {
				done();
				return ready;
			},
		} );
		const textured = scene();
		textured.deck.texture = { top: null, bottom: '/ready.png' };
		expect( () => shown.show( textured, false ) ).not.toThrow();
		frame();
		// Drawn: the view did not stop.
		expect( frames() ).toBe( 1 );
		const bottom = ( board().getObjectByName( 'deck' ) as Group )
			.children[ 1 ] as Mesh;
		expect( ( bottom.material as MeshStandardMaterial ).map ).toBe( ready );
		shown.close();
	} );

	it( 'puts no texture on a part once the view has closed', () => {
		let arrived: ( () => void ) | undefined;
		const pending = new Texture();
		const { shown, board, frames } = open( {
			texture: ( _url: string, done: () => void ) => {
				arrived = done;
				return pending;
			},
		} );
		const textured = scene();
		textured.deck.texture = { top: null, bottom: '/late.png' };
		shown.show( textured, false );
		frame();
		const bottom = ( board().getObjectByName( 'deck' ) as Group )
			.children[ 1 ] as Mesh;
		shown.close();
		arrived!();
		frame();
		expect( ( bottom.material as MeshStandardMaterial ).map ).toBeNull();
		expect( frames() ).toBe( 1 );
	} );

	it( 'takes every listener it put on the canvas off it on close, the fingers’ among them', () => {
		const { shown, renderer } = open();
		shown.show( scene(), false );
		frame();
		const canvas = renderer.domElement;
		const added = vi.spyOn( canvas, 'addEventListener' );
		const taken = vi.spyOn( canvas, 'removeEventListener' );
		const window = canvas.ownerDocument.defaultView!;
		const unheld = vi.spyOn( window, 'removeEventListener' );
		shown.close();
		// The finger's drag held back on the window, ahead of the controls, is let go too.
		expect( unheld ).toHaveBeenCalledWith(
			'pointermove',
			expect.any( Function ),
			{ capture: true }
		);
		expect( added ).not.toHaveBeenCalled();
		const off = taken.mock.calls.map( ( [ type ] ) => type );
		for ( const type of [
			'keydown',
			'webglcontextlost',
			'pointerdown',
			'pointerup',
			'pointercancel',
		] ) {
			expect( off ).toContain( type );
		}
		// Each with the stage's own listener, which a finger's press no longer reaches.
		const fingers = taken.mock.calls.filter( ( [ type ] ) =>
			[ 'pointerup', 'pointercancel' ].includes( type )
		);
		expect( fingers[ 0 ]![ 1 ] ).toBe( fingers[ 1 ]![ 1 ] );
		// The press's: the stage's own, and the controls' as they are disposed.
		expect( off.filter( ( type ) => 'pointerdown' === type ) ).toHaveLength(
			2
		);
	} );

	it( 'gives everything back on close, and draws nothing after', () => {
		const { shown, renderer, frames, board } = open();
		shown.show( scene(), false );
		frame();
		const deck = board().getObjectByName( 'deck' ) as Group;
		const given = vi.spyOn(
			( deck.children[ 0 ] as Mesh ).geometry,
			'dispose'
		);
		shown.look( 'top' );
		shown.close();
		shown.close();
		expect( renderer.disposed ).toBe( 1 );
		expect( given ).toHaveBeenCalled();
		expect( disconnected ).toBe( 2 );
		expect( renderer.domElement.style.touchAction ).toBe( '' );
		expect( shown.probe() ).toMatchObject( { closed: true, groups: {} } );
		frame();
		shown.show( scene(), true );
		shown.look( 'under' );
		renderer.domElement.dispatchEvent(
			new KeyboardEvent( 'keydown', { key: 'ArrowLeft' } )
		);
		frame();
		expect( frames() ).toBe( 1 );
	} );

	it( 'draws the deck in the maple it was given, and the usual where none (D-601)', () => {
		const given = open( { maple: '#102030' } );
		given.shown.show( scene(), false );
		frame();
		const top = (
			given.board().getObjectByName( 'deck' )!.children[ 0 ] as Mesh
		 ).material as MeshStandardMaterial;
		expect( top.color.getHexString() ).toBe( '102030' );
		expect( given.shown.probe().maple ).toBe( '#102030' );
		expect( open().shown.probe().maple ).toBe( COLOURS.maple );
	} );

	it( 'reads the probe’s frames and memory from the renderer', () => {
		const { shown, renderer } = open();
		renderer.info.memory.geometries = 7;
		renderer.info.memory.textures = 3;
		expect( shown.probe() ).toEqual( {
			frames: 0,
			geometries: 7,
			textures: 3,
			groups: {},
			closed: false,
			maple: COLOURS.maple,
			playing: false,
			board: [ 0, 0, 0, 0, 0, 0 ],
			camera: [ 0, 0, 0, 0, 0, 0 ],
			still: false,
			seen: true,
		} );
	} );

	it( 'reads the camera’s place and the point it turns about', () => {
		const { shown, camera, reduce } = open();
		reduce( true );
		shown.show( scene(), false );
		frame();
		shown.look( 'top' );
		frame();
		const [ x, y, z, ...target ] = shown.probe().camera;
		expect( [ x, y, z ] ).toEqual( camera().toArray() );
		expect( y ).toBeGreaterThan( 1000 );
		expect( target ).toEqual( [ 0, -20, 0 ] );
	} );

	it( 'reads the board’s pose and whether a trick plays', async () => {
		const { shown } = open();
		shown.show( scene(), false );
		frame();
		const played = shown.play( {
			duration: 100,
			pose: ( board: Object3D, progress: number ) => {
				board.position.set( 1, 2, 3 * progress );
				board.rotation.set( 0.5, 0.25, progress );
			},
		} );
		await Promise.resolve();
		await Promise.resolve();
		expect( shown.probe().playing ).toBe( true );
		vi.advanceTimersByTime( 50 );
		frame();
		const [ x, y, z, roll, pitch, yaw ] = shown.probe().board;
		expect( [ x, y, roll, pitch ] ).toEqual( [ 1, 2, 0.5, 0.25 ] );
		expect( z ).toBeGreaterThan( 0 );
		expect( yaw ).toBeGreaterThan( 0 );
		vi.advanceTimersByTime( 100 );
		frame();
		await played;
		expect( shown.probe().playing ).toBe( false );
		expect( shown.probe().board ).toEqual( [ 0, 0, 0, 0, 0, 0 ] );
	} );

	it( 'works without the observers', () => {
		Reflect.deleteProperty( window, 'IntersectionObserver' );
		Reflect.deleteProperty( window, 'ResizeObserver' );
		const { shown, frames } = open();
		shown.show( scene(), false );
		frame();
		expect( frames() ).toBe( 1 );
		shown.close();
	} );
} );
