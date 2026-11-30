/**
 * The admin kit's control for a date (the M15 walkthrough's #8, D-793): the browser's own date field, as the server's
 * form draws it with no script. DataForm's own date control is a calendar that is always open, with the presets of a
 * range (Today, Yesterday, Past week and the rest) over it, and it widened its modal from 417 to 540 pixels as it
 * loaded (D-680); a field that holds one day the user reads off a page is one field, at the width of the form.
 */
import { TextControl } from '@wordpress/components';
import { createElement } from '@wordpress/element';
import type { Data } from './describe';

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
 * A date, typed or picked in the browser's own field, kept as YYYY-MM-DD, the form the server reads.
 *
 * @param props                     What DataForm gives it.
 * @param props.data                The form's data.
 * @param props.field               The field.
 * @param props.onChange            What takes an edit.
 * @param props.hideLabelFromVision Whether the label is for a screen reader alone.
 */
export function PlainDate( {
	data,
	field,
	onChange,
	hideLabelFromVision,
}: Props ) {
	const value = field.getValue( { item: data } );
	return createElement( TextControl, {
		type: 'date',
		label: field.label,
		value: 'string' === typeof value ? value : '',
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
}
