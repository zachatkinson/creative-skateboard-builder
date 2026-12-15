/**
 * The admin kit's reading of a form's description (src/Admin/Form): the server describes each field once, and the
 * script turns it into DataForm's fields, its form and its validity (M15's principles 1 to 3, D-553).
 */
import { describe, expect, it } from 'vitest';
import {
	dataOf,
	fieldsOf,
	formOf,
	rowsOf,
	typed,
	validityOf,
	type Description,
	type FieldDescription,
	type ListDescription,
} from '../../assets/src/admin/form/describe';
import { PlainDate } from '../../assets/src/admin/form/date';

const description: Description = {
	id: 'cbuild-settings',
	fields: [
		{
			id: 'lead_days',
			name: 'cbuild[lead_days]',
			label: 'Assembly time',
			type: 'integer',
			value: '3',
			description: 'Business days.',
			suffix: 'days',
			rules: { required: true, min: 0, max: 30 },
		},
		{
			id: 'unit',
			name: 'map[unit]',
			label: 'Unit',
			type: 'text',
			value: 'mm',
			control: 'select',
			elements: [
				{ value: 'mm', label: 'Millimetres' },
				{ value: 'in', label: 'Inches' },
			],
		},
		{
			id: 'assembly',
			name: 'cbuild[assembly]',
			label: 'Assembly',
			type: 'boolean',
			value: '1',
		},
		{
			id: 'note',
			name: 'cbuild[note]',
			label: 'Note',
			type: 'text',
			value: '',
			visibleWhen: { unit: [ 'in' ] },
		},
		{
			id: 'width',
			name: 'specs[width]',
			label: 'Width',
			type: 'text',
			value: '8.25',
			readOnly: true,
			source: 'From the attribute Width',
			rules: { pattern: '^[0-9.]+$' },
		},
		{
			id: 'state',
			name: 'state',
			label: 'State',
			type: 'text',
			value: 'Off',
			readOnly: true,
			source: 'Set below',
		},
		{
			id: 'said',
			name: '',
			label: 'Image editor',
			type: 'text',
			value: 'No image editor on this site can save a JPEG or PNG image, so a shopper who uploads one is refused. Ask your host to turn on Imagick or GD with JPEG and PNG.',
			readOnly: true,
		},
	],
	cards: [
		{
			id: 'main',
			label: 'Builds',
			fields: [ 'lead_days', 'unit', 'assembly', 'note' ],
			open: true,
		},
		{
			id: 'more',
			label: 'Advanced',
			fields: [ 'width' ],
			open: false,
			summary: 'state',
		},
	],
	errors: { lead_days: 'Use a whole number from 0 to 30.' },
};

/**
 * One of the description's fields, by its place.
 *
 * @param index Its place.
 */
function at( index: number ): FieldDescription {
	const field = description.fields[ index ];
	if ( undefined === field ) {
		throw new Error( `No field at ${ index }` );
	}
	return field;
}

describe( 'the data', () => {
	it( 'reads each value as its type takes it, a boolean as checked and an integer as a number', () => {
		expect( dataOf( description ) ).toEqual( {
			lead_days: 3,
			unit: 'mm',
			assembly: true,
			note: '',
			width: '8.25',
			state: 'Off',
			said: at( 6 ).value,
		} );
	} );

	it( 'keeps an integer that is no number as it was typed, so the server can name it', () => {
		const given: Description = {
			...description,
			fields: [ { ...at( 0 ), value: 'three' } ],
			cards: [],
			errors: {},
		};
		expect( dataOf( given ).lead_days ).toBe( 'three' );
		const blank: Description = {
			...given,
			fields: [ { ...at( 0 ), value: '' } ],
		};
		expect( dataOf( blank ).lead_days ).toBe( '' );
	} );
} );

