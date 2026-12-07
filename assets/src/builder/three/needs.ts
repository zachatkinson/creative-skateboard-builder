/**
 * What the 3D view's stage needs to open: a renderer to draw with, the parts' textures, and whom it tells. Its pieces
 * ask it the same two things, `Staging` (C-21).
 */
import type { Object3D, PerspectiveCamera, Texture } from 'three';
import type { Place } from '../picture';

/** What the stage needs of a renderer: three's WebGLRenderer, or a test's double. */
export interface Drawing {
	domElement: HTMLCanvasElement;
	info: {
		render: { frame: number };
		memory: { geometries: number; textures: number };
	};
	render: ( scene: Object3D, camera: PerspectiveCamera ) => void;
	setPixelRatio: ( ratio: number ) => void;
	setSize: ( width: number, height: number, style?: boolean ) => void;
	dispose: () => void;
}

/** What each of the stage's pieces asks of it: whether it has closed, and a frame. */
export interface Staging {
	/** Whether the stage has closed. */
	closed: () => boolean;
	/** Ask for a frame. */
	invalidate: () => void;
}

/**
 * The window a canvas is drawn in: its page's own, or the script's where the page has none.
 *
 * @param canvas The canvas.
 */
export function windowOf(
	canvas: HTMLCanvasElement
): Window & typeof globalThis {
	return canvas.ownerDocument.defaultView ?? window;
}

/**
 * Whether the view zooms and pans, the kit's switches (1.8.0, D-1951). A view that names neither zooms and doesn't pan,
 * as 1.7.0's did, the view a cache kept from it.
 */
export interface Moves {
	zoom: boolean;
	pan: boolean;
}

/** 1.7.0's moves: zoom, and no pan. */
export const MOVES: Moves = { zoom: true, pan: false };

/**
 * Where an image lies on its texture (A2, D-2162): the shopper's graphic on the deck's underside, its middle from the
 * deck's, nose up, its printed size and its turn in degrees, and the deck's width and length, all in the scene's
 * micrometres.
 */
export interface Laid {
	x: number;
	y: number;
	width: number;
	height: number;
	turn: number;
	across: number;
	along: number;
}

export interface Needs {
	renderer: Drawing;
	/**
	 * A texture at an address, or null where none is loaded; `arrived` is called once it has, and `refused` where it
	 * fails, its texture then marked `refused` (F2, D-1852). An image `laid` is drawn where it lies on its deck,
	 * cropped to it (D-2162).
	 */
	texture: (
		url: string,
		arrived: () => void,
		under: string,
		refused?: () => void,
		laid?: Laid
	) => Texture | null;
	/** Whether the shopper's device asks for reduced motion, read at each move. */
	reduced: () => boolean;
	/** The place the view opens on, the kit's choice (D-660); the reset's, the build's, where none. */
	opens?: Place | undefined;
	/** Whether the view zooms and pans, the kit's switches (D-1951); 1.7.0's, `MOVES`, where none. */
	moves?: Moves | undefined;
	/** The deck's maple, `#rrggbb`, read from the page's `--cbuild-maple` as the view opens; the usual where none. */
	maple?: string | undefined;
	/** Told once, when the stage fails and has closed itself. */
	failed: ( why: unknown ) => void;
	/**
	 * Compile a scene's shaders off the main thread, given only where the browser compiles them in parallel
	 * (`KHR_parallel_shader_compile`): the first frame waits for it, and the lighting is compiled before it is on
	 * (F48, D-593). Without it, each shader compiles when it is first drawn, as before.
	 */
	compile?: (
		scene: Object3D,
		camera: PerspectiveCamera
	) => Promise< unknown >;
	/** The room's lighting, made once the first frame has been drawn; none in a test. */
	environment?: (
		renderer: Drawing
	) => { texture: Texture; dispose: () => void } | null;
	/** How much memory the device says it has, in GB, where it says. */
	memory?: number | undefined;
	/** Told when the board changes, a part's group swapped or a texture arrived, for AR's export (M16, D-1038). */
	changed?: ( () => void ) | undefined;
}
