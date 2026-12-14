/**
 * The room a pick's answer may need, kept from the press until the shopper's next press (#228, D-2213, D-2616): the
 * picked card's line for its smart swaps, each card's room for its change, the bar's estimate's height, and the
 * step's height where the answer moves the builder on to another step.
 */
import { afterEach, describe, expect, expectTypeOf, it, vi } from 'vitest';
import {
	carry,
	forgetEstimate,
	keep,
	measureEstimate,
	reserve,
	roomGone,
} from '../../assets/src/builder/held-room';
import { rooted } from '../../assets/src/builder/root';
import type { Shown } from '../../assets/src/builder/shape';

interface Card {
	value: string;
	hasSwaps?: boolean;
	swapsHeld?: boolean;
	deltaHeld?: boolean;
	upload?: string;
	hasUpload?: boolean;
	uploadHeld?: boolean;
}

/**
 * A view of a step with these cards.
 *
 * @param slot    The step's slot.
 * @param cards   The cards.
 * @param compact Whether its cards are compact, as the deck step's are.
 */
const viewOf = ( slot: string, cards: Card[], compact = false ): Shown =>
	( { step: { slot, compact, options: cards } } ) as unknown as Shown;

const cardsOf = ( view: Shown ): Card[] =>
	( view.step as unknown as { options: Card[] } ).options;

afterEach( () => {
	forgetEstimate();
	vi.useRealTimers();
	rooted( null );
	document.body.innerHTML = '';
} );

