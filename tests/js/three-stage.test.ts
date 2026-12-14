/**
 * The 3D view's stage (M14, #139): frames only on demand, paused off the screen and in a hidden tab, the pixel ratio
 * capped, a part change swapping its group alone, the camera's places and keys, the tricks' seam, the fallbacks and
 * everything given back on close. The renderer is a double that counts its frames; three.js's scene, camera and
 * controls are the real ones.
 */
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import {
	BoxGeometry,
	DirectionalLight,
	EventDispatcher,
	HemisphereLight,
	PerspectiveCamera,
	Group,
	Mesh,
	MeshStandardMaterial,
	Texture,
	Vector3,
	type Object3D,
	type Scene as World,
} from 'three';
import { FOV, aim, distance } from '../../assets/src/builder/three/aim';
import {
	Director,
	MOVE,
	ease,
	progress as progressAt,
} from '../../assets/src/builder/three/director';
import { ends, mm } from '../../assets/src/builder/three/shapes';
import { KEYS } from '../../assets/src/builder/three/steps';
import { RATIO, ratio } from '../../assets/src/builder/three/frames';
import { dispose } from '../../assets/src/builder/three/assembly';
import { SWIPE } from '../../assets/src/builder/three/input';
import type { Drawing, Needs } from '../../assets/src/builder/three/needs';
import { stage } from '../../assets/src/builder/three/stage';
import { COLOURS } from '../../assets/src/builder/three/materials';
import { scene } from './support/scene';
import { putBack } from './support/put-back';

type Seen = ( entries: { isIntersecting: boolean }[] ) => void;

let seen: Seen | undefined;
let observed: Element[] = [];
let resized: ( () => void ) | undefined;
let disconnected = 0;

/**
 * A renderer that counts its frames, and remembers the scene and camera it was last given.
 */
function drawing(): Drawing & {
	last?: { world: Object3D; camera: { position: Vector3 } };
	ratios: number[];
	sizes: [ number, number, boolean | undefined ][];
	disposed: number;
} {
	const canvas = document.createElement( 'canvas' );
	document.body.append( canvas );
	const made = {
		domElement: canvas,
		info: {
			render: { frame: 0 },
			memory: { geometries: 0, textures: 0 },
		},
		ratios: [] as number[],
		sizes: [] as [ number, number, boolean | undefined ][],
		disposed: 0,
		last: undefined as
			{ world: Object3D; camera: { position: Vector3 } } | undefined,
		render( world: Object3D, camera: { position: Vector3 } ) {
			made.info.render.frame++;
			made.last = { world, camera };
		},
		setPixelRatio( value: number ) {
			made.ratios.push( value );
		},
		setSize( width: number, height: number, style?: boolean ) {
			made.sizes.push( [ width, height, style ] );
		},
		dispose() {
			made.disposed++;
		},
	};
	return made as unknown as ReturnType< typeof drawing >;
}

/**
 * A pointer event at a place on the page: jsdom's pointer events have no page place, which the controls read of a touch.
 *
 * @param type        The event's type.
 * @param pointerId   Which pointer.
 * @param x           Across the page.
 * @param y           Down the page.
 * @param pointerType A touch or a mouse.
 */
function pointer(
	type: string,
	pointerId: number,
	x: number,
	y: number,
	pointerType: string
): PointerEvent {
	const event = new PointerEvent( type, {
		pointerId,
		button: 0,
		clientX: x,
		clientY: y,
		pointerType,
		bubbles: true,
	} );
	Object.defineProperties( event, {
		pageX: { value: x },
		pageY: { value: y },
	} );
	return event;
}

/**
 * The stage on a counting renderer.
 *
 * @param more What the test changes.
 */
/**
 * Each stage a test opened, closed after it, so its listener on the page goes with it (ALL-L5-6).
 */
const stages: Array< { close: () => void } > = [];

function open( more: Partial< Needs > = {} ) {
	const renderer = drawing();
	const failed = vi.fn();
	const texture = vi.fn( () => null as Texture | null );
	let reduced = false;
	const shown = stage( {
		renderer,
		texture,
		reduced: () => reduced,
		failed,
		...more,
	} );
	stages.push( shown );
	return {
		shown,
		renderer,
		failed,
		texture,
		reduce: ( on: boolean ) => {
			reduced = on;
		},
		frames: () => renderer.info.render.frame,
		camera: () => renderer.last!.camera.position.clone(),
		board: () => renderer.last!.world.getObjectByName( 'board' )!,
	};
}

