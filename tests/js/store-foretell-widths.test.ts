/**
 * The builder's store (D-148), private and locked.
 * What a press foretells (F20, D-355, D-356), of a width or of Next: the width question folded, the lead, Back
 * and the next step's Next made at the press, and all put back when the press hits a limit.
 */
import { describe, expect, it, vi } from 'vitest';
import { setElement } from './support/interactivity';
import {
	START,
	NEXT,
	actions,
	answer,
	fetched,
	route,
	settle,
	state,
} from './support/store';
import { builder } from './support/foretell';
import { reset } from '../../assets/src/builder/reset';
import { WAIT } from '../../assets/src/builder/navigate';

// Cowork's review of 1.1.0, F20 (#118; D-355, D-356): on a real host the route answers past the 500 ms CLS leaves out
// after a press, so what the store knows a press brings is made at the press, and the step's lit Next is asked ahead.
describe( 'what a press foretells', () => {
	const ASKING = {
		...START,
		presets: { shown: true },
		step: {
			slot: 'deck',
			hasLead: true,
			more: { count: 'Showing 0 of 0' },
			shelf: {
				width: {
					name: 'cbuild[_width]',
					asking: true,
					chosen: '',
					options: [
						{ value: '8in', text: '8″', pressed: 'false' },
						{ value: '8.5in', text: '8.5″', pressed: 'false' },
					],
				},
			},
		},
	};

	type Width = {
		asking: boolean;
		chosen: string;
		options: { pressed: string }[];
	};
	const width = (): Width =>
		( state.view.step as { shelf: { width: Width } } ).shelf.width;

	/**
	 * Ask the width question and press a width, its answer held until the test gives it.
	 *
	 * @param button The width pressed.
	 * @return What gives the press its answer.
	 */
	function pressHeld(
		button: HTMLButtonElement
	): ( response: Response ) => void {
		state.view = structuredClone( ASKING );
		let answered: ( response: Response ) => void = () => undefined;
		route.reply = () =>
			new Promise< Response >( ( done ) => ( answered = done ) );
		actions.submit(
			new SubmitEvent( 'submit', { submitter: button, cancelable: true } )
		);
		return ( response ) => answered( response );
	}

	it( 'folds the width question to the width pressed at its press, keeping the ready builds’ place until the answer', async () => {
		const { root, width: button } = builder();
		const answered = pressHeld( button );
		expect( width().asking ).toBe( false );
		expect( width().chosen ).toBe( '8.5″' );
		expect( width().options.map( ( option ) => option.pressed ) ).toEqual( [
			'false',
			'true',
		] );
		expect(
			( state.view.step as { more: { count: string } } ).more.count
		).toBe( '' );
		expect(
			( state.view as { presets: { shown: boolean } } ).presets.shown,
			'shown, out of sight'
		).toBe( true );
		expect( root.getAttribute( 'data-folded' ) ).toBe( '' );
		expect( fetched ).toHaveLength( 1 );
		await settle();
		answered( answer( NEXT ) );
		await settle();
		expect( root.hasAttribute( 'data-folded' ) ).toBe( false );
	} );

	// Cowork's review of 1.2.0, F30: the step's lead and the guided start went at the width's answer, 0.9 to 1.3 s after
	// the press on the demo, and moved the step up then (D-405).
	it( 'takes the step’s lead and the guided start away at a width’s press, keeping builds the guide was asked for', () => {
		for ( const [ asked, shown ] of [
			[ false, false ],
			[ true, true ],
		] as const ) {
			const { width: button } = builder();
			state.view = {
				...structuredClone( ASKING ),
				guide: { shown: true, asked },
			} as unknown as typeof state.view;
			route.reply = () => new Promise< Response >( () => undefined );
			actions.submit(
				new SubmitEvent( 'submit', {
					submitter: button,
					cancelable: true,
				} )
			);
			expect( ( state.view.step as { hasLead: boolean } ).hasLead ).toBe(
				false
			);
			expect(
				( state.view as { guide: { shown: boolean } } ).guide.shown
			).toBe( shown );
		}
		// A builder an earlier release's container drew has no guide in its view.
		const { width: button } = builder();
		state.view = structuredClone( ASKING );
		actions.submit(
			new SubmitEvent( 'submit', { submitter: button, cancelable: true } )
		);
		expect( ( state.view.step as { hasLead: boolean } ).hasLead ).toBe(
			false
		);
		expect( 'guide' in state.view ).toBe( false );
	} );

	it( 'puts the lead and the guided start back when a width’s press hits a limit', async () => {
		for ( const [ led, guided ] of [
			[ true, true ],
			[ false, false ],
		] as const ) {
			const { width: button } = builder();
			const view = {
				...structuredClone( ASKING ),
				guide: { shown: guided, asked: false },
			};
			view.step.hasLead = led;
			state.view = view as unknown as typeof state.view;
			route.reply = () =>
				new Response( JSON.stringify( { message: 'Later.' } ), {
					status: 429,
					headers: { 'Content-Type': 'application/json' },
				} );
			actions.submit(
				new SubmitEvent( 'submit', {
					submitter: button,
					cancelable: true,
				} )
			);
			await settle();
			await vi.advanceTimersByTimeAsync( 50 );
			expect( width().asking ).toBe( true );
			expect( ( state.view.step as { hasLead: boolean } ).hasLead ).toBe(
				led
			);
			expect(
				( state.view as { guide: { shown: boolean } } ).guide.shown
			).toBe( guided );
		}
		// No guide: none is made.
		const { width: button } = builder();
		state.view = structuredClone( ASKING );
		route.reply = () =>
			new Response( JSON.stringify( { message: 'Later.' } ), {
				status: 429,
				headers: { 'Content-Type': 'application/json' },
			} );
		actions.submit(
			new SubmitEvent( 'submit', { submitter: button, cancelable: true } )
		);
		await settle();
		await vi.advanceTimersByTimeAsync( 50 );
		expect( 'guide' in state.view ).toBe( false );
	} );

	// The smart swap's notice sits above the step (#135, D-397) and lasts until the next move, which a width's press is: its
	// answer takes the notice away, so the press does, as it does the lead and the guided start (F30, D-405).
	it( 'takes a swap’s notice away at a width’s press, and puts it back when the press hits a limit', async () => {
		const { width: button } = builder();
		state.view = {
			...structuredClone( ASKING ),
			swapped: {
				shown: true,
				text: 'Swapped: deck.',
				undo: { url: '/kit/?_undo[deck]=7', text: 'Undo swap' },
			},
		} as unknown as typeof state.view;
		route.reply = () =>
			new Response( JSON.stringify( { message: 'Later.' } ), {
				status: 429,
				headers: { 'Content-Type': 'application/json' },
			} );
		actions.submit(
			new SubmitEvent( 'submit', { submitter: button, cancelable: true } )
		);
		const swapped = () =>
			( state.view as { swapped: { shown: boolean; text: string } } )
				.swapped;
		expect( swapped().shown, 'gone at the press' ).toBe( false );
		await settle();
		await vi.advanceTimersByTimeAsync( 50 );
		expect( width().asking ).toBe( true );
		expect( swapped().shown, 'back at the limit' ).toBe( true );
		expect( swapped().text ).toBe( 'Swapped: deck.' );
		// No notice in the view: none is made.
		const { width: again } = builder();
		state.view = structuredClone( ASKING );
		actions.submit(
			new SubmitEvent( 'submit', { submitter: again, cancelable: true } )
		);
		await settle();
		await vi.advanceTimersByTimeAsync( 50 );
		expect( 'swapped' in state.view ).toBe( false );
	} );

	// D-408: the deck step's width line stayed at Next's press until the answer, a second late on the demo, took it, and
	// the cards moved up under the heading (D-406). It goes at the press, with the "Showing" line, as the answer takes
	// them; a press the limit stops puts them back.
	const CHOSEN = {
		...START,
		step: {
			slot: 'deck',
			stepName: 'cbuild[step]',
			next: { value: 'trucks' },
			more: { count: 'Showing 3 of 3' },
			shelf: { width: { shown: true } },
		},
	};
	type Onward = {
		more: { count: string };
		shelf: { width: { shown: boolean } };
	};
	const onward = (): Onward => state.view.step as unknown as Onward;

	it( 'takes the deck step’s width line and its count away at the press of Next, and puts them back at a limit', async () => {
		const { root, next } = builder();
		state.view = structuredClone( CHOSEN ) as unknown as typeof state.view;
		route.reply = () =>
			new Response( JSON.stringify( { message: 'Later.' } ), {
				status: 429,
				headers: { 'Content-Type': 'application/json' },
			} );
		actions.submit(
			new SubmitEvent( 'submit', { submitter: next, cancelable: true } )
		);
		expect( onward().shelf.width.shown ).toBe( false );
		expect( onward().more.count ).toBe( '' );
		expect( root.hasAttribute( 'data-folded' ) ).toBe( false );
		await settle();
		await vi.advanceTimersByTimeAsync( 50 );
		expect( onward().shelf.width.shown ).toBe( true );
		expect( onward().more.count ).toBe( 'Showing 3 of 3' );
		expect( state.limited ).toBe( 'Later.' );

		// A step with no count has none made.
		const { next: again } = builder();
		const counted = structuredClone( CHOSEN ) as {
			step: { more?: unknown };
		};
		delete counted.step.more;
		state.view = counted as unknown as typeof state.view;
		actions.submit(
			new SubmitEvent( 'submit', { submitter: again, cancelable: true } )
		);
		expect( onward().shelf.width.shown ).toBe( false );
		expect( 'more' in ( state.view.step as object ) ).toBe( false );
		await settle();
		await vi.advanceTimersByTimeAsync( 50 );
		expect( onward().shelf.width.shown ).toBe( true );
		expect( 'more' in ( state.view.step as object ) ).toBe( false );
	} );

	// #152 (D-512): the first step has no Back; the second's came in with the answer a second late, narrowed the total
	// and moved Next. The view gives the first step the next step's Back, which the press shows; a limit hides it again.
	type Back = {
		shown: boolean;
		url: string;
		label: string;
		ahead: { url: string; label: string };
	};
	const FIRST = {
		...START,
		step: {
			slot: 'deck',
			stepName: 'cbuild[step]',
			next: { value: 'trucks' },
		},
		bar: {
			next: { ready: true, missing: '', ahead: { text: '', value: '' } },
			back: {
				shown: false,
				url: '',
				label: '',
				ahead: { url: '/kit/?cbuild[step]=deck', label: 'Back: Deck' },
			},
		},
	};
	const back = (): Back =>
		( state.view as unknown as { bar: { back: Back } } ).bar.back;

	it( 'shows the next step’s Back at the press of the first step’s Next, and hides it again at a limit', async () => {
		const { next } = builder();
		state.view = structuredClone( FIRST ) as unknown as typeof state.view;
		route.reply = () =>
			new Response( JSON.stringify( { message: 'Later.' } ), {
				status: 429,
				headers: { 'Content-Type': 'application/json' },
			} );
		actions.submit(
			new SubmitEvent( 'submit', { submitter: next, cancelable: true } )
		);
		expect( back() ).toEqual( {
			shown: true,
			url: '/kit/?cbuild[step]=deck',
			label: 'Back: Deck',
			ahead: { url: '/kit/?cbuild[step]=deck', label: 'Back: Deck' },
		} );
		await settle();
		await vi.advanceTimersByTimeAsync( 50 );
		expect( back() ).toEqual( FIRST.bar.back );
		expect( state.limited ).toBe( 'Later.' );
	} );

	// #228 (D-2615): Next named the step after the next a second late, with the answer; on a phone, where some names
	// take two lines, its words moved. The view gives the next step's Next, which the press shows; a limit puts it back.
	it( 'says the next step’s Next at the press of Next, and its own again at a limit', async () => {
		const { next } = builder();
		const named = structuredClone( FIRST ) as unknown as {
			bar: {
				next: {
					text?: string;
					value?: string;
					ahead?: { text: string; value: string };
				};
			};
		};
		named.bar.next.text = 'Next: Trucks';
		named.bar.next.value = 'trucks';
		named.bar.next.ahead = { text: 'Next: Wheels', value: 'wheels' };
		state.view = named as unknown as typeof state.view;
		route.reply = () =>
			new Response( JSON.stringify( { message: 'Later.' } ), {
				status: 429,
				headers: { 'Content-Type': 'application/json' },
			} );
		const words = (): string | undefined =>
			( state.view as unknown as typeof named ).bar.next.text;
		const to = (): string | undefined =>
			( state.view as unknown as typeof named ).bar.next.value;
		actions.submit(
			new SubmitEvent( 'submit', { submitter: next, cancelable: true } )
		);
		expect( words() ).toBe( 'Next: Wheels' );
		expect( to(), 'where it says' ).toBe( 'wheels' );
		await settle();
		await vi.advanceTimersByTimeAsync( 50 );
		expect( words() ).toBe( 'Next: Trucks' );
		expect( to() ).toBe( 'trucks' );
		// The last step's Next goes to the review, which has no Next of its own: its words stay.
		const { next: last } = builder();
		named.bar.next.ahead = { text: '', value: '' };
		state.view = structuredClone( named ) as unknown as typeof state.view;
		route.reply = () => new Promise< Response >( () => undefined );
		actions.submit(
			new SubmitEvent( 'submit', { submitter: last, cancelable: true } )
		);
		expect( words() ).toBe( 'Next: Trucks' );
	} );

	it( 'leaves Back as it is where the step has its own, the view gives none, or the press is no Next', () => {
		const cases: [ string, ( view: typeof FIRST ) => void, string? ][] = [
			[
				'its own Back',
				( view ) => {
					view.bar.back.shown = true;
					view.bar.back.url = '/kit/?cbuild[step]=grip';
					view.bar.back.label = 'Back: Grip';
				},
			],
			[ 'none given', ( view ) => ( view.bar.back.ahead.url = '' ) ],
			[ 'no bar', ( view ) => delete ( view as { bar?: unknown } ).bar ],
			[ 'another value', () => undefined, 'wheels' ],
		];
		for ( const [ name, change, value ] of cases ) {
			const { next } = builder();
			if ( undefined !== value ) {
				next.value = value;
			}
			const view = structuredClone( FIRST );
			change( view );
			const before = JSON.stringify(
				( view as { bar?: unknown } ).bar ?? null
			);
			state.view = view as unknown as typeof state.view;
			route.reply = () => new Promise< Response >( () => undefined );
			actions.submit(
				new SubmitEvent( 'submit', {
					submitter: next,
					cancelable: true,
				} )
			);
			expect(
				`${ name }: ${ JSON.stringify(
					( state.view as { bar?: unknown } ).bar ?? null
				) }`
			).toBe( `${ name }: ${ before }` );
		}
	} );

	it( 'leaves the width line where the press is no Next to another step, or the step shows none', () => {
		const cases: [
			string,
			( view: typeof CHOSEN ) => void,
			string?,
			string?,
		][] = [
			[
				'another step’s width hidden',
				( view ) => ( view.step.shelf.width.shown = false ),
			],
			[
				'no next step',
				( view ) => ( view.step.next.value = '' ),
				'cbuild[step]',
				'',
			],
			[
				'the same step',
				( view ) => ( view.step.next.value = 'deck' ),
				'cbuild[step]',
				'deck',
			],
			[ 'another name', () => undefined, 'cbuild[sort]', 'trucks' ],
			[ 'another value', () => undefined, 'cbuild[step]', 'wheels' ],
		];
		for ( const [ name, change, button, value ] of cases ) {
			const { next } = builder();
			if ( undefined !== button ) {
				next.name = button;
				next.value = value ?? '';
			}
			const view = structuredClone( CHOSEN );
			change( view );
			const shown = view.step.shelf.width.shown;
			state.view = view as unknown as typeof state.view;
			route.reply = () => new Promise< Response >( () => undefined );
			actions.submit(
				new SubmitEvent( 'submit', {
					submitter: next,
					cancelable: true,
				} )
			);
			expect(
				`${ name }: ${ String( onward().shelf.width.shown ) }`
			).toBe( `${ name }: ${ String( shown ) }` );
			expect( `${ name }: ${ onward().more.count }` ).toBe(
				`${ name }: Showing 3 of 3`
			);
		}
		// A form sent with no button pressed, as Enter in a field sends it.
		builder();
		state.view = structuredClone( CHOSEN ) as unknown as typeof state.view;
		actions.submit( new SubmitEvent( 'submit', { cancelable: true } ) );
		expect( onward().shelf.width.shown ).toBe( true );
	} );

	// The auditor's second pass on M12, should-fix 3: a width press the rate limit or the store's limit stopped kept its
	// fold, the widths folded away and no decks under them, and only Change asked again (D-364).
	it( 'asks the width question again, its options open and the pressed one focused, when the press hits a limit', async () => {
		const { root, width: button } = builder();
		state.view = structuredClone( ASKING );
		route.reply = () =>
			new Response(
				JSON.stringify( {
					message: 'Too many searches. Try again in a minute.',
				} ),
				{ status: 429, headers: { 'Content-Type': 'application/json' } }
			);
		button.focus();
		actions.submit(
			new SubmitEvent( 'submit', { submitter: button, cancelable: true } )
		);
		expect( width().asking ).toBe( false );
		await settle();
		await vi.advanceTimersByTimeAsync( 50 );
		expect( width().asking ).toBe( true );
		expect( width().chosen ).toBe( '' );
		expect( width().options.map( ( option ) => option.pressed ) ).toEqual( [
			'false',
			'false',
		] );
		expect(
			( state.view.step as { more: { count: string } } ).more.count
		).toBe( 'Showing 0 of 0' );
		expect( root.hasAttribute( 'data-folded' ) ).toBe( false );
		expect( state.limited ).toBe(
			'Too many searches. Try again in a minute.'
		);
		expect( state.status ).toBe( state.limited );
		expect( button.ownerDocument.activeElement ).toBe( button );

		// A view that comes after leaves the next limit nothing to undo.
		route.reply = () => answer( NEXT );
		actions.back();
		await settle();
		state.view = structuredClone( ASKING );
		route.reply = () =>
			new Response( JSON.stringify( { message: 'Later.' } ), {
				status: 429,
				headers: { 'Content-Type': 'application/json' },
			} );
		actions.back();
		await settle();
		expect( width().asking ).toBe( true );
		expect( state.limited ).toBe( 'Later.' );
	} );

	it( 'puts back the line, the widths pressed and the count as they were, and focus on the width, when a press hits a limit', async () => {
		const asked = structuredClone( ASKING ) as unknown as {
			step: {
				more?: { count?: string };
				shelf: {
					width: {
						chosen?: string;
						options: { pressed?: string }[];
					};
				};
			};
		};
		// Asked again after Change: a width chosen and pressed before, one option the server marks neither way, and a
		// count with no words.
		asked.step.shelf.width.chosen = '8″';
		asked.step.shelf.width.options[ 0 ]!.pressed = 'true';
		delete asked.step.shelf.width.options[ 1 ]!.pressed;
		asked.step.more = {};
		const bare = structuredClone( ASKING ) as unknown as typeof asked;
		delete bare.step.shelf.width.chosen;
		delete bare.step.more;
		const cases: Array< [ typeof asked, string, string[] ] > = [
			[ asked, '8″', [ 'true', 'false' ] ],
			[ bare, '', [ 'false', 'false' ] ],
		];
		for ( const [ view, chosen, pressed ] of cases ) {
			const { width: button } = builder();
			state.view = structuredClone(
				view
			) as unknown as typeof state.view;
			route.reply = () =>
				new Response( JSON.stringify( { message: 'Later.' } ), {
					status: 429,
					headers: { 'Content-Type': 'application/json' },
				} );
			actions.submit(
				new SubmitEvent( 'submit', {
					submitter: button,
					cancelable: true,
				} )
			);
			expect( width().chosen ).toBe( '8.5″' );
			await settle();
			await vi.advanceTimersByTimeAsync( 50 );
			expect( width().asking ).toBe( true );
			expect( width().chosen ).toBe( chosen );
			expect(
				width().options.map( ( option ) => option.pressed )
			).toEqual( pressed );
			expect(
				( state.view.step as { more?: { count?: string } } ).more?.count
			).toBe( view.step.more ? '' : undefined );
			expect( button.ownerDocument.activeElement ).toBe( button );
		}
	} );

	it( 'folds a step with no count, and a builder the script never started', () => {
		const { width: button } = builder();
		const view = structuredClone( ASKING );
		delete ( view.step as { more?: unknown } ).more;
		state.view = view;
		route.reply = () => new Promise< Response >( () => undefined );
		actions.submit(
			new SubmitEvent( 'submit', { submitter: button, cancelable: true } )
		);
		expect( width().chosen ).toBe( '8.5″' );

		reset();
		state.view = structuredClone( ASKING );
		setElement( document.querySelector( 'form' )! );
		actions.submit(
			new SubmitEvent( 'submit', { submitter: button, cancelable: true } )
		);
		expect( width().chosen ).toBe( '8.5″' );
	} );

	it( 'folds nothing for a press that is no width the step asks for', () => {
		const { root, width: button, next } = builder();
		const presses: Array< [ HTMLElement, () => void ] > = [
			[ next, () => undefined ],
			[ button, () => ( width().asking = false ) ],
			[ button, () => button.setAttribute( 'value', '9in' ) ],
			[ button, () => button.setAttribute( 'name', 'cbuild[deck]' ) ],
			[
				button,
				() => {
					( state.view.step as { shelf?: unknown } ).shelf =
						undefined;
				},
			],
		];
		state.view = structuredClone( ASKING );
		actions.submit( new SubmitEvent( 'submit', { cancelable: true } ) );
		expect( state.view, 'no button pressed' ).toEqual( ASKING );
		for ( const [ pressed, make ] of presses ) {
			button.setAttribute( 'name', 'cbuild[_width]' );
			button.setAttribute( 'value', '8.5in' );
			state.view = structuredClone( ASKING );
			make();
			const was = JSON.stringify( state.view );
			actions.submit(
				new SubmitEvent( 'submit', {
					submitter: pressed,
					cancelable: true,
				} )
			);
			expect( JSON.stringify( state.view ) ).toBe( was );
			expect( root.hasAttribute( 'data-folded' ) ).toBe( false );
		}
	} );

	// #176: the press's fold and its undoing, to the letter.
	it( 'keeps the widths the shopper opened again before the answer to a width’s press, and folds them after a limit', async () => {
		const { root, width: button } = builder();
		root.insertAdjacentHTML(
			'beforeend',
			'<details class="cbuild-width__pick"><summary class="cbuild-width__chosen">8.5″ Change</summary></details>'
		);
		const fold = root.querySelector( 'details' )!;
		const answered = pressHeld( button );
		// The press's own frame folds them; the shopper presses Change after it.
		vi.advanceTimersToNextFrame();
		fold.open = true;
		await settle();
		answered( answer( { ...START, status: 'Showing 8.5″ decks.' } ) );
		await settle();
		vi.advanceTimersToNextFrame();
		expect( fold.open, 'opened again by the shopper' ).toBe( true );

		// A press the limit stops leaves no fold to keep: the next answer folds them.
		state.view = structuredClone( ASKING );
		route.reply = () =>
			new Response( JSON.stringify( { message: 'Later.' } ), {
				status: 429,
				headers: { 'Content-Type': 'application/json' },
			} );
		actions.submit(
			new SubmitEvent( 'submit', { submitter: button, cancelable: true } )
		);
		await settle();
		await vi.advanceTimersByTimeAsync( 50 );
		expect( width().asking ).toBe( true );
		fold.open = true;
		route.reply = () => answer( { ...START, status: 'Showing decks.' } );
		setElement( root.querySelector( 'form' )! );
		actions.submit( new SubmitEvent( 'submit', { cancelable: true } ) );
		await vi.advanceTimersByTimeAsync( 1000 );
		await settle();
		vi.advanceTimersToNextFrame();
		expect( fold.open, 'folded behind its line' ).toBe( false );
	} );

	it( 'leaves a width’s press alone once its answer has come, when a later move hits a limit', async () => {
		const { root, width: button } = builder();
		state.view = structuredClone( ASKING );
		route.reply = () =>
			answer( { ...START, status: 'Showing 8.5″ decks.' } );
		actions.submit(
			new SubmitEvent( 'submit', { submitter: button, cancelable: true } )
		);
		await settle();
		vi.advanceTimersToNextFrame();
		const elsewhere =
			root.querySelector< HTMLElement >( '.cbuild-bar__next' )!;
		elsewhere.focus();
		route.reply = () =>
			new Response( JSON.stringify( { message: 'Later.' } ), {
				status: 429,
				headers: { 'Content-Type': 'application/json' },
			} );
		setElement( root.querySelector( 'form' )! );
		actions.submit( new SubmitEvent( 'submit', { cancelable: true } ) );
		await settle();
		await vi.advanceTimersByTimeAsync( 50 );
		vi.advanceTimersToNextFrame();
		expect( state.limited ).toBe( 'Later.' );
		expect(
			root.ownerDocument.activeElement,
			'focus stays where it was'
		).toBe( elsewhere );
	} );

	it( 'opens a fold whose line is hidden after an answer', async () => {
		const { root, radio } = builder();
		root.insertAdjacentHTML(
			'beforeend',
			'<details class="cbuild-width__pick"><summary class="cbuild-width__chosen" hidden>Asking</summary></details>'
		);
		route.reply = () => answer( { ...START, status: 'Picked.' } );
		radio.checked = true;
		actions.pick( { target: radio } as unknown as Event );
		vi.advanceTimersByTime( WAIT );
		await settle();
		vi.advanceTimersToNextFrame();
		expect( root.querySelector( 'details' )!.open ).toBe( true );
	} );

	it( 'leaves a swap’s notice hidden after a limit where it was hidden at the press', async () => {
		const { width: button } = builder();
		state.view = {
			...structuredClone( ASKING ),
			swapped: { shown: false, text: '', undo: { url: '', text: '' } },
		} as unknown as typeof state.view;
		route.reply = () =>
			new Response( JSON.stringify( { message: 'Later.' } ), {
				status: 429,
				headers: { 'Content-Type': 'application/json' },
			} );
		actions.submit(
			new SubmitEvent( 'submit', { submitter: button, cancelable: true } )
		);
		await settle();
		await vi.advanceTimersByTimeAsync( 50 );
		expect( width().asking ).toBe( true );
		expect(
			( state.view as { swapped: { shown: boolean } } ).swapped.shown
		).toBe( false );
	} );

	it( 'shows the next step’s Back at Next’s press on a step whose shelf has no width', () => {
		const { next } = builder();
		const view = structuredClone( FIRST ) as typeof FIRST & {
			step: { shelf?: object };
		};
		view.step.shelf = {};
		state.view = view as unknown as typeof state.view;
		route.reply = () => new Promise< Response >( () => undefined );
		expect( () =>
			actions.submit(
				new SubmitEvent( 'submit', {
					submitter: next,
					cancelable: true,
				} )
			)
		).not.toThrow();
		expect( back().shown ).toBe( true );
	} );

	it( 'asks the width again at a limit on Next pressed while a width’s press waited, on a step with no width line or Back to show', async () => {
		const { width: button, next } = builder();
		const view = structuredClone( ASKING ) as unknown as {
			step: Record< string, unknown >;
		};
		view.step.stepName = 'cbuild[step]';
		view.step.next = { value: 'trucks' };
		state.view = view as unknown as typeof state.view;
		route.reply = () => new Promise< Response >( () => undefined );
		actions.submit(
			new SubmitEvent( 'submit', { submitter: button, cancelable: true } )
		);
		expect( width().asking ).toBe( false );
		route.reply = () =>
			new Response( JSON.stringify( { message: 'Later.' } ), {
				status: 429,
				headers: { 'Content-Type': 'application/json' },
			} );
		actions.submit(
			new SubmitEvent( 'submit', { submitter: next, cancelable: true } )
		);
		await settle();
		await vi.advanceTimersByTimeAsync( 50 );
		expect( state.limited ).toBe( 'Later.' );
		expect( width().asking ).toBe( true );
	} );

	it( 'puts no count back at a limit where the step had a count line with none in it', async () => {
		const { next } = builder();
		const view = structuredClone( CHOSEN ) as unknown as {
			step: { more: { count?: string } };
		};
		delete view.step.more.count;
		state.view = view as unknown as typeof state.view;
		route.reply = () =>
			new Response( JSON.stringify( { message: 'Later.' } ), {
				status: 429,
				headers: { 'Content-Type': 'application/json' },
			} );
		actions.submit(
			new SubmitEvent( 'submit', { submitter: next, cancelable: true } )
		);
		await settle();
		await vi.advanceTimersByTimeAsync( 50 );
		expect( onward().shelf.width.shown ).toBe( true );
		expect( onward().more.count ).toBe( '' );
	} );
} );
