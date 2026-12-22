/**
 * Draws the admin kit's list (docs/ADMIN-KIT.md), a field of rows, in DataForm as a DataViews table, with an Add button,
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
 * - **A fixed set** (D-608) is only moved: each row has its own arrows, Move up and Move down, and no menu, and the
 *   list has no Add (list-moves.ts, D-1063, D-4080).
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
import { Button, Snackbar } from '@wordpress/components';
import { DataViews, type View } from '@wordpress/dataviews';
import {
	createElement,
	useRef,
	useState,
	type FormEvent,
} from '@wordpress/element';
import type {
	Data,
	FieldDescription,
	KitWords,
	ListDescription,
	ListEdit,
	Row,
} from './describe';
import { afterFrames } from './frames';
import {
	KEY,
	rowActions,
	rowArrows,
	type Acts,
	type Item,
} from './list-actions';
import { movesColumn, withMoves } from './list-moves';
import { columnsOf, shapedOf, type Column } from './list-columns';
import { checked, listModal, type Editing } from './list-modal';
import { laidOut, listView } from './list-layout';
import {
	added,
	cell,
	emptyOf,
	moved,
	placed,
	removed,
	replaced,
	restored,
	type Speak,
} from './rows';
import { keptView, shownView, useNarrow } from './phone-view';

/** What DataForm gives a field's control. */
type EditProps = {
	data: Data;
	onChange: ( edits: Partial< Data > ) => void;
	validity?: { custom?: { message?: string } };
};

/** A row removed, which Undo puts back where it was. */
type Removed = { row: Row; key: string; at: number };

/**
 * A blank row: each column's empty value.
 *
 * @param columns The list's columns.
 */
function blank( columns: FieldDescription[] ): Row {
	return Object.fromEntries(
		columns.map( ( column ) => [ column.id, emptyOf( column ) ] )
	);
}

/**
 * Say a move to a screen reader, as the Build tab's Slots say theirs: the row, named by what its first column shows,
 * and its new place, in the list's own words (Field::ordered(), #203).
 *
 * @param list  The list.
 * @param rows  The rows before the move.
 * @param place The row's place before it.
 * @param by    One up (-1) or down (1).
 */
function sayMove(
	list: ListDescription,
	rows: Row[],
	place: number,
	by: -1 | 1
): void {
	const speak = ( window as { wp?: { a11y?: { speak?: Speak } } } ).wp?.a11y
		?.speak;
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
}

/**
 * The list's label, and its help where it has some.
 *
 * @param list The list.
 */
function labelled( list: ListDescription ) {
	return [
		createElement(
			'div',
			{ className: 'cbuild-form__list-label', id: `${ list.id }-label` },
			list.label
		),
		undefined !== list.description &&
			createElement(
				'p',
				{ className: 'cbuild-form__list-help' },
				list.description
			),
	];
}

/**
 * What the server refused of the list, under its table.
 *
 * @param list    The list.
 * @param message Why.
 */
function erred( list: ListDescription, message: string ) {
	return createElement(
		'p',
		{ className: 'cbuild-form__list-error', id: `${ list.id }-error` },
		message
	);
}

/**
 * The Add button, held when the list is full and saying why.
 *
 * @param list The list.
 * @param full Whether it is full.
 * @param add  The button's ref, for focus after a removal.
 * @param open Open a blank row in the modal.
 */
function adding(
	list: ListDescription,
	full: boolean,
	add: ReturnType< typeof useRef< HTMLButtonElement > >,
	open: () => void
) {
	return createElement(
		'div',
		{ className: 'cbuild-form__list-add' },
		createElement(
			Button,
			{
				ref: add,
				variant: 'secondary',
				disabled: full,
				accessibleWhenDisabled: true,
				'aria-describedby': full ? `${ list.id }-full` : undefined,
				onClick: open,
			},
			list.words.add
		),
		full &&
			createElement( 'p', { id: `${ list.id }-full` }, list.words.full )
	);
}

/**
 * The snackbar a removal speaks in, with Undo: it stays until it is closed or the list changes again, since a list
 * waits for its Save (WCAG 2.2.1).
 *
 * @param words  The kit's own words.
 * @param closed It was closed.
 * @param undone Undo was pressed.
 */
