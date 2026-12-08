/**
 * When a field shows or a choice is offered, said once (COH-C-6, D-2358): while each other field it names holds one
 * of its values, every one, as a trick's switch shows with the 3D view and the Trick buttons both (D-1904); and what
 * a column hidden in a row is kept as.
 */
import type { FieldDescription, Value } from './describe';

/**
 * Whether every condition holds for this data: no conditions hold always.
 *
 * @param when The values each other field must hold, by its id.
 * @param data The form's data, or a row's.
 */
export function holds(
	when: Readonly< Record< string, readonly string[] > > | undefined,
	data: Readonly< Record< string, unknown > >
): boolean {
	return Object.entries( when ?? {} ).every( ( [ other, values ] ) =>
		values.includes( String( data[ other ] ) )
	);
}

/**
 * The value a column holds empty: unticked for a checkbox, nothing for the rest.
 *
 * @param column The column.
 */
export function emptyOf( column: Pick< FieldDescription, 'type' > ): Value {
	return 'boolean' === column.type ? false : '';
}
