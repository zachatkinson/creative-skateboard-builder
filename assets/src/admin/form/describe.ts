/**
 * The admin kit's reading of a form's description (docs/ADMIN-KIT.md). The server describes each field once
 * (src/Admin/Form): its id, the input name its value is posted under, its label, type, help, choices and limits. This
 * turns that description into what DataForm takes: its data, its fields, its form and the validity of the server's
 * refusals. Nothing here touches the page, so the whole of it is tested without one.
 *
 * The limits are hints. The server's check decides, and what it refused comes back as `errors`, each to its field
 * (M15's principles 1 to 3, D-553).
 */
import type {
	Field,
	Form,
	FormField,
	FormValidity,
} from '@wordpress/dataviews';
import { PlainDate } from './date';
import { holds } from './holds';
import { follows, offeredSelect } from './offered';
import type { Narrow, Titled } from './title-column';

/** A value as DataForm's data holds it. */
export type Value = string | number | boolean;

/** A form's data: each field's value, or a list's rows, by field id. */
export type Data = Record< string, Value | Row[] >;

/** A field, as src/Admin/Form/Field.php describes it. */
export type FieldDescription = {
	id: string;
	name: string;
	label: string;
	type: string;
	value: string;
	description?: string;
	control?: string;
	/** From 1.9.0 a choice may carry the values other fields must hold for it to be offered (#260, D-2173). */
	elements?: Array< {
		value: string;
		label: string;
		when?: Record< string, string[] >;
	} >;
	rules?: {
		required?: boolean;
		min?: number;
		max?: number;
		maxLength?: number;
		pattern?: string;
	};
	suffix?: string;
	placeholder?: string;
	readOnly?: boolean;
	source?: string;
	visibleWhen?: Record< string, string[] >;
	/** From D-609: the id of what the server drew, for a field shown as it was drawn (`control: 'drawn'`). */
	drawn?: string;
};

/** A row: each column's value, by column id. */
export type Row = Record< string, Value >;

/** A list, as Field::rows() describes it. */
export type ListDescription = FieldDescription & {
	type: 'rows';
	columns: FieldDescription[];
	rows: Array< Record< string, string > >;
	max: number;
	ordered: boolean;
	/** From D-608: a fixed set of rows, only moved. */
	fixed?: boolean;
	/** From #203: where a moved row now is, with `%1$s` the row, `%2$d` its place and `%3$d` how many, translated. */
	moved?: string;
	/** From D-608: the columns no two rows share, and what the modal says. */
	distinct?: { columns: string[]; message: string };
	words: { add: string; edit: string; empty: string; full: string };
	/** From D-640: the columns a row carries and posts, shown neither in the table nor the modal. */
	carried?: string[];
	/** From D-792: what a phone's width shows of the table, as Field::narrow() describes it. */
	narrow?: Narrow;
	/** From D-640: two columns shown as one range. */
	range?: RangeDescription;
	/** From D-1000: the table's title column at every width, as RowsTable::titled() says it (C-47). */
	titled?: Titled;
	/** From D-1000: the table's short headings, by column, as Field::headed() gives them. */
	headed?: Record< string, string >;
	/** From D-1000: the columns of figures, drawn at their cells' end. */
	figures?: string[];
	/** From D-1000: the columns whose web addresses are links named by their site. */
	linking?: string[];
	/** From D-1000: whether the table is drawn compact. */
	compact?: boolean;
};

/** Two columns of a list shown as one range, as Field::range() describes it (D-640). */
export type RangeDescription = {
	id: string;
	label: string;
	from: string;
	to: string;
	message: string;
	words: { both: string; from: string; to: string };
	separator: string;
};

/** The kit's own words for a list, translated by src/Admin/Form/Mount.php. */
export type KitWords = {
	/** From D-801: the words that name each row's menu, with `%s` for the row's first cell. */
	actions: string;
	edit: string;
	remove: string;
	moveUp: string;
	moveDown: string;
	/** From S9-7: a fixed set's arrow, with `%s` for its row's first cell. */
	moveUpNamed: string;
	moveDownNamed: string;
	/** From #400: the heading of a fixed set's column of arrows (D-4080). */
	moves: string;
	removed: string;
	undo: string;
	cancel: string;
	done: string;
};

