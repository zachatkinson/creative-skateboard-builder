/**
 * Which AR the device is offered (M16, D-903), asked by feature alone and never by the user agent: WebXR's
 * `immersive-ar` first, then AR Quick Look's `rel="ar"`. Asked only once the 3D view is open, by AR's opening, so it is
 * in the 3D view's chunk with it, and before AR's own chunk is loaded (D-908, D-3940).
 *
 * - **WebXR:** `navigator.xr.isSessionSupported( 'immersive-ar' )`. A browser without `navigator.xr` says no, and so
 *   does a rejection, such as the `SecurityError` a Permissions Policy without `xr-spatial-tracking` gives, or a throw.
 * - **Quick Look:** `relList.supports( 'ar' )` on the template's own hidden `rel="ar"` anchor, so no element is made
 *   (gate 14), which WebKit answers yes only where its system preview is on (WebKit 239135). A browser whose anchors
 *   have no supported tokens throws, which says no, and a page with no anchor offers no Quick Look.
 */

/** The AR a device is offered: WebXR's session, or Quick Look's anchor. */
export type ArRoute = 'webxr' | 'quicklook';

/** What the test reads of the navigator. */
export interface Asked {
	xr?: { isSessionSupported: ( mode: string ) => Promise< boolean > };
}

/**
 * The AR the device is offered, WebXR's asked first, or none where neither says yes.
 *
 * @param nav    The navigator, the page's own by default.
 * @param anchor The template's hidden `rel="ar"` anchor, or none.
 */
export async function offered(
	nav: Asked = navigator as Asked,
	anchor: Pick< HTMLAnchorElement, 'relList' > | null = null
): Promise< ArRoute | null > {
	try {
		// Only true is yes.
		// Stryker disable next-line OptionalChaining: without navigator.xr the call throws, and the throw is the same no.
		if ( true === ( await nav.xr?.isSessionSupported( 'immersive-ar' ) ) ) {
			return 'webxr';
		}
	} catch {
		// A rejection, such as a Permissions Policy's SecurityError, or a throw, is no.
	}
	try {
		// Stryker disable next-line OptionalChaining: with no anchor the call throws, and the throw is the same no.
		if ( anchor?.relList.supports( 'ar' ) ) {
			return 'quicklook';
		}
	} catch {
		// Anchors with no supported tokens throw, which is no.
	}
	return null;
}
