/**
 * Gives each row of a list the actions its menu or its arrows hold: Edit, Move up, Move down, Remove (D-608, D-801,
 * D-1063).
 */
import { filled } from './filled';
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
 * The arrow WordPress's icons draw for a move up or down (`@wordpress/icons`' `arrowUp` and `arrowDown`), drawn here
 * so the kit imports no package of icons for two, as table-view.ts draws Edit's pencil (D-1000, D-1063).
 *
 * @param which Which arrow.
 */
function arrow( which: 'arrow-up' | 'arrow-down' ) {
	return createElement(
		'svg',
		{
			xmlns: 'http://www.w3.org/2000/svg',
			viewBox: '0 0 24 24',
			width: 24,
			height: 24,
			fill: 'none',
			stroke: 'currentColor',
			strokeWidth: '1.5',
			'aria-hidden': true,
			focusable: false,
			'data-icon': which,
		},
		createElement( 'path', {
			d:
				'arrow-up' === which
					? 'M12 20L12 5M17 10L12 5L7 10'
					: 'M12 4V19M7 14L12 19L17 14',
		} )
	);
}

/**
 * The words that name a move: an edited list's sit in a menu its row already names (D-801), and a fixed set's arrows
 * stand one pair a row, so each names its row, "Move up Wheels", as the Slots' arrows do. Filled as every caller
 * fills the server's words, so a "$" in a row is kept (S9-7, D-2359).
 *
 * @param list    The list.
 * @param plain   The words alone.
 * @param withRow The words with `%s` for the row.
 */
function named( list: ListDescription, plain: string, withRow: string ) {
	return list.fixed
		? ( [ item ]: Item[] ) =>
				filled(
					withRow,
					cell( item as Item, list.columns[ 0 ] as FieldDescription )
				)
		: plain;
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
	requestAnimationFrame( () =>
		requestAnimationFrame( () => {
			if ( group.contains( group.ownerDocument.activeElement ) ) {
				return;
			}
			Array.from( group.querySelectorAll< HTMLElement >( 'button' ) )
				// By its words: DataViews draws a row's own action as a compact button with its label as its text.
				.find( ( button ) => other === button.textContent )
				?.focus();
		} )
	);
}

/**
 * Move up and Move down, where the list's order matters. A fixed set's moves are its only actions, so they are its
 * row's own buttons, each an arrow; a list that is edited too keeps them in its menu beside Edit and Remove (the admin
 * styling research's Should 2, D-1063).
 *
 * @param list  The list.
 * @param words The kit's own words.
 * @param acts  What the actions do.
 */
function moves( list: ListDescription, words: KitWords, acts: Acts ) {
	const inline = list.fixed
		? ( which: 'arrow-up' | 'arrow-down' ) => ( {
				isPrimary: true,
				icon: arrow( which ),
			} )
		: // Stryker disable next-line ArrowFunction: spreading undefined into an action adds nothing, as spreading an empty object does.
			() => ( {} );
	const { at, move } = acts;
	const up = named( list, words.moveUp, words.moveUpNamed );
	const down = named( list, words.moveDown, words.moveDownNamed );
	// The row's place after the move; a fixed set's row at either end, focus on to its other arrow.
	const moving = ( item: Item, by: -1 | 1 ) => {
		const from = at( item );
		move( from, by );
		const place = from + by;
		if ( list.fixed && ( 0 === place || acts.count - 1 === place ) ) {
			const other = ( -1 === by ? down : up ) as (
				items: Item[]
			) => string;
			onToOther( other( [ item ] ) );
		}
	};
	return list.ordered
		? [
				{
					id: 'move-up',
					...inline( 'arrow-up' ),
					label: up,
					isEligible: ( item: Item ) => at( item ) > 0,
					callback: ( [ item ]: Item[] ) =>
						moving( item as Item, -1 ),
				},
				{
					id: 'move-down',
					...inline( 'arrow-down' ),
					label: down,
					isEligible: ( item: Item ) => at( item ) < acts.count - 1,
					callback: ( [ item ]: Item[] ) => moving( item as Item, 1 ),
				},
			]
		: [];
}

/**
 * The actions on the list's rows: a fixed set's moves alone, or Edit, the moves and Remove.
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
	const moving = moves( list, words, acts );
	return list.fixed
		? moving
		: [
				{
					id: 'edit',
					label: words.edit,
					callback: ( [ item ]: Item[] ) =>
						acts.edit( acts.at( item as Item ) ),
				},
				...moving,
				{
					id: 'remove',
					label: words.remove,
					callback: ( [ item ]: Item[] ) =>
						acts.remove( acts.at( item as Item ) ),
				},
			];
}
