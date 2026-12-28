/**
 * A list's state and what changes it: its rows and their keys, the view, the modal's row and why Done refused it, the
 * row removed for Undo, and a move said to a screen reader. `list.ts` draws the list; this holds its state (the 1.14.0
 * audit's ADM-612).
 */
import type { View } from '@wordpress/dataviews';
import { useRef, useState, type FormEvent } from '@wordpress/element';
import type {
	Data,
	FieldDescription,
	KitWords,
	ListDescription,
	Row,
} from './describe';
import { afterFrames } from './frames';
import { KEY, type Acts, type Item } from './list-actions';
import { checked, listModal, type Editing } from './list-modal';
import { listView } from './list-layout';
import {
	added,
	cell,
	moved,
	placed,
	removed,
	replaced,
	type Speak,
} from './rows';
import { useNarrow } from './phone-view';
import type { EditProps } from './list';

/** A row removed, which Undo puts back where it was. */
type Removed = { row: Row; key: string; at: number };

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
 * The list's state: its rows from DataForm's data and their keys, the view, the row the modal holds, why Done refused
 * it, the row removed, and the Add button; with what changes the rows, which posts them through DataForm's `onChange`.
 *
 * @param list     The list.
 * @param key      A new row's key.
 * @param data     DataForm's data.
 * @param onChange DataForm's `onChange`.
 */
export function useList(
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
export type Listed = ReturnType< typeof useList >;

/**
 * What the rows' actions do: a move said to a screen reader, Edit opening the row in the modal, and Remove with its
 * Undo, focus going to Add.
 *
 * @param list  The list.
 * @param state The list's state.
 */
export function actsOf( list: ListDescription, state: Listed ): Acts {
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
export function modalOf(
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
