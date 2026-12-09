/**
 * Spec tables' Add chart in a modal (D-1021): what the modal is drawn from, found on the page or not; Add chart
 * writing the name into the server's own control and sending the server's own form; and the header's button, the
 * modal, its field, Cancel and Add chart, stood in front of the link and the form until the page is given back.
 */
import { DataForm } from '@wordpress/dataviews';
import { afterEach, describe, expect, it, vi } from 'vitest';
import {
	add,
	addingOf,
	mountAdding,
	type Adding,
} from '../../assets/src/admin/spec-tables-add';
import { mount, roots, type Element } from './support/editor';

const description = {
	id: 'cbuild-chart-add',
	fields: [
		{
			id: 'name',
			name: 'cbuild_name',
			label: "Maker's name",
			type: 'text',
			value: 'Indy',
			rules: { required: true, maxLength: 100 },
		},
	],
	cards: [],
	errors: {},
};

/**
 * The page as the server draws Spec tables: the header's link, and the form under the list.
 *
 * @param parts         What to change.
 * @param parts.link    The header, with its link.
 * @param parts.section The attributes of the part of the page the link goes to.
 * @param parts.heading Its heading.
 * @param parts.form    What its form holds.
 * @param parts.summary The kit's summary of a refusal.
 */
function page(
	parts: {
		link?: string;
		section?: string;
		heading?: string;
		form?: string;
		summary?: string;
	} = {}
): void {
	const {
		link = '<div class="cbuild-header"><a class="button button-primary cbuild-header__action" href="#cbuild-add"> Add chart </a></div>',
		section = 'id="cbuild-add" data-cbuild-cancel="Cancel"',
		heading = '<h2> Add a chart </h2>',
		summary = '',
		form = `<div class="cbuild-form" data-cbuild-form="cbuild-chart-add">${ summary }<script type="application/json" class="cbuild-form__description">${ JSON.stringify(
			description
		) }</script><div class="cbuild-form__server"><input id="cbuild-name" name="cbuild_name" value=""></div></div><input type="submit" name="submit" value="Add chart">`,
	} = parts;
	document.body.innerHTML = `${ link }<div ${ section }>${ heading }<form method="post"><input type="hidden" name="_wpnonce" value="abc"><input type="hidden" name="cbuild_action" value="add">${ form }</form></div>`;
}

afterEach( () => {
	document.body.innerHTML = '';
	roots.splice( 0 );
	vi.restoreAllMocks();
} );

describe( 'what the modal is drawn from', () => {
	it( "finds the header's link, the form it goes to, the kit's mount, the heading, the button and Cancel", () => {
		page();
		const adding = addingOf() as Adding;
		expect( adding.link ).toBe(
			document.querySelector( '.cbuild-header__action' )
		);
		expect( adding.section ).toBe(
			document.getElementById( 'cbuild-add' )
		);
		expect( adding.form ).toBe( document.querySelector( 'form' ) );
		expect( adding.kit ).toBe( document.querySelector( '.cbuild-form' ) );
		expect( adding.title ).toBe( 'Add a chart' );
		expect( adding.submit ).toBe(
			document.querySelector( 'input[type="submit"]' )
		);
		expect( adding.cancel ).toBe( 'Cancel' );
	} );

	it( 'says nothing for Cancel where the page gives no words for it', () => {
		page( { section: 'id="cbuild-add"' } );
		expect( addingOf()?.cancel ).toBe( '' );
	} );

	it.each( [
		[ 'no header link', { link: '' } ],
		[
			'a link outside the header',
			{
				link: '<a class="button cbuild-header__action" href="#cbuild-add">Add chart</a>',
			},
		],
		[
			'a link to another page',
			{
				link: '<div class="cbuild-header"><a class="cbuild-header__action" href="/wp-admin/admin.php#cbuild-add">Add chart</a></div>',
			},
		],
		[
			'a button, not a link',
			{
				link: '<div class="cbuild-header"><button class="cbuild-header__action" href="#cbuild-add">Run</button></div>',
			},
		],
		[ 'no part of the page it goes to', { section: 'id="elsewhere"' } ],
		[ 'no heading', { heading: '' } ],
		[ 'no form', { form: '' } ],
		[
			"no kit's mount",
			{ form: '<input type="submit" value="Add chart">' },
		],
		[
			'no button of the form',
			{
				form: `<div class="cbuild-form"></div><button type="submit">Add chart</button>`,
			},
		],
		[
			'a refusal, which the form shows',
			{
				summary:
					'<div class="notice notice-error inline cbuild-form__summary"></div>',
			},
		],
	] )( 'leaves the page as it is with %s', ( _, parts ) => {
		page( parts );
		if ( '' === ( parts as { form?: string } ).form ) {
			document.querySelector( 'form' )!.remove();
		}
		expect( addingOf() ).toBeNull();
		expect( mountAdding()() ).toBeUndefined();
		expect( roots ).toHaveLength( 0 );
	} );
} );

