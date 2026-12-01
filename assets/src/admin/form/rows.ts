/**
 * The admin kit's lists (docs/ADMIN-KIT.md, src/Admin/Form/Field.php's `rows()`): rows of columns, which the table
 * adds to, edits, removes from and reorders. Here are the rows as DataForm's data holds them, each move as a new list,
 * and what the form posts for them. Nothing here draws.
 *
 * The server's own controls for a list are its form with no script. While the kit is mounted they are turned off,
 * since a list's rows can't be written into a fixed set of controls once one is added or removed, and the kit posts
 * hidden inputs for the rows as they stand: the list's name, the row's place, the column's name, as
 * `cbuild[guide][0][size]`. The server reads the same names either way.
 */
import type { FormField, View } from '@wordpress/dataviews';
import type {
	FieldDescription,
	ListDescription,
	RangeDescription,
	Row,
	Value,
} from './describe';

export {
	isList,
	rowsOf,
	type KitWords,
	type ListDescription,
	type RangeDescription,
	type Row,
} from './describe';

/** What marks the inputs the kit posts, and the server's controls it turned off. */
const POSTED = 'cbuildPosted';
const OFF = 'cbuildOff';

/**
 * Says a sentence to a screen reader, as wp.a11y.speak does.
 */
export type Speak = ( sentence: string ) => unknown;

/**
 * Where a moved row now is, in the server's words: `%1$s` the row, `%2$d` its place from 1 and `%3$d` how many rows
 * there are. The Build tab's Slots (templates/admin/build-tab.php) and each ordered list (Field::ordered(), #203) say
 * it so. The words are put in as they are: a row named "$&" stays "$&".
 *
 * @param sentence The server's words.
 * @param row      What names the row.
 * @param place    Its place, from 1.
 * @param count    How many rows there are.
 */
export function placed(
	sentence: string,
	row: string,
	place: number,
	count: number
): string {
	const parts: Record< string, string > = {
		'1$s': row,
		'2$d': String( place ),
		'3$d': String( count ),
	};
	return sentence.replace(
		/%(1\$s|2\$d|3\$d)/g,
		( _, which: string ) => parts[ which ] as string
	);
}

/**
 * The words a row's column shows: a choice's label, or the value as it is where no choice names it.
 *
 * @param row    The row.
 * @param column The column.
 */
export function cell( row: Row, column: FieldDescription ): string {
	const value = String( row[ column.id ] ?? '' );
	return (
		column.elements?.find( ( one ) => one.value === value )?.label ?? value
	);
}

/**
 * The rows with one moved a place up (-1) or down (1); as they were where it is already at that end.
 *
 * @param rows The rows.
 * @param at   The row's place.
 * @param by   -1 or 1.
 */
export function moved< T >( rows: readonly T[], at: number, by: -1 | 1 ): T[] {
	const to = at + by;
	if ( to < 0 || to >= rows.length ) {
		return [ ...rows ];
	}
	const next = [ ...rows ];
	[ next[ at ], next[ to ] ] = [ next[ to ] as T, next[ at ] as T ];
	return next;
}

/**
 * The rows without one.
 *
 * @param rows The rows.
 * @param at   The row's place.
 */
export function removed< T >( rows: readonly T[], at: number ): T[] {
	return rows.filter( ( _, place ) => place !== at );
}

/**
 * The rows with a removed one back in the place it left, or at the end where the list is shorter now.
 *
 * @param rows The rows.
 * @param row  The row.
 * @param at   The place it left.
 */
export function restored< T >( rows: readonly T[], row: T, at: number ): T[] {
	const next = [ ...rows ];
	next.splice( Math.min( at, next.length ), 0, row );
	return next;
}

/**
 * The rows with one more at the end, unless the list holds its most.
 *
 * @param rows The rows.
 * @param row  The row.
 * @param max  The most the list holds.
 */
export function added< T >( rows: readonly T[], row: T, max: number ): T[] {
	return rows.length >= max ? [ ...rows ] : [ ...rows, row ];
}

/**
 * The rows with one edited.
 *
 * @param rows The rows.
 * @param at   The row's place.
 * @param row  The row as edited.
 */
export function replaced< T >( rows: readonly T[], at: number, row: T ): T[] {
	return rows.map( ( one, place ) => ( place === at ? row : one ) );
}

/**
 * A row as it is kept: a column shown by another while that holds one of its values, and emptied once it does not, so
 * a row never posts what the modal hid (D-608).
 *
 * @param row     The row.
 * @param columns The list's columns.
 */