function undoing( words: KitWords, closed: () => void, undone: () => void ) {
	return createElement(
		'div',
		{ className: 'cbuild-form__snackbar' },
		createElement(
			Snackbar,
			{
				explicitDismiss: true,
				onRemove: closed,
				actions: [ { label: words.undo, onClick: undone } ],
			},
			words.removed
		)
	);
}

/**
 * The list's rows as DataViews' table, at a phone's width with the columns the list names for it (D-792): an edited
 * list's moves in each row's menu, a fixed set's arrows in a column of their own (list-moves.ts, #400, D-4080).
 *
 * @param list         The list.
 * @param words        The kit's own words.
 * @param shaped       Its columns as the table shows them.
 * @param items        The rows, each with its key.
 * @param acts         What the rows' actions do.
 * @param shown        The view, and what keeps a change to it.
 * @param shown.view   The view.
 * @param shown.narrow Whether the screen is a phone's width.
 * @param shown.set    Keep a view.
 */
function table(
	list: ListDescription,
	words: KitWords,
	shaped: Column[],
	items: Item[],
	acts: Acts,
	shown: { view: View; narrow: boolean; set: ( view: View ) => void }
) {
	const { view, narrow, set } = shown;
	const viewed = shownView( list.narrow, view, narrow );
	return createElement(
		DataViews< Item >,
		{
			view: list.fixed ? withMoves( viewed ) : viewed,
			onChangeView: ( next: View ) =>
				set( keptView( list.narrow, view, next, narrow ) ),
			fields: ( list.fixed
				? [
						...shaped,
						movesColumn(
							words.moves,
							rowArrows( list, words, acts )
						),
					]
				: shaped ) as never,
			data: items,
			getItemId: ( item: Item ) => item[ KEY ],
			actions: rowActions( list, words, acts ) as never,
			search: false,
			paginationInfo: { totalItems: items.length, totalPages: 1 },
			defaultLayouts: { table: {} },
			empty: createElement( 'p', null, list.words.empty ),
		},
		createElement( DataViews.Layout )
	);
}

/**
 * The list's state: its rows from DataForm's data and their keys, the view, the row the modal holds, why Done refused
 * it, the row removed, and the Add button; with what changes the rows, which posts them through DataForm's `onChange`.
 *
 * @param list     The list.
 * @param key      A new row's key.
 * @param data     DataForm's data.
 * @param onChange DataForm's `onChange`.
 */
function useList(
	list: ListDescription,
	key: () => string,
	data: Data,
	onChange: EditProps[ 'onChange' ]
) {
	const rows = ( data[ list.id ] ?? [] ) as Row[];
	const [ keys, setKeys ] = useState< string[] >( () => rows.map( key ) );
	const [ view, setView ] = useState< View >( () => listView( list ) );
	// At a phone's width, the columns the list names for it; a row's Edit shows the rest (D-792).
	const narrow = useNarrow();
	const [ editing, setEditing ] = useState< Editing | null >( null );
	const [ clash, setClash ] = useState< string | null >( null );
	const [ undo, setUndo ] = useState< Removed | null >( null );
	const add = useRef< HTMLButtonElement >( null );
	return {
		rows,
		keys,
		view,
		setView,
		narrow,
		editing,
		setEditing,
		clash,
		setClash,
		undo,
		setUndo,
		add,
		// Two frames on, once the row's menu has closed and handed focus back to its button, which a removal takes away.
		toAdd: () => afterFrames( 2, () => add.current?.focus() ),
		change: ( next: Row[], nextKeys: string[] ) => {
			setKeys( nextKeys );
			setUndo( null );
			onChange( { [ list.id ]: next } );
		},
	};
}

/** The list's state, as useList() gives it. */
type Listed = ReturnType< typeof useList >;

/**
 * What the rows' actions do: a move said to a screen reader, Edit opening the row in the modal, and Remove with its
 * Undo, focus going to Add.
 *
 * @param list  The list.
 * @param state The list's state.
 */
