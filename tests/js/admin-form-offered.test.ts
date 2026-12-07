/**
 * A select whose choices follow the form (assets/src/admin/form/offered.ts, #260, D-2173): "The 3D view opens on"
 * lists a place while its view button is on, and moves to the build as the button goes off, before the kit is saved.
 * The control runs in the editor's double (tests/js/support/editor.ts), whose elements are plain objects; the mount
 * runs with a stand-in DataForm, as admin-form-mount.test.ts does.
 */
import { afterEach, describe, expect, it, vi } from 'vitest';
import type { Data, Description } from '../../assets/src/admin/form/describe';
import { fieldsOf } from '../../assets/src/admin/form/describe';
import { mount, type Drawn } from '../../assets/src/admin/form/mount';
import {
	followed,
	offerAll,
	offered,
	offeredSelect,
} from '../../assets/src/admin/form/offered';
import type { Element } from './support/editor';

const places = [
	{ value: 'build', label: 'The build' },
	{ value: 'graphic', label: 'The graphic', when: { graphic: [ 'true' ] } },
	{
		value: 'top',
		label: 'The top',
		when: { top: [ 'true' ], solid: [ 'yes' ] },
	},
];

const description: Description = {
	id: 'cbuild-kit',
	fields: [
		{
			id: 'graphic',
			name: 'kit[graphic]',
			label: 'Graphic',
			type: 'boolean',
			value: '1',
		},
		{
			id: 'top',
			name: 'kit[top]',
			label: 'Top',
			type: 'boolean',
			value: '1',
		},
		{
			id: 'solid',
			name: 'kit[solid]',
			label: 'Solid',
			type: 'text',
			value: 'yes',
		},
		{
			id: 'opens',
			name: 'kit[opens]',
			label: 'Opens on',
			type: 'text',
			control: 'select',
			value: 'top',
			elements: places,
		},
		{
			id: 'size',
			name: 'kit[size]',
			label: 'Size',
			type: 'text',
			control: 'select',
			value: '9',
			elements: [ { value: '8', label: 'Eight' } ],
		},
	],
	cards: [],
	errors: {},
} as unknown as Description;

afterEach( () => {
	document.body.innerHTML = '';
} );

describe( 'the choices offered', () => {
	it( 'are those whose every condition the data holds', () => {
		const data = { graphic: true, top: true, solid: 'yes' };
		expect( offered( places, data ).map( ( { value } ) => value ) ).toEqual(
			[ 'build', 'graphic', 'top' ]
		);
		expect(
			offered( places, { ...data, top: false } ).map(
				( { value } ) => value
			)
		).toEqual( [ 'build', 'graphic' ] );
		expect(
			offered( places, { ...data, solid: 'no', graphic: false } ).map(
				( { value } ) => value
			),
			'each condition, not only the first'
		).toEqual( [ 'build' ] );
	} );

	it( 'move a field left on a choice no longer offered to the first, and leave every other field', () => {
		const data = { graphic: true, top: false, solid: 'yes', size: '9' };
		expect( followed( description, { ...data, opens: 'top' } ) ).toEqual( {
			opens: 'build',
		} );
		expect(
			followed( description, { ...data, opens: 'graphic' } ),
			'a choice still offered'
		).toEqual( {} );
		expect(
			followed( { ...description, fields: [] } as Description, data )
		).toEqual( {} );
		const none = {
			...description,
			fields: [
				{
					...description.fields[ 3 ]!,
					elements: [ places[ 1 ]! ],
				},
			],
		} as Description;
		expect(
			followed( none, { graphic: false, opens: 'graphic' } ),
			'nothing offered: left as it is'
		).toEqual( {} );
	} );
} );

