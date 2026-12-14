/**
 * The builder's store (D-148), private and locked.
 * Motion (M11, D-256, D-257): what plays as a view comes in, and reduced motion.
 */
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { setElement } from './support/interactivity';
import {
	START,
	NEXT,
	CART,
	REVIEW,
	actions,
	answer,
	defined,
	form,
	route,
	settle,
	state,
} from './support/store';
import { reset } from '../../assets/src/builder/reset';
import { WAIT } from '../../assets/src/builder/navigate';

describe( 'motion', () => {
	function motion( reduce: boolean, api: boolean ): Array< () => void > {
		const transitions: Array< () => void > = [];
		vi.stubGlobal( 'matchMedia', ( query: string ) => ( {
			matches: reduce && query === '(prefers-reduced-motion: reduce)',
		} ) );
		Object.defineProperty( document, 'startViewTransition', {
			value: api
				? ( update: () => void ) => {
						transitions.push( update );
						update();
						return { finished: Promise.resolve() };
					}
				: undefined,
			configurable: true,
		} );
		return transitions;
	}

	afterEach( () => {
		Object.defineProperty( document, 'startViewTransition', {
			value: undefined,
			configurable: true,
		} );
	} );

	async function step(): Promise< void > {
		const { form: sheet, next } = form();
		setElement( sheet );
		actions.submit(
			new SubmitEvent( 'submit', { submitter: next, cancelable: true } )
		);
		await settle();
	}

	it( 'crosses over to the next view with a view transition where the browser has one', async () => {
		const transitions = motion( false, true );
		await step();
		expect( transitions ).toHaveLength( 1 );
		expect( state.view ).toEqual( NEXT );
	} );

	// A transition takes the screen's taps while it runs, so one for a pick that stays on its step lost a Next
	// tapped straight after (CI run 43461092467, webkit-phone). The change panel is a step of its own (D-152).
	it( 'shows a view on the same step at once, and crosses over to the change panel', async () => {
		const transitions = motion( false, true );
		const { radio } = form();
		route.reply = () =>
			answer( { ...START, status: 'A deck. Total: $90.00.' } );
		actions.pick( { target: radio } as unknown as Event );
		vi.advanceTimersByTime( WAIT );
		await settle();
		expect( state.view ).toMatchObject( {
			status: 'A deck. Total: $90.00.',
		} );
		expect( transitions ).toHaveLength( 0 );

		route.reply = () => answer( { ...START, isChanges: true } );
		actions.pick( { target: radio } as unknown as Event );
		vi.advanceTimersByTime( WAIT );
		await settle();
		expect( state.view ).toMatchObject( { isChanges: true } );
		expect( transitions ).toHaveLength( 1 );
	} );

	// Milestone 11 (D-256): reduced motion crosses a step over with a fade of 150 ms, not at once; the class on the
	// page's root gives the stylesheet the fade, and the panel does not slide.
	it( 'fades the next view in under reduced motion', async () => {
		const transitions = motion( true, true );
		await step();
		expect( transitions ).toHaveLength( 1 );
		expect(
			document.documentElement.classList.contains( 'cbuild-calm' )
		).toBe( true );
		expect( state.view ).toEqual( NEXT );
	} );

	it( 'crosses a step over going on, and back to an earlier step the other way', async () => {
		motion( false, true );
		state.view = {
			...START,
			progress: [ { current: true }, { current: false } ],
		};
		const { form: sheet, next } = form();
		setElement( sheet );
		route.reply = () =>
			answer( {
				...NEXT,
				progress: [ { current: false }, { current: true } ],
			} );
		actions.submit(
			new SubmitEvent( 'submit', { submitter: next, cancelable: true } )
		);
		await settle();
		const page = document.documentElement;
		expect( page.classList.contains( 'cbuild-back' ) ).toBe( false );
		expect( page.classList.contains( 'cbuild-calm' ) ).toBe( false );
		setElement( sheet );
		route.reply = () =>
			answer( {
				...START,
				progress: [ { current: true }, { current: false } ],
			} );
		actions.submit(
			new SubmitEvent( 'submit', { submitter: next, cancelable: true } )
		);
		await settle();
		expect( page.classList.contains( 'cbuild-back' ) ).toBe( true );
	} );

	it( 'crosses over to the change panel going on, as it stands at the step it opened over', async () => {
		motion( false, true );
		document.documentElement.classList.add( 'cbuild-back' );
		state.view = { ...START, progress: [ { current: true } ] };
		const { radio } = form();
		route.reply = () =>
			answer( {
				...START,
				isChanges: true,
				progress: [ { current: true } ],
			} );
		actions.pick( { target: radio } as unknown as Event );
		vi.advanceTimersByTime( WAIT );
		await settle();
		expect( state.view ).toMatchObject( { isChanges: true } );
		expect(
			document.documentElement.classList.contains( 'cbuild-back' )
		).toBe( false );
	} );

	it( 'shows the next view at once where the browser has no view transitions', async () => {
		motion( false, false );
		await step();
		expect( state.view ).toEqual( NEXT );
	} );

	it( 'crosses over where the browser has view transitions but no media queries to ask about motion', async () => {
		const transitions = motion( false, true );
		vi.stubGlobal( 'matchMedia', undefined );
		await step();
		expect( transitions ).toHaveLength( 1 );
		expect( state.view ).toEqual( NEXT );
	} );

	it( 'takes the new picture once the page has rendered the view, a task after the change', async () => {
		motion( false, false );
		let rendered: Promise< void > | undefined;
		Object.defineProperty( document, 'startViewTransition', {
			value: ( update: () => Promise< void > ) => {
				rendered = update();
				return { finished: rendered };
			},
			configurable: true,
		} );
		await step();
		expect( state.view ).toEqual( NEXT );
		let taken = false;
		void rendered!.then( () => {
			taken = true;
		} );
		await settle();
		expect( taken, 'not before the render has run' ).toBe( false );
		vi.advanceTimersByTime( 0 );
		await settle();
		expect( taken ).toBe( true );
	} );
} );

