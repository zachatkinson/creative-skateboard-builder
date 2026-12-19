/**
 * The admin kit's list (list.ts, D-578, D-608, D-640): the rows it refuses: kept-apart columns and a range.
 */
import { describe, expect, it } from 'vitest';
import {
	type ListDescription,
	type Row,
} from '../../assets/src/admin/form/describe';
import { control, rule, stubFrames, two } from './support/admin-form-list';

stubFrames();

describe( 'rows kept apart', () => {
	const apart: ListDescription = {
		...rule,
		distinct: { columns: [ 'name' ], message: 'Two rules share a name.' },
	};

	it( "refuses a row whose kept-apart columns are another row's, and says why", () => {
		const list = control( apart, two );
		list.click( 'Add a rule' );
		list.edit( { name: 'First' } );
		list.done();
		expect( list.sent ).toEqual( [] );
		expect( list.modal() ).toBeDefined();
		const clash = list.clash()!;
		expect( clash.type ).toBe( 'p' );
		expect( clash.props.role ).toBe( 'alert' );
		expect( clash.children ).toEqual( [ 'Two rules share a name.' ] );
		// ALL-F2-3 (D-2423): tied to the first kept-apart column's control too, as a range's message is to its first
		// end, so a screen reader hears it on the field to change.
		expect( list.form()!.validity ).toEqual( {
			name: {
				custom: { type: 'invalid', message: 'Two rules share a name.' },
			},
		} );
		list.edit( { name: 'Third' } );
		expect( list.form()!.validity ).toBeUndefined();
	} );

	it( 'takes the message away on the next edit, and on Done once the row is its own', () => {
		const list = control( apart, two );
		list.click( 'Add a rule' );
		list.edit( { name: 'First' } );
		list.done();
		list.edit( { name: 'Third' } );
		expect( list.clash() ).toBeUndefined();
		list.edit( { name: 'First' } );
		list.done();
		expect( list.clash() ).toBeDefined();
		// Closing the modal takes the message with it, so the next opening starts clean.
		list.click( 'Cancel' );
		list.click( 'Add a rule' );
		expect( list.clash() ).toBeUndefined();
		list.edit( { name: 'First' } );
		list.done();
		( list.modal()!.props.onRequestClose as () => void )();
		list.render();
		list.click( 'Add a rule' );
		expect( list.clash() ).toBeUndefined();
	} );

	it( 'lets a row being edited keep its own values', () => {
		const list = control( apart, two );
		list.act( 'edit', 0 );
		list.edit( { on: false } );
		list.done();
		expect( list.sent ).toEqual( [
			[ { name: 'First', on: false }, two[ 1 ] ],
		] );
	} );

	it( 'keeps no rows apart where the list names none', () => {
		const list = control( rule, two );
		list.click( 'Add a rule' );
		list.edit( { name: 'First' } );
		list.done();
		expect( list.sent ).toHaveLength( 1 );
		expect( list.clash() ).toBeUndefined();
	} );

	it( 'keeps no rows apart where they share nothing in the columns named', () => {
		const list = control( apart, two );
		list.click( 'Add a rule' );
		list.edit( { name: 'Third' } );
		list.done();
		expect( list.sent ).toHaveLength( 1 );
	} );

	it( 'leaves no message behind a Done that went through, for the next row added', () => {
		const list = control( apart, two );
		list.click( 'Add a rule' );
		list.edit( { name: 'First' } );
		list.done();
		expect( list.clash() ).toBeDefined();
		// The row it clashed with goes, from its menu, with the modal still open.
		list.act( 'remove', 0 );
		list.done();
		expect( list.sent[ 1 ] ).toEqual( [
			two[ 1 ],
			{ name: 'First', on: false },
		] );
		list.click( 'Add a rule' );
		expect( list.clash() ).toBeUndefined();
	} );
} );

describe( 'a range', () => {
	const range: ListDescription = {
		...rule,
		columns: [
			{
				id: 'name',
				name: 'name',
				label: 'Name',
				type: 'text',
				value: '',
			},
			{
				id: 'from',
				name: 'from',
				label: 'From',
				type: 'text',
				value: '',
			},
			{ id: 'to', name: 'to', label: 'To', type: 'text', value: '' },
		],
		range: {
			id: 'span',
			label: 'Width',
			from: 'from',
			to: 'to',
			message: 'The first end is over the second.',
			words: { both: '%1$s to %2$s', from: 'From %s', to: 'Up to %s' },
			separator: '.',
		},
	};

	it( 'is one column of the table, saying both ends, and one field of the modal', () => {
		const list = control( range, [ { name: 'A', from: '7.5', to: '8' } ] );
		const span = list
			.views()
			.fields.find( ( field ) => 'span' === field.id )!;
		expect( span ).toMatchObject( {
			id: 'span',
			label: 'Width',
			type: 'text',
			enableSorting: false,
			enableHiding: false,
			filterBy: false,
		} );
		expect(
			( span.getValue as ( args: { item: Row } ) => string )( {
				item: list.items()[ 0 ]!,
			} )
		).toBe( '7.5 to 8' );
		expect( list.views().view.fields ).toEqual( [ 'name', 'span' ] );
	} );

	it( 'holds its first control invalid with its message while it runs backwards, and Done refuses it', () => {
		const list = control( range, [] );
		list.click( 'Add a rule' );
		expect( list.form()!.validity ).toBeUndefined();
		list.edit( { name: 'A', from: '9', to: '8' } );
		expect( list.form()!.validity ).toEqual( {
			span: {
				children: {
					from: {
						custom: {
							type: 'invalid',
							message: 'The first end is over the second.',
						},
					},
				},
			},
		} );
		list.done();
		expect( list.sent ).toEqual( [] );
		expect( list.clash()!.children ).toEqual( [
			'The first end is over the second.',
		] );
		list.edit( { to: '10' } );
		expect( list.form()!.validity ).toBeUndefined();
		list.done();
		expect( list.sent ).toEqual( [
			[ { name: 'A', from: '9', to: '10' } ],
		] );
	} );

	it( 'is no column and no check where the list has none', () => {
		const list = control( rule, two );
		expect( list.views().fields.map( ( field ) => field.id ) ).toEqual( [
			'name',
			'on',
		] );
		list.click( 'Add a rule' );
		expect( list.form()!.validity ).toBeUndefined();
	} );
} );