/** A card, as src/Admin/Form/Card.php describes it. */
type CardDescription = {
	id: string;
	label: string;
	fields: string[];
	open: boolean;
	summary?: string;
	/** From D-1063: false for a card always open, with no toggle. */
	collapsible?: false;
	/** From D-609: a sentence under the card's heading. */
	description?: string;
	/** From D-1066: pairs of its fields drawn side by side, each where the first of it stands. */
	pairs?: [ string, string ][];
};

/** A form, as src/Admin/Form/Form.php describes it. */
export type Description = {
	id: string;
	fields: FieldDescription[];
	cards: CardDescription[];
	errors: Record< string, string >;
	/** Whether the kit warns before the page is left with a change; false where the page warns itself. */
	leave?: boolean;
	/** The kit's own words, where the form has a list. */
	kit?: KitWords;
};

/** What draws a list in DataForm: the control its field is given. */
export type ListEdit = (
	list: ListDescription,
	words: KitWords
) => Field< Data >[ 'Edit' ];

/** What draws a field shown as the server drew it (drawn.ts, D-609). */
export type DrawnEdit = ( field: FieldDescription ) => Field< Data >[ 'Edit' ];

/** The field types whose min and max DataForm applies: a text field's are left to the server. */
const NUMERIC = new Set( [ 'integer', 'number' ] );

/**
 * A value as its field's type takes it: a boolean as checked, a number as a number. An integer or number that is no
 * number stays as it was typed, so the server sees what was typed and names it.
 *
 * @param field The field.
 */
function valueOf( field: FieldDescription ): Value {
	return typed( field, field.value );
}

/**
 * A value the server wrote, as a field's type takes it.
 *
 * @param field The field, or a list's column.
 * @param raw   The value, as the input holds it.
 */
export function typed( field: FieldDescription, raw: string ): Value {
	if ( 'boolean' === field.type ) {
		return '' !== raw && '0' !== raw;
	}
	if ( NUMERIC.has( field.type ) && '' !== raw.trim() ) {
		const number = Number( raw );
		return Number.isFinite( number ) ? number : raw;
	}
	return raw;
}

/**
 * The form's data.
 *
 * @param description The form's description.
 */
export function dataOf( description: Description ): Data {
	return Object.fromEntries(
		description.fields.map( ( field ) => [
			field.id,
			isList( field ) ? rowsOf( field ) : valueOf( field ),
		] )
	);
}

/**
 * Whether a field is a list.
 *
 * @param field A field.
 */
export function isList( field: FieldDescription ): field is ListDescription {
	return 'rows' === field.type;
}

/**
 * A list's rows, each value as its column's type takes it.
 *
 * @param list The list.
 */
export function rowsOf( list: ListDescription ): Row[] {
	return list.rows.map( ( row ) =>
		Object.fromEntries(
			list.columns.map( ( column ) => [
				column.id,
				typed( column, row[ column.id ] ?? '' ),
			] )
		)
	);
}

/**
 * The limits DataForm applies to a field of its type. A number's least and most are left to the server, as a text
 * field's are: DataForm's number control brings a number past them within them as it is left, and the save then said
 * nothing of it (the pre-audit walkthrough's defect 11, D-3296). Sent as typed, the server refuses it on its field
 * with its own words, as the form with no script has it; the field's help gives the range.
 *
 * @param field The field.
 */
function rulesOf( field: FieldDescription ): Field< Data >[ 'isValid' ] {
	const rules: Record< string, unknown > = { ...field.rules };
	delete rules.min;
	delete rules.max;
	return Object.keys( rules ).length > 0
		? ( rules as Field< Data >[ 'isValid' ] )
		: undefined;
}

/**
 * The function DataForm asks whether to show a field: while each field it depends on holds one of its values, as a
 * trick's switch shows with the 3D view and the Trick buttons both (D-1904).
 *
 * @param field The field.
 */
function visibility(
	field: FieldDescription
): ( ( item: Data ) => boolean ) | undefined {
	const when = field.visibleWhen;
	if ( 0 === Object.keys( when ?? {} ).length ) {
		return undefined;
	}
	return ( item: Data ) => holds( when, item );
}

/**
 * DataForm's fields, for a form's data or, where a list's columns are described, for one of its rows.
 *
 * @param  description The form's description.
 * @param  listEdit    What draws a list, where the form has one.
 * @param  drawnEdit   What shows a part of the server's form as it was drawn, where the form has one (D-609).
 * @throws {Error} A field shown as drawn, with nothing given to show it.
 */
