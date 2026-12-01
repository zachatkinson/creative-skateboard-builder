/**
 * A part of the server's form shown in its card as the server drew it (D-609): moved into DataForm's card with the
 * state its own scripts gave it, put back when the kit gives the page back, and counted as a change of the form when a
 * control inside it changes, so the page warns before it is left.
 */
import { afterEach, describe, expect, it } from 'vitest';
// The editor's double (tests/js/support/editor.ts): runs a component and its effects, as React would.
import { mount as run } from './support/editor';
import { adopt, boxOf, drawnEdit } from '../../assets/src/admin/form/drawn';
import {
	fieldsOf,
	formOf,
	type Description,
} from '../../assets/src/admin/form/describe';
import {
	mount,
	type Draw,
	type Drawn,
} from '../../assets/src/admin/form/mount';

const description: Description = {
	id: 'cbuild-kit-build',
	fields: [
		{
			id: 'slots',
			name: '',
			label: 'Slots',
			type: 'text',
			value: '',
			control: 'drawn',
			drawn: 'cbuild-kit-slots',
		},
		{
			id: 'fee',
			name: 'cbuild_kit[assembly][fee]',
			label: 'Fee',
			type: 'text',
			value: '0',
		},
		{
			id: 'guide',
			name: 'cbuild_kit[guide]',
			label: 'Width guide',
			type: 'rows',
			value: '',
			visibleWhen: { plugins: [ 'false' ] },
		},
	],
	cards: [
		{
			id: 'rules',
			label: 'Rules',
			fields: [ 'fee' ],
			open: false,
			summary: 'fee',
			description: 'Quantities are always checked.',
		},
	],
	errors: {},
};

afterEach( () => {
	document.body.innerHTML = '';
} );

describe( 'a part the server drew', () => {
	it( 'moves into its box with what its scripts gave it, says each change, and goes back where it stood', () => {
		document.body.innerHTML =
			'<div id="server"><p>before</p><div id="slots"><input name="cbuild_kit[slots][0][label]"></div><p>after</p></div><div id="box"></div>';
		const slots = document.getElementById( 'slots' )!;
		const box = document.getElementById( 'box' )!;
		( slots as HTMLElement & { held?: string } ).held = 'Select2';
		let changes = 0;
		const back = adopt( slots, box, () => changes++ );

		expect( box.firstElementChild ).toBe( slots );
		expect(
			( box.firstElementChild as HTMLElement & { held?: string } ).held,
			'the same element, not a copy'
		).toBe( 'Select2' );
		const input = slots.querySelector( 'input' )!;
		input.dispatchEvent( new Event( 'input', { bubbles: true } ) );
		input.dispatchEvent( new Event( 'change', { bubbles: true } ) );
		expect( changes ).toBe( 2 );

		back();
		expect(
			Array.from(
				document.getElementById( 'server' )!.children,
				( one ) => one.id || one.textContent
			)
		).toEqual( [ 'before', 'slots', 'after' ] );
		input.dispatchEvent( new Event( 'change', { bubbles: true } ) );
		input.dispatchEvent( new Event( 'input', { bubbles: true } ) );
		expect( changes, 'no more once it is back' ).toBe( 2 );
	} );

	it( 'leaves a mark of its own where it stood while it is away', () => {
		document.body.innerHTML =
			'<div id="server"><div id="slots"></div></div><div id="box"></div>';
		const back = adopt(
			document.getElementById( 'slots' )!,
			document.getElementById( 'box' )!,
			() => {}
		);
		const mark = document.getElementById( 'server' )!.firstChild!;
		expect( mark.nodeType ).toBe( Node.COMMENT_NODE );
		expect( ( mark as Comment ).data ).toBe( 'cbuild-drawn' );
		back();
		expect( document.getElementById( 'server' )!.childNodes ).toHaveLength(
			1
		);
	} );

	it( 'is left where it stands while its box, or the part itself, is not on the page', () => {
		for ( const html of [
			'<div id="server"><div id="cbuild-kit-slots"></div></div>',
			`<div id="server"></div><div id="${ boxOf(
				'cbuild-kit-slots'
			) }"></div>`,
		] ) {
			document.body.innerHTML = html;
			const server = document.getElementById( 'server' )!;
			const [ field ] = fieldsOf(
				{ ...description, fields: description.fields.slice( 0, 1 ) },
				undefined,
				drawnEdit( server, () => {} )
			);
			const drawn = run( field!.Edit as () => unknown, {} );
			expect( () => drawn.render() ).not.toThrow();
			expect( document.body.innerHTML ).toBe( html );
			drawn.unmount();
		}
	} );

	it( 'is drawn by its own control in DataForm, which moves it in as it mounts and back as it unmounts', () => {
		// The box as DataForm puts it on the page, from the control's own markup.
		document.body.innerHTML = `<div id="server"><div id="cbuild-kit-slots">Slots as drawn</div></div><div id="app"><div id="${ boxOf(
			'cbuild-kit-slots'
		) }"></div></div>`;
		const server = document.getElementById( 'server' )!;
		const [ field ] = fieldsOf(
			{ ...description, fields: description.fields.slice( 0, 2 ) },
			undefined,
			drawnEdit( server, () => {} )
		);
		const drawn = run( field!.Edit as () => unknown, {} );
		expect( drawn.render() ).toMatchObject( {
			type: 'div',
			props: {
				id: 'cbuild-kit-slots-card',
				className: 'cbuild-form__drawn',
			},
		} );
		expect(
			document.querySelector(
				'#app #cbuild-kit-slots-card #cbuild-kit-slots'
			)
		).not.toBeNull();
		drawn.unmount();
		expect( server.querySelector( '#cbuild-kit-slots' ) ).not.toBeNull();
	} );

	it( 'is refused where nothing is given to show it', () => {
		expect( () => fieldsOf( description ) ).toThrow(
			/shows slots as the server drew it/
		);
	} );
} );

