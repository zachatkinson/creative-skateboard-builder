/**
 * A select whose choices follow the form (#260, D-2173): a choice the server offers only while other fields hold some
 * values (`Field::choices()`'s conditions) is listed while they do, and a field left on a choice no longer offered
 * moves to the first offered, written back to the server's control as any edit is. "The 3D view opens on" lists a
 * place while its view button is on, and goes back to the build as the button goes off, before the kit is saved.
 */
import { SelectControl } from '@wordpress/components';
import { createElement } from '@wordpress/element';
import type { Data, Description, FieldDescription } from './describe';

/** A choice, with the values other fields must hold for it to be offered. */
type Choice = NonNullable< FieldDescription[ 'elements' ] >[ number ];

/** What DataForm gives a field's control. */
type Props = {
	data: Data;
	field: {
		id: string;
		label: string;
		description?: unknown;
		getValue: ( args: { item: Data } ) => unknown;
		setValue: ( args: { item: Data; value: string } ) => Partial< Data >;
		isDisabled: ( args: { item: Data; field: unknown } ) => boolean;
	};
	onChange: ( edits: Partial< Data > ) => void;
	hideLabelFromVision?: boolean;
};

/**
 * Whether any of a field's choices is offered on a condition.
 *
 * @param field The field.
 */
export function follows( field: FieldDescription ): boolean {
	return (
		true === field.elements?.some( ( choice ) => undefined !== choice.when )
	);
}

/**
 * The choices offered while the form holds this data.
 *
 * @param choices The field's choices.
 * @param data    The form's data.
 */
export function offered( choices: Choice[], data: Data ): Choice[] {
	return choices.filter( ( choice ) =>
		Object.entries( choice.when ?? {} ).every( ( [ other, values ] ) =>
			values.includes( String( data[ other ] ) )
		)
	);
}

/**
 * The edits that move each field left on a choice no longer offered to the first one offered.
 *
 * @param description The form's description.
 * @param data        The form's data, after an edit.
 */
export function followed(
	description: Description,
	data: Data
): Partial< Data > {
	const edits: Partial< Data > = {};
	for ( const field of description.fields.filter( follows ) ) {
		const listed = offered( field.elements!, data );
		const first = listed[ 0 ];
		if (
			undefined !== first &&
			! listed.some( ( choice ) => choice.value === data[ field.id ] )
		) {
			edits[ field.id ] = first.value;
		}
	}
	return edits;
}

/**
 * The control: WordPress's own select, listing the choices offered.
 *
 * @param choices The field's choices.
 */
export function offeredSelect( choices: Choice[] ) {
	return function OfferedSelect( {
		data,
		field,
		onChange,
		hideLabelFromVision,
	}: Props ) {
		const value = field.getValue( { item: data } );
		return createElement( SelectControl, {
			label: field.label,
			value: String( value ),
			options: offered( choices, data ).map(
				( { value: one, label } ) => ( {
					value: one,
					label,
				} )
			),
			help:
				'string' === typeof field.description
					? field.description
					: undefined,
			disabled: field.isDisabled( { item: data, field } ),
			hideLabelFromVision,
			onChange: ( next: string ) =>
				onChange( field.setValue( { item: data, value: next } ) ),
			__next40pxDefaultSize: true,
		} );
	};
}

/**
 * Gives each server's select whose field follows the form every choice it may be written with: the server drew only
 * the choices offered as saved, and a choice offered since, written into a select without it, would post nothing.
 *
 * @param server      The server's controls.
 * @param description The form's description.
 */
export function offerAll( server: HTMLElement, description: Description ) {
	for ( const field of description.fields.filter( follows ) ) {
		const selects = server.querySelectorAll< HTMLSelectElement >(
			`select[name="${ CSS.escape( field.name ) }"]`
		);
		for ( const select of Array.from( selects ) ) {
			const has = Array.from( select.options ).map(
				( option ) => option.value
			);
			for ( const choice of field.elements! ) {
				if ( ! has.includes( choice.value ) ) {
					select.add( new Option( choice.label, choice.value ) );
				}
			}
		}
	}
}
