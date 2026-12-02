/**
 * The 3D view's chunk (M14, #139): three.js and the stage, loaded only once the shopper presses "View in 3D", so the
 * builder's own script stays as small as before. It opens the stage on the server's canvas with a WebGL 2 renderer,
 * the room's lighting and the scene's own textures, and hands the store the picture's renderer interface.
 *
 * A browser without WebGL 2 throws from here, and the store goes back to the 2D board.
 */
import {
	ImageLoader,
	NeutralToneMapping,
	type Object3D,
	type PerspectiveCamera,
	PMREMGenerator,
	SRGBColorSpace,
	Texture,
	WebGLRenderer,
} from 'three';
import { RoomEnvironment } from 'three/addons/environments/RoomEnvironment.js';
import type { Place, Renderer } from '../picture';
import type { Drawing } from './needs';
import { stage } from './stage';
import { TRICKS } from './tricks';

export { TRICKS as tricks };

/**
 * AR's chunk, loaded from here so that it shares three's modules with this one (M16, D-908): asked for once the open
 * view's feature test says yes, before any press.
 */
export const ar = (): Promise< typeof import( './ar/index' ) > =>
	import( /* webpackChunkName: "builder/ar" */ './ar/index' );

/** What the store gives the view. */
export interface Opening {
	canvas: HTMLCanvasElement;
	/** Whether the device asks for reduced motion, read at each move. */
	reduced: () => boolean;
	/** The place the view opens on, the kit's choice (D-660). */
	opens?: Place;
	/** Told once, when the view fails and has closed itself. */
	failed: ( why: unknown ) => void;
	/** Told when the board changes, for AR's export (M16, D-1038). */
	changed?: () => void;
}

/**
 * The 3D view's renderer, with its board for AR's export (M16, D-904), and for WebXR's session its WebGL renderer and
 * the stage's lend of it (D-906).
 */
export type Opened = Renderer & {
	board: () => Object3D;
	lend: () => () => void;
	gl: WebGLRenderer;
};

/**
 * How a texture's address is loaded: the scene's are the plugin's renditions, on the shop's origin, or on an image
 * CDN's host where a plugin moves the uploads there (F54, D-592). Another host's image is asked for anonymously, as a
 * CORS request with no credentials, so it is drawn where the host allows it and fails, leaving the part's colour,
 * where it does not; WebGL draws no image a host has not allowed. Only `http:` and `https:` addresses load.
 *
 * @param url  The address.
 * @param page The page's own address.
 * @return The address to load and whether it is another origin's, or null where nothing loads.
 */
export function source(
	url: string | null | undefined,
	page: string
): { url: string; foreign: boolean } | null {
	if ( ! url ) {
		return null;
	}
	try {
		const at = new URL( url, page );
		if ( 'http:' !== at.protocol && 'https:' !== at.protocol ) {
			return null;
		}
		return { url: at.href, foreign: at.origin !== new URL( page ).origin };
	} catch {
		return null;
	}
}

/**
 * A colour a shop set in CSS, as `#rrggbb`, or none where it set none, or one no canvas can paint, or one that is not
 * opaque: the board's maple is a wood's (options audit L3, D-601). A canvas's pen says any CSS colour back as
 * `#rrggbb` when it is opaque, and keeps what it had for one it can't read, so it is asked over two grounds.
 *
 * @param said What the property holds.
 * @param pen  A canvas's 2D context, or none.
 */
export function colour(
	said: string,
	pen: Pick< CanvasRenderingContext2D, 'fillStyle' > | null
): string | undefined {
	if ( ! pen ) {
		return undefined;
	}
	// An empty colour is one no pen reads: it keeps what it had.
	const asked = said.trim();
	const over = ( ground: string ): string => {
		pen.fillStyle = ground;
		pen.fillStyle = asked;
		return String( pen.fillStyle );
	};
	const read = over( '#000000' );
	return read === over( '#ffffff' ) && /^#[0-9a-f]{6}$/.test( read )
		? read
		: undefined;
}

