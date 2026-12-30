import { axe } from './support/axe';
import { fullBuild } from './support/builds';
import { tab } from './support/keys';
import { withLook } from './support/look';
import { clearBuilds, saveBuilds } from './support/saved-builds';
import { test, expect, answered, Page } from './support/test';
import { type BrowserContext } from '@playwright/test';
import {
	fixture,
	id,
	linkTo,
	next,
	pickDeck,
	saver,
	customer,
} from './support/builder';

/**
 * The builder on a hostile theme: a theme whose rules reach into the builder's own controls, and what the builder
 * keeps whatever the theme says. Split from builder.spec.ts by job (the 1.11.0 audit's ALL-J-12, D-3439).
 */

test.describe( 'A hostile theme', () => {
	/**
	 * The fixture on or off for the next page, with the bar's delivery and arrival lines said, as another plugin says
	 * them on the demo.
	 *
	 * @param context The browser context.
	 * @param baseURL The site.
	 * @param on      Whether the hostile rules are printed.
	 */
	const hostile = async (
		context: BrowserContext,
		baseURL: string | undefined,
		on: boolean
	): Promise< void > => {
		await context.clearCookies( { name: 'cbuild_e2e_hostile' } );
		await withLook( context, {
			delivery: '1',
			...( on ? { hostile: '1' } : {} ),
		} );
	};

	const review = () =>
		linkTo( {
			...fullBuild(),
			step: 'review',
		} );

	/**
	 * A phone's width, where the bar holds the delivery lines at the review (D-250): a desktop project's window
	 * narrowed to an iPhone 13's, as Cowork measured.
	 *
	 * @param page    The page.
	 * @param project The project's name.
	 */
	const phone = async ( page: Page, project: string ): Promise< void > => {
		if ( ! project.includes( 'phone' ) ) {
			await page.setViewportSize( { width: 390, height: 664 } );
		}
	};

	// Back and Next are at the reader's own base size and a padding of their own, so they fit beside the total on a
	// phone; a theme's padding for every `button` outranked that at no weight, and on Twenty Twenty-Five the bar's
	// buttons went under the total, 54 px more of bar.
	test( "keeps Back and Next at the bar's own size under a theme's button padding", async ( {
		page,
		context,
		baseURL,
	}, info ) => {
		await phone( page, info.project.name );
		const sizes = () =>
			page.locator( '.cbuild-bar__actions' ).evaluate( ( actions ) =>
				[ ...actions.querySelectorAll( '.cbuild-button' ) ]
					.filter( ( button ) => button.checkVisibility() )
					.map( ( button ) => {
						const style = getComputedStyle( button );
						return `${ button.className }: ${ style.paddingInlineStart } ${ style.paddingInlineEnd } ${ style.fontSize }`;
					} )
			);
		await hostile( context, baseURL, false );
		await page.goto( review() );
		const own = await sizes();
		expect( own.length, 'Back and Add to cart' ).toBe( 2 );
		await hostile( context, baseURL, true );
		await page.goto( review() );
		expect( await sizes(), 'with the hostile theme' ).toEqual( own );
	} );

	// Cowork's review of 1.2.0, F33 (#150): at the review on a phone the bar holds the delivery and arrival lines, and
	// Kadence's `.single-content p`, a class and an element, gave each 32 px below over the builder's `:where()` reset:
	// 64 px of the demo's 198 px bar on an iPhone 13.
	// The real-theme runs (Zach, 26 November; D-466): in 1.3.0 the compare's lost rules (D-450) and F32 and F33 all
	// passed on Twenty Twenty-Five and broke on a real theme, so this runs on Kadence and Storefront too.
	for ( const theme of [ 'twentytwentyfive', 'storefront', 'kadence' ] ) {
		test( `keeps the bar no taller at the review on a phone under a theme's paragraph margin (#150), on ${ theme }`, async ( {
			page,
			context,
			baseURL,
		}, info ) => {
			await withLook( context, { theme } );
			await phone( page, info.project.name );
			const bar = page.locator( '.cbuild-bar' );
			const lines = page.locator( '.cbuild-bar__more-lines' );
			const measured = () =>
				bar.evaluate( ( element ) => ( {
					height: element.getBoundingClientRect().height,
					margins: [
						...element.querySelectorAll(
							'.cbuild-bar__more-lines > *'
						),
					].map(
						( line ) =>
							`${ line.className }: ${
								getComputedStyle( line ).marginBlockStart
							} ${ getComputedStyle( line ).marginBlockEnd }`
					),
				} ) );
			await hostile( context, baseURL, false );
			await page.goto( review() );
			await expect( lines ).toContainText( 'This build ships free' );
			await expect( lines ).toContainText( 'Arrives' );
			const own = await measured();
			await hostile( context, baseURL, true );
			await page.goto( review() );
			await expect( lines ).toContainText( 'This build ships free' );
			const theirs = await measured();
			expect( theirs.margins, "the lines' margins" ).toEqual(
				own.margins
			);
			expect(
				theirs.height,
				`the bar, ${ own.height } px without the theme's rules`
			).toBeLessThanOrEqual( own.height + 0.5 );
		} );
	}

	// The sweep: the builder's start, a step and the review, each with the fixture off and then on. The bar and the
	// first card or ready build may differ by no more than LIMIT px, a rounding's worth, and axe finds no failure, colour
	// contrast among them, with the fixture on. A deck's page has no bar or cards: its test below runs axe alone.
	const LIMIT = 2;
	const sweep: [ string, () => string ][] = [
		[ 'the start', () => fixture().page ],
		[ 'a step', () => linkTo( { _width: '8in' } ) ],
		[ 'the review', review ],
	];
	for ( const [ name, address ] of sweep ) {
		test( `keeps ${ name }'s bar and cards, and its contrast, under the hostile theme`, async ( {
			page,
			context,
			baseURL,
			javaScriptEnabled,
		} ) => {
			// Read by the page's layout alone, so the same with JavaScript off.
			const heights = async () => {
				const height = async ( selector: string ) => {
					const shown = page
						.locator( selector )
						.filter( { visible: true } )
						.first();
					const box = ( await shown.count() )
						? await shown.boundingBox()
						: null;
					return box ? Math.round( box.height * 2 ) / 2 : null;
				};
				return {
					bar: await height( '.cbuild-bar' ),
					card: await height( '.cbuild-cards > li, .cbuild-preset' ),
				};
			};
			await hostile( context, baseURL, false );
			await page.goto( address() );
			const own = await heights();
			expect(
				own.bar ?? own.card,
				'a bar or a card to measure'
			).not.toBeNull();
			await hostile( context, baseURL, true );
			await page.goto( address() );
			const theirs = await heights();
			for ( const key of [ 'bar', 'card' ] as const ) {
				expect(
					null === theirs[ key ],
					`the ${ key } shown as without the theme's rules`
				).toBe( null === own[ key ] );
				expect(
					Math.abs( ( theirs[ key ] ?? 0 ) - ( own[ key ] ?? 0 ) ),
					`the ${ key }: ${ theirs[ key ] } px, ${ own[ key ] } px without the theme's rules`
				).toBeLessThanOrEqual( LIMIT );
			}
			if ( javaScriptEnabled ) {
				// axe runs in the page, which a browser with JavaScript off does not allow. It reads a target the sticky
				// bar half covers as obscured, and which target sits at the screen's foot moves with every line above
				// it: from 1.13.0 the width's Change on a phone under this theme (D-4000). So the builder's end, where
				// the bar rests in its own place over nothing, as the accent's axe run reads it; the bar's own tests
				// hold focus clear of it (D-160).
				await page
					.locator( '.cbuild' )
					.evaluate( ( builder ) =>
						builder.scrollIntoView( { block: 'end' } )
					);
				await axe(
					page,
					`${ name } under the hostile theme`,
					'.cbuild'
				);
			}
		} );
	}

	// The real-theme runs (Zach, 26 November; D-466): in 1.3.0 the compare's lost rules (D-450) and F32 and F33 all
	// passed on Twenty Twenty-Five and broke on a real theme, so this runs on Kadence and Storefront too.
	for ( const theme of [ 'twentytwentyfive', 'storefront', 'kadence' ] ) {
		test( `keeps a deck page's start button readable under the hostile theme, on ${ theme }`, async ( {
			page,
			context,
			baseURL,
			javaScriptEnabled,
		} ) => {
			test.skip(
				! javaScriptEnabled,
				"The button's colours are the script's (D-377, D-416); without it the button is the theme's own."
			);
			await withLook( context, { theme } );
			await hostile( context, baseURL, true );
			await page.goto( `/?p=${ id( 'builder-test-deck-8-25' ) }` );
			await expect( page.locator( '.cbuild-start__link' ) ).toBeVisible();
			await axe(
				page,
				'a deck page under the hostile theme',
				'.cbuild-start'
			);
			// Tabbed to from Add to cart, under a theme whose focus is a dark fill eased in, and judged once it has
			// eased: the outline keeps its words on its own ground (F34, #157).
			await page.locator( '.single_add_to_cart_button' ).focus();
			await tab( page );
			const start = page.locator( '.cbuild-start__link' );
			await expect( start ).toBeFocused();
			await expect
				.poll( () =>
					start.evaluate( ( link ) => link.getAnimations().length )
				)
				.toBe( 0 );
			await axe(
				page,
				'a deck page under the hostile theme, its start button focused',
				'.cbuild-start'
			);
		} );
	}

	// The wide sweep (D-419): every text block the builder draws, measured with the fixture off and then on, on the
	// start with the guided start open and with its answers sent, a deck step after a width, a hardware step, the review
	// and the review with an error, the change panel, and My builds' compare; at the project's width and, on a desktop
	// project, a phone's too. Each block's top within its screen and its height may differ by no more than LIMIT px: a
	// theme's margins for its paragraphs, headings and lists are its content's, not the builder's.
	type Block = {
		top: number;
		height: number;
		below: number;
		margin: string;
	};
	const guided = (): string => {
		const url = new URL( fixture().page );
		for ( const [ key, value ] of Object.entries( {
			shoe: '3',
			style: 'street',
			asked: '1',
		} ) ) {
			url.searchParams.set( `cbuild[_guide][${ key }]`, value );
		}
		return url.toString();
	};
	const saved = [ 'Hostile street', 'Hostile park' ];
	const unsave = ( index?: number ) => clearBuilds( saver( index ), saved );
	const screens: [
		string,
		string,
		( page: Page, js: boolean ) => Promise< void >,
	][] = [
		[
			'the start with the guided start open',
			'.cbuild',
			async ( page ) => {
				await page.goto( fixture().page );
				const ask = page.locator( '.cbuild-guide__ask' );
				await ask.locator( 'summary' ).click();
				await expect( ask ).toHaveAttribute( 'open', '' );
			},
		],
		[
			"the start with the guide's answers sent",
			'.cbuild',
			async ( page ) => {
				await page.goto( guided() );
				await expect(
					page.locator( '.cbuild-guide__builds' )
				).toBeVisible();
			},
		],
		[
			'a deck step after a width',
			'.cbuild',
			async ( page ) => {
				await page.goto( linkTo( { _width: '8in' } ) );
			},
		],
		[
			'a hardware step',
			'.cbuild',
			async ( page ) => {
				await page.goto(
					linkTo( {
						deck: id( 'builder-test-deck-8-0' ),
						trucks: id( 'builder-test-trucks-139' ),
						wheels: id( 'builder-test-wheels-54' ),
						bearings: id( 'builder-test-bearings' ),
						step: 'hardware',
					} )
				);
			},
		],
		[
			'the review',
			'.cbuild',
			async ( page ) => {
				await page.goto( review() );
			},
		],
		[
			'the review with an error',
			'.cbuild',
			async ( page ) => {
				await page.goto(
					linkTo( {
						...fullBuild( {
							deck: 'builder-test-deck-8-5',
							trucks: 'builder-test-trucks-149',
							wheels: 'builder-test-wheels-56',
							hardware: 'builder-test-bolts-1',
						} ),
						step: 'review',
						preset: 1,
					} )
				);
				await expect( page.locator( '.cbuild-errors' ) ).toBeVisible();
			},
		],
		[
			'the change panel',
			'.cbuild',
			async ( page, js ) => {
				await page.goto(
					linkTo( {
						deck: id( 'builder-test-deck-8-0' ),
						trucks: id( 'builder-test-trucks-139' ),
						step: 'deck',
					} )
				);
				// With the script the pick itself opens the panel; without it, Next sends the form and the server
				// answers with the panel as a step of its own.
				await pickDeck( page, '8.5' );
				if ( ! js ) {
					await next( page, 'Next: Trucks' );
				}
				await expect( page.locator( '.cbuild-changes' ) ).toBeVisible();
			},
		],
	];

	/**
	 * Every text block shown in a screen's root: its top within its parent's box and its height, to the half pixel, by
	 * its element, its place among the root's elements of that name and its classes; and its block margins, to say why.
	 *
	 * @param page The page.
	 * @param root The screen's root.
	 */
	const blocks = async (
		page: Page,
		root: string
	): Promise< Map< string, Block > > => {
		// A primary button keeps the theme's own fill and padding (D-321), so the change panel's Use these is taller
		// under the fixture's button rule; held at one size in both runs, it moves none of the words measured. The
		// bar's buttons have their own test (D-417).
		// Added by hand: addStyleTag waits for a load event that a page without JavaScript never sends.
		await page.evaluate( () => {
			const style = document.createElement( 'style' );
			style.textContent =
				'.cbuild .cbuild-button--primary{padding-block:0!important}';
			document.head.append( style );
		} );
		return new Map(
			await page
				.locator( root )
				.filter( { visible: true } )
				.first()
				.evaluate( ( scope ) => {
					const half = ( value: number ) =>
						Math.round( value * 2 ) / 2;
					const found: [ string, Block ][] = [];
					for ( const tag of [
						'p',
						'h1',
						'h2',
						'h3',
						'h4',
						'h5',
						'h6',
						'ul',
						'ol',
						'dl',
						'li',
						'dt',
						'dd',
						'legend',
						'summary',
						'figcaption',
						'caption',
						'table',
						'th',
						'td',
					] ) {
						scope
							.querySelectorAll( tag )
							.forEach( ( block, at ) => {
								const box = block.getBoundingClientRect();
								// A screen reader's text is off the screen, where a margin moves nothing.
								if (
									! block.checkVisibility() ||
									box.height <= 1 ||
									block.closest( '.screen-reader-text' )
								) {
									return;
								}
								const parent = (
									block.parentElement ?? scope
								).getBoundingClientRect();
								const style = getComputedStyle( block );
								const classes = [ ...block.classList ]
									.map( ( name ) => `.${ name }` )
									.join( '' );
								found.push( [
									`${ tag }[${ at }]${ classes }`,
									{
										top: half( box.top - parent.top ),
										height: half( box.height ),
										below: half(
											parent.bottom - box.bottom
										),
										margin: `${ style.marginBlockStart } ${ style.marginBlockEnd }`,
									},
								] );
							} );
					}
					return found;
				} )
		);
	};

	/**
	 * The blocks a theme's rules moved by more than LIMIT px, or showed or hid.
	 *
	 * @param own    The blocks with the fixture off.
	 * @param theirs The same with it on.
	 */
	const moved = (
		own: Map< string, Block >,
		theirs: Map< string, Block >
	): string[] => [
		...[ ...own ].flatMap( ( [ key, box ] ) => {
			const other = theirs.get( key );
			if ( ! other ) {
				return [ `${ key }: hidden` ];
			}
			return Math.abs( other.top - box.top ) > LIMIT ||
				Math.abs( other.height - box.height ) > LIMIT ||
				Math.abs( other.below - box.below ) > LIMIT
				? [
						`${ key }: top ${ other.top }, height ${ other.height }, below ${ other.below }, margin ${ other.margin }; ${ box.top }, ${ box.height }, ${ box.below }, ${ box.margin } without`,
					]
				: [];
		} ),
		...[ ...theirs.keys() ]
			.filter( ( key ) => ! own.has( key ) )
			.map( ( key ) => `${ key }: shown` ),
	];

	/**
	 * The widths a screen is measured at: the project's own, and on a desktop project a phone's too.
	 *
	 * @param project The project's name.
	 */
	const widths = ( project: string ) =>
		project.includes( 'phone' )
			? [ null ]
			: [ null, { width: 390, height: 844 } ];

	for ( const [ name, root, open ] of screens ) {
		test( `keeps every text block of ${ name } where the builder puts it under the hostile theme`, async ( {
			page,
			context,
			baseURL,
			javaScriptEnabled,
		}, info ) => {
			const found: string[] = [];
			for ( const size of widths( info.project.name ) ) {
				if ( size ) {
					await page.setViewportSize( size );
				}
				const width = page.viewportSize()?.width;
				await hostile( context, baseURL, false );
				await open( page, javaScriptEnabled );
				const own = await blocks( page, root );
				expect( own.size, 'text blocks to measure' ).toBeGreaterThan(
					0
				);
				await hostile( context, baseURL, true );
				await open( page, javaScriptEnabled );
				const theirs = await blocks( page, root );
				found.push(
					...moved( own, theirs ).map(
						( line ) => `${ width } px, ${ line }`
					)
				);
			}
			expect( found, `${ name }: the blocks a theme moved` ).toEqual(
				[]
			);
		} );
	}

	test( "keeps every text block of My builds' compare where the builder puts it under the hostile theme", async ( {
		page,
		context,
		baseURL,
	}, info ) => {
		await customer( page );
		unsave();
		const street = {
			...fullBuild(),
		};
		const builds = [
			street,
			{ ...street, wheels: id( 'builder-test-wheels-52' ) },
		];
		saveBuilds(
			saver(),
			fixture().kit,
			builds.map( ( picks, at ) => ( { name: saved[ at ]!, picks } ) )
		);
		try {
			await hostile( context, baseURL, false );
			await page.goto( '/my-account/my-builds/' );
			for ( const name of saved ) {
				await page
					.getByRole( 'checkbox', { name: `Compare ${ name }` } )
					.check();
			}
			await answered( page, () =>
				page
					.getByRole( 'button', {
						name: 'Compare the ticked builds',
					} )
					.click()
			);
			const address = page.url();
			// The compare's own table. The link back to My builds above it is a paragraph of the account page, spaced
			// as the theme spaces that page's words, WooCommerce's own among them (D-419).
			const root = '.cbuild-compare';
			const found: string[] = [];
			for ( const size of widths( info.project.name ) ) {
				if ( size ) {
					await page.setViewportSize( size );
				}
				const width = page.viewportSize()?.width;
				await hostile( context, baseURL, false );
				await page.goto( address );
				await expect( page.locator( '.cbuild-compare' ) ).toBeVisible();
				const own = await blocks( page, root );
				await hostile( context, baseURL, true );
				await page.goto( address );
				const theirs = await blocks( page, root );
				found.push(
					...moved( own, theirs ).map(
						( line ) => `${ width } px, ${ line }`
					)
				);
			}
			expect( found, 'the compare: the blocks a theme moved' ).toEqual(
				[]
			);
		} finally {
			unsave();
		}
	} );
} );
