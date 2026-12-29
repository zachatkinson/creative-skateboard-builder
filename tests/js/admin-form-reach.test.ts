/**
 * The admin kit's way to a field an address names (docs/ADMIN-KIT.md): a page whose links name the server's controls
 * by their ids, as the Catalogue check's do on Part specs (`#cbuild-spec-<key>`), finds DataForm's control for the
 * same field while the kit is mounted, opening the card or the group it is in (D-620). DataForm is stood in for by
 * markup drawn as it draws its own.
 */
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { reach } from '../../assets/src/admin/form/reach';
import { summarise } from '../../assets/src/admin/form/summary';

const description = {
	id: 'cbuild-part-specs',
	fields: [
		{
			id: 'deck_width',
			name: 'cbuild_specs[deck_width]',
			label: 'Deck width',
			type: 'text',
			value: '',
		},
		{
			id: 'wheel_diameter',
			name: 'cbuild_specs[wheel_diameter]',
			label: 'Wheel diameter',
			type: 'text',
			value: '',
		},
		{
			id: 'not_offered',
			name: 'cbuild_not_offered',
			label: 'Not offered in the builder',
			type: 'boolean',
			value: '',
		},
	],
	cards: [
		{ id: 'deck', label: 'Deck', fields: [ 'deck_width' ], open: true },
		{
			id: 'wheels',
			label: 'Wheels',
			fields: [ 'wheel_diameter' ],
			open: false,
		},
	],
	errors: {},
};

const server = `<div class="cbuild-form__server" hidden>
	<input id="cbuild-spec-deck-width" name="cbuild_specs[deck_width]">
	<input id="cbuild-spec-wheel-diameter" name="cbuild_specs[wheel_diameter]">
	<input id="cbuild-spec-not-offered" type="checkbox" name="cbuild_not_offered" value="1">
	<input id="cbuild-spec-unknown" name="cbuild_specs[unknown]">
</div>`;

beforeEach( () => {
	document.body.innerHTML = `<div class="cbuild-form" data-cbuild-form="cbuild-part-specs">
		<script type="application/json" class="cbuild-form__description">${ JSON.stringify( description ) }</script>
		<div class="cbuild-form__app">
			<div class="card"><button type="button" aria-expanded="true">Deck</button>
				<label for="dataform-1">Deck width</label><input id="dataform-1"></div>
			<div class="card wheels"><button type="button" aria-expanded="false">Wheels</button></div>
			<details><summary>In the builder</summary>
				<label for="dataform-3">Not offered in the builder</label><input id="dataform-3" type="checkbox"></details>
		</div>
		${ server }
	</div>`;
	const wheels =
		document.querySelector< HTMLButtonElement >( '.wheels button' )!;
	// The card draws its fields once opened, a frame later, as DataForm's does.
	wheels.addEventListener( 'click', () => {
		wheels.setAttribute( 'aria-expanded', 'true' );
		requestAnimationFrame( () =>
			wheels.insertAdjacentHTML(
				'afterend',
				'<label for="dataform-2">Wheel diameter</label><input id="dataform-2">'
			)
		);
	} );
} );

afterEach( () => {
	document.body.innerHTML = '';
} );

const named = ( id: string ) => document.getElementById( id )!;