describe( 'the fields', () => {
	// Made inside each test, not as the file is read: what runs outside a test StrykerJS counts as static, and it ran
	// D-2822's mutants against every test of the file inside a time limit, where a timeout passes (D-2931).
	const field = ( id: string ) => {
		const found = fieldsOf( description ).find(
			( made ) => made.id === id
		);
		if ( undefined === found ) {
			throw new Error( `No field ${ id }` );
		}
		return found;
	};

	it( "gives DataForm each field's label, type, help, control and choices", () => {
		expect( field( 'lead_days' ) ).toMatchObject( {
			id: 'lead_days',
			label: 'Assembly time',
			type: 'integer',
			description: 'Business days.',
		} );
		expect( field( 'unit' ) ).toMatchObject( {
			Edit: 'select',
			elements: [
				{ value: 'mm', label: 'Millimetres' },
				{ value: 'in', label: 'Inches' },
			],
		} );
		expect( field( 'assembly' ) ).toMatchObject( {
			type: 'boolean',
			Edit: 'checkbox',
		} );
	} );

	// The pre-audit walkthrough's defect 11 (D-3296): DataForm's number control brings a number within its min and max
	// as it is left, unsaid. They are left to the server, which refuses a number past them on its field.
	it( "leaves a number's min and max to the server, and puts a text field's limits in rules DataForm applies to text", () => {
		expect( field( 'lead_days' ).isValid ).toStrictEqual( {
			required: true,
		} );
		expect( field( 'width' ).isValid ).toEqual( { pattern: '^[0-9.]+$' } );
		const [ text ] = fieldsOf( {
			...description,
			fields: [ { ...at( 3 ), rules: { min: 1, max: 5, maxLength: 9 } } ],
			cards: [],
			errors: {},
		} );
		expect(
			text?.isValid,
			'min and max mean nothing to a text field in DataForm'
		).toEqual( { maxLength: 9 } );
	} );

	it( 'shows a field only while the field it depends on holds one of its values', () => {
		expect( field( 'note' ).isVisible?.( { unit: 'in' } ) ).toBe( true );
		expect( field( 'note' ).isVisible?.( { unit: 'mm' } ) ).toBe( false );
		expect( field( 'unit' ).isVisible ).toBeUndefined();
	} );

	// D-1904: a trick's switch shows with the 3D view and the Trick buttons both.
	it( 'shows a field with more than one condition only while every one holds', () => {
		const [ trick ] = fieldsOf( {
			...description,
			fields: [
				{
					...at( 3 ),
					visibleWhen: {
						board_view: [ '3d', 'both' ],
						tricks: [ 'true' ],
					},
				},
			],
			cards: [],
			errors: {},
		} );
		const shown = trick?.isVisible;
		expect( shown?.( { board_view: 'both', tricks: true } ) ).toBe( true );
		expect( shown?.( { board_view: '3d', tricks: true } ) ).toBe( true );
		expect( shown?.( { board_view: '2d', tricks: true } ) ).toBe( false );
		expect( shown?.( { board_view: 'both', tricks: false } ) ).toBe(
			false
		);
		expect( shown?.( { board_view: '2d', tricks: false } ) ).toBe( false );
	} );

	// DataForm 22 draws a readOnly field in the regular layout as its value alone, with no description
	// (dataform-layouts/regular/index.mjs:67), so where it comes from would be lost (D-620).
	it( 'shows a read-only field as its control turned off, with where it comes from as its description', () => {
		expect( field( 'width' ).readOnly ).toBeUndefined();
		expect( field( 'width' ).isDisabled ).toBe( true );
		expect( field( 'width' ).description ).toBe(
			'From the attribute Width'
		);
		expect( field( 'unit' ).isDisabled ).toBeUndefined();
	} );

	// The walkthrough's D-10 (D-2822): a line the server only says, with nowhere it comes from, is DataForm's own
	// read-only field, its words drawn in full as text under its label, not cut off in a turned-off one-line input.
	it( 'draws a line the server only says as its words in full, not a turned-off input', () => {
		expect( field( 'said' ).readOnly ).toBe( true );
		expect( field( 'said' ).isDisabled ).toBeUndefined();
	} );

	it( "draws a field's unit after its control, in the field's own control or its type's", () => {
		expect( field( 'lead_days' ).Edit ).toEqual( {
			control: 'integer',
			suffix: 'days',
		} );
		const [ select, check ] = fieldsOf( {
			...description,
			fields: [
				{ ...at( 1 ), suffix: 'in' },
				{ ...at( 2 ), suffix: 'on' },
			],
			cards: [],
			errors: {},
		} );
		expect( select?.Edit ).toEqual( { control: 'select', suffix: 'in' } );
		expect( check?.Edit ).toEqual( { control: 'checkbox', suffix: 'on' } );
		expect( field( 'note' ).Edit, 'none without a suffix' ).toBeUndefined();
	} );

	// The M15 walkthrough's #8: DataForm's own date is a range's calendar, always open, that widened the modal (D-793).
	it( "draws a date in the browser's own date field, and a date with a control of its own in that control", () => {
		const read = {
			id: 'read_on',
			name: '[read_on]',
			label: 'Read on',
			type: 'date',
			value: '',
		};
		const [ plain, chosen, dated ] = fieldsOf( {
			...description,
			fields: [
				read,
				{ ...read, id: 'chosen', control: 'datetime' },
				{ ...read, id: 'dated', suffix: 'UTC' },
			],
			cards: [],
			errors: {},
		} );
		expect( plain?.Edit ).toBe( PlainDate );
		expect( chosen?.Edit ).toBe( 'datetime' );
		expect( dated?.Edit ).toEqual( { control: 'date', suffix: 'UTC' } );
	} );

	it( "gives DataForm a field's placeholder, such as the value a variation takes from its parent", () => {
		const [ text ] = fieldsOf( {
			...description,
			fields: [ { ...at( 3 ), placeholder: '8.25' } ],
			cards: [],
			errors: {},
		} );
		expect( text?.placeholder ).toBe( '8.25' );
		expect( field( 'note' ).placeholder ).toBeUndefined();
	} );
} );

