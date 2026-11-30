/**
 * The admin kit's control for a date (assets/src/admin/form/date.ts, the M15 walkthrough's #8, D-793): the browser's
 * own date field, with the field's label, help and state, that hands DataForm each edit as the field sets it. It runs
 * in the editor's double (tests/js/support/editor.ts), whose elements are plain objects.
 */
import { describe, expect, it, vi } from 'vitest';
import { PlainDate } from '../../assets/src/admin/form/date';
import type { Data } from '../../assets/src/admin/form/describe';
import type { Element } from './support/editor';

/**
 * The control drawn for a field.
 *
 * @param data        The form's data.
 * @param description The field's help.
 * @param disabled    Whether the field is turned off.
 */
function drawn( data: Data, description?: unknown, disabled = false ) {
	const onChange = vi.fn();
	const isDisabled = vi.fn( () => disabled );
	const element = PlainDate( {
		data,
		field: {
			id: 'read_on',
			label: 'Read on',
			description,
			getValue: ( { item } ) => item.read_on,
			setValue: ( { value } ) => ( { read_on: value } ),
			isDisabled,
		},
		onChange,
		hideLabelFromVision: true,
	} ) as unknown as Element;
	return {
		element,
		props: element.props as Record< string, unknown >,
		onChange,
		isDisabled,
	};
}

describe( 'the date control', () => {
	it( "is the browser's date field, with the field's label and value", () => {
		const { element, props } = drawn( { read_on: '2026-11-30' } );
		expect( element.type ).toBe( 'TextControl' );
		expect( props ).toMatchObject( {
			type: 'date',
			label: 'Read on',
			value: '2026-11-30',
			help: undefined,
			disabled: false,
			hideLabelFromVision: true,
			__next40pxDefaultSize: true,
		} );
	} );

	it( 'is empty for a date the data has not, and says help that is words', () => {
		expect( drawn( {}, 'From the page.' ).props ).toMatchObject( {
			value: '',
			help: 'From the page.',
		} );
		expect( drawn( { read_on: 3 }, { words: 'no' } ).props ).toMatchObject(
			{ value: '', help: undefined }
		);
	} );

	it( 'is turned off where the field is, asked with the data and the field', () => {
		const { props, isDisabled } = drawn( { read_on: '' }, undefined, true );
		expect( props.disabled ).toBe( true );
		expect( isDisabled ).toHaveBeenCalledWith(
			expect.objectContaining( {
				item: { read_on: '' },
				field: expect.objectContaining( { id: 'read_on' } ),
			} )
		);
	} );

	it( 'hands DataForm each edit as the field sets it', () => {
		const { props, onChange } = drawn( { read_on: '' } );
		( props.onChange as ( next: string ) => void )( '2026-12-01' );
		expect( onChange ).toHaveBeenCalledWith( { read_on: '2026-12-01' } );
	} );
} );