export function shown( row: Row, columns: readonly FieldDescription[] ): Row {
	const kept: Row = { ...row };
	for ( const column of columns ) {
		const when = Object.entries( column.visibleWhen ?? {} )[ 0 ];
		if (
			undefined !== when &&
			! when[ 1 ].includes( String( row[ when[ 0 ] ] ) )
		) {
			kept[ column.id ] = 'boolean' === column.type ? false : '';
		}
	}
	return kept;
}

/**
 * Whether a row's values in the columns that keep rows apart are another row's (D-608).
 *
 * @param rows    The list's rows.
 * @param row     The row being added or edited.
 * @param at      Its place, or null for a row being added.
 * @param columns The columns that keep rows apart; none keep none apart.
 */
export function clashes(
	rows: readonly Row[],
	row: Row,
	at: number | null,
	columns: readonly string[]
): boolean {
	return (
		columns.length > 0 &&
		rows.some(
			( other, place ) =>
				place !== at &&
				columns.every( ( column ) => other[ column ] === row[ column ] )
		)
	);
}

/** A range's escapes, for the separator inside a pattern. */
const SPECIAL = /[.*+?^${}()|[\]\\]/g;

/**
 * A plain number a column holds: a decimal in the shop's separator, a fraction such as 7/8, or a mixed number such as
 * 8 1/4 or 8-1/4. Anything else, a unit's mark among them, is null, and left to the server, which reads more (D-640).
 *
 * @param value     The column's value.
 * @param separator The decimal separator it is typed with.
 */
export function measured(
	value: Value | undefined,
	separator: string
): number | null {
	if ( 'string' !== typeof value ) {
		return null;
	}
	const text = value.trim();
	const sep = separator.replace( SPECIAL, '\\$&' );
	const decimal = new RegExp( `^(\\d+)(?:${ sep }(\\d+))?$` ).exec( text );
	if ( null !== decimal ) {
		// Stryker disable next-line StringLiteral: a number with nothing after its point, such as 8., reads as 8.0 does.
		return Number( `${ decimal[ 1 ] }.${ decimal[ 2 ] ?? '0' }` );
	}
	const fraction = /^(?:(\d+)[ -])?(\d+)\/(\d+)$/.exec( text );
	if ( null === fraction || 0 === Number( fraction[ 3 ] ) ) {
		return null;
	}
	return (
		Number( fraction[ 1 ] ?? 0 ) +
		Number( fraction[ 2 ] ) / Number( fraction[ 3 ] )
	);
}

/**
 * Whether a row's range runs backwards: its first end over its second, both read (D-640).
 *
 * @param row   The row.
 * @param range The range.
 */
export function reversed( row: Row, range: RangeDescription ): boolean {
	const from = measured( row[ range.from ], range.separator );
	const to = measured( row[ range.to ], range.separator );
	return (
		null !== to &&
		// Stryker disable next-line ConditionalExpression: measured() reads no number under 0, so an end it cannot read, taken as 0, is never over the other.
		null !== from &&
		from > to
	);
}

/**
 * What the table says of a row's range: both ends, or the one there is, in the range's words.
 *
 * @param row   The row.
 * @param range The range.
 */
export function spanned( row: Row, range: RangeDescription ): string {
	const from = String( row[ range.from ] ?? '' ).trim();
	const to = String( row[ range.to ] ?? '' ).trim();
	if ( '' !== from && '' !== to ) {
		return range.words.both.replace( '%1$s', from ).replace( '%2$s', to );
	}
	if ( '' === from && '' === to ) {
		return '';
	}
	return '' === to
		? range.words.from.replace( '%s', from )
		: range.words.to.replace( '%s', to );
}

/**
 * What a list shows: the table's columns, and the modal's fields, a range in each where its first column was and
 * a carried column in neither (D-640).
 *
 * @param list The list.
 */
export function laidOut( list: ListDescription ): {
	table: string[];
	modal: Array< string | FormField >;
} {
	const { range } = list;
	const table: string[] = [];
	const modal: Array< string | FormField > = [];
	for ( const { id } of list.columns ) {
		if ( true === list.carried?.includes( id ) || id === range?.to ) {
			continue;
		}
		if ( id !== range?.from ) {
			table.push( id );
			modal.push( id );
			continue;
		}
		table.push( range.id );
		modal.push( {
			id: range.id,
			label: range.label,
			layout: { type: 'row', alignment: 'start' },
			children: [ range.from, range.to ],
		} );
	}
	return { table, modal };
}