describe( 'the form', () => {
	it( 'is a card per card, open or closed, a closed one summed up by its field', () => {
		expect( formOf( description ) ).toEqual( {
			layout: { type: 'regular' },
			fields: [
				{
					id: 'main',
					label: 'Builds',
					layout: { type: 'card', isOpened: true },
					children: [ 'lead_days', 'unit', 'assembly', 'note' ],
				},
				{
					id: 'more',
					label: 'Advanced',
					layout: { type: 'card', isOpened: false, summary: 'state' },
					children: [ 'width' ],
				},
			],
		} );
	} );

	// The admin styling research's Should 3 (M16's review, S12): a card of one or two fields is not collapsed.
	it( 'keeps a card the server marks open always from collapsing', () => {
		const [ main ] = formOf( {
			...description,
			cards: [ { ...description.cards[ 0 ]!, collapsible: false } ],
		} ).fields as { layout: object }[];
		expect( main?.layout ).toEqual( {
			type: 'card',
			isOpened: true,
			isCollapsible: false,
		} );
	} );

	// The admin styling research's Should 6 (D-1066): short related fields drawn side by side, DataForm's row layout,
	// where the first of the pair stood.
	it( "draws a card's paired fields side by side, in a row where the first of them stood", () => {
		const [ main ] = formOf( {
			...description,
			cards: [
				{
					...description.cards[ 0 ]!,
					pairs: [ [ 'unit', 'note' ] as [ string, string ] ],
				},
			],
		} ).fields as { children: unknown[] }[];
		expect( main?.children ).toEqual( [
			'lead_days',
			{
				id: 'unit_and_note',
				layout: { type: 'row', alignment: 'start' },
				children: [ 'unit', 'note' ],
			},
			'assembly',
		] );
	} );

	it( 'is the fields in order where there are no cards', () => {
		expect( formOf( { ...description, cards: [] } ) ).toEqual( {
			layout: { type: 'regular' },
			fields: [
				'lead_days',
				'unit',
				'assembly',
				'note',
				'width',
				'state',
				'said',
			],
		} );
	} );
} );

describe( 'the validity', () => {
	const refused = {
		custom: {
			type: 'invalid',
			message: 'Use a whole number from 0 to 30.',
		},
	};

	it( "holds the server's message for each field it refused, under the card that holds it, as DataForm reads it", () => {
		expect( validityOf( description, new Set() ) ).toEqual( {
			main: { children: { lead_days: refused } },
		} );
	} );

	it( 'holds it under the row of a paired field, inside its card, as DataForm reads a row', () => {
		const paired = {
			...description,
			cards: [
				{
					...description.cards[ 0 ]!,
					pairs: [ [ 'unit', 'lead_days' ] as [ string, string ] ],
				},
				description.cards[ 1 ]!,
			],
		};
		expect( validityOf( paired, new Set() ) ).toEqual( {
			main: {
				children: {
					unit_and_lead_days: { children: { lead_days: refused } },
				},
			},
		} );
	} );

	it( "holds it by the field's own id where the form has no cards", () => {
		expect(
			validityOf( { ...description, cards: [] }, new Set() )
		).toEqual( { lead_days: refused } );
	} );

	it( "drops a field's message once the field is edited, so a corrected field can be sent again", () => {
		expect(
			validityOf( description, new Set( [ 'lead_days' ] ) )
		).toBeUndefined();
	} );
} );

