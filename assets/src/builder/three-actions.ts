/**
 * The 3D view in the store (1.4.0, #139): View in 3D, the camera's and the tricks' buttons, and each view's scene drawn.
 */
import { flatten, renderer, rise, solid, soon, tricks } from './three-view';
import { getElement } from '@wordpress/interactivity';
import { nudgeOf, placeOf, scened, trickOf } from './picture';
import { arDrawn, offerAgain } from './ar-view';
import { state } from './store-state';
export const threeActions = {
	/**
	 * View in 3D (1.4.0, #139): open the 3D view, or close it and show the board again. A press while its
	 * script is on its way closes it as well. Focus stays on the button, which keeps its name and says it is
	 * pressed: a mouse press in Safari gives a button no focus, and the view drawn above moves it down the
	 * page (the walkthrough of M15, finding 17; D-774). Focus is given at the press; once the view's script is in, it
	 * is given again only where the drawing dropped it, not where the shopper has taken it on meanwhile (ROT-F-505).
	 */
	async three(): Promise< void > {
		const button = getElement().ref as HTMLElement | null;
		button?.focus();
		if ( state.three.open || state.three.loading ) {
			flatten( state );
			return;
		}
		await rise( state );
		const now = button?.ownerDocument.activeElement;
		if ( now === button?.ownerDocument.body || null === now ) {
			button?.focus();
		}
	},
	/**
	 * One of the 3D view's camera buttons: the button's value names where it sends the camera.
	 */
	look(): void {
		const where = placeOf(
			( getElement().ref as HTMLButtonElement | null )?.value
		);
		if ( where ) {
			renderer.look( where );
		}
	},
	/**
	 * One of the 3D view's turn and zoom buttons (F49, D-589): the button's value names the camera's step.
	 */
	nudge(): void {
		const which = nudgeOf(
			( getElement().ref as HTMLButtonElement | null )?.value
		);
		if ( which ) {
			renderer.nudge( which );
		}
	},
	/**
	 * One of the 3D view's trick buttons (1.4.0, #139): the button's value names the trick. While one plays
	 * the buttons say they are disabled, and a press does nothing; with reduced motion the view plays none.
	 */
	async trick(): Promise< void > {
		const name = trickOf(
			( getElement().ref as HTMLButtonElement | null )?.value
		);
		const played = name ? tricks[ name ] : undefined;
		if ( ! played || ! state.three.open || state.three.playing ) {
			return;
		}
		const playing = renderer;
		state.three.playing = true;
		await playing.play( played );
		// Closed meanwhile, the view has freed its buttons already.
		if ( playing === renderer ) {
			state.three.playing = false;
		}
	},
};

export const threeCallbacks = {
	/**
	 * Draw each view's scene in the 3D view, once it is open, on its step's side (1.4.0, #139): a part changed
	 * swaps that part alone. The board's renderer has nothing to draw.
	 */
	scene(): void {
		// A view with no scene, a deck sold out or a step back to before one, closes the view: the board is
		// shown again, and View in 3D, hidden with the scene, is not left pressed (F6, D-482).
		// Closing a view already closed gives back nothing, as there is nothing to give.
		const shown = scened( state.view );
		if ( null === shown ) {
			flatten( state );
			return;
		}
		// Where the board opens in 3D, a view with a scene opens it once the page is idle (D-690).
		if ( solid( state ) ) {
			soon( state );
		}
		// The watch follows what it reads, and the board's renderer reads none of the scene. The 3D view opens outside
		// the watch, so on the step it opened on, the graphic the editor placed in this scene was drawn only once the
		// next view came: once the view is open the scene is read whole here (#361, D-3700). The watch reads whether it
		// is open, so it runs again as the view opens and follows the scene from then; while it is closed nothing is
		// read or serialised for a renderer that draws nothing (the 1.12.0 audit's PERF-2, D-3752).
		// While the editor holds the stage nothing is drawn: Preview in 3D and the artwork's end draw it (#376, D-3825).
		if ( ! state.graphicStaged ) {
			if ( state.three.open ) {
				JSON.stringify( shown );
			}
			renderer.show( shown, true === state.view.picture?.turned );
			arDrawn( state.view );
		}
		// A new view may bring a new total, a build now ready for the cart, or another link (D-1044).
		offerAgain( state );
	},
};
