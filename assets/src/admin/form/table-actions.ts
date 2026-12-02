/**
 * Gives a kit table its actions: the screen's action that opens a row, the action on the rows picked.
 */
import { Button } from '@wordpress/components';
import type { Action } from '@wordpress/dataviews';
import { createElement } from '@wordpress/element';
import { counted, send, takes } from './picked';
import type { Picked, Record_, TableDescription } from './table';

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
				createElement(
					'div',
					{ className: 'cbuild-form__list-buttons' },
					createElement(
						Button,
						{ variant: 'tertiary', onClick: closeModal },
						picked.words.cancel
					),
					createElement(
						Button,
						{
							variant: 'primary',
							onClick: () => {
								send(
									kit,
									picked,
									items.map( ( item ) => item.id )
								);
							},
						},
						picked.words.confirm
					)
				)
			),
	};
}

/**
 * The table's actions: the one that opens a row's address, and the one on the rows picked.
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
	];
}
