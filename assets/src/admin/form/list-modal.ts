/**
 * Draws the modal that holds DataForm for one row of a list, as it is added or edited, in a small form of its own, so
 * the browser checks a required column there and Enter is Done (D-608, D-640).
 */
import { Button, Modal } from '@wordpress/components';
import { DataForm, type Form } from '@wordpress/dataviews';
import { createElement, type FormEvent } from '@wordpress/element';
import type { KitWords, ListDescription, Row } from './describe';
import { backwards, type Column } from './list-columns';
import { reversed } from './list-range';
import { clashes, shown } from './rows';

/** The row the modal holds, and its place: none for a row being added. */
export type Editing = { at: number | null; row: Row };

/** What the modal tells the list. */
export interface Told {
	/** The row's values changed. */
	edited: ( edits: Partial< Row > ) => void;
	/** Done was pressed: the form's submit. */
	done: ( event: FormEvent< HTMLFormElement > ) => void;
	/** The modal is closed without its row. */
	cancelled: () => void;
}

/**
 * The row Done keeps, as the modal shows it, or why Done refuses it: a row whose kept-apart columns are another
 * row's, or a range that runs backwards (D-608, D-640).
 *
 * @param list    The list.
 * @param rows    The list's rows.
 * @param editing The row the modal holds.
 */
export function checked(
	list: ListDescription,
	rows: Row[],
	editing: Editing
): { row: Row } | { refused: string } {
	const row = shown( editing.row, list.columns );
	const { distinct, range } = list;
	if (
		undefined !== distinct &&
		clashes( rows, row, editing.at, distinct.columns )
	) {
		return { refused: distinct.message };
	}
	if ( undefined !== range && reversed( row, range ) ) {
		return { refused: range.message };
	}
	return { row };
}

/**
 * The modal's buttons: Cancel, and Done, which submits its form.
 *
 * @param words The kit's own words.
 * @param told  Whom Cancel tells.
 */
function buttons( words: KitWords, told: Told ) {
	return createElement(
		'div',
		{ className: 'cbuild-form__list-buttons' },
		createElement(
			Button,
			{ variant: 'tertiary', onClick: told.cancelled },
			words.cancel
		),
		createElement(
			Button,
			{ variant: 'primary', type: 'submit' },
			words.done
		)
	);
}

/**
 * The modal for a row.
 *
 * @param list          The list.
 * @param words         The kit's own words.
 * @param drawn         The modal's columns, and its form.
 * @param drawn.columns
 * @param drawn.form
 * @param editing       The row it holds.
 * @param clash         Why Done refused the row, while it says.
 * @param told          Whom it tells.
 */
export function listModal(
	list: ListDescription,
	words: KitWords,
	drawn: { columns: Column[]; form: Form },
	editing: Editing,
	clash: string | null,
	told: Told
) {
	return createElement(
		Modal,
		{
			title: null === editing.at ? list.words.add : list.words.edit,
			onRequestClose: told.cancelled,
		},
		createElement(
			'form',
			{ className: 'cbuild-form__list-modal', onSubmit: told.done },
			createElement( DataForm< Row >, {
				data: editing.row,
				fields: drawn.columns as never,
				form: drawn.form,
				validity: backwards( list, editing.row ) as never,
				onChange: told.edited,
			} ),
			null !== clash &&
				createElement(
					'p',
					{ className: 'cbuild-form__list-clash', role: 'alert' },
					clash
				),
			buttons( words, told )
		)
	);
}