describe( 'Add chart', () => {
	it( "writes each field into the server's control of its name and sends the server's form by its button", () => {
		page();
		const adding = addingOf()!;
		const send = vi.fn();
		add( adding, { name: 'Thunder' }, send );
		expect( send ).toHaveBeenCalledWith( adding.form, adding.submit );
		const posted = new FormData( adding.form );
		expect( posted.get( 'cbuild_name' ) ).toBe( 'Thunder' );
		expect( posted.get( '_wpnonce' ) ).toBe( 'abc' );
		expect( posted.get( 'cbuild_action' ) ).toBe( 'add' );
	} );

	it( 'writes an empty value for a field the modal holds none for, and skips a field with no control', () => {
		page();
		const adding = addingOf()!;
		( document.getElementById( 'cbuild-name' ) as HTMLInputElement ).value =
			'Left';
		add( adding, {}, vi.fn() );
		expect( new FormData( adding.form ).get( 'cbuild_name' ) ).toBe( '' );
		document.getElementById( 'cbuild-name' )!.remove();
		const send = vi.fn();
		add( adding, { name: 'Thunder' }, send );
		expect( send ).toHaveBeenCalledTimes( 1 );
	} );

	// COH-C-8 (the 1.9.0 release audit; D-2360): Add chart writes the server's controls as every kit writes them,
	// inputs.ts write(): one the server drew turned off is turned on so it is sent, and a change is fired (D-620).
	it( 'writes as the kit writes: a control turned off is turned on, and its change fired', () => {
		page();
		const adding = addingOf()!;
		const name = document.getElementById(
			'cbuild-name'
		) as HTMLInputElement;
		name.disabled = true;
		const changed = vi.fn();
		adding.form.addEventListener( 'change', changed );
		add( adding, { name: 'Thunder' }, vi.fn() );
		expect( [
			name.disabled,
			name.value,
			changed.mock.calls.length,
		] ).toEqual( [ false, 'Thunder', 1 ] );
	} );

	it( "sends the form as the browser's own submit does, with its button", () => {
		page();
		const adding = addingOf()!;
		const submit = vi
			.spyOn( adding.form, 'requestSubmit' )
			.mockImplementation( () => {} );
		add( adding, { name: 'Thunder' } );
		expect( submit ).toHaveBeenCalledWith( adding.submit );
	} );
} );

type ModalTree = Element & {
	children: [ Element, Element | false ];
};

/**
 * The header's button mounted, its component run as React would.
 */
function mounted() {
	page();
	const giveBack = mountAdding();
	const root = roots[ roots.length - 1 ]!;
	const run = mount(
		( root.rendered[ 0 ] as Element ).type as () => Element,
		{}
	);
	let tree = run.render() as ModalTree;
	return {
		root,
		giveBack,
		get tree() {
			return tree;
		},
		render: () => {
			tree = run.render() as ModalTree;
		},
	};
}

