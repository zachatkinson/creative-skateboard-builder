/**
 * The way to a field an address names (docs/ADMIN-KIT.md). A screen whose links name the server's controls by their
 * ids, as the Catalogue check's do on Part specs (`#cbuild-spec-<key>`), keeps them while the kit is mounted
 * (`Field::at()`); this finds DataForm's own control for the same field, by its label as the summary's links do,
 * opening the card or the group it is in, and moves focus to it (D-620).
 */
import { describe } from './mount';
import { control } from './summary';

/**
 * A card's toggle that is shut, by the card's label.
 *
 * @param app   DataForm's box.
 * @param label The card's label.
 */
function shut( app: HTMLElement, label: string ): HTMLElement | null {
	return (
		Array.from(
			app.querySelectorAll< HTMLElement >( '[aria-expanded="false"]' )
		).find( ( toggle ) =>
			// An element's textContent is never null, only a document's or a doctype's is.
			( toggle.textContent as string ).trim().startsWith( label )
		) ?? null
	);
}

/**
 * Moves focus to DataForm's control for the field a server's control is posted for.
 *
 * @param server The server's control, as an address names it.
 * @param frames How many frames to wait for a card's fields to be drawn, at most.
 * @return The control focus moved to, or null where the kit is not mounted or has no such field.
 */
export function reach(
	server: Element,
	frames = 60
): Promise< HTMLElement | null > {
	const kit = server.closest< HTMLElement >( '.cbuild-form' );
	const app = kit?.querySelector< HTMLElement >(
		':scope > .cbuild-form__app'
	);
	if ( ! kit || ! app ) {
		return Promise.resolve( null );
	}
	const description = describe( kit );
	const field = description.fields.find(
		( one ) => one.name === server.getAttribute( 'name' )
	);
	if ( ! field ) {
		return Promise.resolve( null );
	}
	const card = description.cards.find( ( one ) =>
		one.fields.includes( field.id )
	);
	return new Promise( ( done ) => {
		const look = ( left: number ) => {
			const found = control( app, field.label );
			if ( found ) {
				// A group folded shut holds its controls out of reach of focus.
				for (
					let group = found.closest( 'details' );
					group;
					// A group inside the box has a parent.
					group = ( group.parentElement as HTMLElement ).closest(
						'details'
					)
				) {
					group.open = true;
				}
				found.focus( { preventScroll: true } );
				done( found );
				return;
			}
			if ( card ) {
				shut( app, card.label )?.click();
			}
			if ( left <= 0 ) {
				done( null );
				return;
			}
			requestAnimationFrame( () => look( left - 1 ) );
		};
		look( frames );
	} );
}
