/**
 * Loads the scene's images as the 3D view's textures, each drawn over its part's colour once it arrives (F1, F46, F54;
 * D-588, D-592).
 */
import { ImageLoader, SRGBColorSpace, Texture } from 'three';
import type { Laid, Needs } from './needs';
import { DEGREE } from './shapes';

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
 * One address's load, shared by every texture that asks for it: the image once it has arrived, or those waiting for it.
 */
type Load = {
	image: HTMLImageElement | null;
	waiting: {
		arrived: ( image: HTMLImageElement ) => void;
		refused: () => void;
	}[];
};

/**
 * How many arrived images the loads keep for a texture that asks for one again: a build's parts twice over. Each
 * texture draws its own copy, so an image let go is only asked of the browser again where a part asks for it later
 * (ROT-F-604).
 */
export const KEPT = 16;

/**
 * Let the images that arrived first go, past the KEPT most recent; a load still on its way is kept.
 *
 * @param loads The loads, in the order they were asked for.
 */
function trim( loads: Map< string, Load > ): void {
	let over = -KEPT;
	for ( const load of loads.values() ) {
		over += load.image ? 1 : 0;
	}
	for ( const [ url, load ] of loads ) {
		if ( over > 0 && load.image ) {
			loads.delete( url );
			over--;
		}
	}
}

/**
 * Loads each address once, however many ask for it: an image that arrives is handed to each at once, as it arrives,
 * not a frame later; one that fails is told to each, and asked for again by the next (PERF-4, D-2012).
 *
 * Every image is asked for in CORS mode with no credentials, the shop's own and another host's alike: three's loader
 * sets the image's `crossOrigin` whenever it is given one, and HTML takes an empty value as anonymous too, so the
 * branch that gave the shop's own `''` asked the same (F54; the 1.11.0 audit's ALL-H-10, D-3347). A same-origin image
 * passes a CORS check whatever its host sends.
 *
 * @param loader The loader.
 * @return What loads an address: its address, and what to call when it arrives or fails.
 */
function shared(
	loader: ImageLoader
): (
	url: string,
	arrived: ( image: HTMLImageElement ) => void,
	refused: () => void
) => void {
	const loads = new Map< string, Load >();
	loader.setCrossOrigin( 'anonymous' );
	return (
		url: string,
		arrived: ( image: HTMLImageElement ) => void,
		refused: () => void
	): void => {
		const known = loads.get( url );
		const kept = known?.image;
		if ( kept ) {
			// Handed over once the call has returned, as a fresh load is: the caller names its texture inside its own
			// arrival, and an arrival inside the call would read it before it is made (#269, D-2178).
			queueMicrotask( () => arrived( kept ) );
			return;
		}
		if ( known ) {
			known.waiting.push( { arrived, refused } );
			return;
		}
		const one: Load = { image: null, waiting: [ { arrived, refused } ] };
		loads.set( url, one );
		loader.load(
			url,
			( image ) => {
				one.image = image;
				trim( loads );
				for ( const wait of one.waiting.splice( 0 ) ) {
					wait.arrived( image );
				}
			},
			undefined,
			() => {
				loads.delete( url );
				for ( const wait of one.waiting.splice( 0 ) ) {
					wait.refused();
				}
			}
		);
	};
}

/** How many pixels across a deck's underside with the shopper's graphic is drawn. */
export const LAID = 640;

/**
 * A sheet's size for the deck an image is laid on, `LAID` pixels across and as long as the deck is for its width, so
 * its pixels are square on the deck's face.
 *
 * @param laid Where the image lies.
 */
function sheetFor( laid: Laid ): [ number, number ] {
	return [
		LAID,
		Math.max(
			1,
			Math.round( ( LAID * laid.along ) / Math.max( 1, laid.across ) )
		),
	];
}

/**
 * Draw an image where it lies on its deck (A2, D-2162): its middle from the deck's, turned about it, at its size. The
 * sheet is the deck, so what lies past its edges is cut off, and the face's outline cuts the rest.
 *
 * @param pen   The sheet's pen.
 * @param image The image.
 * @param scale The sheet's pixels per micrometre.
 * @param laid  Where it lies.
 */
export function lay(
	pen: Pick<
		OffscreenCanvasRenderingContext2D,
		'translate' | 'rotate' | 'drawImage' | 'canvas'
	>,
	image: CanvasImageSource,
	scale: number,
	laid: Laid
): void {
	pen.translate(
		pen.canvas.width / 2 + laid.x * scale,
		pen.canvas.height / 2 + laid.y * scale
	);
	pen.rotate( laid.turn * DEGREE );
	pen.drawImage(
		image,
		( -laid.width * scale ) / 2,
		( -laid.height * scale ) / 2,
		laid.width * scale,
		laid.height * scale
	);
}

/**
 * Paint an image on its sheet over its part's colour: the sheet the deck's shape, with the image where it lies, for a
 * graphic laid; else the image's own size, the image across it (FRT-714).
 *
 * @param sheet The sheet.
 * @param pen   Its pen.
 * @param image The image.
 * @param under The part's colour.
 * @param laid  Where the image lies on its deck, for a graphic laid.
 */
function paint(
	sheet: OffscreenCanvas,
	pen: OffscreenCanvasRenderingContext2D,
	image: HTMLImageElement,
	under: string,
	laid: Laid | undefined
): void {
	[ sheet.width, sheet.height ] = laid
		? sheetFor( laid )
		: [
				image.naturalWidth || image.width,
				image.naturalHeight || image.height,
			];
	pen.fillStyle = under;
	pen.fillRect( 0, 0, sheet.width, sheet.height );
	if ( laid ) {
		lay( pen, image, sheet.width / laid.across, laid );
	} else {
		pen.drawImage( image, 0, 0, sheet.width, sheet.height );
	}
}

/**
 * What loads a texture for the stage, on a page. Each address is loaded once, however many textures ask for it: a
 * split pack draws one photo on four wheels, each with its own tread (PERF-4, D-2012).
 *
 * @param view  The page's window.
 * @param sheet A new canvas to draw an image on, off the page, or none where the browser can't make one.
 */
export function images(
	view: Window,
	sheet: () => OffscreenCanvas | null
): Needs[ 'texture' ] {
	const page = view.location.href;
	const load = shared( new ImageLoader() );
	return ( url, arrived, under, refused, laid ) => {
		const from = source( url, page );
		if ( ! from ) {
			return null;
		}
		// Only an image that loads is put on its part; one that fails leaves the part in its colour (F1). It is drawn
		// over the part's colour, so its transparent ground shows the part, where a map would draw the colour those
		// pixels store, near black, as slivers inside the deck's edge (F46, D-588).
		const texture = new Texture();
		texture.colorSpace = SRGBColorSpace;
		texture.anisotropy = 4;
		const refuse = (): void => {
			// Never drawn: AR's export waits for it no longer, and is told so (F2, D-1852).
			texture.userData.refused = true;
			refused?.();
		};
		load(
			from.url,
			( image ) => {
				const drawn = sheet();
				const pen = drawn?.getContext( '2d' ) ?? null;
				if ( laid && ! ( drawn && pen ) ) {
					// A graphic laid needs a sheet and a pen to lie where the shopper placed it: put whole across the
					// underside it would be a print they didn't place, so it is refused and the deck stays its maple
					// (F1-16, D-3931).
					refuse();
					return;
				}
				if ( drawn && pen ) {
					paint( drawn, pen, image, under, laid );
				}
				texture.image = drawn && pen ? drawn : image;
				texture.needsUpdate = true;
				arrived();
			},
			refuse
		);
		return texture;
	};
}