/**
 * Let a frame be drawn.
 */
function frame(): void {
	vi.advanceTimersToNextFrame();
}

beforeEach( () => {
	vi.useFakeTimers( {
		toFake: [
			'requestAnimationFrame',
			'cancelAnimationFrame',
			'setTimeout',
			'clearTimeout',
			'performance',
		],
	} );
	seen = undefined;
	observed = [];
	resized = undefined;
	disconnected = 0;
	window.IntersectionObserver = class {
		constructor( callback: Seen ) {
			seen = callback;
		}
		observe( element: Element ) {
			observed.push( element );
		}
		disconnect() {
			disconnected++;
		}
	} as unknown as typeof IntersectionObserver;
	window.ResizeObserver = class {
		constructor( callback: () => void ) {
			resized = callback;
		}
		observe( element: Element ) {
			observed.push( element );
		}
		disconnect() {
			disconnected++;
		}
	} as unknown as typeof ResizeObserver;
} );

afterEach( () => {
	stages.splice( 0 ).forEach( ( shown ) => shown.close() );
	vi.useRealTimers();
	document.body.innerHTML = '';
	Object.defineProperty( document, 'hidden', {
		configurable: true,
		get: () => false,
	} );
	Reflect.deleteProperty( window, 'IntersectionObserver' );
	Reflect.deleteProperty( window, 'ResizeObserver' );
} );

describe( 'ratio', () => {
	it( 'is the screen’s, at most 2', () => {
		expect( ratio( 1, undefined ) ).toBe( 1 );
		expect( ratio( 3, undefined ) ).toBe( RATIO.most );
		expect( ratio( 3, 8 ) ).toBe( 2 );
	} );

	it( 'is at most 1.5 with 4 GB of memory or less', () => {
		expect( ratio( 3, 4 ) ).toBe( 1.5 );
		expect( ratio( 3, 2 ) ).toBe( 1.5 );
		expect( ratio( 3, 4.5 ) ).toBe( 2 );
		expect( ratio( 1, 2 ) ).toBe( 1 );
	} );

	it( 'is 1 where the screen says none', () => {
		expect( ratio( 0, undefined ) ).toBe( 1 );
		expect( ratio( -1, undefined ) ).toBe( 1 );
	} );
} );

describe( 'ease', () => {
	it( 'eases in and out', () => {
		expect( ease( 0 ) ).toBe( 0 );
		expect( ease( 0.25 ) ).toBe( 0.125 );
		expect( ease( 0.5 ) ).toBe( 0.5 );
		expect( ease( 0.75 ) ).toBe( 0.875 );
		expect( ease( 1 ) ).toBe( 1 );
	} );
} );

describe( 'aim', () => {
	it( 'looks down on the top, up at the underside, and close at the tail’s truck from beyond it, a little above the deck', () => {
		expect( aim( 'top', false ) ).toEqual( {
			from: [ 0, 1, -0.0001 ],
			at: 0,
			near: 1,
		} );
		expect( aim( 'under', true ) ).toEqual( {
			from: [ 0, -1, -0.0001 ],
			at: 0,
			near: 1,
		} );
		// D-2136: beyond the tail, three-quarters to the side and a little above the deck, looking along the board.
		expect( aim( 'graphic', true ) ).toEqual( {
			from: [ -1, 0.1, -0.55 ],
			at: -0.5,
			near: 0.24,
		} );
	} );

	it( 'looks at the side level with the deck’s edge, turned a little toward the nose (#171)', () => {
		for ( const top of [ true, false ] ) {
			expect( aim( 'side', top ) ).toEqual( {
				from: [ -0.3, 0, -1 ],
				at: 0,
				near: 1,
			} );
		}
	} );

	// F43 (D-583): from the -x and -z side, with three's y up, the screen's right is -x, so the nose (+x) is on the left.
	it( 'puts the nose on the screen’s left at every place, as the flat board on a phone has it', () => {
		for ( const place of [
			'top',
			'under',
			'side',
			'graphic',
			'reset',
		] as const ) {
			for ( const top of [ true, false ] ) {
				const [ x, y, z ] = aim( place, top ).from;
				// The camera's right, up × back, with up y: ( z, 0, -x ). Its x is the nose's place across the screen.
				const right = [ z, 0, -x ];
				expect(
					right[ 0 ],
					`${ place }: the nose to the left`
				).toBeLessThan( 0 );
				expect( Math.abs( y ) ).toBeLessThanOrEqual( 1 );
			}
		}
	} );

	it( 'resets to three-quarters above for a top’s step, below for the rest', () => {
		expect( aim( 'reset', true ).from ).toEqual( [ -0.55, 0.6, -0.75 ] );
		expect( aim( 'reset', false ).from ).toEqual( [ -0.55, -0.6, -0.75 ] );
		expect( aim( 'reset', false ).at ).toBe( 0 );
		expect( aim( 'reset', false ).near ).toBe( 1 );
	} );
} );

