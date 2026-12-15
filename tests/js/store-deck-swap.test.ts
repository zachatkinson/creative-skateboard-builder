/**
 * The builder's store (D-148), private and locked.
 * The slow deck swap (M11, D-308): the board's new image asked ahead, decoded, then shown.
 */
import { beforeEach, describe, expect, it, vi } from 'vitest';
import { setElement } from './support/interactivity';
import {
	STEP_NAME,
	START,
	actions,
	answer,
	defined,
	fetched,
	form,
	link,
	route,
	settle,
	state,
	wrapped,
} from './support/store';
import { INTENT } from '../../assets/src/builder/card-actions';
import { reset } from '../../assets/src/builder/reset';
import { HOLD, SLOW, WAIT } from '../../assets/src/builder/navigate';

describe( 'the store', () => {
	// The slow deck swap (M11, D-308; NN/g's response limits, Baymard's loading feedback): the board's new image is
	// fetched while the pointer rests on the deck's card, a pick by a press asks at once, the view is shown once the
	// image is decoded, and the picture says it is being drawn once the shopper has waited SLOW for a pick.
	describe( 'the deck swap', () => {
		const PRELOAD = {
			shown: true,
			src: 'https://shop.example/12.png',
			avif: 'https://shop.example/12-216x813.avif 216w',
			webp: 'https://shop.example/12-216x813.webp 216w',
			sizes: '(min-height: 960px) 153px, 15.95svh',
		};
		let made: Array< {
			src: string;
			srcset: string;
			sizes: string;
			decoding: string;
			decoded: () => void;
		} >;

		/**
		 * The deck step's cards, the second with a board image, and the page's board drawing the first deck in a type.
		 *
		 * @param type The stage image's type, as the browser chose it.
		 */
		function deckCards( type: string ): HTMLElement {
			const { radio } = form();
			const card = document.createElement( 'li' );
			card.append( radio.cloneNode() );
			document.querySelector( 'form' )!.append( card );
			const stage = document.createElement( 'div' );
			stage.innerHTML = `<figure class="cbuild-picture"><div class="cbuild-board"><picture><img class="cbuild-board__image" src="https://shop.example/11.${ type }"></picture></div></figure>`;
			document.body.append( stage );
			wrapped();
			Object.defineProperty(
				document.querySelector( '.cbuild-board__image' )!,
				'currentSrc',
				{ value: `https://shop.example/11-216x813.${ type }` }
			);
			state.view = {
				...START,
				step: {
					slot: 'deck',
					stepName: STEP_NAME,
					options: [
						{
							id: 11,
							value: '11',
							preload: { ...PRELOAD, shown: false },
						},
						{ id: 12, value: '12', preload: PRELOAD },
					],
				},
				picture: {
					turnable: false,
					turned: false,
					board: {
						layers: [
							{
								key: 'deck-1',
								style: '',
								src: 'https://shop.example/11.png',
							},
						],
					},
				},
			};
			return document.querySelectorAll< HTMLElement >( 'li' )[ 0 ]!;
		}

		beforeEach( () => {
			made = [];
			vi.stubGlobal(
				'Image',
				class {
					src = '';
					srcset = '';
					sizes = '';
					decoding = '';
					constructor() {
						const self = this;
						made.push( {
							get src() {
								return self.src;
							},
							get srcset() {
								return self.srcset;
							},
							get sizes() {
								return self.sizes;
							},
							get decoding() {
								return self.decoding;
							},
							decoded: () => undefined,
						} );
					}
					decode(): Promise< void > {
						return new Promise( ( resolve ) => {
							made.at( -1 )!.decoded = resolve;
						} );
					}
				}
			);
		} );

		it( "fetches a deck's board image once the pointer rests on its card, in the type the stage draws, and once only", () => {
			setElement( deckCards( 'avif' ) );
			actions.point( { type: 'pointerenter' } as PointerEvent );
			vi.advanceTimersByTime( INTENT - 1 );
			expect( made, 'a pointer passing over fetches nothing' ).toEqual(
				[]
			);
			actions.leave();
			vi.advanceTimersByTime( INTENT );
			expect( made ).toEqual( [] );

			actions.point( { type: 'pointerenter' } as PointerEvent );
			vi.advanceTimersByTime( INTENT );
			expect(
				made.map( ( image ) => [
					image.srcset,
					image.sizes,
					image.src,
				] )
			).toEqual( [ [ PRELOAD.avif, PRELOAD.sizes, PRELOAD.src ] ] );
			actions.point( { type: 'pointerdown' } as PointerEvent );
			expect( made, 'fetched once' ).toHaveLength( 1 );
		} );

		it( 'fetches WebP where the stage draws WebP, and nothing for a deck with no board image', () => {
			setElement( deckCards( 'webp' ) );
			actions.point( { type: 'pointerdown' } as PointerEvent );
			expect(
				made.map( ( image ) => image.srcset ),
				'a press fetches at once'
			).toEqual( [ PRELOAD.webp ] );

			state.view = {
				...state.view,
				step: {
					slot: 'deck',
					stepName: STEP_NAME,
					options: [
						{
							id: 12,
							value: '12',
							preload: { ...PRELOAD, shown: false },
						},
					],
				},
			};
			reset();
			made = [];
			actions.point( { type: 'pointerdown' } as PointerEvent );
			expect( made ).toEqual( [] );
		} );

		it( 'fetches WebP where the stage’s board draws no image yet', () => {
			setElement( deckCards( 'avif' ) );
			document.querySelector( '.cbuild-board__image' )!.remove();
			actions.point( { type: 'pointerdown' } as PointerEvent );
			expect( made.map( ( image ) => image.srcset ) ).toEqual( [
				PRELOAD.webp,
			] );
		} );

		it( 'asks at once for a pick made by a press, and waits for one made by the arrows', () => {
			const card = deckCards( 'webp' );
			setElement( card );
			const radio = card.querySelector( 'input' )!;
			actions.point( { type: 'pointerdown' } as PointerEvent );
			actions.pick( { target: radio } as unknown as Event );
			expect( fetched, 'no wait' ).toHaveLength( 1 );

			vi.advanceTimersByTime( 2000 );
			actions.pick( { target: radio } as unknown as Event );
			expect( fetched, 'the arrows still wait' ).toHaveLength( 1 );
			vi.advanceTimersByTime( WAIT );
			expect( fetched ).toHaveLength( 2 );
		} );

		it( "shows a new deck's view once its board image is decoded, and says the picture is being drawn meanwhile", async () => {
			const card = deckCards( 'webp' );
			setElement( card );
			const radio = card.querySelector( 'input' )!;
			route.reply = () =>
				answer( {
					...START,
					url: window.location.origin + '/?deck=12',
					picture: {
						turnable: false,
						turned: false,
						board: {
							layers: [
								{
									key: 'deck-1',
									style: '',
									src: PRELOAD.src,
									sizes: PRELOAD.sizes,
									sources: [
										{
											type: 'image/avif',
											srcset: PRELOAD.avif,
										},
										{
											type: 'image/webp',
											srcset: PRELOAD.webp,
										},
									],
								},
							],
						},
					},
				} );
			actions.point( { type: 'pointerdown' } as PointerEvent );
			actions.pick( { target: radio } as unknown as Event );
			await settle();
			expect( state.view.url, 'held for the image' ).toBe( START.url );
			vi.advanceTimersByTime( SLOW );
			expect( state.drawing ).toBe( true );
			expect( made, 'the image the press fetched' ).toHaveLength( 1 );
			made[ 0 ]!.decoded();
			await settle();
			expect( state.view.url ).toBe(
				window.location.origin + '/?deck=12'
			);
			expect( state.drawing ).toBe( false );
			expect( HOLD ).toBeGreaterThan( SLOW );
		} );

		// Cowork's review of 1.1.0, F23 (#121; D-357): the pressed deck's board is drawn at the press, once decoded, and
		// the answer confirms it or puts it back.
		describe( 'drawn at the press', () => {
			const init = (): void =>
				(
					defined.definition as { callbacks: { init: () => void } }
				 ).callbacks.init();

			/**
			 * The deck step drawing deck 11 with its files by type, the builder started, and deck 12's card to press.
			 */
			function started(): {
				radio: HTMLInputElement;
				deck: {
					src: string;
					sizes: string;
					sources: { type: string; srcset: string; sizes: string }[];
				};
			} {
				const card = deckCards( 'webp' );
				setElement(
					document.querySelector< HTMLElement >( '.cbuild' )!
				);
				init();
				setElement( card );
				const deck = {
					key: 'deck-1',
					style: '',
					src: 'https://shop.example/11.png',
					sizes: '153px',
					sources: [
						{
							type: 'image/avif',
							srcset: 'https://shop.example/11.avif 216w',
							sizes: '153px',
						},
						{
							type: 'image/webp',
							srcset: 'https://shop.example/11.webp 216w',
							sizes: '153px',
						},
					],
				};
				(
					state.view as {
						picture: { board: { layers: unknown[] } };
					}
				 ).picture.board.layers = [
					deck,
					{ key: 'trucks-1', style: '' },
				];
				return { radio: card.querySelector( 'input' )!, deck };
			}

			it( "draws the pressed deck's board once its image is decoded, before the answer, and the answer confirms it", async () => {
				const { radio, deck } = started();
				const animated: string[] = [];
				Object.assign(
					document.querySelector( '.cbuild-board > picture' )!,
					{
						animate: () => {
							const animation = {
								id: '',
								finished: Promise.resolve(),
							};
							queueMicrotask( () =>
								animated.push( animation.id )
							);
							return animation;
						},
					}
				);
				route.reply = () => new Promise< Response >( () => undefined );
				actions.point( { type: 'pointerdown' } as PointerEvent );
				actions.pick( { target: radio } as unknown as Event );
				expect( deck.src, 'not before it is decoded' ).toBe(
					'https://shop.example/11.png'
				);
				made[ 0 ]!.decoded();
				await settle();
				expect( deck.src ).toBe( PRELOAD.src );
				expect( deck.sizes ).toBe( PRELOAD.sizes );
				expect( deck.sources ).toEqual( [
					{
						type: 'image/avif',
						srcset: PRELOAD.avif,
						sizes: PRELOAD.sizes,
					},
					{
						type: 'image/webp',
						srcset: PRELOAD.webp,
						sizes: PRELOAD.sizes,
					},
				] );
				const root = document.querySelector( '.cbuild' )!;
				expect( root.getAttribute( 'data-swapped' ) ).toBe( '' );
				expect( animated, 'on the next frame' ).toEqual( [] );
				vi.advanceTimersToNextFrame();
				await settle();
				// The deck settles, and its area is outlined for the eye (#138, D-413).
				expect( animated ).toEqual( [
					'cbuild-swapped',
					'cbuild-outline',
				] );
				expect( state.view.url, 'the answer still awaited' ).toBe(
					START.url
				);
			} );

			it( 'gives way to the answer: no mark once it is in, and no image decoded after it drawn over it', async () => {
				const { radio, deck } = started();
				route.reply = () =>
					answer( { ...START, url: START.url + '&answered' } );
				actions.pick( { target: radio } as unknown as Event );
				vi.advanceTimersByTime( WAIT );
				await settle();
				expect( state.view.url ).toBe( START.url + '&answered' );
				made[ 0 ]!.decoded();
				await settle();
				expect( deck.src, 'the answer drew the board' ).toBe(
					'https://shop.example/11.png'
				);

				// Drawn, then answered: the mark goes with the answer.
				const again = started();
				let answered: ( response: Response ) => void = () => undefined;
				route.reply = () =>
					new Promise< Response >( ( done ) => ( answered = done ) );
				actions.pick( { target: again.radio } as unknown as Event );
				vi.advanceTimersByTime( WAIT );
				made.at( -1 )!.decoded();
				await settle();
				const root = document.querySelector( '.cbuild' )!;
				expect( again.deck.src ).toBe( PRELOAD.src );
				vi.advanceTimersByTime( SLOW );
				expect( state.pending ).toBe( true );
				expect(
					root.hasAttribute( 'data-swapped' ),
					'kept while the answer is awaited'
				).toBe( true );
				answered( answer( { ...START, url: START.url + '&again' } ) );
				await settle();
				expect( state.view.url ).toBe( START.url + '&again' );
				expect( root.hasAttribute( 'data-swapped' ) ).toBe( false );
			} );

			it( 'draws nothing for an image decoded once the page is given up', async () => {
				const { radio, deck } = started();
				route.reply = () => new Promise< Response >( () => undefined );
				actions.pick( { target: radio } as unknown as Event );
				reset();
				made[ 0 ]!.decoded();
				await settle();
				expect( deck.src ).toBe( 'https://shop.example/11.png' );
			} );

			it( 'draws nothing for a deck with no board image, one already drawn, a board turned over, no deck on the board, or an image never decoded', async () => {
				route.reply = () => new Promise< Response >( () => undefined );
				const cases: Array< ( deck: { src: string } ) => void > = [
					() => {
						(
							state.view.step as {
								options: { preload: { shown: boolean } }[];
							}
						 ).options[ 1 ]!.preload = { ...PRELOAD, shown: false };
					},
					( deck ) => {
						deck.src = PRELOAD.src;
					},
					() => {
						( state.view.picture as { turned: boolean } ).turned =
							true;
					},
					() => {
						(
							state.view as {
								picture: { board: { layers: unknown[] } };
							}
						 ).picture.board.layers = [
							{ key: 'trucks-1', style: '' },
						];
					},
					() => {
						( state.view as { picture?: unknown } ).picture =
							undefined;
					},
					() => {
						(
							state.view as { picture: { board?: unknown } }
						 ).picture.board = undefined;
					},
					() => {
						(
							state.view.step as {
								options: { preload: { src: string } }[];
							}
						 ).options[ 1 ]!.preload = { ...PRELOAD, src: '' };
					},
				];
				for ( const make of cases ) {
					reset();
					made = [];
					const { radio, deck } = started();
					make( deck );
					const was = JSON.stringify( state.view.picture );
					actions.pick( { target: radio } as unknown as Event );
					made.forEach( ( image ) => image.decoded() );
					await settle();
					expect( JSON.stringify( state.view.picture ) ).toBe( was );
					expect(
						document
							.querySelector( '.cbuild' )!
							.hasAttribute( 'data-swapped' )
					).toBe( false );
				}

				reset();
				made = [];
				const { radio, deck } = started();
				vi.stubGlobal(
					'Image',
					class {
						decode(): Promise< void > {
							return Promise.reject( new Error( 'Not decoded' ) );
						}
					}
				);
				actions.pick( { target: radio } as unknown as Event );
				await settle();
				expect( deck.src ).toBe( 'https://shop.example/11.png' );
			} );

			it( 'draws the board for a builder the script never started', async () => {
				const card = deckCards( 'webp' );
				setElement( card );
				const deck = {
					key: 'deck-1',
					style: '',
					src: 'https://shop.example/11.png',
				};
				(
					state.view as { picture: { board: { layers: unknown[] } } }
				 ).picture.board.layers = [ deck ];
				route.reply = () => new Promise< Response >( () => undefined );
				actions.pick( {
					target: card.querySelector( 'input' )!,
				} as unknown as Event );
				made[ 0 ]!.decoded();
				await settle();
				expect( deck.src ).toBe( PRELOAD.src );
				expect( () => vi.advanceTimersToNextFrame() ).not.toThrow();
			} );
		} );

		it( 'fetches WebP where the stage draws nothing yet, and lets the browser decode it off the page', () => {
			deckCards( 'avif' );
			document.querySelector( '.cbuild-picture' )!.remove();
			setElement(
				document.querySelectorAll< HTMLElement >( 'li' )[ 0 ]!
			);
			actions.point( { type: 'pointerdown' } as PointerEvent );
			expect(
				made.map( ( image ) => [ image.srcset, image.decoding ] )
			).toEqual( [ [ PRELOAD.webp, 'async' ] ] );
		} );

		it( 'fetches each deck with no files by type its own image, by its address alone', () => {
			const card = deckCards( 'webp' );
			const bare = { ...PRELOAD, avif: '', webp: '' };
			state.view = {
				...state.view,
				step: {
					slot: 'deck',
					stepName: STEP_NAME,
					options: [
						{ id: 12, value: '12', preload: bare },
						{
							id: 13,
							value: '13',
							preload: {
								...bare,
								src: 'https://shop.example/13.png',
							},
						},
					],
				},
			};
			setElement( card );
			actions.point( { type: 'pointerdown' } as PointerEvent );
			card.querySelector( 'input' )!.value = '13';
			actions.point( { type: 'pointerdown' } as PointerEvent );
			expect(
				made.map( ( image ) => [
					image.src,
					image.srcset,
					image.sizes,
				] )
			).toEqual( [
				[ PRELOAD.src, '', '' ],
				[ 'https://shop.example/13.png', '', '' ],
			] );
		} );

		it( 'fetches only the card the pointer rests on last, once it moves on before INTENT', () => {
			const card = deckCards( 'webp' );
			setElement( card );
			const radio = card.querySelector( 'input' )!;
			actions.point( { type: 'pointerenter' } as PointerEvent );
			vi.advanceTimersByTime( INTENT / 2 );
			radio.value = '11';
			actions.point( { type: 'pointerenter' } as PointerEvent );
			vi.advanceTimersByTime( INTENT );
			expect( made, 'deck 11 has no board image' ).toEqual( [] );
		} );

		it( 'fetches nothing, and throws nothing, for a pointer on no card, a card with no radio, or one the step does not list', () => {
			const card = deckCards( 'webp' );
			const radio = card.querySelector( 'input' )!;
			radio.value = '99';
			setElement( card );
			actions.point( { type: 'pointerdown' } as PointerEvent );
			radio.remove();
			actions.point( { type: 'pointerdown' } as PointerEvent );
			setElement( null );
			actions.point( { type: 'pointerdown' } as PointerEvent );
			actions.point( { type: 'pointerenter' } as PointerEvent );
			vi.advanceTimersByTime( INTENT );
			expect( made ).toEqual( [] );
		} );

		it( 'forgets a pointer resting on a card when the page is reset', () => {
			setElement( deckCards( 'webp' ) );
			actions.point( { type: 'pointerenter' } as PointerEvent );
			reset();
			vi.advanceTimersByTime( INTENT );
			expect( made ).toEqual( [] );
		} );

		it( 'waits for a pick made a second after the press as for the arrows', () => {
			const card = deckCards( 'webp' );
			setElement( card );
			actions.point( { type: 'pointerdown' } as PointerEvent );
			vi.advanceTimersByTime( 1000 );
			actions.pick( {
				target: card.querySelector( 'input' )!,
			} as unknown as Event );
			expect( fetched ).toHaveLength( 0 );
			vi.advanceTimersByTime( WAIT );
			expect( fetched ).toHaveLength( 1 );
		} );

		it( 'never says the picture is drawn for a wait after a pick has been answered', async () => {
			const card = deckCards( 'webp' );
			setElement( card );
			route.reply = () =>
				answer( { ...START, url: START.url + '&picked' } );
			actions.pick( {
				target: card.querySelector( 'input' )!,
			} as unknown as Event );
			vi.advanceTimersByTime( WAIT );
			await settle();
			expect( state.view.url ).toBe( START.url + '&picked' );
			route.reply = () => new Promise< Response >( () => undefined );
			actions.back();
			vi.advanceTimersByTime( SLOW );
			expect( state.pending ).toBe( true );
			expect( state.drawing ).toBe( false );
		} );

		describe( 'an answer that draws another deck', () => {
			type Deck = {
				key: string;
				style: string;
				src: string;
				sizes?: string;
				sources?: { type: string; srcset: string }[];
			};
			const boarded = ( layers: Deck[] ): Record< string, unknown > => ( {
				...START,
				url: window.location.origin + '/?answered',
				picture: { turnable: false, turned: false, board: { layers } },
			} );
			const DECK = {
				key: 'deck-1',
				style: '',
				src: PRELOAD.src,
				sizes: PRELOAD.sizes,
				sources: [
					{ type: 'image/avif', srcset: PRELOAD.avif },
					{ type: 'image/webp', srcset: PRELOAD.webp },
				],
			};

			async function answered( view: unknown ): Promise< void > {
				route.reply = () => answer( view );
				actions.back();
				await settle();
			}

			it( 'is shown at once where it draws the deck already drawn, wherever its layer sits, or no deck', async () => {
				deckCards( 'webp' );
				(
					state.view as { picture: { board: { layers: Deck[] } } }
				 ).picture.board.layers = [
					{
						key: 'trucks-1',
						style: '',
						src: 'https://shop.example/30.png',
					},
					{
						key: 'deck-1',
						style: '',
						src: 'https://shop.example/11.png',
					},
				];
				await answered(
					boarded( [
						{
							key: 'wheels-1',
							style: '',
							src: 'https://shop.example/50.png',
						},
						{
							key: 'deck-1',
							style: '',
							src: 'https://shop.example/11.png',
						},
					] )
				);
				expect( state.view.url ).toBe(
					window.location.origin + '/?answered'
				);

				state.view = START;
				await answered( {
					...boarded( [
						{
							key: 'trucks-1',
							style: '',
							src: 'https://shop.example/30.png',
						},
					] ),
					url: window.location.origin + '/?no-deck',
				} );
				expect( state.view.url ).toBe(
					window.location.origin + '/?no-deck'
				);
				expect( made ).toEqual( [] );
			} );

			it( 'waits for its deck from a view with no picture', async () => {
				deckCards( 'webp' );
				state.view = START;
				await answered( boarded( [ DECK ] ) );
				expect( state.view ).toBe( START );
				made[ 0 ]!.decoded();
				await settle();
				expect( state.view.url ).toBe(
					window.location.origin + '/?answered'
				);
			} );

			it( 'fetches its deck in the type the stage draws, at its sizes', async () => {
				deckCards( 'avif' );
				await answered( boarded( [ DECK ] ) );
				expect(
					made.map( ( image ) => [ image.srcset, image.sizes ] )
				).toEqual( [ [ PRELOAD.avif, PRELOAD.sizes ] ] );
			} );

			it( 'fetches WebP for a deck with no AVIF, and its address alone for one with no files by type', async () => {
				deckCards( 'avif' );
				await answered(
					boarded( [
						{
							key: 'deck-1',
							style: '',
							src: PRELOAD.src,
							sources: [
								{ type: 'image/webp', srcset: PRELOAD.webp },
							],
						},
					] )
				);
				reset();
				deckCards( 'avif' );
				await answered(
					boarded( [
						{
							key: 'deck-1',
							style: '',
							src: 'https://shop.example/13.png',
						},
					] )
				);
				expect(
					made.map( ( image ) => [
						image.src,
						image.srcset,
						image.sizes,
					] )
				).toEqual( [
					[ PRELOAD.src, PRELOAD.webp, '' ],
					[ 'https://shop.example/13.png', '', '' ],
				] );
			} );
		} );

		it( 'never says the picture is drawn for a wait that is no pick', async () => {
			link( '/?page_id=25&cbuild%5Bstep%5D=trucks' );
			route.reply = () => new Promise< Response >( () => undefined );
			actions.follow(
				new MouseEvent( 'click', { cancelable: true, button: 0 } )
			);
			vi.advanceTimersByTime( SLOW );
			await settle();
			expect( state.pending ).toBe( true );
			expect( state.drawing ).toBe( false );
		} );
	} );
} );
