/**
 * A fixed set's arrows (D-608, D-1063) as a column of its table, each row's own icon buttons. DataViews 22 draws a row
 * action's label as its button's words and never its icon, so the arrows showed "Move down The maker's chart" in the
 * row (#400). Here each is WordPress's icon button: the arrow alone shown, its row's name its accessible name and the
 * tooltip WordPress's Button shows on hover and on focus, which Escape puts away (WCAG 1.4.13). The column is drawn at
 * every width, where DataViews put its actions in a menu at a phone's (D-4080).
 */
import { Button } from '@wordpress/components';
import type { View } from '@wordpress/dataviews';
import { createElement } from '@wordpress/element';
import type { Arrow, Item } from './list-actions';
import type { Column } from './list-columns';

/** The column's id, which no column of a list can be: ids are slugs. */
export const MOVES = '#moves';

/**
 * The column of a fixed set's arrows, at the row's end where DataViews put its actions: on each row the arrows that
 * have somewhere to go, each in its own place, so the arrows of the rows line up.
 *
 * @param label  The column's heading.
 * @param arrows The arrows.
 */
export function movesColumn( label: string, arrows: Arrow[] ): Column {
	return {
		id: MOVES,
		label,
		enableSorting: false,
		enableHiding: false,
		filterBy: false as const,
		render: ( { item }: { item: Item } ) =>
			createElement(
				'div',
				{ className: 'cbuild-form__moves' },
				...arrows
					.filter( ( one ) => one.isEligible( item ) )
					.map( ( one ) =>
						createElement( Button, {
							key: one.id,
							className: `cbuild-form__move cbuild-form__${ one.id }`,
							size: 'compact',
							icon: one.icon,
							label: one.label( item ),
							onClick: () => one.callback( item ),
						} )
					)
			),
	} as Column;
}

/**
 * The view with the arrows' column last, as narrow as its arrows and at its cells' end, once: a view DataViews hands
 * back already holds it. The column before it takes the rest, as DataViews gives the last column with no title column,
 * which a fixed set has not: the sources and the layers are one column each.
 *
 * @param view The view.
 */
export function withMoves( view: View ): View {
	const shown = ( view.fields ?? [] ).filter( ( id ) => MOVES !== id );
	const layout = ( view.layout ?? {} ) as {
		styles?: Record< string, Record< string, string > >;
	};
	const styles = { ...layout.styles };
	const last = shown[ shown.length - 1 ];
	if ( undefined !== last ) {
		styles[ last ] = { ...styles[ last ], width: '100%' };
	}
	styles[ MOVES ] = { align: 'end', width: '1%' };
	return {
		...view,
		fields: [ ...shown, MOVES ],
		layout: { ...layout, styles },
	} as View;
}
