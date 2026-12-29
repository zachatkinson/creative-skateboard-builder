/**
 * Gives each row of a list the actions its menu or its arrows hold: Edit, Move up, Move down, Remove (D-608, D-801,
 * D-1063, D-4080).
 */
import { filled } from './filled';
import { afterFrames } from './frames';
import { icon } from './icon';
import { createElement } from '@wordpress/element';
import type {
	FieldDescription,
	KitWords,
	ListDescription,
	Row,
} from './describe';
import { cell } from './rows';

/** The key's name, which no column id can be: ids are slugs. */
export const KEY = '#';

/** A row as the table holds it: the row's values, and its key. */
export type Item = Row & { [ KEY ]: string };

/** What the actions do to the list, by a row's place. */
export interface Acts {
	/** The place of a row the table holds. */
	at: ( item: Item ) => number;
	/** How many rows there are. */
	count: number;
	/** Move the row at a place one up (-1) or down (1). */
	move: ( place: number, by: -1 | 1 ) => void;
	/** Open the row at a place in the modal. */
	edit: ( place: number ) => void;
	/** Remove the row at a place. */
	remove: ( place: number ) => void;
}

/**
 * Whether the row at a place can move one row up or down: the one rule the arrows, the menu's moves and where focus
 * goes after a move read (the 1.14.0 audit's ADM-602).
 *
 * @param acts  What the actions do, with the list's count of rows.
 * @param place The row's place.
 * @param by    Up, -1, or down, 1.
 */
export function canMove(
	acts: Pick< Acts, 'count' >,
	place: number,
	by: -1 | 1
): boolean {
	const to = place + by;
	return to >= 0 && to < acts.count;
}

/**
 * The arrow WordPress's icons draw for a move up or down (`@wordpress/icons`' `arrowUp` and `arrowDown`), drawn here
 * so the kit imports no package of icons for two, as table-actions.ts draws Edit's pencil (D-1000, D-1063).
 *
 * @param which Which arrow.
 */
function arrow( which: 'arrow-up' | 'arrow-down' ) {
	return icon(
		[
			createElement( 'path', {
				d:
					'arrow-up' === which
						? 'M12 20L12 5M17 10L12 5L7 10'
						: 'M12 4V19M7 14L12 19L17 14',
			} ),
		],
		{ 'data-icon': which }
	);
}

/** A fixed set's arrow: its row's own button, drawn by list-moves.ts (#400, D-4080). */
export interface Arrow {
	id: 'move-up' | 'move-down';
	/** The arrow drawn. */
	icon: ReturnType< typeof arrow >;
	/** The button's name for a screen reader and its tooltip: the move with its row, "Move up Wheels". */
	label: ( item: Item ) => string;
	/** Whether the row has somewhere to go: the arrow is not drawn on the row at that end (D-1063). */
	isEligible: ( item: Item ) => boolean;
	callback: ( item: Item ) => void;
}

/**
 * Where a move takes a fixed set's row to either end, the arrow pressed is drawn no more, and focus fell to the page's
 * body (WCAG 2.4.3; ALL-F2-2, D-2416). Two frames on, once DataViews has drawn the row in its place, focus goes to the
 * row's other arrow, as long as nothing else has taken it. An edited list's moves are in a menu, which gives focus back
 * to its own button.
 *
 * @param other The other arrow's name.
 */
function onToOther( other: string ): void {
	const group =
		// Stryker disable next-line OptionalChaining: a document's active element is null only where it has no body, and this is the body's own document.
		document.body.ownerDocument.activeElement?.closest(
			'.cbuild-form__list'
		);
	if ( ! group ) {
		return;
	}
	afterFrames( 2, () => {
		if ( group.contains( group.ownerDocument.activeElement ) ) {
			return;
		}
		Array.from( group.querySelectorAll< HTMLElement >( 'button' ) )
			// By its name: an arrow shows no words, only its icon (#400).
			.find( ( button ) => other === button.getAttribute( 'aria-label' ) )
			?.focus();
	} );
}

/**
 * A fixed set's Move up and Move down, its only actions, so they are its row's own buttons, each an arrow (the admin
 * styling research's Should 2, D-1063), named by its row, "Move up Wheels", as the Slots' arrows are, so the buttons
 * tell the rows apart (S9-7). Filled as every caller fills the server's words, so a "$" in a row is kept (D-2359).
 *
 * @param list  The list.
 * @param words The kit's own words.
 * @param acts  What the actions do.
 */
export function rowArrows(
	list: ListDescription,
	words: KitWords,
	acts: Acts
): Arrow[] {
	const { at, move } = acts;
	const named = ( withRow: string ) => ( item: Item ) =>
		filled( withRow, cell( item, list.columns[ 0 ] as FieldDescription ) );
	const up = named( words.moveUpNamed );
	const down = named( words.moveDownNamed );
	// The row's place after the move; a row at either end, focus on to its other arrow.
	const moving = ( item: Item, by: -1 | 1 ) => {
		const from = at( item );
		move( from, by );
		// At either end once it can move no further the same way.
		if ( ! canMove( acts, from + by, by ) ) {
			onToOther( ( -1 === by ? down : up )( item ) );
		}
	};
	return [
		{
			id: 'move-up',
			icon: arrow( 'arrow-up' ),
			label: up,
			isEligible: ( item ) => canMove( acts, at( item ), -1 ),
			callback: ( item ) => moving( item, -1 ),
		},
		{
			id: 'move-down',
			icon: arrow( 'arrow-down' ),
			label: down,
			isEligible: ( item ) => canMove( acts, at( item ), 1 ),
			callback: ( item ) => moving( item, 1 ),
		},
	];
}

/**
 * An edited list's Move up and Move down, where its order matters: in the row's menu beside Edit and Remove, which the
 * row already names (D-801, D-1063).
 *
 * @param list  The list.
 * @param words The kit's own words.
 * @param acts  What the actions do.
 */
function moves( list: ListDescription, words: KitWords, acts: Acts ) {
	const { at, move } = acts;
	return list.ordered
		? [
				{
					id: 'move-up',
					label: words.moveUp,
					isEligible: ( item: Item ) =>
						canMove( acts, at( item ), -1 ),
					callback: ( [ item ]: Item[] ) =>
						move( at( item as Item ), -1 ),
				},
				{
					id: 'move-down',
					label: words.moveDown,
					isEligible: ( item: Item ) =>
						canMove( acts, at( item ), 1 ),
					callback: ( [ item ]: Item[] ) =>
						move( at( item as Item ), 1 ),
				},
			]
		: [];
}

/**
 * The actions in the list's rows' menus: none for a fixed set, whose moves are its arrows (rowArrows()), or Edit, the
 * moves and Remove.
 *
 * @param list  The list.
 * @param words The kit's own words.
 * @param acts  What the actions do.
 */
export function rowActions(
	list: ListDescription,
	words: KitWords,
	acts: Acts
) {
	return list.fixed
		? []
		: [
				{
					id: 'edit',
					label: words.edit,
					callback: ( [ item ]: Item[] ) =>
						acts.edit( acts.at( item as Item ) ),
				},
				...moves( list, words, acts ),
				{
					id: 'remove',
					label: words.remove,
					callback: ( [ item ]: Item[] ) =>
						acts.remove( acts.at( item as Item ) ),
				},
			];
}