describe( 'reaching a field an address names', () => {
	it( "moves focus to DataForm's control for the server's control the address names", async () => {
		const found = await reach( named( 'cbuild-spec-deck-width' ) );
		expect( found?.id ).toBe( 'dataform-1' );
		expect( found?.ownerDocument.activeElement ).toBe( found );
	} );

	it( 'opens the card the field is in, and waits for its fields to be drawn', async () => {
		const found = await reach( named( 'cbuild-spec-wheel-diameter' ) );
		expect(
			document
				.querySelector( '.wheels button' )!
				.getAttribute( 'aria-expanded' )
		).toBe( 'true' );
		expect( found?.id ).toBe( 'dataform-2' );
		expect( found?.ownerDocument.activeElement ).toBe( found );
	} );

	it( 'opens the group the field is folded into', async () => {
		const found = await reach( named( 'cbuild-spec-not-offered' ) );
		expect( document.querySelector( 'details' )!.open ).toBe( true );
		// TJS-27: the field DataForm drew for it, not any control.
		expect( found?.id ).toBe( 'dataform-3' );
		expect( found?.ownerDocument.activeElement ).toBe( found );
	} );

	it( 'finds nothing for a control the description does not name, or a kit not mounted', async () => {
		expect( await reach( named( 'cbuild-spec-unknown' ), 2 ) ).toBeNull();
		document.querySelector( '.cbuild-form__app' )!.remove();
		expect(
			await reach( named( 'cbuild-spec-deck-width' ), 2 )
		).toBeNull();
		document
			.querySelector( '.cbuild-form' )!
			.replaceWith(
				...Array.from(
					document.querySelector( '.cbuild-form__server' )!.children
				)
			);
		expect(
			await reach( named( 'cbuild-spec-deck-width' ), 2 )
		).toBeNull();
	} );

	it( 'moves focus without scrolling, the page staying where the link left it', async () => {
		const focus = vi.spyOn( named( 'dataform-1' ), 'focus' );
		await reach( named( 'cbuild-spec-deck-width' ) );
		expect( focus ).toHaveBeenCalledWith( { preventScroll: true } );
	} );

	it( 'opens every group the field is folded into, one inside another', async () => {
		const outer = document.createElement( 'details' );
		const inner = document.querySelector( 'details' )!;
		inner.replaceWith( outer );
		outer.append( inner );
		const found = await reach( named( 'cbuild-spec-not-offered' ) );
		expect( [ outer.open, inner.open ] ).toEqual( [ true, true ] );
		expect( found?.id ).toBe( 'dataform-3' );
	} );

	it( "opens a card by its toggle's words, read without the space around them", async () => {
		const wheels = document.querySelector( '.wheels button' )!;
		wheels.textContent = '\n\t Wheels (2 fields) ';
		expect(
			( await reach( named( 'cbuild-spec-wheel-diameter' ) ) )?.id
		).toBe( 'dataform-2' );
	} );

	it( 'waits, frame by frame, for a field in a card already open, and gives up once its frames run out', async () => {
		const frames: FrameRequestCallback[] = [];
		vi.stubGlobal(
			'requestAnimationFrame',
			( callback: FrameRequestCallback ) => frames.push( callback )
		);
		const wheels = document.querySelector( '.wheels button' )!;
		wheels.setAttribute( 'aria-expanded', 'true' );
		let found: HTMLElement | null | undefined;
		void reach( named( 'cbuild-spec-wheel-diameter' ), 2 ).then(
			( one ) => {
				found = one;
			}
		);
		for ( let one = 0; one < 2; one++ ) {
			expect( frames ).toHaveLength( 1 );
			frames.splice( 0 ).forEach( ( callback ) => callback( 0 ) );
		}
		expect( frames ).toHaveLength( 0 );
		await Promise.resolve();
		expect( found ).toBeNull();
		vi.unstubAllGlobals();
	} );

	// ADM-25 (D-3899): the look that finds the field is the last; it lands once and asks no frame more.
	it( 'stops looking once it finds the field, landing on it once', async () => {
		const frames: FrameRequestCallback[] = [];
		vi.stubGlobal(
			'requestAnimationFrame',
			( callback: FrameRequestCallback ) => frames.push( callback )
		);
		const focus = vi.spyOn( named( 'dataform-1' ), 'focus' );
		const found = await reach( named( 'cbuild-spec-deck-width' ), 5 );
		expect( found?.id ).toBe( 'dataform-1' );
		expect( frames ).toHaveLength( 0 );
		expect( focus ).toHaveBeenCalledOnce();
		vi.unstubAllGlobals();
	} );

	// F4-3 (D-3938): a summary's link to a field in a card the staff shut finds no control drawn; on a screen where
	// nothing hears the address (Settings, Import, Spec tables), the link reaches the field itself, opening its card.
	it( "takes a summary's link to a field in a shut card there, opening the card", async () => {
		const kit = document.querySelector< HTMLElement >( '.cbuild-form' )!;
		kit.insertAdjacentHTML(
			'afterbegin',
			'<div class="cbuild-form__summary" tabindex="-1"><a href="#cbuild-spec-wheel-diameter" data-cbuild-field="wheel_diameter">Wheel diameter: No.</a></div>'
		);
		summarise(
			kit,
			kit.querySelector< HTMLElement >( '.cbuild-form__app' )!,
			new Map( [ [ 'wheel_diameter', 'Wheel diameter' ] ] )
		);
		const followed = kit
			.querySelector( '[data-cbuild-field]' )!
			.dispatchEvent(
				new MouseEvent( 'click', { bubbles: true, cancelable: true } )
			);
		expect( followed ).toBe( false );
		await vi.waitFor( () =>
			expect( kit.ownerDocument.activeElement?.id ).toBe( 'dataform-2' )
		);
		expect(
			document
				.querySelector( '.wheels button' )!
				.getAttribute( 'aria-expanded' )
		).toBe( 'true' );
	} );

	it( "leaves to the page a summary's link to a shut card's field whose address is not in the mount, or is none", () => {
		const kit = document.querySelector< HTMLElement >( '.cbuild-form' )!;
		kit.insertAdjacentHTML(
			'afterbegin',
			'<div class="cbuild-form__summary" tabindex="-1"><a id="out" href="#elsewhere" data-cbuild-field="wheel_diameter">Wheel diameter: No.</a><a id="bare" data-cbuild-field="wheel_diameter">Wheel diameter: No.</a></div>'
		);
		document.body.insertAdjacentHTML(
			'beforeend',
			'<input id="elsewhere">'
		);
		summarise(
			kit,
			kit.querySelector< HTMLElement >( '.cbuild-form__app' )!,
			new Map( [ [ 'wheel_diameter', 'Wheel diameter' ] ] )
		);
		for ( const id of [ 'out', 'bare' ] ) {
			expect(
				document.getElementById( id )!.dispatchEvent(
					new MouseEvent( 'click', {
						bubbles: true,
						cancelable: true,
					} )
				)
			).toBe( true );
		}
		expect(
			document
				.querySelector( '.wheels button' )!
				.getAttribute( 'aria-expanded' )
		).toBe( 'false' );
	} );

	it( 'waits for a field in no card, and gives up', async () => {
		const loose = { ...description, cards: [] };
		document.querySelector( 'script' )!.textContent =
			JSON.stringify( loose );
		document.querySelector( '.wheels' )!.remove();
		expect(
			await reach( named( 'cbuild-spec-wheel-diameter' ), 1 )
		).toBeNull();
	} );
} );

