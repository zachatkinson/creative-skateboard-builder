/**
 * Tells whether a refused AR session is the shopper's refusal of the camera, which can be asked for again, rather than
 * a failure (D-1072).
 */

/**
 * Whether a refused session is the shopper's refusal of the camera (D-1072). A `NotAllowedError` says so, as a browser
 * may name a user's refusal. Chrome names every refusal `NotSupportedError`, the user's among them
 * (`xr_system.cc`, `RequestSessionError::USER_DENIED_CONSENT`), as the WebXR spec does for a required feature not
 * granted; there, the camera's own permission being denied says it was the shopper's. Anything else is a failure.
 *
 * @param why         What the request was refused with.
 * @param permissions The browser's Permissions API, if it has one.
 */
export async function declined(
	why: unknown,
	permissions?: Pick< Permissions, 'query' >
): Promise< boolean > {
	if ( ! ( why instanceof DOMException ) ) {
		return false;
	}
	if ( 'NotAllowedError' === why.name ) {
		return true;
	}
	if ( 'NotSupportedError' !== why.name || ! permissions ) {
		return false;
	}
	try {
		const camera = await permissions.query( {
			name: 'camera' as PermissionName,
		} );
		return 'denied' === camera.state;
	} catch {
		// A browser that can't say the camera's state: the refusal is a failure.
		return false;
	}
}
