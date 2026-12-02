/**
 * The admin kit's list (docs/ADMIN-KIT.md): a field of rows, drawn in DataForm as a DataViews table, with an Add button,
 * a modal that holds DataForm for one row, and an Undo after a removal (M15's plan; docs/research/admin-ux-2026.md,
 * pattern 5). Every change goes to DataForm's `onChange` as the whole list, and the mount posts it (rows.ts); nothing is
 * saved until the page's own Save.
 *
 * - **The list is a group, not a fieldset:** in Chromium a fieldset around DataViews' wrapper, which is a size
 *   container, left the table unrendered after a removal (D-578).
 * - **The table** shows each column, with no search, filters or view settings, since a list is short and its order is
 *   the shop's. Each row's actions are in its menu: Edit, Move up and Move down where order matters, and Remove.
 * - **Each row keeps a key of its own** through moves and removals, so React moves a row's markup with it, and the
 *   focus on its menu goes where the row goes.
 * - **The modal** holds its own small form, outside the page's, so the browser checks a required column there, and
 *   Enter is Done.
 * - **A removal** speaks "Row removed." in a snackbar with Undo, which puts the row back where it was. It stays until it
 *   is closed or the list changes again, since a list waits for its Save: no timer takes the Undo away (WCAG 2.2.1).
 *   Focus goes to the Add button, which is always there.
 * - **Each row's menu is named by its row,** "Actions for 8", where DataViews names every one "Actions": the mount
 *   names them as DataViews draws the rows (mount.ts, D-801).
 * - **A fixed set** (D-608) is only moved: its menu holds Move up and Move down, and it has no Add.
 * - **A move is said** to a screen reader, as the Build tab's Slots say theirs: the row, named by what its first column
 *   shows, and its new place, in the list's own words from the server (Field::ordered(), #203).
 * - **A column shown by another** shows in the modal only while that column holds one of its values, and is emptied
 *   on Done once it does not. **Rows kept apart:** Done refuses a row whose kept-apart columns are another row's, and
 *   the modal says why, so the server's refusal of a duplicate is seldom reached (D-608).
 * - **A range** (D-640) is one column of the table, saying both ends, and one field of the modal with the two side by
 *   side. One whose first end is over its second holds its first control invalid with the range's message, so the
 *   browser keeps the modal open, and Done refuses it as well. **A carried column** is in neither, and rides with its
 *   row as it was given.
 */
import { Button, Modal, Snackbar } from '@wordpress/components';
import { DataForm, DataViews, type View } from '@wordpress/dataviews';
import {
	createElement,
	useRef,
	useState,
	type FormEvent,
} from '@wordpress/element';
import {
	fieldsOf,
	type Data,
	type FieldDescription,
	type ListEdit,
	type Row,
} from './describe';
import {
	added,
	cell,
	clashes,
	laidOut,
	listView,
	moved,
	placed,
	removed,
	replaced,
	restored,
	reversed,
	shown,
	spanned,
	type Speak,
} from './rows';
import { keptView, shownView } from './phone-view';
import { headed, linksOf, useNarrow } from './table-view';

/** A row as the table holds it: the row's values, and its key. */
type Item = Row & { [ KEY ]: string };

/** The key's name, which no column id can be: ids are slugs. */
const KEY = '#';

/** What DataForm gives a field's control. */
type EditProps = {
	data: Data;
	onChange: ( edits: Partial< Data > ) => void;
	validity?: { custom?: { message?: string } };
};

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
 * A blank row: each column's empty value.
 *
 * @param columns The list's columns.
 */
function blank( columns: FieldDescription[] ): Row {
	return Object.fromEntries(
		columns.map( ( column ) => [
			column.id,
			'boolean' === column.type ? false : '',
		] )
	);
}

/**
 * Draws a list: the control its field is given in DataForm.
 *
 * @param list  The list.
 * @param words The kit's own words.
 */
