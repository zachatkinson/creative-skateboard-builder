/**
 * The admin kit's list (list.ts, D-578, D-608, D-640): Add, and the modal that takes the new row, with Done, Cancel and Undo.
 */
import { describe, expect, it } from 'vitest';
import { type ListDescription } from '../../assets/src/admin/form/describe';
import { type Element } from './support/editor';
import { control, rule, stubFrames, two } from './support/admin-form-list';

stubFrames();

describe( 'Add and the modal', () => {
	it( 'opens on a blank row, each column empty, a box unticked', () => {
		const list = control( rule, two );
		expect( list.modal() ).toBeUndefined();
		list.click( 'Add a rule' );
		expect( list.modal()!.props.title ).toBe( 'Add a rule' );
		expect( list.form()!.data ).toEqual( { name: '', on: false } );
	} );

	it( "is the list's own small form, Enter being Done, with Cancel", () => {
		const list = control( rule, two );
		list.click( 'Add a rule' );
		const form = list.one( ( element ) => element.type === 'form' )!;
		expect( form.props.className ).toBe( 'cbuild-form__list-modal' );
		const buttons = list.one(
			( element ) =>
				element.props.className === 'cbuild-form__list-buttons'
		)!;
		expect( buttons.type ).toBe( 'div' );
		expect(
			buttons.children.map( ( one ) => [
				( one as Element ).props.variant,
				( one as Element ).props.type,
				( one as Element ).children,
			] )
		).toEqual( [
			[ 'tertiary', undefined, [ 'Cancel' ] ],
			[ 'primary', 'submit', [ 'Done' ] ],
		] );
		expect( list.form()!.form ).toEqual( {
			layout: { type: 'regular' },
			fields: [ 'name', 'on' ],
		} );
	} );

	it( 'adds the row at the end with a key of its own', () => {
		const list = control( rule, two );
		list.click( 'Add a rule' );
		list.edit( { name: 'Third' } );
		expect( list.form()!.data ).toEqual( { name: 'Third', on: false } );
		list.edit( { on: true } );
		const event = list.done();
		expect( event.preventDefault ).toHaveBeenCalled();
		expect( list.sent ).toEqual( [
			[ ...two, { name: 'Third', on: true } ],
		] );
		expect( list.modal() ).toBeUndefined();
		expect( list.items().map( list.views().getItemId ) ).toEqual( [
			'rules-0',
			'rules-1',
			'rules-2',
		] );
	} );

	it( 'is turned off at the limit, and says why', () => {
		const list = control( rule, [ ...two, { name: 'Third', on: true } ] );
		const add = list.button( 'Add a rule' )!;
		expect( add.props.disabled ).toBe( true );
		expect( add.props.accessibleWhenDisabled ).toBe( true );
		expect( add.props.variant ).toBe( 'secondary' );
		expect( add.props[ 'aria-describedby' ] ).toBe( 'rules-full' );
		const full = list.one(
			( element ) => element.props.id === 'rules-full'
		)!;
		expect( full.type ).toBe( 'p' );
		expect( full.children ).toEqual( [ 'Three rules at most.' ] );
	} );

	it( 'is on under the limit, with nothing said', () => {
		const list = control( rule, two );
		const add = list.button( 'Add a rule' )!;
		expect( add.props.disabled ).toBe( false );
		expect( add.props[ 'aria-describedby' ] ).toBeUndefined();
		expect(
			list.one( ( element ) => element.props.id === 'rules-full' )
		).toBeUndefined();
		const box = list.one(
			( element ) => element.props.className === 'cbuild-form__list-add'
		)!;
		expect( box.type ).toBe( 'div' );
		expect( box.children[ 1 ] ).toBe( false );
	} );

	it( "edits a row in place, the modal titled for an edit, and keeps every row's key", () => {
		const list = control( rule, two );
		list.act( 'edit', 1 );
		expect( list.modal()!.props.title ).toBe( 'Edit the rule' );
		expect( list.form()!.data ).toEqual( two[ 1 ] );
		list.edit( { name: 'Changed' } );
		list.done();
		expect( list.sent ).toEqual( [
			[ two[ 0 ], { name: 'Changed', on: false } ],
		] );
		expect( list.modal() ).toBeUndefined();
		expect( list.items().map( list.views().getItemId ) ).toEqual( [
			'rules-0',
			'rules-1',
		] );
	} );

	it( 'leaves the rows as they were on Cancel, and on closing the modal', () => {
		const list = control( rule, two );
		list.act( 'edit', 0 );
		list.edit( { name: 'Changed' } );
		list.click( 'Cancel' );
		expect( list.modal() ).toBeUndefined();
		list.act( 'edit', 0 );
		( list.modal()!.props.onRequestClose as () => void )();
		list.render();
		expect( list.modal() ).toBeUndefined();
		expect( list.sent ).toEqual( [] );
	} );

	it( 'empties a column shown by another on Done once it is not shown', () => {
		const shown: ListDescription = {
			...rule,
			columns: [
				...rule.columns,
				{
					id: 'why',
					name: 'why',
					label: 'Why',
					type: 'text',
					value: '',
					visibleWhen: { on: [ 'true' ] },
				},
			],
		};
		const list = control( shown, [] );
		list.click( 'Add a rule' );
		list.edit( { name: 'One', why: 'Because' } );
		list.done();
		expect( list.sent ).toEqual( [
			[ { name: 'One', on: false, why: '' } ],
		] );
	} );
} );
