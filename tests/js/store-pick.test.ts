/**
 * The builder's store (D-148), private and locked.
 * A pick: the card marked at once, No risers' press, and the footer's Next dimmed until the step has a pick
 * (#100, F15).
 */
import { describe, expect, it, vi } from 'vitest';
import { setElement } from './support/interactivity';
import {
	START,
	NEXT,
	actions,
	answer,
	fetched,
	form,
	route,
	settle,
	state,
} from './support/store';
import { browser } from '../../assets/src/builder/forms';
import { SLOW, WAIT } from '../../assets/src/builder/navigate';
import { undoPress } from '../../assets/src/builder/press-undo';
import { rooted } from '../../assets/src/builder/root';

describe( 'the store', () => {
	// #47: the card binds its radio's checked to the store, which said unchecked until the answer, so a re-render of the
	// card while the route was held put a pick back to unchecked (CI run 43997746452, webkit-desktop).
	it( 'marks the pick checked in the store before it asks, and the other cards and No risers not', () => {
		const { radio } = form();
		state.view = {
			...START,
			step: {
				slot: 'deck',
				options: [
					{ value: '11', checked: true },
					{ value: '12', checked: false },
				],
				leave: { checked: true },
			},
		};
		actions.pick( { target: radio } as unknown as Event );
		const step = state.view.step as {
			options: { value: string; checked: boolean }[];
			leave: { checked: boolean };
		};
		expect( step.options.map( ( option ) => option.checked ) ).toEqual( [
			false,
			true,
		] );
		expect( step.leave.checked ).toBe( false );
		expect( fetched, 'before the route is asked' ).toHaveLength( 0 );

		radio.value = '0';
		actions.pick( { target: radio } as unknown as Event );
		expect( step.options.map( ( option ) => option.checked ) ).toEqual( [
			false,
			false,
		] );
		expect( step.leave.checked, 'No risers picked' ).toBe( true );
	} );

	// #420 (D-4124): there is no question of who the board is for to pass by, so a deck's pick leaves what the step
	// holds besides its options as it was, and a step with none of it is left as it is.
	it( 'leaves the step as it is besides its options at a deck’s pick, with no question to pass by', () => {
		const { radio } = form();
		state.view = {
			...START,
			step: {
				slot: 'deck',
				options: [ { value: '11', checked: false } ],
				for: { shown: true },
			},
		};
		radio.value = '11';
		actions.pick( { target: radio } as unknown as Event );
		expect(
			( state.view.step as { for: { shown: boolean } } ).for.shown
		).toBe( true );
		state.view = {
			...START,
			step: {
				slot: 'trucks',
				options: [ { value: '11', checked: false } ],
			},
		};
		expect( () =>
			actions.pick( { target: radio } as unknown as Event )
		).not.toThrow();
	} );

	// D-2617: No risers' press takes the risers off the stage at once; a part's press leaves the stage to its answer.
	it( 'takes the risers off the stage at No risers’ press, and not at a part’s', () => {
		const { radio } = form();
		const stage = () => ( {
			items: [ { key: 'wheels' }, { key: 'risers' } ],
		} );
		state.view = {
			...START,
			picture: stage(),
			step: {
				slot: 'risers',
				options: [ { value: '31', checked: false } ],
				leave: { checked: false, onward: false },
			},
		};
		radio.value = '31';
		actions.pick( { target: radio } as unknown as Event );
		const keys = () =>
			( state.view.picture as { items: { key: string }[] } ).items.map(
				( item ) => item.key
			);
		expect( keys(), 'a part’s press' ).toEqual( [ 'wheels', 'risers' ] );

		radio.value = '0';
		actions.pick( { target: radio } as unknown as Event );
		expect( keys(), 'No risers’ press' ).toEqual( [ 'wheels' ] );
	} );

	// COH-T-3 (D-3107): No risers' press measured the stage's photos after the room it keeps was written to the bar's
	// estimate, so the browser laid the page out again inside the press to answer the read.
	it( 'measures the stage’s photos at No risers’ press before it writes the room it keeps', () => {
		const { radio } = form();
		const div = document.createElement( 'div' );
		div.className = 'cbuild';
		div.innerHTML =
			'<div class="cbuild-picture"><div class="cbuild-picture__item"></div></div><p class="cbuild-bar__estimate"></p>';
		document.body.append( div );
		rooted( div );
		const done: string[] = [];
		div.querySelector( '.cbuild-picture__item' )!.getBoundingClientRect =
			() => {
				done.push( 'read' );
				return new DOMRect();
			};
		Object.defineProperty(
			div.querySelector< HTMLElement >( '.cbuild-bar__estimate' )!.style,
			'minBlockSize',
			{
				configurable: true,
				get: () => '',
				set: () => done.push( 'write' ),
			}
		);
		state.view = {
			...START,
			picture: { items: [ { key: 'wheels' }, { key: 'risers' } ] },
			step: {
				slot: 'risers',
				options: [ { value: '31', checked: false } ],
				leave: { checked: false, onward: false },
			},
		};
		radio.value = '0';
		actions.pick( { target: radio } as unknown as Event );
		rooted( null );
		expect( done ).toEqual( [ 'read', 'write' ] );
	} );

	// The lane audit (D-2780): No risers that moves the builder on said the next step's Next, "Next: Hardware", while the
	// button still went to Bearings, the step the answer shows; a press of it before the answer went where it did not say.
	it( 'gives Next the next step’s words and step at No risers’ press, and both back at a limit', () => {
		const { radio } = form();
		type Next = {
			text: string;
			value: string;
			ahead: { text: string; value: string };
		};
		const own: Next = {
			text: 'Next: Bearings',
			value: 'bearings',
			ahead: { text: 'Next: Hardware', value: 'hardware' },
		};
		state.view = {
			...START,
			step: {
				slot: 'risers',
				options: [ { value: '31', checked: false } ],
				leave: { checked: false, onward: true },
			},
			bar: { next: structuredClone( own ) },
		};
		const next = (): Next =>
			( state.view as unknown as { bar: { next: Next } } ).bar.next;
		radio.value = '0';
		actions.pick( { target: radio } as unknown as Event );
		// The pick readies Next too, which is its own test's.
		expect( next() ).toMatchObject( {
			...own,
			text: 'Next: Hardware',
			value: 'hardware',
		} );
		undoPress();
		expect( next() ).toMatchObject( own );
	} );

	// D-279: a size picked after the card is a pick of the step, so its card stays picked and the size is marked.
	it( 'marks a size picked after its card in the store, and keeps the card picked', () => {
		const { radio } = form();
		state.view = {
			...START,
			step: {
				slot: 'wheels',
				options: [
					{
						value: '302',
						checked: true,
						sizeGroup: {
							inputs: [
								{ value: '301', checked: false },
								{ value: '302', checked: true },
							],
						},
					},
					{ value: '303', checked: false, sizeGroup: { inputs: [] } },
				],
			},
		};
		radio.value = '301';
		actions.pick( { target: radio } as unknown as Event );
		const step = state.view.step as {
			options: {
				checked: boolean;
				sizeGroup: { inputs: { checked: boolean }[] };
			}[];
		};
		expect( step.options.map( ( option ) => option.checked ) ).toEqual( [
			true,
			false,
		] );
		expect(
			step.options[ 0 ]?.sizeGroup.inputs.map(
				( input ) => input.checked
			)
		).toEqual( [ true, false ] );
	} );

	it( 'marks a card unpicked when none of its sizes is the one picked', () => {
		const { radio } = form();
		state.view = {
			...START,
			step: {
				slot: 'wheels',
				options: [
					{
						value: '302',
						checked: true,
						sizeGroup: {
							inputs: [
								{ value: '302', checked: true },
								{ value: '304', checked: false },
							],
						},
					},
				],
			},
		};
		radio.value = '301';
		actions.pick( { target: radio } as unknown as Event );
		const card = (
			state.view.step as {
				options: {
					checked: boolean;
					sizeGroup: { inputs: { checked: boolean }[] };
				}[];
			}
		 ).options[ 0 ]!;
		expect( card.checked ).toBe( false );
		expect(
			card.sizeGroup.inputs.map( ( input ) => input.checked )
		).toEqual( [ false, false ] );
	} );

	it( 'leaves anything in the list that is not a card alone, and a step with no No risers', () => {
		const { radio } = form();
		const card = { value: '12', checked: false };
		state.view = {
			...START,
			step: { slot: 'deck', options: [ null, 3, card ], leave: null },
		};
		expect( () =>
			actions.pick( { target: radio } as unknown as Event )
		).not.toThrow();
		expect( card.checked ).toBe( true );
		expect( ( state.view.step as { leave: unknown } ).leave ).toBeNull();
	} );

	it( "keeps the pick when the route fails, for the form's Next to send", async () => {
		const { radio } = form();
		route.reply = () => answer( null, 429 );
		const sent = vi
			.spyOn( browser, 'submit' )
			.mockImplementation( () => undefined );
		actions.pick( { target: radio } as unknown as Event );
		vi.advanceTimersByTime( WAIT );
		await settle();
		expect( sent ).not.toHaveBeenCalled();
		expect( radio.checked ).toBe( true );
		expect( state.pending ).toBe( false );
	} );

	/**
	 * The deck step with nothing picked, as the server draws it: the footer's Next not ready, and what it would say.
	 */
	const EMPTY = {
		...START,
		step: {
			slot: 'deck',
			options: [ { value: '11', checked: false } ],
		},
		bar: {
			next: { ready: false, missing: 'Choose your deck first.' },
		},
	};

	/**
	 * The step's form with the footer's Next as the bar draws it, aria-disabled bound once the script runs.
	 *
	 * @param dimmed What the bar's Next says it is: dimmed or not.
	 */
	function dimmedForm( dimmed: boolean ): ReturnType< typeof form > {
		const made = form();
		made.next.setAttribute( 'aria-disabled', String( dimmed ) );
		made.radio.checked = false;
		setElement( made.form );
		return made;
	}

	// #100, F15: Next is dimmed until the step has a pick, and only once the script runs: without it the form is
	// sent and the server answers as before, so nothing is dimmed that would still work.
	it( "dims the footer's Next until the step has a pick, only once the script runs", () => {
		state.view = EMPTY;
		state.live = false;
		expect( state.dimmed, 'without the script' ).toBe( false );
		state.live = true;
		expect( state.dimmed ).toBe( true );
		state.view = {
			...EMPTY,
			bar: { next: { ready: true, missing: '' } },
		};
		expect( state.dimmed, 'the step has a pick' ).toBe( false );
		state.view = START;
		expect( state.dimmed, 'a view with no footer' ).toBe( false );
	} );

	it( 'says what the step needs beside a dimmed Next when it is pressed, and sends nothing', async () => {
		state.view = EMPTY;
		state.live = true;
		const { next } = dimmedForm( true );
		const sent = vi
			.spyOn( browser, 'submit' )
			.mockImplementation( () => undefined );
		const event = new SubmitEvent( 'submit', {
			submitter: next,
			cancelable: true,
		} );
		actions.submit( event );
		expect( event.defaultPrevented ).toBe( true );
		expect( state.missing ).toBe( 'Choose your deck first.' );
		// Said once, in the builder's one status region: the words beside Next are its description, not a second region.
		expect( state.status ).toBe( 'Choose your deck first.' );
		vi.advanceTimersByTime( SLOW );
		await settle();
		expect( fetched, 'no error summary asked for' ).toHaveLength( 0 );
		expect( sent ).not.toHaveBeenCalled();
		expect( state.view ).toBe( EMPTY );
	} );

	it( 'says nothing beside a dimmed Next whose bar gives no words for what is missing', () => {
		state.view = { ...EMPTY, bar: { next: { ready: false } } };
		state.live = true;
		const { next } = dimmedForm( true );
		actions.submit(
			new SubmitEvent( 'submit', { submitter: next, cancelable: true } )
		);
		vi.advanceTimersToNextFrame();
		expect( state.missing ).toBe( '' );
		expect( state.status ).toBe( '' );
		expect( fetched ).toHaveLength( 0 );
	} );

	// A polite live region says nothing when its text is set to what it already holds: a second press on the dimmed
	// Next empties the region, and says the words again on the next frame (M11 audit, finding 6).
	it( 'says what the step needs again when the dimmed Next is pressed a second time', () => {
		state.view = EMPTY;
		state.live = true;
		const { next } = dimmedForm( true );
		const press = () =>
			actions.submit(
				new SubmitEvent( 'submit', {
					submitter: next,
					cancelable: true,
				} )
			);
		press();
		expect( state.status ).toBe( 'Choose your deck first.' );
		press();
		expect( state.status, 'emptied, so the region hears a change' ).toBe(
			''
		);
		vi.advanceTimersToNextFrame();
		expect( state.status ).toBe( 'Choose your deck first.' );
		expect( state.missing ).toBe( 'Choose your deck first.' );
	} );

	it( 'leaves the status alone when a view came before the frame after a second press', () => {
		state.view = EMPTY;
		state.live = true;
		const { next } = dimmedForm( true );
		const press = () =>
			actions.submit(
				new SubmitEvent( 'submit', {
					submitter: next,
					cancelable: true,
				} )
			);
		press();
		press();
		// Something else spoke first, such as a view's answer: the frame does not say the old words over it.
		state.status = 'A deck. Total: $70.00.';
		vi.advanceTimersToNextFrame();
		expect( state.status ).toBe( 'A deck. Total: $70.00.' );
	} );

	it( 'lights Next as soon as the shopper picks, before the route answers, and forgets what it said', async () => {
		state.view = structuredClone( EMPTY );
		state.live = true;
		const { next, radio } = dimmedForm( true );
		actions.submit(
			new SubmitEvent( 'submit', { submitter: next, cancelable: true } )
		);
		expect( state.missing ).not.toBe( '' );
		radio.checked = true;
		actions.pick( { target: radio } as unknown as Event );
		expect( state.missing ).toBe( '' );
		expect( state.dimmed, 'lit while the route is asked' ).toBe( false );
		// Pressed before the pick's answer, Next sends the pick.
		const event = new SubmitEvent( 'submit', {
			submitter: next,
			cancelable: true,
		} );
		actions.submit( event );
		expect( event.defaultPrevented ).toBe( true );
		expect( state.missing ).toBe( '' );
		vi.advanceTimersByTime( WAIT );
		await settle();
		expect(
			fetched.some(
				( url ) => url.searchParams.get( 'cbuild[step]' ) === 'trucks'
			)
		).toBe( true );
	} );

	it( 'forgets what it said beside Next once a view comes', async () => {
		state.view = EMPTY;
		state.live = true;
		const { next } = dimmedForm( true );
		actions.submit(
			new SubmitEvent( 'submit', { submitter: next, cancelable: true } )
		);
		expect( state.missing ).not.toBe( '' );
		actions.back();
		await settle();
		expect( state.view ).toEqual( NEXT );
		expect( state.missing ).toBe( '' );
	} );

	it( 'sends a Next the bar says is lit, and any other button of the form, as before', async () => {
		state.view = { ...EMPTY, bar: { next: { ready: true, missing: '' } } };
		state.live = true;
		const { next } = dimmedForm( false );
		actions.submit(
			new SubmitEvent( 'submit', { submitter: next, cancelable: true } )
		);
		expect( state.missing ).toBe( '' );
		vi.advanceTimersByTime( SLOW );
		expect( fetched ).toHaveLength( 1 );
	} );

	it( 'sends any other button of the form while Next is dimmed, as a width is pressed before a pick', () => {
		state.view = EMPTY;
		state.live = true;
		const { next } = dimmedForm( true );
		next.removeAttribute( 'aria-disabled' );
		next.value = 'deck';
		actions.submit(
			new SubmitEvent( 'submit', { submitter: next, cancelable: true } )
		);
		expect( state.missing ).toBe( '' );
		vi.advanceTimersByTime( SLOW );
		expect( fetched ).toHaveLength( 1 );
	} );

	it.each( [
		[
			'a text field',
			() =>
				document.querySelector< HTMLInputElement >(
					'input[type=text]'
				),
		],
		[
			'a hidden field',
			() =>
				document.querySelector< HTMLInputElement >(
					'input[type=hidden]'
				),
		],
		[
			'a radio outside a form',
			() => {
				const loose = document.createElement( 'input' );
				loose.type = 'radio';
				document.body.appendChild( loose );
				return loose;
			},
		],
		[ 'no input at all', () => document.body ],
	] )( 'asks nothing for a change on %s', ( _name, target ) => {
		form();
		actions.pick( { target: target() } as unknown as Event );
		vi.advanceTimersByTime( WAIT );
		expect( fetched ).toHaveLength( 0 );
		expect( state.pending ).toBe( false );
	} );
} );