// Spec: Milestone 11, the motion (D-256, D-257): each moment plays on an element the template drew, once the view that
// brings it is drawn, and a press, a pick or a new answer ends it at once.
describe( 'what the stage plays as a view comes in', () => {
	interface Played {
		element: Element;
		animation: { id: string };
		frames: Keyframe[];
		finished: boolean;
	}

	const CURRENCY = {
		symbol: '$',
		decimals: 2,
		decimal_separator: '.',
		thousand_separator: ',',
		format: '%1$s%2$s',
	};

	let played: Played[];
	let reduce: boolean;

	beforeEach( () => {
		played = [];
		reduce = false;
		vi.stubGlobal( 'matchMedia', ( query: string ) => ( {
			matches: reduce && '(prefers-reduced-motion: reduce)' === query,
		} ) );
		Object.defineProperty( Element.prototype, 'animate', {
			configurable: true,
			value( this: Element, frames: Keyframe[] ) {
				const entry: Played = {
					element: this,
					animation: { id: '' },
					frames,
					finished: false,
				};
				played.push( entry );
				return Object.assign( entry.animation, {
					finished: new Promise( () => undefined ),
					finish: () => {
						entry.finished = true;
					},
				} );
			},
		} );
	} );

	afterEach( () => {
		delete ( Element.prototype as { animate?: unknown } ).animate;
	} );

	/**
	 * What played, each moment's name and the element it played on.
	 */
	function seen(): string[] {
		return played.map(
			( entry ) =>
				`${ entry.animation.id } ${ entry.element.getAttribute(
					'data-name'
				) }`
		);
	}

	/**
	 * A started builder with its step's form, its stage's two sides of the board and two photos, and the bar.
	 */
	function builder(): {
		root: HTMLElement;
		sheet: HTMLFormElement;
		radio: HTMLInputElement;
		items: HTMLElement[];
	} {
		document.body.innerHTML = `
			<div class="cbuild">
				<form class="cbuild-step" method="get" action="/">
					<input type="hidden" name="page_id" value="25">
					<input type="radio" name="cbuild[deck]" value="12">
				</form>
				<figure class="cbuild-picture">
					<div class="cbuild-board" data-name="underside"><template></template><img data-name="underside deck-1"><img data-name="underside trucks-1"></div>
					<div class="cbuild-board cbuild-board--top" data-name="top"><img data-name="top deck-1"><img data-name="top grip-1"></div>
					<ul>
						<li class="cbuild-picture__item" data-name="photo deck">Deck</li>
						<li class="cbuild-picture__item" data-name="photo trucks">Trucks</li>
					</ul>
				</figure>
				<div class="cbuild-bar"><p class="cbuild-bar__estimate" data-name="estimate"></p></div>
			</div>`;
		const root = document.querySelector< HTMLElement >( '.cbuild' )!;
		setElement( root );
		(
			defined.definition as { callbacks: { init: () => void } }
		 ).callbacks.init();
		const sheet = root.querySelector( 'form' )!;
		setElement( sheet );
		return {
			root,
			sheet,
			radio: sheet.querySelector( 'input[type=radio]' )!,
			items: [
				...root.querySelectorAll< HTMLElement >(
					'.cbuild-picture__item'
				),
			],
		};
	}

	/**
	 * The deck step's view of a board, its underside's layers and its top's, and the stage's photos by part.
	 *
	 * @param turned Whether the top is shown.
	 * @param board  The underside's layers, by key.
	 * @param top    The top's layers, by key.
	 * @param items  The photos' parts, if the view lists any.
	 */
	function pictured(
		turned: boolean,
		board: string[],
		top: string[],
		items?: string[]
	): Record< string, unknown > {
		const layers = ( keys: string[] ) =>
			keys.map( ( key ) => ( {
				key,
				style: '',
				src: `https://shop.example/${ key }.png`,
			} ) );
		return {
			...START,
			picture: {
				turnable: true,
				turned,
				board: { layers: layers( board ) },
				top: { layers: layers( top ) },
				...( items
					? { items: items.map( ( key ) => ( { key } ) ) }
					: {} ),
			},
		};
	}

	/**
	 * Show the answer to a move that stays on the step, and draw it; the builder says it has drawn it.
	 *
	 * @param view The answer's view.
	 */
	async function shown( view: unknown ): Promise< void > {
		// The last view's event, sent in the task that drew it, is heard before this one is asked.
		await settle();
		let told = 0;
		const hear = () => told++;
		document.addEventListener( 'cbuild:rendered', hear );
		route.reply = () => answer( view );
		actions.back();
		await settle();
		vi.advanceTimersToNextFrame();
		await settle();
		document.removeEventListener( 'cbuild:rendered', hear );
		expect( told, 'the view is drawn' ).toBe( 1 );
	}

	it( 'plays a part new to the board on the side shown alone, once the view is drawn', async () => {
		builder();
		state.view = pictured( false, [ 'deck-1' ], [ 'deck-1' ] );
		route.reply = () =>
			answer(
				pictured(
					false,
					[ 'deck-1', 'trucks-1' ],
					[ 'deck-1', 'grip-1' ]
				)
			);
		actions.back();
		await settle();
		expect( seen(), 'not before the frame that draws it' ).toEqual( [] );
		vi.advanceTimersToNextFrame();
		// Each part's moment, then its area outlined on the same side (#138, D-413).
		expect( seen() ).toEqual( [
			'cbuild-trucks underside trucks-1',
			'cbuild-outline underside trucks-1',
		] );

		played = [];
		state.view = pictured( true, [ 'deck-1' ], [ 'deck-1' ] );
		await shown(
			pictured( true, [ 'deck-1', 'trucks-1' ], [ 'deck-1', 'grip-1' ] )
		);
		expect( seen() ).toEqual( [
			'cbuild-grip top grip-1',
			'cbuild-outline top grip-1',
		] );
	} );

	it( 'turns the board to the side a new view shows, and plays nothing new on the side as it turns to it', async () => {
		builder();
		state.view = pictured( false, [ 'deck-1' ], [ 'deck-1' ] );
		await shown( pictured( true, [ 'deck-1' ], [ 'deck-1', 'grip-1' ] ) );
		expect( seen() ).toEqual( [ 'cbuild-turn top' ] );
		expect( played[ 0 ]!.frames ).toEqual( [
			{ transform: 'scaleX(0.1)' },
			{ transform: 'none' },
		] );

		played = [];
		await shown(
			pictured( false, [ 'deck-1', 'trucks-1' ], [ 'deck-1' ] )
		);
		expect( seen() ).toEqual( [ 'cbuild-turn underside' ] );
	} );

	it( 'turns the board at the press of Top or Underside, on the next frame', () => {
		builder();
		state.view = pictured( false, [ 'deck-1' ], [ 'deck-1' ] );
		actions.over();
		expect( seen() ).toEqual( [] );
		vi.advanceTimersToNextFrame();
		expect( seen() ).toEqual( [ 'cbuild-turn top' ] );
		actions.under();
		vi.advanceTimersToNextFrame();
		expect( seen() ).toEqual( [
			'cbuild-turn top',
			'cbuild-turn underside',
		] );
	} );

	it( 'turns nothing, and throws nothing, where the page draws no board', async () => {
		document.body.innerHTML = '<div class="cbuild"></div>';
		setElement( document.querySelector< HTMLElement >( '.cbuild' )! );
		(
			defined.definition as { callbacks: { init: () => void } }
		 ).callbacks.init();
		state.view = pictured( false, [ 'deck-1' ], [ 'deck-1' ] );
		actions.over();
		expect( () => vi.advanceTimersToNextFrame() ).not.toThrow();
		await shown( pictured( false, [ 'deck-1' ], [ 'deck-1' ] ) );
		expect( played ).toEqual( [] );
	} );

	it( 'draws a view whose picture has a side with no layers, or a step with no picture', async () => {
		builder();
		state.view = { ...START, picture: { turnable: false, turned: false } };
		await shown( {
			...START,
			picture: { turnable: false, turned: false },
		} );
		await shown( {
			...START,
			picture: { turnable: true, turned: true },
		} );
		expect( seen(), 'the top shown has nothing drawn on it' ).toEqual( [
			'cbuild-turn top',
		] );
		await shown( START );
	} );

	it( 'closes the photos over a part taken off the stage, and moves none for a view that takes none off', async () => {
		const { items } = builder();
		const at = (
			item: HTMLElement,
			rects: Array< { left: number; top: number } >
		): void => {
			let asked = 0;
			item.getBoundingClientRect = () =>
				rects[ Math.min( asked++, rects.length - 1 ) ] as DOMRect;
		};
		const moving = (): void => {
			at( items[ 0 ]!, [
				{ left: 0, top: 0 },
				{ left: 0, top: 0 },
			] );
			at( items[ 1 ]!, [
				{ left: 0, top: 120 },
				{ left: 0, top: 80 },
			] );
		};
		moving();
		state.view = pictured(
			false,
			[ 'deck-1' ],
			[ 'deck-1' ],
			[ 'deck', 'wheels', 'trucks' ]
		);
		await shown(
			pictured( false, [ 'deck-1' ], [ 'deck-1' ], [ 'deck', 'trucks' ] )
		);
		expect( seen() ).toEqual( [ 'cbuild-removed photo trucks' ] );
		expect( played[ 0 ]!.frames ).toEqual( [
			{ transform: 'translate(0px, 40px)' },
			{ transform: 'none' },
		] );

		for ( const before of [ [ 'deck', 'trucks' ], undefined ] ) {
			moving();
			played = [];
			state.view = pictured( false, [ 'deck-1' ], [ 'deck-1' ], before );
			await shown(
				pictured(
					false,
					[ 'deck-1' ],
					[ 'deck-1' ],
					[ 'deck', 'trucks' ]
				)
			);
			expect( [ before, seen() ] ).toEqual( [ before, [] ] );
		}
	} );

	it( 'counts the total from the old amount to the new as the view comes in, and ends on the server’s string', async () => {
		builder();
		const amount = (): string =>
			( state.view.bar as { amount: string } ).amount;
		state.view = {
			...START,
			money: { amount: 9000, currency: CURRENCY },
			bar: { amount: '$90.00', next: { ready: true } },
		};
		route.reply = () =>
			answer( {
				...START,
				money: { amount: 9700, currency: CURRENCY },
				bar: { amount: '$97.00', next: { ready: true } },
			} );
		actions.back();
		await settle();
		expect( amount(), 'from the old amount' ).toBe( '$90.00' );
		vi.advanceTimersByTime( 150 );
		expect( amount() ).toMatch( /^\$9\d\.\d\d$/ );
		expect( [ '$90.00', '$97.00' ] ).not.toContain( amount() );
		vi.advanceTimersByTime( 300 );
		expect( amount() ).toBe( '$97.00' );

		// From a view with no total, the server's string at once.
		state.view = START;
		await shown( {
			...START,
			money: { amount: 9700, currency: CURRENCY },
			bar: { amount: '$97.00', next: { ready: true } },
		} );
		expect( amount() ).toBe( '$97.00' );
	} );

	it( 'fades the estimate in when it changes, and leaves it when it does not, where moments only fade, or with none drawn', async () => {
		const { root } = builder();
		const estimated = ( estimate: string ) => ( {
			...START,
			bar: { estimate, next: { ready: true } },
		} );
		state.view = estimated( 'Ships in 2 days' );
		await shown( estimated( 'Ships in 3 days' ) );
		expect( seen() ).toEqual( [ 'cbuild-total estimate' ] );
		expect( played[ 0 ]!.frames ).toEqual( [
			{ opacity: 0 },
			{ opacity: 1 },
		] );

		played = [];
		await shown( estimated( 'Ships in 3 days' ) );
		expect( seen(), 'the same estimate' ).toEqual( [] );

		reduce = true;
		await shown( estimated( 'Ships in 4 days' ) );
		expect( seen(), 'reduced motion' ).toEqual( [] );

		reduce = false;
		root.querySelector( '.cbuild-bar__estimate' )!.remove();
		await shown( estimated( 'Ships in 5 days' ) );
		expect( seen(), 'no estimate drawn' ).toEqual( [] );
	} );

	it( 'ends a moment still playing when the shopper presses, picks, or an answer comes', async () => {
		const { radio } = builder();
		const playing = async (): Promise< Played > => {
			played = [];
			state.view = {
				...START,
				bar: { estimate: 'Ships in 2 days', next: { ready: true } },
			};
			await shown( {
				...START,
				bar: { estimate: 'Ships in 3 days', next: { ready: true } },
			} );
			expect( played ).toHaveLength( 1 );
			expect( played[ 0 ]!.finished ).toBe( false );
			return played[ 0 ]!;
		};

		let moment = await playing();
		document.dispatchEvent(
			new MouseEvent( 'pointerdown', { button: 0 } )
		);
		expect( moment.finished, 'a press' ).toBe( true );

		moment = await playing();
		route.reply = () => new Promise< Response >( () => undefined );
		actions.pick( { target: radio } as unknown as Event );
		expect( moment.finished, 'a pick' ).toBe( true );

		reset();
		builder();
		moment = await playing();
		let answered: ( response: Response ) => void = () => undefined;
		route.reply = () =>
			new Promise< Response >( ( done ) => ( answered = done ) );
		actions.back();
		await settle();
		expect( moment.finished, 'not while the answer is awaited' ).toBe(
			false
		);
		answered( answer( START ) );
		await settle();
		expect( moment.finished, 'an answer' ).toBe( true );
	} );

	it( 'sends the board shown toward the cart at an add, its top where the top is shown', async () => {
		for ( const turned of [ false, true ] ) {
			const { sheet } = builder();
			sheet.method = 'post';
			sheet.insertAdjacentHTML(
				'beforeend',
				'<input type="hidden" name="add-to-cart" value="7"><input type="hidden" name="cbuild[picks][deck]" value="101">'
			);
			vi.stubGlobal( 'fetch', ( input: string ) =>
				Promise.resolve(
					input === CART
						? new Response( '{}', { headers: { Nonce: 'n' } } )
						: new Response( '{}', { status: 201 } )
				)
			);
			played = [];
			state.view = {
				...REVIEW,
				picture: (
					pictured( turned, [ 'deck-1' ], [ 'deck-1' ] ) as {
						picture: unknown;
					}
				 ).picture,
			};
			await actions.add(
				new SubmitEvent( 'submit', { cancelable: true } )
			);
			expect( seen() ).toEqual( [
				`cbuild-cart ${ turned ? 'top' : 'underside' }`,
			] );
		}
	} );
} );
