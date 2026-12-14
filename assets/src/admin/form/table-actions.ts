/**
 * Gives a kit table its actions: the screen's action that opens a row, the action on the rows picked.
 */
import type { Action } from '@wordpress/dataviews';
import { createElement } from '@wordpress/element';
import { buttons } from './buttons';
import { counted, send, takes } from './picked';
import type { Asks, Picked, Record_, TableDescription } from './table';

/**
 * The pencil WordPress's icons draw for Edit (`@wordpress/icons`' `pencil`), drawn here so the kit imports no package of
 * icons for one: DataViews asks a primary action for an icon (D-1000).
 */
const PENCIL = createElement(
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
	},
	createElement( 'path', { d: 'M5 19.25H12' } ),
	createElement( 'path', {
		d: 'M10 15L7.5 15.5L8 13L16 5L18 7L10 15Z',
		fill: 'currentColor',
	} )
);

/**
 * The action that opens a row's address, where the table opens one.
 *
 * @param table The table.
 */
function openAction( table: TableDescription ): Action< Record_ > | null {
	const opens = table.opens;
	const link = table.columns.find(
		( column ) => column.id === opens?.column
	)?.link;
	if (
		undefined === link ||
		// Stryker disable next-line ConditionalExpression: a link is found only by the column the table opens, so there is one only where it opens one.
		undefined === opens
	) {
		return null;
	}
	return {
		id: 'open',
		label: opens.label,
		isPrimary: true,
		icon: PENCIL,
		isEligible: ( item ) => '' !== ( item[ link ] ?? '' ),
		callback: ( [ item ] ) => {
			window.location.assign( item?.[ link ] ?? '' );
		},
	};
}

/**
 * The action on the rows picked, which asks once with how many and then posts them through the server's form.
 *
 * @param picked What the rows picked are for.
 * @param kit    The mount, whose form it posts.
 */
function pickedAction( picked: Picked, kit: HTMLElement ): Action< Record_ > {
	return {
		id: 'picked',
		label: picked.words.label,
		modalHeader: picked.words.label,
		supportsBulk: true,
		isEligible: ( item ) => takes( picked, item ),
		RenderModal: ( { items, closeModal } ) =>
			createElement(
				'div',
				{ className: 'cbuild-table__ask' },
				createElement( 'p', null, picked.words.lead ),
				createElement( 'p', null, counted( picked, items.length ) ),
				buttons(
					{ words: picked.words.cancel, onClick: closeModal },
					{
						words: picked.words.confirm,
						onClick: () => {
							send(
								kit,
								picked,
								items.map( ( item ) => item.id )
							);
						},
					}
				)
			),
	};
}

/**
 * Posts the server's own form for one row: its id written into the form's field, then the form sent, with its nonce,
 * as the server's page does with no script (S6-1, D-1826).
 *
 * @param asks   What the action posts.
 * @param row    The row.
 * @param submit What sends the form: the browser's own, or a stand-in in the tests.
 */
export function post(
	asks: Asks,
	row: Record_,
	submit: ( form: HTMLFormElement ) => void = ( form ) => form.submit()
): void {
	const form = document.getElementById( asks.form );
	if ( ! ( form instanceof HTMLFormElement ) ) {
		return;
	}
	// Found by its name, whatever the name holds, not by a selector built from it (the 1.10.0 audit's ALL-I-12).
	const field = form.elements.namedItem( asks.field );
	if ( ! ( field instanceof HTMLInputElement ) ) {
		return;
	}
	field.value = row.id;
	submit( form );
}

/**
 * The row action that asks first, with the row's own question and what it does to the row, then posts the row through
 * the server's form (S6-1, D-1826). One row at a time, as the server's page asks of one.
 *
 * @param asks What the action asks and posts.
 */
function askAction( asks: Asks ): Action< Record_ > {
	return {
		id: 'asks',
		label: asks.words.label,
		modalHeader: ( [ item ] ) => item![ asks.question ]!,
		RenderModal: ( { items: [ item ], closeModal } ) =>
			createElement(
				'div',
				{ className: 'cbuild-table__ask' },
				// A count the server could not make says nothing of what the row loses (D-710).
				'' === item![ asks.said ]
					? null
					: createElement( 'p', null, item![ asks.said ] ),
				createElement( 'p', null, asks.words.gone ),
				buttons(
					{ words: asks.words.keep, onClick: closeModal },
					{
						words: asks.words.confirm,
						destructive: true,
						onClick: () => post( asks, item! ),
					}
				)
			),
	};
}

/**
 * The table's actions: the one that opens a row's address, the one on the rows picked, and the one that asks first.
 *
 * @param table The table.
 * @param kit   The mount, whose form an action on the rows picked posts.
 */
export function actionsOf(
	table: TableDescription,
	kit: HTMLElement
): Action< Record_ >[] {
	const open = openAction( table );
	return [
		...( null === open ? [] : [ open ] ),
		...( undefined === table.picked
			? []
			: [ pickedAction( table.picked, kit ) ] ),
		...( undefined === table.asks ? [] : [ askAction( table.asks ) ] ),
	];
}
