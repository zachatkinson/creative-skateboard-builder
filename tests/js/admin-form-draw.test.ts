/**
 * The admin kit's drawing of DataForm (draw.ts, D-571): a root per form, drawn again on each edit and taken away; the
 * server's refusals shown once DataForm has set them; and the start each screen makes, which mounts every form but
 * those in the product's variations, which are watched. React's root is the editor's double
 * (tests/js/support/editor.ts), which keeps what it drew; the browser tests draw the real DataForm.
 */
import { DataForm } from '@wordpress/dataviews';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import {
	draw,
	mountAll,
	refusals,
	reveal,
	watchVariations,
} from '../../assets/src/admin/form/draw';
import type { Drawn } from '../../assets/src/admin/form/mount';
import { roots, type Element } from './support/editor';

const refused = { custom: { type: 'invalid', message: 'No.' } };

const description = {
	id: 'cbuild-settings',
	fields: [
		{
			id: 'lead_days',
			name: 'cbuild[lead_days]',
			label: 'Assembly time',
			type: 'integer',
			value: '3',
		},
	],
	cards: [],
	errors: {},
};

/**
 * A described form's markup.
 *
 * @param id The form's id.
 */
const kit = ( id = 'cbuild-settings' ) =>
	`<div class="cbuild-form" data-cbuild-form="${ id }"><script type="application/json" class="cbuild-form__description">${ JSON.stringify(
		{ ...description, id }
	) }</script><div class="cbuild-form__server"><input type="text" name="cbuild[lead_days]" value="3"></div></div>`;

let frames: FrameRequestCallback[];

beforeEach( () => {
	roots.splice( 0 );
	frames = [];
	vi.stubGlobal(
		'requestAnimationFrame',
		( callback: FrameRequestCallback ) => frames.push( callback )
	);
} );

afterEach( () => {
	vi.unstubAllGlobals();
	document.body.innerHTML = '';
} );

/** Runs the frames asked for; those they ask for wait for the next. */
function frame(): void {
	frames.splice( 0 ).forEach( ( callback ) => callback( 0 ) );
}

/**
 * A box of controls, so many of them invalid.
 *
 * @param invalid How many are invalid.
 * @param valid   How many are not.
 */
function box( invalid: number, valid = 1 ): HTMLElement {
	const where = document.createElement( 'div' );
	for ( let one = 0; one < invalid + valid; one++ ) {
		const input = document.createElement( 'input' );
		input.required = one < invalid;
		where.append( input );
	}
	document.body.append( where );
	return where;
}

/**
 * Counts the `invalid` events each control in a box is sent.
 *
 * @param where The box.
 */
function heard( where: HTMLElement ): number[] {
	const counts = Array.from( where.querySelectorAll( 'input' ), () => 0 );
	where
		.querySelectorAll( 'input' )
		.forEach( ( input, at ) =>
			input.addEventListener( 'invalid', () => counts[ at ]!++ )
		);
	return counts;
}

describe( 'drawing DataForm', () => {
	it( 'draws DataForm into a root of the box, again with each edit, and takes it away', () => {
		const where = box( 0 );
		const props = { validity: undefined } as unknown as Drawn;
		const drawing = draw( where, props );
		const root = roots[ 0 ]!;
		expect( root.where ).toBe( where );
		expect( root.rendered ).toHaveLength( 1 );
		const first = root.rendered[ 0 ] as Element;
		expect( first.type ).toBe( DataForm );
		expect( first.props ).toBe( props );
		const next = { validity: {} } as unknown as Drawn;
		drawing.update( next );
		expect( root.rendered ).toHaveLength( 2 );
		expect( ( root.rendered[ 1 ] as Element ).type ).toBe( DataForm );
		expect( ( root.rendered[ 1 ] as Element ).props ).toBe( next );
		expect( root.unmounted ).toBe( false );
		drawing.unmount();
		expect( root.unmounted ).toBe( true );
	} );

	it( "shows the server's refusals it was drawn with", () => {
		const where = box( 1 );
		const counts = heard( where );
		draw( where, { validity: { lead_days: refused } } as unknown as Drawn );
		frame();
		expect( counts ).toEqual( [ 1, 0 ] );
	} );
} );

describe( 'counting the refusals', () => {
	it( 'counts none in what is not an object', () => {
		expect( refusals( null ) ).toBe( 0 );
		expect( refusals( 'refused' ) ).toBe( 0 );
		expect( refusals( {} ) ).toBe( 0 );
	} );

	it( 'counts a card by the fields in it, and anything else as one field', () => {
		expect(
			refusals( {
				main: { children: { a: refused, b: refused } },
				c: refused,
				d: null,
				e: 'No.',
			} )
		).toBe( 5 );
		expect( refusals( { main: { children: {} } } ) ).toBe( 0 );
	} );
} );

