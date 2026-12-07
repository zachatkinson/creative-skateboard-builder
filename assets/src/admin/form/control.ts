/**
 * What the admin kit's own controls share (date.ts, offered.ts): what DataForm gives a field's control, and the props
 * each WordPress control takes from it, its label, help, state and each edit handed back as the field sets it.
 */
import type { Data } from './describe';

/** What DataForm gives a field's control. */
export type ControlProps = {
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
 * A WordPress control's props for a field: its label, help that is words, whether it is turned off, and each edit
 * handed to DataForm as the field sets it.
 *
 * @param props                     What DataForm gives the control.
 * @param props.data                The form's data.
 * @param props.field               The field.
 * @param props.onChange            What takes an edit.
 * @param props.hideLabelFromVision Whether the label is for a screen reader alone.
 */
export function controlProps( {
	data,
	field,
	onChange,
	hideLabelFromVision,
}: ControlProps ) {
	return {
		label: field.label,
		help:
			'string' === typeof field.description
				? field.description
				: undefined,
		disabled: field.isDisabled( { item: data, field } ),
		hideLabelFromVision,
		onChange: ( next: string ) =>
			onChange( field.setValue( { item: data, value: next } ) ),
		__next40pxDefaultSize: true,
	};
}