describe( 'what each field gives DataForm, and nothing more', () => {
	const keys = ( id: string, fields = fieldsOf( description ) ) =>
		Object.keys( fields.find( ( made ) => made.id === id )! ).sort();

	it( 'gives a field only the parts its description has', () => {
		expect( keys( 'lead_days' ) ).toEqual( [
			'Edit',
			'description',
			'id',
			'isValid',
			'label',
			'type',
		] );
		expect( keys( 'unit' ) ).toEqual( [
			'Edit',
			'elements',
			'id',
			'label',
			'type',
		] );
		expect( keys( 'assembly' ) ).toEqual( [
			'Edit',
			'id',
			'label',
			'type',
		] );
		expect( keys( 'note' ) ).toEqual( [
			'id',
			'isVisible',
			'label',
			'type',
		] );
		expect( keys( 'width' ) ).toEqual( [
			'description',
			'id',
			'isDisabled',
			'isValid',
			'label',
			'type',
		] );
	} );

	it( "keeps the limits a number's rules name, but its min and max", () => {
		const [ field ] = fieldsOf( {
			...description,
			fields: [ { ...at( 0 ), rules: { required: true } } ],
			cards: [],
			errors: {},
		} );
		expect( Object.keys( field!.isValid! ) ).toEqual( [ 'required' ] );
		const [ max ] = fieldsOf( {
			...description,
			fields: [ { ...at( 0 ), rules: { max: 9 } } ],
			cards: [],
			errors: {},
		} );
		expect( max!.isValid, 'a most alone: none left' ).toBeUndefined();
		const [ none ] = fieldsOf( {
			...description,
			fields: [ { ...at( 0 ), rules: {} } ],
			cards: [],
			errors: {},
		} );
		expect( none ).not.toHaveProperty( 'isValid' );
	} );

	const list: ListDescription = {
		id: 'guide',
		name: 'cbuild[guide]',
		label: 'Width guide',
		type: 'rows',
		value: '',
		columns: [
			{
				id: 'size',
				name: '[size]',
				label: 'Size',
				type: 'text',
				value: '',
			},
			{ id: 'on', name: '[on]', label: 'On', type: 'boolean', value: '' },
		],
		rows: [ { on: '1' } ],
		max: 3,
		ordered: false,
		words: { add: 'Add', edit: 'Edit', empty: 'None.', full: 'Full.' },
	};
	const listed = ( one: ListDescription ) =>
		fieldsOf(
			{ ...description, fields: [ one ], kit: {} as never },
			() => () => null
		);

	it( 'gives a list its label and control, its help and its condition only where it has them', () => {
		expect( keys( 'guide', listed( list ) ) ).toEqual( [
			'Edit',
			'id',
			'label',
		] );
		const [ helped ] = listed( { ...list, description: 'Shoe sizes.' } );
		expect( helped!.description ).toBe( 'Shoe sizes.' );
	} );

	// ALL-L4-7: both halves of the name, each refused alone.
	it( 'refuses a list with nothing to draw it, or no words to draw it with', () => {
		const refused =
			'The form cbuild-settings has the list guide, and nothing to draw it with.';
		expect( () =>
			fieldsOf( { ...description, fields: [ list ], kit: {} as never } )
		).toThrow( refused );
		expect( () =>
			fieldsOf( { ...description, fields: [ list ] }, () => () => null )
		).toThrow( refused );
	} );

	it( "reads a row's column it lacks as empty", () => {
		expect( rowsOf( list ) ).toEqual( [ { size: '', on: true } ] );
	} );

	it( 'reads a box as ticked by anything but nothing and 0, and a number of spaces as typed', () => {
		const box = at( 2 );
		expect(
			[ '', '0', '1', 'yes' ].map( ( raw ) => typed( box, raw ) )
		).toEqual( [ false, false, true, true ] );
		expect( typed( at( 0 ), '  ' ) ).toBe( '  ' );
		expect( typed( at( 0 ), ' 4 ' ) ).toBe( 4 );
	} );
} );