describe( 'showing the refusals', () => {
	it( 'waits for nothing where nothing was refused', () => {
		reveal( box( 1 ), 0 );
		expect( frames ).toHaveLength( 0 );
	} );

	it( 'sends each invalid control an invalid event once each refused one holds its message, a frame on', () => {
		const where = box( 2 );
		const counts = heard( where );
		reveal( where, 2 );
		expect( counts ).toEqual( [ 0, 0, 0 ] );
		frame();
		expect( counts ).toEqual( [ 1, 1, 0 ] );
		expect( frames ).toHaveLength( 0 );
	} );

	it( 'waits frame by frame while fewer controls are invalid than were refused, then shows them', () => {
		const where = box( 0, 2 );
		const counts = heard( where );
		reveal( where, 2, 5 );
		frame();
		frame();
		expect( counts ).toEqual( [ 0, 0 ] );
		expect( frames ).toHaveLength( 1 );
		where.querySelectorAll( 'input' ).forEach( ( input ) => {
			input.required = true;
		} );
		frame();
		expect( counts ).toEqual( [ 1, 1 ] );
		expect( frames ).toHaveLength( 0 );
	} );

	it( 'shows what there is once its frames run out', () => {
		const where = box( 1 );
		const counts = heard( where );
		reveal( where, 3, 2 );
		frame();
		frame();
		expect( counts ).toEqual( [ 0, 0 ] );
		frame();
		expect( counts ).toEqual( [ 1, 0 ] );
		expect( frames ).toHaveLength( 0 );
	} );

	it( 'waits 60 frames at most by default', () => {
		const where = box( 0 );
		reveal( where, 1 );
		for ( let one = 0; one < 61; one++ ) {
			expect( frames ).toHaveLength( 1 );
			frame();
		}
		expect( frames ).toHaveLength( 0 );
	} );
} );

describe( 'mounting the forms on a page', () => {
	it( 'mounts every form inside a part of the page but those in the variations, and gives each back', () => {
		document.body.innerHTML = `<section id="one">${ kit( 'a' ) }<div class="woocommerce_variations">${ kit(
			'v'
		) }</div></section>${ kit( 'b' ) }`;
		const back = mountAll( document.getElementById( 'one' )! );
		expect( back ).toHaveLength( 1 );
		expect(
			Array.from(
				document.querySelectorAll( '.cbuild-form__app' ),
				( app ) =>
					app.closest< HTMLElement >( '.cbuild-form' )!.dataset
						.cbuildForm
			)
		).toEqual( [ 'a' ] );
		expect( roots ).toHaveLength( 1 );
		back.forEach( ( one ) => one() );
		expect( document.querySelectorAll( '.cbuild-form__app' ) ).toHaveLength(
			0
		);
		const all = mountAll();
		expect( all ).toHaveLength( 2 );
		all.forEach( ( one ) => one() );
	} );

	// ALL-H-7 (D-3345): one form that can't be read costs that form alone, left as the server drew it, and why is
	// reported; the forms after it mount, as the variations' do (D-2425).
	it( 'mounts the forms after one that throws, and reports why', () => {
		const reported = vi.fn();
		vi.stubGlobal( 'reportError', reported );
		document.body.innerHTML = `${ kit( 'a' ).replace(
			JSON.stringify( { ...description, id: 'a' } ),
			'{'
		) }${ kit( 'b' ) }`;
		const back = mountAll();
		expect( back ).toHaveLength( 1 );
		expect(
			Array.from(
				document.querySelectorAll( '.cbuild-form__app' ),
				( app ) =>
					app.closest< HTMLElement >( '.cbuild-form' )!.dataset
						.cbuildForm
			)
		).toEqual( [ 'b' ] );
		expect( reported ).toHaveBeenCalledOnce();
		back.forEach( ( one ) => one() );
	} );

	// ALL-H-7 (D-3345): a form whose drawing throws gives the page back, the server's controls shown, before it says why.
	it( 'gives the server’s form back where DataForm can’t be drawn', () => {
		const reported = vi.fn();
		vi.stubGlobal( 'reportError', reported );
		document.body.innerHTML = kit( 'a' );
		const failing = vi.spyOn( roots, 'push' ).mockImplementation( () => {
			throw new Error( 'not drawn' );
		} );
		expect( mountAll() ).toHaveLength( 0 );
		failing.mockRestore();
		expect( reported ).toHaveBeenCalledOnce();
		expect( document.querySelector( '.cbuild-form__app' ) ).toBeNull();
		expect(
			document.querySelector< HTMLElement >( '.cbuild-form__server' )!
				.hidden
		).toBe( false );
	} );

	it( "watches the variations' panel and mounts each kit in it as it is ready", () => {
		document.body.innerHTML = `<div class="woocommerce_variations">${ kit(
			'v'
		) }${ kit( 'w' ) }</div>`;
		const stop = watchVariations(
			document,
			( one ) => 'v' === one.dataset.cbuildForm
		);
		expect(
			Array.from(
				document.querySelectorAll( '.cbuild-form__app' ),
				( app ) =>
					app.closest< HTMLElement >( '.cbuild-form' )!.dataset
						.cbuildForm
			)
		).toEqual( [ 'v' ] );
		stop();
		expect( document.querySelectorAll( '.cbuild-form__app' ) ).toHaveLength(
			0
		);
		expect( roots[ 0 ]!.unmounted ).toBe( true );
	} );

	it( 'watches nothing where the page has no variations', () => {
		document.body.innerHTML = kit( 'a' );
		const stop = watchVariations();
		expect( document.querySelectorAll( '.cbuild-form__app' ) ).toHaveLength(
			0
		);
		expect( stop() ).toBeUndefined();
	} );
} );