describe( "the header's button and the modal", () => {
	it( 'stand in front of the link and hide the form, until the page is given back', () => {
		page();
		const link = document.querySelector( 'a.cbuild-header__action' );
		const giveBack = mountAdding();
		const root = roots[ roots.length - 1 ]!;
		const box = document.querySelector( '.cbuild-header > span' );
		expect( box?.className ).toBe( 'cbuild-header__add' );
		expect( root.where ).toBe( box );
		expect( link?.isConnected ).toBe( false );
		const section = document.getElementById( 'cbuild-add' )!;
		expect( section.hidden ).toBe( true );
		giveBack();
		expect( root.unmounted ).toBe( true );
		expect( document.querySelector( '.cbuild-header__add' ) ).toBeNull();
		expect( document.querySelector( '.cbuild-header > a' ) ).toBe( link );
		expect( section.hidden ).toBe( false );
	} );

	it( "is the filled button with the link's words, the modal shut", () => {
		const shown = mounted();
		expect( shown.tree.type ).toBe( 'Fragment' );
		const [ button, modal ] = shown.tree.children;
		expect( button.type ).toBe( 'Button' );
		expect( button.props.variant ).toBe( 'primary' );
		expect( button.props.className ).toBe( 'cbuild-header__action' );
		// Named by where the link went, so an empty list's offer to add one presses it (D-1826).
		expect( button.props[ 'data-cbuild-for' ] ).toBe( '#cbuild-add' );
		expect( button.children ).toEqual( [ 'Add chart' ] );
		expect( modal ).toBe( false );
	} );

	it( "opens the modal: the form's heading, small, focus to its first field, with the maker's name, Cancel and Add chart", () => {
		const shown = mounted();
		( shown.tree.children[ 0 ].props.onClick as () => void )();
		shown.render();
		const modal = shown.tree.children[ 1 ] as Element;
		expect( modal.type ).toBe( 'Modal' );
		expect( modal.props.title ).toBe( 'Add a chart' );
		expect( modal.props.size ).toBe( 'small' );
		expect( modal.props.focusOnMount ).toBe( 'firstContentElement' );
		const form = modal.children[ 0 ] as Element;
		expect( form.type ).toBe( 'form' );
		expect( form.props.className ).toBe(
			'cbuild-header__modal cbuild-form__app'
		);
		const [ fields, buttons ] = form.children as Element[];
		expect( fields!.type ).toBe( DataForm );
		expect( fields!.props.data ).toEqual( { name: 'Indy' } );
		expect( fields!.props.form ).toEqual( {
			layout: { type: 'regular' },
			fields: [ 'name' ],
		} );
		expect(
			( fields!.props.fields as Array< Record< string, unknown > > ).map(
				( field ) => [
					field.id,
					field.label,
					field.type,
					field.isValid,
				]
			)
		).toEqual( [
			[
				'name',
				"Maker's name",
				'text',
				{ required: true, maxLength: 100 },
			],
		] );
		expect( buttons!.type ).toBe( 'div' );
		expect( buttons!.props.className ).toBe( 'cbuild-form__list-buttons' );
		const [ cancel, submit ] = buttons!.children as Element[];
		expect( cancel!.type ).toBe( 'Button' );
		expect( cancel!.props.variant ).toBe( 'tertiary' );
		// Pressed, it keeps focus where it is, so the name's check does not move it from under the pointer.
		const press = { preventDefault: vi.fn() };
		( cancel!.props.onMouseDown as ( event: object ) => void )( press );
		expect( press.preventDefault ).toHaveBeenCalledTimes( 1 );
		expect( cancel!.children ).toEqual( [ 'Cancel' ] );
		expect( submit!.type ).toBe( 'Button' );
		expect( submit!.props ).toEqual( {
			variant: 'primary',
			type: 'submit',
		} );
		expect( submit!.children ).toEqual( [ 'Add chart' ] );
	} );

	it( 'keeps what is typed, and sends it with Add chart in place of the browser leaving the page', () => {
		const shown = mounted();
		( shown.tree.children[ 0 ].props.onClick as () => void )();
		shown.render();
		const fields = () =>
			( ( shown.tree.children[ 1 ] as Element ).children[ 0 ] as Element )
				.children[ 0 ] as Element;
		( fields().props.onChange as ( edits: object ) => void )( {
			name: 'Thunder',
		} );
		shown.render();
		expect( fields().props.data ).toEqual( { name: 'Thunder' } );
		const form = document.querySelector( 'form' )!;
		const submit = vi
			.spyOn( form, 'requestSubmit' )
			.mockImplementation( () => {} );
		const preventDefault = vi.fn();
		(
			( ( shown.tree.children[ 1 ] as Element ).children[ 0 ] as Element )
				.props.onSubmit as ( event: object ) => void
		 )( { preventDefault } );
		expect( preventDefault ).toHaveBeenCalledTimes( 1 );
		expect( submit ).toHaveBeenCalledWith(
			document.querySelector( 'input[type="submit"]' )
		);
		expect( new FormData( form ).get( 'cbuild_name' ) ).toBe( 'Thunder' );
	} );

	it.each( [ 'onRequestClose', 'Cancel' ] )(
		'shuts the modal with %s',
		( how ) => {
			const shown = mounted();
			( shown.tree.children[ 0 ].props.onClick as () => void )();
			shown.render();
			const modal = shown.tree.children[ 1 ] as Element;
			const close =
				'Cancel' === how
					? (
							(
								( modal.children[ 0 ] as Element )
									.children[ 1 ] as Element
							 ).children[ 0 ] as Element
						 ).props.onClick
					: modal.props.onRequestClose;
			( close as () => void )();
			shown.render();
			expect( shown.tree.children[ 1 ] ).toBe( false );
		}
	);
} );
