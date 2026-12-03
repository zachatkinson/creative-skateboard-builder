/**
 * The way to a field an address names (docs/ADMIN-KIT.md). A screen whose links name the server's controls by their
 * ids, as the Catalogue check's do on Part specs (`#cbuild-spec-<key>`), keeps them while the kit is mounted
 * (`Field::at()`); this finds DataForm's own control for the same field, by its label as the summary's links do,
 * opening the card or the group it is in, and moves focus to it (D-620).
 */
import type { Description, FieldDescription } from './describe';
import { describe } from './printed';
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
 * The field a server's control is posted for: the part the server drew it in (`Field::drawn()`), where it is inside
 * one, with that part's ID, or the field of its name, with none.
 *
 * @param description The form's description.
 * @param server      The server's control.
 */
function fieldOf(
	description: Description,
	server: Element
): { field: FieldDescription; drawn?: string | undefined } | undefined {
	const doc = server.ownerDocument;
	const part = description.fields.find(
		( one ) =>
			// Stryker disable next-line ConditionalExpression,LogicalOperator: a field with no part is looked up as the ID "undefined", which no element of the kit has, so it is never taken for one.
			undefined !== one.drawn &&
			true === doc.getElementById( one.drawn )?.contains( server )
	);
	if ( part ) {
		return { field: part, drawn: part.drawn };
	}
	const named = description.fields.find(
		( one ) => one.name === server.getAttribute( 'name' )
	);
	return named && { field: named };
}

/**
 * A control inside a part the server drew, once its card has drawn it there: the control, or where a script hides it,
 * the part's first control shown (D-1066).
 *
 * @param app    DataForm's box.
 * @param server The server's control.
 * @param drawn  The part's ID.
 */
function inPart(
	app: HTMLElement,
	server: Element,
	drawn: string
): HTMLElement | null {
	const element = server.ownerDocument.getElementById( drawn );
	if ( ! element || ! app.contains( element ) ) {
		return null;
	}
	return (
		[
			server as HTMLElement,
			...Array.from(
				element.querySelectorAll< HTMLElement >(
					'input:not([type="hidden"]), select, textarea, button'
				)
			),
		].find( ( one ) => null === one.closest( '[hidden]' ) ) ?? null
	);
}

/**
 * Opens every group a control is folded into, since a group folded shut holds its controls out of reach of focus,
 * then moves focus to it.
 *
 * @param found The control.
 */
function land( found: HTMLElement ): void {
	for (
		let group = found.closest( 'details' );
		group;
		// A group inside the box has a parent.
		group = ( group.parentElement as HTMLElement ).closest( 'details' )
	) {
		group.open = true;
	}
	found.focus( { preventScroll: true } );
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
	const found = fieldOf( description, server );
	if ( ! found ) {
		return Promise.resolve( null );
	}
	const { field, drawn } = found;
	const card = description.cards.find( ( one ) =>
		one.fields.includes( field.id )
	);
	return new Promise( ( done ) => {
		const look = ( left: number ) => {
			const at =
				undefined === drawn
					? control( app, field.label )
					: inPart( app, server, drawn );
			if ( at ) {
				land( at );
				done( at );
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
