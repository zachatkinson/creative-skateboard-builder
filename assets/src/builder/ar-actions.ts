/**
 * See it at real size in the store (1.6.0, M16): its button, WebXR's overlay, the QR dialog's Copy link, and what its
 * button and live region show.
 */
import { coded, copied, quick, realised, session } from './ar-view';
import { state } from './store-state';
export const arState = {
	get arShown(): boolean {
		return (
			( state.ar.ready || state.ar.desk ) &&
			! state.ar.failed &&
			true !== state.view.three?.veiled
		);
	},
	get arPointing(): boolean {
		return 'floor' === state.ar.said;
	},
	get arPlaced(): boolean {
		return 'placed' === state.ar.said;
	},
};

export const arActions = {
	/**
	 * See it at real size (1.6.0, M16): asks for WebXR's session, or opens what is ready in Quick Look, inside the
	 * press, so the browser counts it the shopper's own (D-902, D-906); on a desktop, opens the QR code (D-1046).
	 */
	async ar(): Promise< void > {
		// WebXR's session is asked for first, before anything is awaited (D-906).
		if ( session ) {
			state.ar.denied = false;
			session.press();
			return;
		}
		if ( state.ar.desk ) {
			await coded( state );
			return;
		}
		if ( quick?.press() ) {
			realised( state, 'opened' );
		}
	},
	/**
	 * WebXR's overlay: Turn left and Turn right turn the placed board by a step, and Exit ends the session
	 * (D-907).
	 */
	arTurnLeft(): void {
		session?.turn( 1 );
	},
	arTurnRight(): void {
		session?.turn( -1 );
	},
	arExit(): void {
		session?.exit();
	},
	/**
	 * The QR dialog's Copy link: the link it carries, or, where the browser refuses, the link selected in its
	 * field for the shopper to copy (D-1046).
	 */
	async arCopy(): Promise< void > {
		// Said in the dialog's own status: showModal() makes the builder's, outside it, inert (D-1073).
		if ( await copied( state.ar.link, '.cbuild-3d__qr-link' ) ) {
			state.ar.copied = state.view.review.copied;
		}
	},
};