export function fieldsOf< Item extends Data = Data >(
	description: Description,
	listEdit?: ListEdit,
	drawnEdit?: DrawnEdit
): Field< Item >[] {
	return description.fields.map( ( field ) => {
		if ( isList( field ) ) {
			return listField< Item >( field, description, listEdit );
		}
		if ( 'drawn' === field.control ) {
			return drawnField< Item >( field, description, drawnEdit );
		}
		return plainField< Item >( field );
	} );
}

/**
 * A field shown as the server drew it (D-609).
 *
 * @param  field       The field.
 * @param  description The form's description.
 * @param  drawnEdit   What shows it.
 * @throws {Error} Nothing given to show it.
 */
function drawnField< Item extends Data >(
	field: FieldDescription,
	description: Description,
	drawnEdit: DrawnEdit | undefined
): Field< Item > {
	if ( undefined === drawnEdit ) {
		throw new Error(
			`The form ${ description.id } shows ${ field.id } as the server drew it, and nothing to show it with.`
		);
	}
	return {
		id: field.id,
		label: field.label,
		type: 'text',
		Edit: drawnEdit( field ),
	} as Field< Item >;
}

/**
 * The control DataForm draws a field with: its configured control where it has a unit after it, the control the
 * server names, a checkbox for a boolean, or the browser's own date field; none for DataForm's own.
 *
 * @param field The field.
 */
function editOf( field: FieldDescription ): unknown {
	const control =
		field.control ?? ( 'boolean' === field.type ? 'checkbox' : undefined );
	if ( undefined !== field.suffix ) {
		// A control with its unit after it is DataForm's configured control (dataform-controls/index.mjs).
		return { control: control ?? field.type, suffix: field.suffix };
	}
	// A select whose choices follow the form is the kit's own (#260, D-2173).
	if ( follows( field ) ) {
		return offeredSelect( field.elements! );
	}
	if ( undefined !== control ) {
		return control;
	}
	// One day, in the browser's own field: DataForm's own is a range's calendar, always open (D-793).
	return 'date' === field.type ? PlainDate : undefined;
}

/**
 * A field DataForm draws itself: its control, help, choices, placeholder, limits and when it shows.
 *
 * @param field The field.
 */
function plainField< Item extends Data >(
	field: FieldDescription
): Field< Item > {
	const made: Record< string, unknown > = {
		id: field.id,
		label: field.label,
		type: field.type,
	};
	const help = field.readOnly ? field.source : field.description;
	const optional: Record< string, unknown > = {
		description: help,
		Edit: editOf( field ),
		elements: field.elements,
		placeholder: field.placeholder,
		isValid: rulesOf( field ),
		isVisible: visibility( field ),
	};
	for ( const [ key, value ] of Object.entries( optional ) ) {
		if ( undefined !== value ) {
			made[ key ] = value;
		}
	}
	if ( field.readOnly && undefined === field.source ) {
		// A line the server only says (`Field::says()`), with nowhere it comes from: DataForm's own readOnly draws its
		// words in full under its label, where a turned-off one-line input cut them off (the walkthrough's D-10, D-2822).
		made.readOnly = true;
	} else if ( field.readOnly ) {
		// DataForm's own readOnly draws the value alone in the regular layout, with no description
		// (dataform-layouts/regular/index.mjs:67), so where the value comes from would be lost. The control is drawn
		// turned off instead, with it as its description (D-620).
		made.isDisabled = true;
	}
	return made as Field< Item >;
}

/**
 * A list's field: its own control, which draws the table, the Add button and the modal.
 *
 * @param  list        The list.
 * @param  description The form's description, with the kit's words.
 * @param  listEdit    What draws a list.
 * @throws {Error} A list with nothing given to draw it, or no words to draw it with.
 */
function listField< Item extends Data >(
	list: ListDescription,
	description: Description,
	listEdit: ListEdit | undefined
): Field< Item > {
	if ( undefined === listEdit || undefined === description.kit ) {
		throw new Error(
			`The form ${ description.id } has the list ${ list.id }, and nothing to draw it with.`
		);
	}
	const made: Record< string, unknown > = {
		id: list.id,
		label: list.label,
		Edit: listEdit( list, description.kit ),
	};
	if ( undefined !== list.description ) {
		made.description = list.description;
	}
	// From D-609: a list shown by another field, as the width guide's rows are while the shop's own are chosen.
	const shown = visibility( list );
	if ( undefined !== shown ) {
		made.isVisible = shown;
	}
	return made as Field< Item >;
}