describe( 'the control', () => {
	it( 'is WordPress’s select, listing the choices offered, handing DataForm each edit as the field sets it', () => {
		const onChange = vi.fn();
		const isDisabled = vi.fn( () => true );
		const data: Data = {
			graphic: false,
			top: true,
			solid: 'yes',
			opens: 7,
		};
		const field = {
			id: 'opens',
			label: 'Opens on',
			description: 'Where it starts.',
			getValue: ( { item }: { item: Data } ) => item.opens,
			setValue: ( { value }: { value: string } ) => ( { opens: value } ),
			isDisabled,
		};
		const element = offeredSelect( places )( {
			data,
			field,
			onChange,
			hideLabelFromVision: true,
		} ) as unknown as Element;
		expect( element.type ).toBe( 'SelectControl' );
		expect( element.props ).toMatchObject( {
			label: 'Opens on',
			value: '7',
			options: [
				{ value: 'build', label: 'The build' },
				{ value: 'top', label: 'The top' },
			],
			help: 'Where it starts.',
			disabled: true,
			hideLabelFromVision: true,
			__next40pxDefaultSize: true,
		} );
		expect( isDisabled ).toHaveBeenCalledWith( { item: data, field } );
		( element.props.onChange as ( next: string ) => void )( 'top' );
		expect( onChange ).toHaveBeenCalledWith( { opens: 'top' } );
		const plain = offeredSelect( places )( {
			data,
			field: { ...field, description: { words: 'no' } },
			onChange,
		} ) as unknown as Element;
		expect( plain.props.help ).toBeUndefined();
	} );

	it( 'is drawn for a field whose choices follow the form, and not for one whose choices are fixed', () => {
		const fields = fieldsOf( description );
		expect( typeof fields[ 3 ]!.Edit ).toBe( 'function' );
		expect( fields[ 4 ]!.Edit ).toBe( 'select' );
	} );
} );

describe( 'the server’s select', () => {
	it( 'gains each choice it may be written with, once, and a select of fixed choices none', () => {
		document.body.innerHTML = `<div><select name="kit[opens]"><option value="build">The build</option></select><select name="kit[size]"><option value="9">Nine</option></select></div>`;
		const root = document.querySelector( 'div' )!;
		offerAll( root, description );
		offerAll( root, description );
		const [ opens, size ] = Array.from( root.querySelectorAll( 'select' ) );
		expect(
			Array.from( opens!.options ).map( ( one ) => [
				one.value,
				one.text,
			] )
		).toEqual( [
			[ 'build', 'The build' ],
			[ 'graphic', 'The graphic' ],
			[ 'top', 'The top' ],
		] );
		expect( size!.options ).toHaveLength( 1 );
	} );
} );

describe( 'the mount', () => {
	it( 'moves the field to the build as its place’s button goes off, and writes it into the server’s select', () => {
		document.body.innerHTML = `<form><div class="cbuild-form" data-cbuild-form="cbuild-kit"><script type="application/json" class="cbuild-form__description">${ JSON.stringify(
			description
		) }</script><div class="cbuild-form__server"><input type="checkbox" name="kit[graphic]" value="1" checked><input type="checkbox" name="kit[top]" value="1" checked><input type="text" name="kit[solid]" value="yes"><select name="kit[opens]"><option value="build">The build</option><option value="top" selected>The top</option></select><select name="kit[size]"><option value="9" selected>Nine</option></select></div></div></form>`;
		const drawn: Drawn[] = [];
		const unmount = mount(
			document.querySelector< HTMLElement >( '.cbuild-form' )!,
			( _where, props ) => {
				drawn.push( props );
				return {
					update: ( next ) => drawn.push( next ),
					unmount: () => {},
				};
			}
		);
		const posted = document.querySelector< HTMLSelectElement >(
			'select[name="kit[opens]"]'
		)!;
		expect( posted.options, 'every place, from the mount' ).toHaveLength(
			3
		);
		drawn[ drawn.length - 1 ]!.onChange( { top: false } );
		expect( drawn[ drawn.length - 1 ]!.data ).toMatchObject( {
			top: false,
			opens: 'build',
		} );
		expect( posted.value ).toBe( 'build' );
		drawn[ drawn.length - 1 ]!.onChange( { graphic: true } );
		drawn[ drawn.length - 1 ]!.onChange( { opens: 'graphic' } );
		expect( posted.value, 'a place the server drew no option for' ).toBe(
			'graphic'
		);
		unmount();
	} );
} );
