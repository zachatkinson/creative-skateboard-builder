/**
 * The editor's upload and Remove graphic (spec: The editor (A2)): an upload is sent and placed with Fit to deck, said
 * while it is on its way past a moment; Remove graphic takes the graphic off the deck (COH-T-5, D-3104).
 */
import type { State } from '../shape';
import { asked, refusal, type Graphic } from './client';
import { again, editing, placed } from './moves';
import { say } from './said';

/** How long an upload is on its way before the editor says so: a quick one says nothing (D-2254). */
export const BUSY = 300;

/**
 * Upload the graphic the form holds, and place it with Fit to deck.
 *
 * @param state The store's state.
 * @param form  The upload's form.
 */
export async function upload(
	state: State,
	form: HTMLFormElement
): Promise< void > {
	const graphic = editing( state );
	if ( null === graphic ) {
		return;
	}
	const file =
		form.querySelector< HTMLInputElement >( 'input[type=file]' )
			?.files?.[ 0 ];
	if ( undefined === file ) {
		form.reportValidity();
		return;
	}
	// One file at a time: a second chosen while one is on its way is refused in words, not dropped (D-2254; #350,
	// D-3271), and a file over the shop's limit before it is sent, in the server's words (#354, D-3272). The server
	// checks the size again.
	if ( state.graphicSending || file.size > graphic.most ) {
		graphic.said = state.graphicSending ? graphic.busy : graphic.over;
		clear( form );
		return;
	}
	const body = new FormData();
	body.append( 'graphic', file );
	// The kit the shopper is building: the server takes an upload only for a kit whose switch is on (D-2220).
	body.append( 'kit', String( graphic.kit ) );
	graphic.said = '';
	state.graphicSending = true;
	// Past a moment, the editor says the image is on its way, shown and said politely (D-2254).
	const busy = setTimeout( () => {
		graphic.sending = graphic.uploading;
		state.graphicSaid = graphic.uploading;
	}, BUSY );
	try {
		await uploaded( state, graphic, body, form );
	} finally {
		clearTimeout( busy );
		graphic.sending = '';
		state.graphicSending = false;
		// Its own words go once the answer comes, so the next upload is said again (#302); words said since are left.
		if ( graphic.uploading === state.graphicSaid ) {
			state.graphicSaid = '';
		}
	}
}

/**
 * Send an upload, and place it with Fit to deck once the server keeps it; or say why not.
 *
 * @param state   The store's state.
 * @param graphic The editor's view.
 * @param body    The upload.
 * @param form    The upload's form, emptied once the graphic is placed.
 */
async function uploaded(
	state: State,
	graphic: Graphic,
	body: FormData,
	form: HTMLFormElement
): Promise< void > {
	const answer = await asked( graphic, graphic.routes.upload, 'POST', body );
	const read = ( await answer?.json().catch( () => null ) ) as {
		token?: unknown;
		message?: unknown;
	} | null;
	if ( ! answer?.ok || 'string' !== typeof read?.token ) {
		// The server's own words, or the view's where no answer could be read: the network failed, or the host refused
		// the file before the plugin saw it (D-2222).
		// Words alone: a message of another type is no refusal the editor can say (D-2644).
		graphic.said =
			'string' === typeof read?.message ? read.message : graphic.failed;
		clear( form );
		return;
	}
	graphic.art.token = read.token;
	await placed( state, { frame: 'fit' } );
	form.reset();
}

/**
 * Once the store has drawn a refusal above the form, the form's control in focus brought clear of what sticks over the
 * page, by its scroll padding: the refusal pushed the Upload button under a phone's bar (WCAG 2.4.11; ALL-G-3, D-2428).
 *
 * @param form The upload's form.
 */
function clear( form: HTMLFormElement ): void {
	window.requestAnimationFrame( () => {
		const focused = form.ownerDocument.activeElement;
		if ( focused instanceof HTMLElement && form.contains( focused ) ) {
			focused.scrollIntoView( { block: 'nearest' } );
		}
	} );
}

/**
 * Take the graphic off the deck. The server deletes the upload where no saved build, line of the cart or order holds it
 * (#300, D-2737). The Remove graphic button goes with the editor, so focus moves to the file field, and what happened is
 * said once (D-2226).
 *
 * @param state The store's state.
 * @param field The upload's file field, where focus goes.
 */
export async function remove(
	state: State,
	field: HTMLElement | null = null
): Promise< void > {
	const graphic = editing( state );
	if ( null === graphic ) {
		return;
	}
	const answer = await asked(
		graphic,
		graphic.routes.remove,
		'DELETE',
		JSON.stringify( { kit: graphic.kit } ),
		{ 'Content-Type': 'application/json' }
	);
	if ( ! answer?.ok ) {
		// Refused or lost, the graphic stays, and the editor says why (D-2253).
		graphic.said = await refusal( graphic, answer );
		return;
	}
	graphic.said = '';
	graphic.art.shown = false;
	again( state );
	field?.focus();
	say( state, graphic.removed );
}