// The admin styling research's Should 6 (D-1066): Part specs' Picture is a card of the kit holding a part the server
// drew, whose ID field the script hides where it opens the Media Library. An address that names the field opens the
// card and lands on the field, or on the part's first control shown where the field is hidden.
describe( 'reaching a control inside a part the server drew', () => {
	beforeEach( () => {
		const drawn = {
			...description,
			fields: [
				...description.fields,
				{
					id: 'picture',
					name: '',
					label: 'Picture',
					type: 'text',
					value: '',
					control: 'drawn',
					drawn: 'cbuild-spec-layer-picture',
				},
			],
			cards: [
				...description.cards,
				{
					id: 'picture',
					label: 'Picture',
					fields: [ 'picture' ],
					open: false,
				},
			],
		};
		document.querySelector( 'script' )!.textContent =
			JSON.stringify( drawn );
		document.querySelector( '.cbuild-form__server' )!.insertAdjacentHTML(
			'beforeend',
			`<div id="cbuild-spec-layer-picture">
					<p class="field"><input id="cbuild-spec-layer" name="cbuild_layer"></p>
					<p><button type="button" class="choose" hidden>Choose</button><button type="button" class="remove">Remove</button></p>
				</div>`
		);
		const app = document.querySelector( '.cbuild-form__app' )!;
		app.insertAdjacentHTML(
			'beforeend',
			'<div class="card picture"><button type="button" aria-expanded="false">Picture</button></div>'
		);
		const toggle =
			app.querySelector< HTMLButtonElement >( '.picture button' )!;
		// The card moves the part in once it is drawn, a frame after it opens, as drawn.ts does.
		toggle.addEventListener( 'click', () => {
			toggle.setAttribute( 'aria-expanded', 'true' );
			requestAnimationFrame( () =>
				toggle.after( named( 'cbuild-spec-layer-picture' ) )
			);
		} );
	} );

	it( 'opens its card and moves focus to the control, once the part is in the card', async () => {
		const found = await reach( named( 'cbuild-spec-layer' ) );
		expect( found?.id ).toBe( 'cbuild-spec-layer' );
		expect( found?.closest( '.cbuild-form__app' ) ).not.toBeNull();
		expect( found?.ownerDocument.activeElement ).toBe( found );
	} );

	it( "moves to the part's first control shown where the control is hidden", async () => {
		named( 'cbuild-spec-layer' ).closest( 'p' )!.hidden = true;
		const found = await reach( named( 'cbuild-spec-layer' ) );
		expect( found?.className ).toBe( 'remove' );
		expect( found?.ownerDocument.activeElement ).toBe( found );
	} );

	it( 'reaches a field of another card as before, whatever parts the description has', async () => {
		expect( ( await reach( named( 'cbuild-spec-deck-width' ) ) )?.id ).toBe(
			'dataform-1'
		);
		named( 'cbuild-spec-layer-picture' ).remove();
		expect( ( await reach( named( 'cbuild-spec-deck-width' ) ) )?.id ).toBe(
			'dataform-1'
		);
	} );

	it( 'gives up where the card never draws the part', async () => {
		document.querySelector( '.picture button' )!.replaceWith(
			Object.assign( document.createElement( 'button' ), {
				textContent: 'Picture',
			} )
		);
		// Not while the part is still in the server's form, shown or not.
		document.querySelector< HTMLElement >(
			'.cbuild-form__server'
		)!.hidden = false;
		expect( await reach( named( 'cbuild-spec-layer' ), 2 ) ).toBeNull();
	} );
} );