export const listEdit: ListEdit = ( list, words ) => {
	const columns = fieldsOf( {
		id: list.id,
		fields: list.columns,
		// Stryker disable next-line ArrayDeclaration: fieldsOf() reads a form's fields alone, never its cards.
		cards: [],
		errors: {},
	} ).map( ( field ) => ( {
		...field,
		enableSorting: false,
		enableHiding: false,
		filterBy: false as const,
	} ) );
	const { range } = list;
	if ( undefined !== range ) {
		columns.push( {
			id: range.id,
			label: range.label,
			type: 'text',
			getValue: ( { item }: { item: Row } ) => spanned( item, range ),
			enableSorting: false,
			enableHiding: false,
			filterBy: false as const,
		} as ( typeof columns )[ number ] );
	}
	// Each column's heading short where the list says, and a column of addresses drawn as links (D-1000).
	const shaped = columns.map( ( column ) => {
		const short = list.headed?.[ column.id ];
		const links = true === list.linking?.includes( column.id );
		return {
			...column,
			...( undefined === short
				? {}
				: { header: headed( short, column.label ?? column.id ) } ),
			...( links
				? {
						render: ( { item }: { item: Row } ) =>
							linksOf( String( item[ column.id ] ?? '' ) ),
					}
				: {} ),
		};
	} );
	const { modal } = laidOut( list );
	const form = { layout: { type: 'regular' as const }, fields: modal };
	// The range's first control held invalid with its message while the range runs backwards (D-640).
	const backwards = ( row: Row ) =>
		undefined !== range && reversed( row, range )
			? {
					[ range.id ]: {
						children: {
							[ range.from ]: {
								custom: {
									type: 'invalid' as const,
									message: range.message,
								},
							},
						},
					},
				}
			: undefined;
	let made = 0;
	const key = () => `${ list.id }-${ made++ }`;

	return function ListControl( { data, onChange, validity }: EditProps ) {
		const rows = ( data[ list.id ] ?? [] ) as Row[];
		const [ keys, setKeys ] = useState< string[] >( () => rows.map( key ) );
		const [ view, setView ] = useState< View >( () => listView( list ) );
		// At a phone's width, the columns the list names for it; a row's Edit shows the rest (D-792).
		const narrow = useNarrow();
		const [ editing, setEditing ] = useState< {
			at: number | null;
			row: Row;
		} | null >( null );
		const [ clash, setClash ] = useState< string | null >( null );
		const [ undo, setUndo ] = useState< {
			row: Row;
			key: string;
			at: number;
		} | null >( null );
		const add = useRef< HTMLButtonElement >( null );
		// Two frames on, once the row's menu has closed and handed focus back to its button, which a removal takes away.
		const toAdd = () =>
			requestAnimationFrame( () =>
				requestAnimationFrame( () => add.current?.focus() )
			);

		const change = ( next: Row[], nextKeys: string[] ) => {
			setKeys( nextKeys );
			setUndo( null );
			onChange( { [ list.id ]: next } );
		};
		const at = ( item: Item ) => keys.indexOf( item[ KEY ] );
		// Moves the row at a place one up (-1) or down (1), and says where it is now.
		const move = ( place: number, by: -1 | 1 ) => {
			change( moved( rows, place, by ), moved( keys, place, by ) );
			const speak = ( window as { wp?: { a11y?: { speak?: Speak } } } ).wp
				?.a11y?.speak;
			if ( undefined !== list.moved && undefined !== speak ) {
				speak(
					placed(
						list.moved,
						cell(
							rows[ place ] as Row,
							list.columns[ 0 ] as FieldDescription
						),
						place + by + 1,
						rows.length
					)
				);
			}
		};
		const items: Item[] = rows.map( ( row, place ) => ( {
			...row,
			[ KEY ]: keys[ place ] ?? `${ list.id }-row-${ place }`,
		} ) );

		// A fixed set's moves are its only actions, so they are its row's own buttons, each an arrow; a list that is
		// edited too keeps them in its menu beside Edit and Remove (the admin styling research's Should 2, D-1063).
		const inline = list.fixed
			? ( which: 'arrow-up' | 'arrow-down' ) => ( {
					isPrimary: true,
					icon: arrow( which ),
				} )
			: // Stryker disable next-line ArrowFunction: spreading undefined into an action adds nothing, as spreading an empty object does.
				() => ( {} );
		// A fixed set's arrows stand one pair a row, so each names its row, "Move up Wheels", as the Slots' arrows do; an
		// edited list's sit in a menu its row already names (D-801). Split and joined, so a "$" in a row is kept (S9-7).
		const named = ( plain: string, withRow: string ) =>
			list.fixed
				? ( [ item ]: Item[] ) =>
						withRow
							.split( '%s' )
							.join(
								cell(
									item as Item,
									list.columns[ 0 ] as FieldDescription
								)
							)
				: plain;
		const moves = list.ordered
			? [
					{
						id: 'move-up',
						...inline( 'arrow-up' ),
						label: named( words.moveUp, words.moveUpNamed ),
						isEligible: ( item: Item ) => at( item ) > 0,
						callback: ( [ item ]: Item[] ) =>
							move( at( item as Item ), -1 ),
					},
					{
						id: 'move-down',
						...inline( 'arrow-down' ),
						label: named( words.moveDown, words.moveDownNamed ),
						isEligible: ( item: Item ) =>
							at( item ) < rows.length - 1,
						callback: ( [ item ]: Item[] ) =>
							move( at( item as Item ), 1 ),
					},
				]
			: [];
		const actions = list.fixed
			? moves
			: [
					{
						id: 'edit',
						label: words.edit,
						callback: ( [ item ]: Item[] ) => {
							const place = at( item as Item );
							setEditing( {
								at: place,
								row: rows[ place ] as Row,
							} );
						},
					},
					...moves,
					{
						id: 'remove',
						label: words.remove,
						callback: ( [ item ]: Item[] ) => {
							const place = at( item as Item );
							change(
								removed( rows, place ),
								removed( keys, place )
							);
							setUndo( {
								row: rows[ place ] as Row,
								key: keys[ place ] as string,
								at: place,
							} );
							toAdd();
						},
					},
				];

		// Given the row the modal holds, so it is there only while the modal is.
		const done = (
			event: FormEvent< HTMLFormElement >,
			held: { at: number | null; row: Row }
		) => {
			event.preventDefault();
			const row = shown( held.row, list.columns );
			const { distinct } = list;
			if (
				undefined !== distinct &&
				clashes( rows, row, held.at, distinct.columns )
			) {
				setClash( distinct.message );
				return;
			}
			if ( undefined !== range && reversed( row, range ) ) {
				setClash( range.message );
				return;
			}
			setClash( null );
			if ( null === held.at ) {
				change(
					added( rows, row, list.max ),
					added( keys, key(), list.max )
				);
			} else {
				change( replaced( rows, held.at, row ), keys );
			}
			setEditing( null );
		};
		const full = rows.length >= list.max;
		const message = validity?.custom?.message;

		return createElement(
			'div',
			{
				className: 'cbuild-form__list',
				role: 'group',
				'aria-labelledby': `${ list.id }-label`,
				'aria-describedby':
					undefined !== message ? `${ list.id }-error` : undefined,
				// The summary's link moves focus here (summary.ts).
				tabIndex: -1,
			},
			createElement(
				'div',
				{
					className: 'cbuild-form__list-label',
					id: `${ list.id }-label`,
				},
				list.label
			),
			undefined !== list.description &&
				createElement(
					'p',
					{ className: 'cbuild-form__list-help' },
					list.description
				),
			createElement(
				DataViews< Item >,
				{
					view: shownView( list.narrow, view, narrow ),
					onChangeView: ( next: View ) =>
						setView( keptView( list.narrow, view, next, narrow ) ),
					fields: shaped as never,
					data: items,
					getItemId: ( item: Item ) => item[ KEY ],
					actions: actions as never,
					search: false,
					paginationInfo: {
						totalItems: rows.length,
						totalPages: 1,
					},
					defaultLayouts: { table: {} },
					empty: createElement( 'p', null, list.words.empty ),
				},
				createElement( DataViews.Layout )
			),
			undefined !== message &&
				createElement(
					'p',
					{
						className: 'cbuild-form__list-error',
						id: `${ list.id }-error`,
					},
					message
				),
			! list.fixed &&
				createElement(
					'div',
					{ className: 'cbuild-form__list-add' },
					createElement(
						Button,
						{
							ref: add,
							variant: 'secondary',
							disabled: full,
							accessibleWhenDisabled: true,
							'aria-describedby': full
								? `${ list.id }-full`
								: undefined,
							onClick: () =>
								setEditing( {
									at: null,
									row: blank( list.columns ),
								} ),
						},
						list.words.add
					),
					full &&
						createElement(
							'p',
							{ id: `${ list.id }-full` },
							list.words.full
						)
				),
			null !== editing &&
				createElement(
					Modal,
					{
						title:
							null === editing.at
								? list.words.add
								: list.words.edit,
						onRequestClose: () => {
							setClash( null );
							setEditing( null );
						},
					},
					createElement(
						'form',
						{
							className: 'cbuild-form__list-modal',
							onSubmit: ( event: FormEvent< HTMLFormElement > ) =>
								done( event, editing ),
						},
						createElement( DataForm< Row >, {
							data: editing.row,
							fields: columns as never,
							form,
							validity: backwards( editing.row ) as never,
							onChange: ( edits: Partial< Row > ) => {
								setClash( null );
								setEditing( {
									...editing,
									row: { ...editing.row, ...edits } as Row,
								} );
							},
						} ),
						null !== clash &&
							createElement(
								'p',
								{
									className: 'cbuild-form__list-clash',
									role: 'alert',
								},
								clash
							),
						createElement(
							'div',
							{ className: 'cbuild-form__list-buttons' },
							createElement(
								Button,
								{
									variant: 'tertiary',
									onClick: () => {
										setClash( null );
										setEditing( null );
									},
								},
								words.cancel
							),
							createElement(
								Button,
								{ variant: 'primary', type: 'submit' },
								words.done
							)
						)
					)
				),
			null !== undo &&
				createElement(
					'div',
					{ className: 'cbuild-form__snackbar' },
					createElement(
						Snackbar,
						{
							explicitDismiss: true,
							onRemove: () => setUndo( null ),
							actions: [
								{
									label: words.undo,
									onClick: () => {
										change(
											restored( rows, undo.row, undo.at ),
											restored( keys, undo.key, undo.at )
										);
										toAdd();
									},
								},
							],
						},
						words.removed
					)
				)
		);
	};
};
