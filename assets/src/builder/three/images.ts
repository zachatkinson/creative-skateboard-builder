/**
 * Loads the scene's images as the 3D view's textures, each drawn over its part's colour once it arrives (F1, F46, F54;
 * D-588, D-592).
 */
import { ImageLoader, SRGBColorSpace, Texture } from 'three';
import type { Needs } from './needs';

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
 * What loads a texture for the stage, on a page.
 *
 * @param view  The page's window.
 * @param sheet A new canvas to draw an image on, off the page, or none where the browser can't make one.
 */
export function images(
	view: Window,
	sheet: () => OffscreenCanvas | null
): Needs[ 'texture' ] {
	const loader = new ImageLoader();
	const page = view.location.href;
	return ( url, arrived, under, refused ) => {
		const from = source( url, page );
		if ( ! from ) {
			return null;
		}
		// An image of the shop's own origin is asked for as before; another host's anonymously (F54).
		loader.setCrossOrigin( from.foreign ? 'anonymous' : '' );
		// Only an image that loads is put on its part; one that fails leaves the part in its colour (F1). It is drawn
		// over the part's colour, so its transparent ground shows the part, where a map would draw the colour those
		// pixels store, near black, as slivers inside the deck's edge (F46, D-588).
		const texture = new Texture();
		texture.colorSpace = SRGBColorSpace;
		texture.anisotropy = 4;
		loader.load(
			from.url,
			( image ) => {
				const drawn = sheet();
				const pen = drawn?.getContext( '2d' ) ?? null;
				if ( drawn && pen ) {
					drawn.width = image.naturalWidth || image.width;
					drawn.height = image.naturalHeight || image.height;
					pen.fillStyle = under;
					pen.fillRect( 0, 0, drawn.width, drawn.height );
					pen.drawImage( image, 0, 0, drawn.width, drawn.height );
				}
				texture.image = drawn && pen ? drawn : image;
				texture.needsUpdate = true;
				arrived();
			},
			undefined,
			() => {
				// Never drawn: AR's export waits for it no longer, and is told so (F2, D-1852).
				texture.userData.refused = true;
				refused?.();
			}
		);
		return texture;
	};
}