describe( 'a card and a list that carry more', () => {
	it( 'gives a card its sentence, and shows a list only while another field holds one of its values', () => {
		expect( formOf( description ).fields![ 0 ] ).toMatchObject( {
			id: 'rules',
			description: 'Quantities are always checked.',
		} );
		const list = fieldsOf(
			{
				...description,
				fields: description.fields.slice( 2 ),
				kit: {} as never,
			},
			() => () => null
		)[ 0 ]!;
		expect( list.isVisible?.( { plugins: false } ) ).toBe( true );
		expect( list.isVisible?.( { plugins: true } ) ).toBe( false );
	} );
} );

describe( 'leaving after a change inside a part the server drew', () => {
	it( 'warns, though the kit wrote nothing', () => {
		document.body.innerHTML = `<form><div class="cbuild-form"><script type="application/json" class="cbuild-form__description">${ JSON.stringify(
			{ ...description, fields: description.fields.slice( 0, 2 ) }
		) }</script><div class="cbuild-form__server"><div id="cbuild-kit-slots"><input name="cbuild_kit[slots][0][label]"></div><input name="cbuild_kit[assembly][fee]" value="0"></div></div></form>`;
		// A stand-in that draws the drawn field's own control, as DataForm would.
		const draw: Draw = ( where, props: Drawn ) => {
			where.innerHTML = `<div id="${ boxOf( 'cbuild-kit-slots' ) }"></div>`;
			const drawn = run( props.fields[ 0 ]!.Edit as () => unknown, {} );
			drawn.render();
			return { update: () => {}, unmount: drawn.unmount };
		};
		const unmount = mount(
			document.querySelector< HTMLElement >( '.cbuild-form' )!,
			draw
		);
		const leave = () => {
			const event = new Event( 'beforeunload', { cancelable: true } );
			window.dispatchEvent( event );
			return event.defaultPrevented;
		};
		expect( leave() ).toBe( false );
		document
			.querySelector( '.cbuild-form__app input' )!
			.dispatchEvent( new Event( 'change', { bubbles: true } ) );
		expect( leave() ).toBe( true );
		unmount();
	} );
} );