describe( 'distance', () => {
	it( 'fits the deck in the narrower of the lens’s two angles, with a margin', () => {
		const half = Math.tan( ( FOV * Math.PI ) / 360 );
		expect( distance( 800, 2 ) ).toBeCloseTo( ( 400 * 1.2 ) / half, 6 );
		const across = Math.atan( half * 0.5 );
		expect( distance( 800, 0.5 ) ).toBeCloseTo(
			( 400 * 1.2 ) / Math.tan( across ),
			6
		);
		expect( distance( 800, 0.5 ) ).toBeGreaterThan( distance( 800, 1 ) );
	} );
} );

describe( 'progress', () => {
	it( 'is none before the start, its share part way, and whole past the end (C-21)', () => {
		expect( progressAt( 100, 200, 500 ) ).toBe( 0 );
		expect( progressAt( 200, 200, 500 ) ).toBe( 0 );
		expect( progressAt( 450, 200, 500 ) ).toBe( 0.5 );
		expect( progressAt( 700, 200, 500 ) ).toBe( 1 );
		expect( progressAt( 900, 200, 500 ) ).toBe( 1 );
	} );
} );

describe( 'Director.fit', () => {
	/**
	 * A director on a real camera; fitting reads only the deck.
	 */
	function director(): Director {
		return new Director(
			new PerspectiveCamera(),
			{} as ConstructorParameters< typeof Director >[ 1 ],
			window,
			() => false,
			() => undefined
		);
	}

	it( 'fits the camera to the deck’s length, end to end (C-14)', () => {
		const directed = director();
		const deck = scene().deck;
		directed.fit( deck );
		const { nose, tail } = ends( deck );
		expect( directed.length ).toBeCloseTo( nose - tail, 6 );
		expect( directed.length ).toBeCloseTo( mm( deck.length ), 6 );
	} );

	it( 'fits the camera to the deck’s width where that is the more (C-14)', () => {
		const directed = director();
		const deck = scene().deck;
		deck.width = ( deck.length ?? 0 ) * 2;
		directed.fit( deck );
		expect( directed.length ).toBeCloseTo( mm( deck.width ), 6 );
	} );
} );

