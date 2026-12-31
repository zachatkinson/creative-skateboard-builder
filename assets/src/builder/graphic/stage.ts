/**
 * The 3D view while the shopper places their graphic (#376, D-3825): it is not drawn while they edit. Preview in 3D
 * draws it once with the kept placement, and the artwork's end draws it once with the final one. Each waits for the
 * placement on its way, so the last change wins.
 */
import { EDITOR } from '../root';
import { rise } from '../three-view';
import type { State } from '../shape';
import { editing, settled } from './moves';

/**
 * The artwork's end, or Back to your artwork: the kept placement into the scene, the preview off.
 *
 * @param state The store's state.
 */
export async function done( state: State ): Promise< void > {
	await settled( state );
	staged( state );
	state.graphicPreview = false;
}

/**
 * Preview in 3D: the kept placement into the scene, drawn once, and the 3D view opened where it is shut.
 *
 * @param state The store's state.
 */
export async function preview( state: State ): Promise< void > {
	await settled( state );
	staged( state );
	state.graphicPreview = true;
	if ( ! state.three.open ) {
		await rise( state );
	}
}

/**
 * Back to your artwork: as the end, then focus on Preview in 3D, where the shopper left the editor.
 *
 * @param state The store's state.
 */
export async function back( state: State ): Promise< void > {
	await done( state );
	document
		.querySelector< HTMLElement >( `${ EDITOR } .cbuild-graphic__preview` )
		?.focus();
}

/**
 * The kept placement into the 3D view's scene, which the scene's watch then draws once (#376, D-3825). While the
 * shopper edits, the placements are not written there, so the 3D deck takes no texture while a graphic is dragged:
 * Preview in 3D and the artwork's end write it, and a new view from the server carries its own.
 *
 * @param state The store's state.
 */
function staged( state: State ): void {
	const art = editing( state )?.art;
	const deck = state.view.scene?.deck;
	if ( deck && art?.shown ) {
		deck.texture.bottom = art.src;
		deck.art = { ...art.place };
	}
}
