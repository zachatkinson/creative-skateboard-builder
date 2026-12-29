/**
 * The 3D view's chunk (M14, #139): three.js and the stage, loaded only once the shopper presses "View in 3D", so the
 * builder's own script stays as small as before. It opens the stage on the server's canvas with a WebGL 2 renderer,
 * the room's lighting and the scene's own textures, and hands the store the picture's renderer interface.
 *
 * A browser without WebGL 2 throws from here, and the store goes back to the 2D board.
 */
import {
	NeutralToneMapping,
	type Object3D,
	type PerspectiveCamera,
	SRGBColorSpace,
	WebGLRenderer,
} from 'three';
import { environment } from './environment';
import { images } from './images';
import { maple } from './maple';
import { offscreen, windowOf } from './dom';
import { UNSTAGED } from '../picture';
import type { Needs } from './needs';
import { stage, type Staged } from './stage';
import { TRICKS } from './tricks';

export { TRICKS as tricks };

// The store reads an image's origin through the chunk, once the 3D view is open (D-592).
export { source } from './images';

/**
 * AR's chunk, loaded from here so that it shares three's modules with this one (M16, D-908): asked for once the open
 * view's feature test says yes, before any press.
 */
export const ar = (): Promise< typeof import( './ar/index' ) > =>
	import( /* webpackChunkName: "builder/ar" */ './ar/index' );

/** What the store gives the view: its canvas, and the stage's own needs it passes on as they are (F1-7). */
export type Opening = { canvas: HTMLCanvasElement } & Pick<
	Needs,
	'reduced' | 'opens' | 'moves' | 'failed' | 'changed'
>;

/**
 * The 3D view's renderer, with its board for AR's export (M16, D-904), and for WebXR's session its WebGL renderer and
 * the stage's lend of it (D-906).
 */
export type Opened = Staged & { gl: WebGLRenderer };

/**
 * A WebGL 2 renderer on the canvas, transparent, in sRGB, and tone mapped so a graphic keeps its colours.
 *
 * @param  canvas The 3D view's canvas.
 * @throws {Error} Where the browser gives the canvas no WebGL 2 context: asked first, so three never logs its own
 *                 error for it and the view says the board stays (the 1.9.0 audit's TEST-2, D-2260).
 */
function webgl( canvas: HTMLCanvasElement ): WebGLRenderer {
	const attributes: WebGLContextAttributes = {
		antialias: true,
		// Transparent, so the frame's ground shows through: the builder's own colour, which a theme sets (D-500).
		alpha: true,
		powerPreference: 'low-power',
	};
	const context = canvas.getContext( 'webgl2', attributes );
	if ( null === context ) {
		throw new Error( 'This browser cannot draw WebGL 2.' );
	}
	const renderer = new WebGLRenderer( { canvas, context, ...attributes } );
	renderer.setClearColor( 0x000000, 0 );
	renderer.outputColorSpace = SRGBColorSpace;
	// Khronos's neutral tone mapping keeps a graphic's colours as they are, where a filmic one would shift them.
	renderer.toneMapping = NeutralToneMapping;
	return renderer;
}

/**
 * How the stage compiles a scene's shaders ahead: only where the browser compiles them in parallel, since otherwise
 * three's compileAsync compiles on the main thread all the same, and the first frame would wait for nothing (F48,
 * D-593).
 *
 * @param renderer The 3D view's renderer.
 */
function compiling( renderer: WebGLRenderer ): Pick< Needs, 'compile' > {
	return renderer.extensions.has( 'KHR_parallel_shader_compile' )
		? {
				compile: ( scene: Object3D, camera: PerspectiveCamera ) =>
					renderer.compileAsync( scene, camera ),
			}
		: {};
}

/**
 * Open the 3D view on a canvas.
 *
 * @param  opening The canvas, and what the view asks the store.
 * @throws {Error} Where the browser cannot draw WebGL 2.
 */
export function open( opening: Opening ): Opened {
	const { canvas } = opening;
	const view = windowOf( canvas );
	// Canvases off the page, to read a colour with and to draw images on: no element, so gate 14 reads the chunk as it
	// reads the rest of the builder (S5-5). A browser without OffscreenCanvas has the usual maple, the images as
	// they are, and no graphic laid on the deck, which needs a sheet to lie where it was placed (F1-16, D-3931).
	const sheet = (): OffscreenCanvas | null => offscreen( 1, 1 );
	const shade = maple( canvas, view, sheet() );
	const renderer = webgl( canvas );
	let shown: Staged;
	try {
		shown = stage( {
			renderer,
			reduced: opening.reduced,
			opens: opening.opens,
			moves: opening.moves,
			maple: shade,
			failed: opening.failed,
			changed: opening.changed,
			memory: ( view.navigator as Navigator & { deviceMemory?: number } )
				.deviceMemory,
			texture: images( view, sheet ),
			...compiling( renderer ),
			environment: () => environment( renderer ),
		} );
	} catch ( error ) {
		// The renderer made is given back, and the failure named as no lack of WebGL: the view may open again on the
		// next press (ROT-F-603, D-2178).
		renderer.dispose();
		throw Object.assign(
			new Error( 'The 3D view could not be set up.', { cause: error } ),
			{ name: UNSTAGED }
		);
	}
	// A test reads the frames and the memory through the page's probe, which only a browser test turns on.
	if (
		canvas.ownerDocument.documentElement.hasAttribute( 'data-cbuild-probe' )
	) {
		( view as Window & { cbuildProbe?: unknown } ).cbuildProbe =
			Object.assign( shown, { tricks: TRICKS } );
	}
	return Object.assign( shown, { gl: renderer } );
}