describe( 'the room a pick’s answer may need (#228)', () => {
	it( 'keeps a line on the card picked at the press, and takes the swaps off every other card then', () => {
		const view = viewOf( 'wheels', [
			{ value: '7', hasSwaps: true },
			{ value: '8', hasSwaps: false },
			{ value: '9' },
		] );
		reserve( view, '8' );
		// And every card keeps the room of the step's longest change, which the answer's words take (D-2616).
		expect( cardsOf( view ) ).toEqual( [
			{ value: '7', hasSwaps: false, swapsHeld: false, deltaHeld: true },
			{ value: '8', hasSwaps: false, swapsHeld: true, deltaHeld: true },
			{ value: '9', hasSwaps: false, swapsHeld: false, deltaHeld: true },
		] );
	} );

	it( 'keeps no line and no change where the slot is left empty, as No risers leaves it', () => {
		const view = viewOf( 'risers', [ { value: '3', hasSwaps: true } ] );
		reserve( view, '0' );
		expect( cardsOf( view ) ).toEqual( [
			{ value: '3', hasSwaps: false, swapsHeld: false, deltaHeld: false },
		] );
	} );

	it( 'keeps no line on the deck step, as a deck is never swapped (#135), and no change on its compact cards', () => {
		const view = viewOf( 'deck', [ { value: '8', hasSwaps: true } ], true );
		reserve( view, '8' );
		expect( cardsOf( view ) ).toEqual( [
			{
				value: '8',
				hasSwaps: false,
				swapsHeld: false,
				deltaHeld: false,
				hasUpload: false,
				uploadHeld: false,
			},
		] );
	} );

	// COH-T-2 (D-2814): the deck's answer gave the picked card the line of its link to the upload, 44 px on a phone,
	// which moved every card under it.
	it( 'keeps the upload’s line on the deck picked where its deck takes a graphic, and takes the last pick’s link off', () => {
		const decks = (): Card[] => [
			{ value: '7', upload: 'Upload your graphic', hasUpload: true },
			{ value: '8', upload: 'Upload your graphic', hasUpload: false },
			{ value: '9', upload: '', hasUpload: false },
			{ value: '10' },
		];
		const held = ( view: Shown ) =>
			cardsOf( view ).map( ( card ) => [
				card.hasUpload,
				card.uploadHeld,
			] );
		const view = viewOf( 'deck', decks(), true );
		reserve( view, '8' );
		expect( held( view ) ).toEqual( [
			[ false, false ],
			[ false, true ],
			[ false, false ],
			[ false, false ],
		] );
		// A deck that takes no graphic keeps none, with words or with none sent.
		for ( const plain of [ '9', '10' ] ) {
			const other = viewOf( 'deck', decks(), true );
			reserve( other, plain );
			expect( held( other ) ).toEqual( [
				[ false, false ],
				[ false, false ],
				[ false, false ],
				[ false, false ],
			] );
		}
		// The editor shown with nothing on the deck, as after a first pick: the next deck's answer brings the link too.
		const open = {
			...viewOf( 'deck', decks(), true ),
			graphic: { art: { shown: false }, kept: '', closed: false },
		} as unknown as Shown;
		reserve( open, '8' );
		expect( cardsOf( open )[ 1 ]?.uploadHeld ).toBe( true );
	} );

	it.each( [
		[ 'is placed on the deck', { art: { shown: true }, kept: '' } ],
		[
			'waits for a deck that takes one',
			{ art: { shown: false }, kept: 'Your graphic is kept.' },
		],
		[
			'can’t be uploaded, no editor saving it',
			{ art: { shown: false }, kept: '', closed: true },
		],
	] )(
		'keeps no upload’s line where the shopper’s graphic %s, as the answer brings no link',
		( _name, graphic ) => {
			const view = {
				...viewOf(
					'deck',
					[ { value: '8', upload: 'Upload your graphic' } ],
					true
				),
				graphic,
			} as unknown as Shown;
			reserve( view, '8' );
			expect( cardsOf( view )[ 0 ]?.uploadHeld ).toBe( false );
		}
	);

	it( 'keeps the upload’s line off every other step’s cards, which have none', () => {
		const view = viewOf( 'wheels', [
			{ value: '8', upload: 'Upload your graphic', hasUpload: true },
		] );
		reserve( view, '8' );
		expect( cardsOf( view )[ 0 ] ).toEqual( {
			value: '8',
			upload: 'Upload your graphic',
			hasUpload: true,
			hasSwaps: false,
			swapsHeld: true,
			deltaHeld: true,
		} );
	} );

	it( 'keeps the upload’s line through the answer, shown or not, and gives it back at the next press', () => {
		const before = viewOf( 'deck', [
			{ value: '7', uploadHeld: false },
			{ value: '8', uploadHeld: true },
		] );
		const after = viewOf( 'deck', [
			{ value: '7', hasUpload: false },
			{ value: '8', hasUpload: true },
		] );
		carry( before, after );
		expect( cardsOf( after ) ).toEqual( [
			{ value: '7', hasUpload: false },
			{ value: '8', hasUpload: true, uploadHeld: true },
		] );
		roomGone( after );
		expect( cardsOf( after ) ).toEqual( [
			{ value: '7', hasUpload: false },
			{ value: '8', hasUpload: true, uploadHeld: false },
		] );
	} );

	// #320 (D-3100): the answer that shows the link shows the editor under the list too, and on a tablet whose list is
	// short it pushed the theme's footer down by 0.131.
	describe( 'the editor’s room', () => {
		type Editor = { shown: boolean; held?: boolean };
		const deckView = ( shown: boolean, slot = 'deck' ): Shown =>
			( {
				...viewOf(
					slot,
					[
						{ value: '8', upload: 'Upload your graphic' },
						{ value: '9', upload: '' },
					],
					true
				),
				graphic: {
					shown,
					art: { shown: false },
					kept: '',
					closed: false,
				},
			} ) as unknown as Shown;
		const editorOf = ( view: Shown ): Editor =>
			view.graphic as unknown as Editor;

		it( 'is kept at the press of a deck whose answer shows it, and not of one whose answer does not', () => {
			const taking = deckView( false );
			reserve( taking, '8' );
			expect( editorOf( taking ).held, 'a deck that takes one' ).toBe(
				true
			);
			const plain = deckView( false );
			reserve( plain, '9' );
			expect( editorOf( plain ).held, 'a deck that takes none' ).toBe(
				false
			);
			// After a pick that held it, a press of a deck that takes none gives it back.
			reserve( taking, '9' );
			expect( editorOf( taking ).held, 'pressed again' ).toBe( false );
		} );

		it( 'is not kept where the editor shows already, or the answer brings no link', () => {
			const open = deckView( true );
			reserve( open, '8' );
			expect( editorOf( open ).held, 'shown already' ).toBe( false );
			const placed = deckView( false );
			(
				placed.graphic as unknown as { art: { shown: boolean } }
			 ).art.shown = true;
			reserve( placed, '8' );
			expect( editorOf( placed ).held, 'a graphic placed' ).toBe( false );
		} );

		it( 'is left alone at another step’s press', () => {
			const wheels = deckView( false, 'wheels' );
			reserve( wheels, '8' );
			expect( editorOf( wheels ).held ).toBeUndefined();
			// A view with no editor, as a kit that offers none, is left alone too.
			const none = viewOf(
				'deck',
				[ { value: '8', upload: 'x' } ],
				true
			);
			reserve( none, '8' );
			expect( none.graphic ).toBeUndefined();
		} );

		it( 'is kept through the answer and given back at the next press', () => {
			const before = deckView( false );
			reserve( before, '8' );
			const after = deckView( true );
			carry( before, after );
			expect( editorOf( after ).held ).toBe( true );
			roomGone( after );
			expect( editorOf( after ).held ).toBe( false );
			// An answer from a press that kept none keeps none.
			const none = deckView( true );
			carry( deckView( false ), none );
			expect( editorOf( none ).held ).toBeUndefined();
			// Nor does a view with no editor, given back or carried to.
			const bare = viewOf( 'deck', [] );
			carry( before, bare );
			roomGone( bare );
			expect( bare.graphic ).toBeUndefined();
		} );
	} );

	// N5 (D-3150): a bare stage scrolls with the page at its outline's height (#82), and the first part's answer made it
	// the sticky strip, 200 px taller, which pushed the panel and the theme's footer down on a tablet by 0.134.
	describe( 'the stage’s room', () => {
		type Picture = { captioned: boolean; held?: boolean };
		const pictured = ( captioned: boolean, slot = 'deck' ): Shown =>
			( {
				...viewOf( slot, [ { value: '8' } ], true ),
				picture: { captioned },
			} ) as unknown as Shown;
		const pictureOf = ( view: Shown ): Picture =>
			view.picture as unknown as Picture;

		it( 'is kept at a part’s press while the stage is bare, on any step, and not where a part shows', () => {
			const bare = pictured( false );
			reserve( bare, '8' );
			expect( pictureOf( bare ).held, 'bare' ).toBe( true );
			const risers = pictured( false, 'risers' );
			reserve( risers, '8' );
			expect( pictureOf( risers ).held, 'another step' ).toBe( true );
			const shown = pictured( true );
			reserve( shown, '8' );
			expect( pictureOf( shown ).held, 'a part shown' ).toBeUndefined();
		} );

		it( 'is not kept where the slot is left empty, whose answer shows no part, or where the view has no picture', () => {
			const empty = pictured( false, 'risers' );
			reserve( empty, '0' );
			expect( pictureOf( empty ).held ).toBeUndefined();
			const none = viewOf( 'deck', [ { value: '8' } ], true );
			reserve( none, '8' );
			expect( none.picture ).toBeUndefined();
		} );

		it( 'is kept through an answer that shows no part, on any step, and given back at the next press', () => {
			const before = pictured( false );
			reserve( before, '8' );
			const refused = pictured( false, 'trucks' );
			carry( before, refused );
			expect( pictureOf( refused ).held, 'no part shown' ).toBe( true );
			roomGone( refused );
			expect( pictureOf( refused ).held, 'the next press' ).toBe( false );
			// An answer that shows a part needs none, and a press that kept none keeps none.
			const answered = pictured( true );
			carry( before, answered );
			expect( pictureOf( answered ).held ).toBeUndefined();
			const kept = pictured( false );
			carry( pictured( false ), kept );
			expect( pictureOf( kept ).held ).toBeUndefined();
			// Nor does a view with no picture, given back or carried to.
			const blank = viewOf( 'deck', [] );
			carry( before, blank );
			roomGone( blank );
			expect( blank.picture ).toBeUndefined();
		} );
	} );

	it( 'keeps the change on cards that are not compact, whatever their step', () => {
		const view = viewOf( 'deck', [ { value: '8' } ] );
		reserve( view, '8' );
		expect( cardsOf( view )[ 0 ]?.deltaHeld ).toBe( true );
	} );

	it( 'keeps the bar’s estimate at its height as drawn from the press until the next, reading no layout at the press', () => {
		vi.useFakeTimers();
		document.body.innerHTML =
			'<div class="cbuild"><p class="cbuild-bar__estimate" style="min-block-size: 50px"></p></div>';
		rooted( document.querySelector< HTMLElement >( '.cbuild' ) );
		const estimate = document.querySelector< HTMLElement >(
			'.cbuild-bar__estimate'
		)!;
		// Its own height, as laid out without the room kept.
		const read = vi.fn(
			() =>
				( {
					height: '' === estimate.style.minBlockSize ? 35.5 : 50,
				} ) as DOMRect
		);
		estimate.getBoundingClientRect = read;
		const view = viewOf( 'grip', [] );
		// Nothing read yet: the press keeps nothing, and gives back what the page had.
		reserve( view, '8' );
		expect( estimate.style.minBlockSize ).toBe( '' );
		estimate.style.minBlockSize = '50px';
		measureEstimate();
		expect(
			read,
			'read in the frame after, not at once'
		).not.toHaveBeenCalled();
		vi.runAllTimers();
		expect( read ).toHaveBeenCalledTimes( 1 );
		expect( estimate.style.minBlockSize, 'the room kept put back' ).toBe(
			'50px'
		);
		roomGone( view );
		expect( estimate.style.minBlockSize ).toBe( '' );
		reserve( view, '8' );
		expect( estimate.style.minBlockSize ).toBe( '35.5px' );
		expect( read, 'the press reads no layout' ).toHaveBeenCalledTimes( 1 );
		roomGone( view );
		// A new page has read nothing yet, and keeps nothing.
		forgetEstimate();
		reserve( view, '8' );
		expect( estimate.style.minBlockSize ).toBe( '' );
		// A builder with no bar keeps nothing, and reads nothing.
		estimate.remove();
		measureEstimate();
		vi.runAllTimers();
		reserve( view, '8' );
		roomGone( view );
		expect( read ).toHaveBeenCalledTimes( 1 );
	} );

	// The 1.9.0 audit's JS-3 (D-2261): the room's fields are the state route's, typed by its schema, not cast.
	it( 'reads the cards as the state types them', () => {
		type Option = Shown[ 'step' ][ 'options' ][ number ];
		expectTypeOf< Option[ 'swapsHeld' ] >().toEqualTypeOf<
			boolean | undefined
		>();
		// The server sends both on every card (COH-C-1, D-2350); the store alone sets swapsHeld.
		expectTypeOf< Option[ 'hasSwaps' ] >().toEqualTypeOf< boolean >();
		expectTypeOf< Option[ 'value' ] >().toEqualTypeOf< string >();
		// And the room writes them on the view's own cards, as the state has them.
		const view = viewOf( 'deck', [ { value: '8', hasSwaps: true } ] );
		reserve( view, '8' );
		const [ held ] = view.step.options as Option[];
		expect( [ held?.value, held?.hasSwaps, held?.swapsHeld ] ).toEqual( [
			'8',
			false,
			false,
		] );
	} );

	it( 'leaves a view with no cards as it is', () => {
		// The review's step lists none, as the state route gives it (StepView::none(); JS-3, D-2261).
		const view = {
			step: { slot: 'review', options: [] },
		} as unknown as Shown;
		reserve( view, '8' );
		keep( view, view, true );
		roomGone( view );
		expect( view ).toEqual( { step: { slot: 'review', options: [] } } );
	} );

	it( 'keeps the line through an answer, with swaps or without, and the change through either', () => {
		const before = viewOf( 'wheels', [
			{ value: '7', swapsHeld: false, deltaHeld: true },
			{ value: '8', swapsHeld: true, deltaHeld: true },
			{ value: '9', swapsHeld: false, deltaHeld: false },
		] );
		const none = viewOf( 'wheels', [
			{ value: '7', hasSwaps: false },
			{ value: '8', hasSwaps: false },
			{ value: '9', hasSwaps: false },
		] );
		carry( before, none );
		expect( cardsOf( none ) ).toEqual( [
			{ value: '7', hasSwaps: false, deltaHeld: true },
			{ value: '8', hasSwaps: false, swapsHeld: true, deltaHeld: true },
			{ value: '9', hasSwaps: false },
		] );
		// A change or a swap shorter than the room takes none of it back before the next press (D-2616): the answer's
		// swaps fill the line's two rows, one swap the first, and the second row stays (D-2781).
		const some = viewOf( 'wheels', [ { value: '8', hasSwaps: true } ] );
		carry( before, some );
		expect( cardsOf( some ) ).toEqual( [
			{ value: '8', hasSwaps: true, swapsHeld: true, deltaHeld: true },
		] );
	} );

	it( 'keeps no line on another step’s cards', () => {
		const before = viewOf( 'risers', [
			{ value: '8', swapsHeld: true, deltaHeld: true },
		] );
		const after = viewOf( 'hardware', [ { value: '8', hasSwaps: false } ] );
		carry( before, after );
		expect( cardsOf( after ) ).toEqual( [
			{ value: '8', hasSwaps: false },
		] );
	} );

	it( 'gives the line and the change back at the next press', () => {
		const view = viewOf( 'wheels', [
			{ value: '7', deltaHeld: true },
			{ value: '8', swapsHeld: true },
			{ value: '9' },
		] );
		roomGone( view );
		expect( cardsOf( view ) ).toEqual( [
			{ value: '7', deltaHeld: false },
			{ value: '8', swapsHeld: false },
			{ value: '9' },
		] );
	} );

	it( 'keeps the step at least as tall as it was where a pick’s answer moves on, until the next press', () => {
		document.body.innerHTML =
			'<div class="cbuild"><form class="cbuild-step"></form></div>';
		rooted( document.querySelector< HTMLElement >( '.cbuild' ) );
		const step = document.querySelector< HTMLElement >( '.cbuild-step' )!;
		step.getBoundingClientRect = () => ( { height: 412.5 } ) as DOMRect;
		const view = viewOf( 'hardware', [] );
		keep( view, view, false );
		expect( step.style.minBlockSize, 'no move on' ).toBe( '' );
		keep( view, view, true );
		expect( step.style.minBlockSize ).toBe( '412.5px' );
		roomGone( view );
		expect( step.style.minBlockSize ).toBe( '' );
		// A builder with no step keeps nothing.
		step.remove();
		keep( view, view, true );
		roomGone( view );
	} );
} );
