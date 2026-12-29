/**
 * The 3D view's stage under test (M14, #139), shared by the stage's test files: a renderer that counts its frames, the
 * stage opened on it, a pointer with a page place, and the observers the stage watches the canvas with. Importing it
 * puts the beforeEach and afterEach below on the importing file: fake frames and timers, and the observers replaced by
 * ones that remember what they were given.
 */
import { afterEach, beforeEach, vi } from 'vitest';
import type { Object3D, Texture, Vector3 } from 'three';
import type { Drawing, Needs } from '../../../assets/src/builder/three/needs';
import { stage } from '../../../assets/src/builder/three/stage';
import { putBack } from './put-back';

type Seen = ( entries: { isIntersecting: boolean }[] ) => void;

export let seen: Seen | undefined;
export let observed: Element[] = [];
export let resized: ( () => void ) | undefined;
export let disconnected = 0;

/**
 * A renderer that counts its frames, and remembers the scene and camera it was last given.
 */
export function drawing(): Drawing & {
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
export function pointer(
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
 * Each stage a test opened, closed after it, so its listener on the page goes with it (ALL-L5-6).
 */
export const stages: Array< { close: () => void } > = [];

/**
 * The stage on a counting renderer.
 *
 * @param more What the test changes.
 */
export function open( more: Partial< Needs > = {} ) {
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
export function frame(): void {
	vi.advanceTimersToNextFrame();
}

/**
 * Give a canvas a size on the page, as its layout would: what the stage reads at each resize (F1-18).
 *
 * @param canvas The canvas.
 * @param width  Its width, in CSS pixels.
 * @param height Its height, in CSS pixels.
 */
export function sized(
	canvas: HTMLCanvasElement,
	width: number,
	height: number
): void {
	Object.defineProperty( canvas, 'clientWidth', {
		configurable: true,
		value: width,
	} );
	Object.defineProperty( canvas, 'clientHeight', {
		configurable: true,
		value: height,
	} );
}

/**
 * Let the stage's promises settle: a compile, a lighting's run or a texture's arrival handed on, four ticks deep
 * (F1-18). A test that counts its ticks before a frame writes them out.
 */
export async function settle(): Promise< void > {
	for ( let one = 0; one < 4; one++ ) {
		await Promise.resolve();
	}
}

beforeEach( () => {
	// A test that hides the page has it back as jsdom's own, not a getter of ours (TJS-29).
	putBack( document, 'hidden' );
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
	Reflect.deleteProperty( window, 'IntersectionObserver' );
	Reflect.deleteProperty( window, 'ResizeObserver' );
} );
