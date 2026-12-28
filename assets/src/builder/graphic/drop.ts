/**
 * The upload's drop zone (#390, D-3826): a file chosen, dropped on the upload or pasted while the editor shows goes the
 * way a chosen one always has, through the same upload and the server's checks; one of a type the shop doesn't take is
 * refused in the server's words as it comes, and the upload is highlighted while a file is dragged over it.
 */
import type { State } from '../shape';
import { editing } from './moves';
import { upload } from './files';
import { sayAgain } from '../say-again';

/**
 * A file chosen, dragged over, out of or dropped on the upload, or pasted.
 *
 * @param state The store's state.
 * @param event The change, the drag or the paste.
 * @param files Its files, read as it happened: a drag or a paste holds them only while it runs.
 * @param zone  The element the event was heard on: the file field for a change, else the upload's form.
 */
export async function dropped(
	state: State,
	event: Event,
	files: FileList | null | undefined,
	zone: HTMLElement | null
): Promise< void > {
	const graphic = editing( state );
	const form = zone instanceof HTMLInputElement ? zone.form : zone;
	if ( null === graphic || ! ( form instanceof HTMLFormElement ) ) {
		return;
	}
	// Over the upload, and still over it as the pointer passes from one of its pieces to the next.
	graphic.dragged =
		'dragenter' === event.type ||
		'dragover' === event.type ||
		form.contains( ( event as DragEvent ).relatedTarget as Node | null );
	const file = files?.[ 0 ];
	// A drag over or out sends nothing; a file comes only while the editor shows and takes an upload.
	if (
		undefined === file ||
		event.type.startsWith( 'drag' ) ||
		! graphic.shown ||
		graphic.closed
	) {
		return;
	}
	// A dropped or pasted file of another type is said as it comes; a chosen one goes to the server, which says the same,
	// as it always has.
	if (
		'change' !== event.type &&
		! graphic.accept.split( ',' ).includes( file.type )
	) {
		// Said again where the alert holds the same words, as a second wrong drop (ROT-F-703, D-4131).
		sayAgain( graphic, 'said', graphic.wrong );
		return;
	}
	await upload( state, form, file );
	// The field emptied after each try, so the same file chosen again after a refusal is sent again (D-2749).
	form.reset();
}