describe( 'dispose', () => {
	it( 'gives back each geometry, material and texture once, however many share it', () => {
		const shape = new BoxGeometry();
		const map = new Texture();
		const paint = new MeshStandardMaterial( { map } );
		const plain = new MeshStandardMaterial();
		// A texture whose image has not arrived is kept on its material, and given back too.
		const pending = new Texture();
		plain.userData.texture = pending;
		const group = new Group();
		group.add(
			new Mesh( shape, paint ),
			new Mesh( shape, [ paint, plain ] ),
			new Group()
		);
		const given = [
			vi.spyOn( shape, 'dispose' ),
			vi.spyOn( map, 'dispose' ),
			vi.spyOn( paint, 'dispose' ),
			vi.spyOn( plain, 'dispose' ),
			vi.spyOn( pending, 'dispose' ),
		];
		dispose( group );
		for ( const spy of given ) {
			expect( spy ).toHaveBeenCalledTimes( 1 );
		}
	} );
} );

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

	it( 'lights the room after the first frame, and gives the light back on close', () => {
		const lit = new Texture();
		const given = vi.fn();
		const environment = vi.fn( () => ( { texture: lit, dispose: given } ) );
		const { shown, frames, renderer } = open( { environment } );
		shown.show( scene(), false );
		expect( environment ).not.toHaveBeenCalled();
		frame();
		expect( environment ).not.toHaveBeenCalled();
		vi.advanceTimersByTime( 1 );
		expect( environment ).toHaveBeenCalledWith( renderer );
		frame();
		expect( frames() ).toBe( 2 );
		expect(
			( renderer.last!.world as unknown as { environment: Texture } )
				.environment
		).toBe( lit );
		shown.look( 'top' );
		frame();
		vi.advanceTimersByTime( 1 );
		expect( environment ).toHaveBeenCalledTimes( 1 );
		const texture = vi.spyOn( lit, 'dispose' );
		shown.close();
		expect( given ).toHaveBeenCalled();
		expect( texture ).toHaveBeenCalled();
	} );

	// F48 (#187, Cowork's review of 1.4.0; D-593): where the browser compiles shaders in parallel, the first frame
	// waits for the board's shaders to compile off the main thread, and the lighting's are compiled before it is on.
	it( 'draws its first frame once its shaders have compiled, where they compile in parallel', async () => {
		let compiled: () => void = () => undefined;
		const compile = vi.fn(
			() =>
				new Promise< void >( ( done ) => {
					compiled = done;
				} )
		);
		const { shown, frames, renderer } = open( { compile } );
		shown.show( scene(), false );
		frame();
		expect( compile ).toHaveBeenCalledTimes( 1 );
		const [ world ] = compile.mock.calls[ 0 ] as unknown as [ Object3D ];
		expect( world.getObjectByName( 'board' ) ).toBeDefined();
		expect( frames(), 'no frame while the shaders compile' ).toBe( 0 );
		compiled();
		await Promise.resolve();
		frame();
		expect( frames() ).toBe( 1 );
		// A later view's parts are drawn at once; only the first frame waits.
		shown.look( 'top' );
		frame();
		expect( frames() ).toBeGreaterThan( 1 );
		shown.show( scene(), true );
		frame();
		expect( compile ).toHaveBeenCalledTimes( 1 );
		expect( renderer.disposed ).toBe( 0 );
	} );

	it( 'draws its first frame anyway where the compile fails', async () => {
		const { shown, frames, failed } = open( {
			compile: () => Promise.reject( new Error( 'lost' ) ),
		} );
		shown.show( scene(), false );
		await Promise.resolve();
		await Promise.resolve();
		frame();
		expect( frames() ).toBe( 1 );
		expect( failed ).not.toHaveBeenCalled();
	} );

	it( 'compiles the lighting’s shaders before the lighting is on', async () => {
		const lit = new Texture();
		let compiled: () => void = () => undefined;
		const environments: unknown[] = [];
		const compile = vi.fn( ( world: Object3D ) => {
			environments.push(
				( world as unknown as { environment: unknown } ).environment
			);
			return new Promise< void >( ( done ) => {
				compiled = done;
			} );
		} );
		const { shown, renderer } = open( {
			compile,
			environment: () => ( { texture: lit, dispose: vi.fn() } ),
		} );
		const world = () =>
			renderer.last!.world as unknown as { environment: unknown };
		shown.show( scene(), false );
		compiled();
		await Promise.resolve();
		frame();
		vi.advanceTimersByTime( 1 );
		// Compiled as it will be drawn, with the lighting, and drawn without it until then.
		expect( environments ).toEqual( [ null, lit ] );
		shown.look( 'top' );
		frame();
		expect( world().environment ).toBeNull();
		compiled();
		await Promise.resolve();
		frame();
		expect( world().environment ).toBe( lit );
	} );

	it( 'lights the room in an idle moment where the browser has one', () => {
		const idle: ( () => void )[] = [];
		const options: unknown[] = [];
		const cancelled: number[] = [];
		const was = {
			request: window.requestIdleCallback,
			cancel: window.cancelIdleCallback,
		};
		window.requestIdleCallback = ( ( run: () => void, given: unknown ) => {
			idle.push( run );
			options.push( given );
			return 7;
		} ) as typeof window.requestIdleCallback;
		window.cancelIdleCallback = ( ( id: number ) =>
			cancelled.push( id ) ) as typeof window.cancelIdleCallback;
		try {
			const environment = vi.fn( () => null );
			const { shown } = open( { environment } );
			shown.show( scene(), false );
			frame();
			vi.advanceTimersByTime( 1 );
			expect( environment ).not.toHaveBeenCalled();
			expect( options ).toEqual( [ { timeout: 1000 } ] );
			idle[ 0 ]!();
			expect( environment ).toHaveBeenCalledTimes( 1 );
			const other = open( { environment } );
			other.shown.show( scene(), false );
			frame();
			other.shown.close();
			expect( cancelled ).toEqual( [ 7 ] );
		} finally {
			// Closed while the window still has its idle callbacks, which the stage hands back.
			stages.splice( 0 ).forEach( ( shown ) => shown.close() );
			window.requestIdleCallback = was.request;
			window.cancelIdleCallback = was.cancel;
		}
	} );

	it( 'lights nothing once closed, and takes no lighting', () => {
		const environment = vi.fn( () => null );
		const { shown } = open( { environment } );
		shown.show( scene(), false );
		frame();
		shown.close();
		vi.advanceTimersByTime( 1 );
		expect( environment ).not.toHaveBeenCalled();
		const unlit = open( { environment } );
		unlit.shown.show( scene(), false );
		frame();
		vi.advanceTimersByTime( 1 );
		expect( environment ).toHaveBeenCalledTimes( 1 );
		expect( unlit.failed ).not.toHaveBeenCalled();
	} );

	it( 'fails where the lighting throws', () => {
		const { shown, failed, renderer } = open( {
			environment: () => {
				throw new Error( 'shader' );
			},
		} );
		shown.show( scene(), false );
		frame();
		vi.advanceTimersByTime( 1 );
		expect( failed ).toHaveBeenCalledWith( new Error( 'shader' ) );
		expect( renderer.disposed ).toBe( 1 );
	} );

	it( 'fails once and closes where the context is lost', () => {
		const { shown, failed, renderer, frames } = open();
		shown.show( scene(), false );
		frame();
		const event = new Event( 'webglcontextlost', { cancelable: true } );
		renderer.domElement.dispatchEvent( event );
		expect( event.defaultPrevented ).toBe( true );
		expect( failed ).toHaveBeenCalledTimes( 1 );
		expect( shown.probe().closed ).toBe( true );
		expect( renderer.disposed ).toBe( 1 );
		renderer.domElement.dispatchEvent( new Event( 'webglcontextlost' ) );
		expect( failed ).toHaveBeenCalledTimes( 1 );
		shown.show( scene(), true );
		frame();
		expect( frames() ).toBe( 1 );
	} );

	it( 'fails where drawing throws', () => {
		const { shown, failed, renderer } = open();
		renderer.render = () => {
			throw new Error( 'draw' );
		};
		shown.show( scene(), false );
		frame();
		expect( failed ).toHaveBeenCalledWith( new Error( 'draw' ) );
		expect( shown.probe().closed ).toBe( true );
	} );

	it( 'fails where a scene cannot be drawn', () => {
		const { shown, failed } = open();
		const broken = scene();
		( broken.deck as { holes: unknown } ).holes = null;
		shown.show( broken, false );
		expect( failed ).toHaveBeenCalledTimes( 1 );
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

// TEST-2 (the 1.10.0 audit, #325, D-3200): the browser tests read the view as still from the probe, where they once
// read the frame count twice 600 ms apart, which a texture or the room's light arriving later than that fooled.
describe( 'the probe’s still', () => {
	const textured = () => {
		const made = scene();
		made.deck.texture = { top: null, bottom: '/late.png' };
		return made;
	};

	it( 'is still once the first frame is drawn, and not before', () => {
		const { shown } = open();
		expect( shown.probe().still, 'before a scene' ).toBe( false );
		shown.show( scene(), false );
		expect( shown.probe().still, 'its first frame owed' ).toBe( false );
		frame();
		expect( shown.probe().still, 'drawn' ).toBe( true );
		shown.look( 'top' );
		expect( shown.probe().still, 'a move asked for' ).toBe( false );
		frame();
		vi.advanceTimersByTime( 250 );
		frame();
		expect( shown.probe().still, 'mid-move' ).toBe( false );
		vi.advanceTimersByTime( 500 );
		frame();
		frame();
		expect( shown.probe().still, 'the move done' ).toBe( true );
	} );

	it( 'waits for the room’s light, and for its frame', () => {
		const lit = new Texture();
		const { shown } = open( {
			environment: () => ( { texture: lit, dispose: vi.fn() } ),
		} );
		shown.show( scene(), false );
		frame();
		expect( shown.probe().still, 'the light not yet made' ).toBe( false );
		vi.advanceTimersByTime( 1 );
		expect( shown.probe().still, 'its frame owed' ).toBe( false );
		frame();
		expect( shown.probe().still ).toBe( true );
	} );

	it( 'is still where the room’s light fails to be made, as the view closes', () => {
		const { shown, failed } = open( {
			environment: () => {
				throw new Error( 'no light' );
			},
		} );
		shown.show( scene(), false );
		frame();
		vi.advanceTimersByTime( 1 );
		expect( failed ).toHaveBeenCalled();
		expect( shown.probe().still ).toBe( true );
	} );

	it( 'waits for a texture asked for until it arrives, and for its frame', () => {
		let arrived: ( () => void ) | undefined;
		const { shown } = open( {
			texture: ( _url: string, done: () => void ) => {
				arrived = done;
				return new Texture();
			},
		} );
		shown.show( textured(), false );
		frame();
		frame();
		expect( shown.probe().still, 'the texture on its way' ).toBe( false );
		arrived!();
		expect( shown.probe().still, 'its frame owed' ).toBe( false );
		frame();
		expect( shown.probe().still ).toBe( true );
	} );

	it( 'is still with a texture refused, in its part’s colour', () => {
		let refused: ( () => void ) | undefined;
		const { shown } = open( {
			texture: (
				_url: string,
				_done: () => void,
				_under: string,
				no?: () => void
			) => {
				const asked = new Texture();
				refused = () => {
					asked.userData.refused = true;
					no?.();
				};
				return asked;
			},
		} );
		shown.show( textured(), false );
		frame();
		expect( shown.probe().still ).toBe( false );
		refused!();
		expect( shown.probe().still ).toBe( true );
	} );

	it( 'is not still while a trick plays, and is once it lands', async () => {
		const { shown } = open();
		shown.show( scene(), false );
		frame();
		const played = shown.play( {
			duration: 900,
			pose: ( board: Object3D, progress: number ) =>
				board.position.set( 0, 0, 100 * progress ),
		} );
		await Promise.resolve();
		await Promise.resolve();
		frame();
		vi.advanceTimersByTime( 450 );
		frame();
		expect( shown.probe().still, 'mid-trick' ).toBe( false );
		vi.advanceTimersByTime( 900 );
		frame();
		await expect( played ).resolves.toBe( true );
		frame();
		expect( shown.probe().still, 'landed' ).toBe( true );
	} );

	it( 'is not still while it looks at the box of a trick waiting to be seen', async () => {
		const { shown, renderer } = open();
		renderer.domElement.scrollIntoView = vi.fn();
		shown.show( scene(), false );
		frame();
		renderer.domElement.getBoundingClientRect = () =>
			( {
				top: -300,
				bottom: 0,
				left: 0,
				right: 300,
				width: 300,
				height: 300,
			} ) as DOMRect;
		void shown.play( {
			duration: 900,
			pose: ( board: Object3D, progress: number ) =>
				board.position.set( 0, 0, 100 * progress ),
		} );
		await Promise.resolve();
		await Promise.resolve();
		expect( shown.probe().still ).toBe( false );
		shown.close();
	} );

	it( 'is still once closed', () => {
		const { shown } = open();
		shown.show( scene(), false );
		shown.close();
		expect( shown.probe().still ).toBe( true );
	} );

	it( 'says whether the canvas is on the screen as the browser last said', () => {
		const { shown } = open();
		shown.show( scene(), false );
		frame();
		expect( shown.probe().seen ).toBe( true );
		seen!( [ { isIntersecting: false } ] );
		expect( shown.probe().seen ).toBe( false );
		seen!( [ { isIntersecting: true } ] );
		expect( shown.probe().seen ).toBe( true );
	} );
} );