/**
 * DataForm's form: a card per card, or the fields in order where there are none.
 *
 * @param description The form's description.
 */
export function formOf( description: Description ): Form {
	if ( 0 === description.cards.length ) {
		return {
			layout: { type: 'regular' },
			fields: description.fields.map( ( field ) => field.id ),
		};
	}
	return {
		layout: { type: 'regular' },
		fields: description.cards.map( ( card ) => ( {
			id: card.id,
			label: card.label,
			...( card.description ? { description: card.description } : {} ),
			layout: {
				type: 'card' as const,
				isOpened: card.open,
				...( card.summary ? { summary: card.summary } : {} ),
				...( false === card.collapsible
					? { isCollapsible: false }
					: {} ),
			},
			children: paired( card ),
		} ) ),
	};
}

/**
 * The id of the row a paired field is drawn in, from its pair (D-1066).
 *
 * @param pair The pair.
 */
function rowOf( pair: [ string, string ] ): string {
	return `${ pair[ 0 ] }_and_${ pair[ 1 ] }`;
}

/**
 * A card's children: its fields in order, each pair as one of DataForm's rows where the first of it stands, the two
 * side by side (the admin styling research's Should 6, D-1066).
 *
 * @param card The card.
 */
function paired( card: CardDescription ): Array< string | FormField > {
	const children: Array< string | FormField > = [];
	for ( const id of card.fields ) {
		const pair = card.pairs?.find( ( one ) => one.includes( id ) );
		if ( undefined === pair ) {
			children.push( id );
		} else if ( id === pair[ 0 ] ) {
			children.push( {
				id: rowOf( pair ),
				layout: { type: 'row', alignment: 'start' },
				children: [ ...pair ],
			} );
		}
	}
	return children;
}

/**
 * A control held invalid with the server's or the modal's message, as DataForm reads it: the refusals of a save, a
 * range and a row kept apart each make it (the 1.14.0 audit's ADM-608).
 *
 * @param message Why.
 */
export function refusal( message: string ) {
	return { custom: { type: 'invalid' as const, message } };
}

/**
 * The card a field is drawn in, if any: the kit's validity and its reach each find it (the 1.14.0 audit's ADM-614).
 *
 * @param description The form's description.
 * @param id          The field's id.
 */
export function cardOf( description: Description, id: string ) {
	return description.cards.find( ( one ) => one.fields.includes( id ) );
}

/**
 * The validity of the server's refusals: each refused field's message, until the field is edited. A message kept past
 * an edit would hold a corrected field invalid, and the form could not be sent again. DataForm reads a field in a card
 * under the card, as `validity[card].children[field]`, and one outside any card by its own id.
 *
 * @param description The form's description, with the server's messages by field id.
 * @param edited      The fields edited since the page loaded.
 */
export function validityOf(
	description: Description,
	edited: ReadonlySet< string >
): FormValidity {
	const kept = Object.entries( description.errors ).filter(
		( [ id ] ) => ! edited.has( id )
	);
	if ( 0 === kept.length ) {
		return undefined;
	}
	const validity: Record< string, unknown > = {};
	for ( const [ id, message ] of kept ) {
		const refused = refusal( message );
		const card = cardOf( description, id );
		if ( undefined === card ) {
			validity[ id ] = refused;
			continue;
		}
		const held = ( validity[ card.id ] ?? { children: {} } ) as {
			children: Record< string, unknown >;
		};
		// A paired field is read under its row, inside the card (D-1066).
		const pair = card.pairs?.find( ( one ) => one.includes( id ) );
		if ( undefined === pair ) {
			held.children[ id ] = refused;
		} else {
			const row = ( held.children[ rowOf( pair ) ] ?? {
				children: {},
			} ) as { children: Record< string, unknown > };
			row.children[ id ] = refused;
			held.children[ rowOf( pair ) ] = row;
		}
		validity[ card.id ] = held;
	}
	return validity as FormValidity;
}
