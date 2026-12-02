/**
 * See it at real size in the store (1.6.0, M16): what its button and WebXR's overlay show, and what their presses do.
 */
import { exitAr, pressAr, turnAr } from './ar-view';
import { coded } from './qr-dialog';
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
		await pressAr( state, coded );
	},
	/**
	 * WebXR's overlay: Turn left and Turn right turn the placed board by a step, and Exit ends the session
	 * (D-907).
	 */
	arTurnLeft(): void {
		turnAr( 1 );
	},
	arTurnRight(): void {
		turnAr( -1 );
	},
	arExit(): void {
		exitAr();
	},
};