/**
 * The view a list's table opens with: its columns, on one page, with its title column, its figures at their cells'
 * end, its columns of addresses wrapping between 10 and 16 rem, and compact where the list says (D-1000).
 *
 * @param list The list.
 */
export function listView( list: ListDescription ): View {
	const { table } = laidOut( list );
	const styles: Record< string, Record< string, string > > = {};
	for ( const id of list.figures ?? [] ) {
		styles[ id ] = { align: 'end' };
	}
	for ( const id of list.linking ?? [] ) {
		styles[ id ] = { minWidth: '10rem', maxWidth: '16rem' };
	}
	return {
		type: 'table',
		fields: table.filter( ( id ) => id !== list.titled ),
		...( undefined === list.titled ? {} : { titleField: list.titled } ),
		page: 1,
		perPage: list.max,
		layout: {
			...( true === list.compact ? { density: 'compact' } : {} ),
			...( Object.keys( styles ).length > 0 ? { styles } : {} ),
		},
	} as View;
}

/**
 * The server's own controls for a list, and the inputs the kit posted for it.
 *
 * @param server The server form's part inside the kit.
 * @param list   The list.
 */
function controlsOf(
	server: HTMLElement,
	list: ListDescription
): HTMLInputElement[] {
	const prefix = `${ list.name }[`;
	return Array.from(
		server.querySelectorAll< HTMLInputElement >( 'input, select, textarea' )
	).filter( ( control ) => control.name.startsWith( prefix ) );
}

/**
 * Posts a list's rows as they stand, in place of the server's own controls and of the rows last posted, and fires a
 * bubbling `change`, which WooCommerce's Settings and variations listen for (inputs.ts), except as the kit mounts, so
 * a page loaded is not a page changed. A boolean column posts 1 when
 * on and nothing when off, as an unticked box does.
 *
 * @param server   The server form's part inside the kit.
 * @param list     The list.
 * @param rows     The rows.
 * @param announce Whether to fire the change: not as the kit mounts.
 */
export function post(
	server: HTMLElement,
	list: ListDescription,
	rows: readonly Row[],
	announce = true
): void {
	for ( const control of controlsOf( server, list ) ) {
		if ( undefined !== control.dataset[ POSTED ] ) {
			control.remove();
		} else if ( ! control.disabled ) {
			control.disabled = true;
			control.dataset[ OFF ] = '';
		}
	}
	const inputs = rows.flatMap( ( row, at ) =>
		list.columns.flatMap( ( column ) => {
			const value = row[ column.id ];
			if ( 'boolean' === column.type && true !== value ) {
				return [];
			}
			// A carried column posts only what it holds, so a long list sends no more inputs than it must (D-640).
			if (
				true === list.carried?.includes( column.id ) &&
				'' === String( value ?? '' )
			) {
				return [];
			}
			const input = server.ownerDocument.createElement( 'input' );
			input.type = 'hidden';
			input.name = `${ list.name }[${ at }]${ column.name }`;
			input.value = true === value ? '1' : String( value ?? '' );
			input.dataset[ POSTED ] = '';
			return [ input ];
		} )
	);
	server.append( ...inputs );
	if ( ! announce ) {
		return;
	}
	// From the server's own control, which still dispatches while turned off: WooCommerce's settings bind their
	// listener to each input the page loaded with, not to the form, so an input the kit adds is never heard (D-608).
	// WooCommerce's variations hear a change only from an input (`:input`), which it is too. A list the server drew no
	// control for says so from the last input the kit posted.
	const own = controlsOf( server, list ).find(
		( control ) => ! ( POSTED in control.dataset )
	);
	const from = own ?? inputs[ inputs.length - 1 ];
	( from ?? server ).dispatchEvent(
		new Event( 'change', { bubbles: true } )
	);
}

/**
 * Gives a list's server controls back as they were, and takes the posted rows away.
 *
 * @param server The server form's part inside the kit.
 * @param list   The list.
 */
export function release( server: HTMLElement, list: ListDescription ): void {
	for ( const control of controlsOf( server, list ) ) {
		if ( undefined !== control.dataset[ POSTED ] ) {
			control.remove();
		} else if ( undefined !== control.dataset[ OFF ] ) {
			control.disabled = false;
			delete control.dataset[ OFF ];
		}
	}
}