/**
 * Open the 3D view on a canvas.
 *
 * @param  opening The canvas, and what the view asks the store.
 * @throws {Error} Where the browser cannot draw WebGL 2.
 */
export function open( opening: Opening ): Opened {
	const { canvas } = opening;
	const view = canvas.ownerDocument.defaultView ?? window;
	const reader = view.document.createElement( 'canvas' ).getContext( '2d' );
	const maple = colour(
		view.getComputedStyle( canvas ).getPropertyValue( '--cbuild-maple' ),
		reader
	);
	const renderer = new WebGLRenderer( {
		canvas,
		antialias: true,
		// Transparent, so the frame's ground shows through: the builder's own colour, which a theme sets (D-500).
		alpha: true,
		powerPreference: 'low-power',
	} );
	renderer.setClearColor( 0x000000, 0 );
	renderer.outputColorSpace = SRGBColorSpace;
	// Khronos's neutral tone mapping keeps a graphic's colours as they are, where a filmic one would shift them.
	renderer.toneMapping = NeutralToneMapping;
	const loader = new ImageLoader();
	const page = view.location.href;
	const shown = stage( {
		renderer: renderer as unknown as Drawing,
		reduced: opening.reduced,
		opens: opening.opens,
		maple,
		failed: opening.failed,
		changed: opening.changed,
		memory: ( view.navigator as Navigator & { deviceMemory?: number } )
			.deviceMemory,
		texture( url, arrived, under ) {
			const from = source( url, page );
			if ( ! from ) {
				return null;
			}
			// An image of the shop's own origin is asked for as before; another host's anonymously (F54).
			loader.setCrossOrigin( from.foreign ? 'anonymous' : '' );
			// Only an image that loads is put on its part; one that fails leaves the part in its colour (F1). It is
			// drawn over the part's colour, so its transparent ground shows the part, where a map would draw the
			// colour those pixels store, near black, as slivers inside the deck's edge (F46, D-588).
			const texture = new Texture();
			texture.colorSpace = SRGBColorSpace;
			texture.anisotropy = 4;
			loader.load( from.url, ( image ) => {
				const sheet = view.document.createElement( 'canvas' );
				sheet.width = image.naturalWidth || image.width;
				sheet.height = image.naturalHeight || image.height;
				const pen = sheet.getContext( '2d' );
				if ( pen ) {
					pen.fillStyle = under;
					pen.fillRect( 0, 0, sheet.width, sheet.height );
					pen.drawImage( image, 0, 0, sheet.width, sheet.height );
				}
				texture.image = pen ? sheet : image;
				texture.needsUpdate = true;
				arrived();
			} );
			return texture;
		},
		// Only where the browser compiles shaders in parallel: otherwise three's compileAsync compiles on the main
		// thread all the same, and the first frame would wait for nothing (F48, D-593).
		...( renderer.extensions.has( 'KHR_parallel_shader_compile' )
			? {
					compile: ( scene: Object3D, camera: PerspectiveCamera ) =>
						renderer.compileAsync( scene, camera ),
				}
			: {} ),
		environment( drawing ) {
			const generator = new PMREMGenerator(
				drawing as unknown as WebGLRenderer
			);
			const room = new RoomEnvironment();
			const target = generator.fromScene( room, 0.04 );
			room.dispose();
			return {
				texture: target.texture,
				dispose: () => {
					target.dispose();
					generator.dispose();
				},
			};
		},
	} );
	// A test reads the frames and the memory through the page's probe, which only a browser test turns on.
	if (
		canvas.ownerDocument.documentElement.hasAttribute( 'data-cbuild-probe' )
	) {
		( view as Window & { cbuildProbe?: unknown } ).cbuildProbe =
			Object.assign( shown, { tricks: TRICKS } );
	}
	return Object.assign( shown, { gl: renderer } );
}