function actsOf( list: ListDescription, state: Listed ): Acts {
	const { rows, keys, change } = state;
	return {
		at: ( item: Item ) => keys.indexOf( item[ KEY ] ),
		count: rows.length,
		move: ( place, by ) => {
			change( moved( rows, place, by ), moved( keys, place, by ) );
			sayMove( list, rows, place, by );
		},
		edit: ( place ) =>
			state.setEditing( { at: place, row: rows[ place ] as Row } ),
		remove: ( place ) => {
			change( removed( rows, place ), removed( keys, place ) );
			state.setUndo( {
				row: rows[ place ] as Row,
				key: keys[ place ] as string,
				at: place,
			} );
			state.toAdd();
		},
	};
}

/**
 * Done: the row kept, added or put in its place, and the modal closed; or the modal kept open, saying why it refused
 * the row.
 *
 * @param list  The list.
 * @param state The list's state.
 * @param key   A new row's key.
 * @param event The modal form's submit.
 * @param held  The row the modal holds.
 */
function done(
	list: ListDescription,
	state: Listed,
	key: () => string,
	event: FormEvent< HTMLFormElement >,
	held: Editing
): void {
	const { rows, keys, change } = state;
	event.preventDefault();
	const kept = checked( list, rows, held );
	if ( 'refused' in kept ) {
		state.setClash( kept.refused );
		return;
	}
	state.setClash( null );
	if ( null === held.at ) {
		change(
			added( rows, kept.row, list.max ),
			added( keys, key(), list.max )
		);
	} else {
		change( replaced( rows, held.at, kept.row ), keys );
	}
	state.setEditing( null );
}

/**
 * The modal, while it holds a row.
 *
 * @param list  The list.
 * @param words The kit's own words.
 * @param drawn The modal's columns, and its form.
 * @param state The list's state.
 * @param key   A new row's key.
 */
function modalOf(
	list: ListDescription,
	words: KitWords,
	drawn: Parameters< typeof listModal >[ 2 ],
	state: Listed,
	key: () => string
) {
	const { editing, setClash, setEditing } = state;
	if ( null === editing ) {
		return null;
	}
	return listModal( list, words, drawn, editing, state.clash, {
		edited: ( edits ) => {
			setClash( null );
			setEditing( {
				...editing,
				row: { ...editing.row, ...edits } as Row,
			} );
		},
		// Given the row the modal holds, so it is there only while the modal is.
		done: ( event ) => done( list, state, key, event, editing ),
		cancelled: () => {
			setClash( null );
			setEditing( null );
		},
	} );
}

/**
 * The list's control, once its columns are known.
 *
 * @param list  The list.
 * @param words The kit's own words.
 * @param drawn Its columns, as the table and the modal take them, and the modal's form.
 * @param key   A new row's key.
 */
function control(
	list: ListDescription,
	words: KitWords,
	drawn: Parameters< typeof listModal >[ 2 ] & { shaped: Column[] },
	key: () => string
) {
	return function ListControl( { data, onChange, validity }: EditProps ) {
		const state = useList( list, key, data, onChange );
		const { rows, keys, undo } = state;
		const items: Item[] = rows.map( ( row, place ) => ( {
			...row,
			[ KEY ]: keys[ place ] ?? `${ list.id }-row-${ place }`,
		} ) );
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
			...labelled( list ),
			table( list, words, drawn.shaped, items, actsOf( list, state ), {
				view: state.view,
				narrow: state.narrow,
				set: state.setView,
			} ),
			undefined !== message && erred( list, message ),
			! list.fixed &&
				adding( list, rows.length >= list.max, state.add, () =>
					state.setEditing( { at: null, row: blank( list.columns ) } )
				),
			modalOf( list, words, drawn, state, key ),
			null !== undo &&
				undoing(
					words,
					() => state.setUndo( null ),
					() => {
						state.change(
							restored( rows, undo.row, undo.at ),
							restored( keys, undo.key, undo.at )
						);
						state.toAdd();
					}
				)
		);
	};
}

/**
 * Draws a list: the control its field is given in DataForm.
 *
 * @param list  The list.
 * @param words The kit's own words.
 */
export const listEdit: ListEdit = ( list, words ) => {
	const columns = columnsOf( list );
	const form = {
		layout: { type: 'regular' as const },
		fields: laidOut( list ).modal,
	};
	let made = 0;
	return control(
		list,
		words,
		{ columns, form, shaped: shapedOf( list, columns ) },
		() => `${ list.id }-${ made++ }`
	);
};
