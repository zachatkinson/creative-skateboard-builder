/**
 * The admin kit's control for a date (the M15 walkthrough's #8, D-793): the browser's own date field, as the server's
 * form draws it with no script. DataForm's own date control is a calendar that is always open, with the presets of a
 * range (Today, Yesterday, Past week and the rest) over it, and it widened its modal from 417 to 540 pixels as it
 * loaded (D-680); a field that holds one day the user reads off a page is one field, at the width of the form.
 */
import { TextControl } from '@wordpress/components';
import { createElement } from '@wordpress/element';
import { controlProps, type ControlProps } from './control';

/**
 * A date, typed or picked in the browser's own field, kept as YYYY-MM-DD, the form the server reads.
 *
 * @param props What DataForm gives it.
 */
export function PlainDate( props: ControlProps ) {
	const value = props.field.getValue( { item: props.data } );
	return createElement( TextControl, {
		...controlProps( props ),
		type: 'date',
		value: 'string' === typeof value ? value : '',
	} );
}
