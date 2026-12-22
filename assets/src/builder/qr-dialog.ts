/**
 * The QR dialog a desktop offers for a phone (D-1046): the build's link at once, and its code once the encoder's chunk
 * is in.
 */
import { root } from './root';
import type { State } from './shape';
import { shareable } from './share-link';

/**
 * Link the dialog's stylesheet once (F2-4, D-3979): its rules are out of the builder's blocking stylesheet, as the
 * dialog stays closed until this chunk opens it. The link is the server's, with its address and version, held inert in
 * a template beside the dialog; a page whose template holds none keeps the browser's own dialog.
 */
export function dressed(): void {
	// Stryker disable next-line OptionalChaining: equivalent, as the 3D view's opening found its canvas under root.
	const held = root?.querySelector< HTMLTemplateElement >(
		'template.cbuild-3d__qr-styles'
	);
	if ( held && ! document.querySelector( 'link[data-cbuild-qr]' ) ) {
		document.head.append( held.content.cloneNode( true ) );
	}
}

/**
 * Open the QR dialog on a desktop (D-1046): the link at once, then its code once the encoder's chunk is in. A code that
 * can't be made, or a chunk that doesn't load, leaves the link and Copy link, which carry the build as well.
 *
 * @param state The store's state.
 */
export async function coded( state: State ): Promise< void > {
	const dialog = root?.querySelector< HTMLDialogElement >( '.cbuild-3d__qr' );
	if ( ! dialog ) {
		return;
	}
	dressed();
	state.ar.link = shareable( state );
	state.ar.copied = '';
	// The focus goes back to the button on close: a browser gives it back to what had it, and Safari never gave it the
	// button on its press.
	dialog.addEventListener(
		'close',
		() =>
			// Stryker disable next-line OptionalChaining: equivalent, as the dialog was found under root and the button's own press opened it.
			root
				?.querySelector< HTMLElement >( '.cbuild-3d__ar-button' )
				?.focus(),
		{ once: true }
	);
	dialog.showModal();
	try {
		const { qr } = await import(
			/* webpackChunkName: "builder/qr" */ './qr'
		);
		state.ar.qr = qr( state.ar.link );
	} catch {
		state.ar.qr = '';
	}
}
