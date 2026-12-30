import { builderFixture } from './support/fixture';
import { withLook } from './support/look';
import { test, expect, Page } from './support/test';
import { answerDrawn, stateAnswered } from './support/state';

/**
 * The builder's look on the three themes of the spec's Quality bar, light and dark (docs/AUDIT.md: visual snapshots):
 * Twenty Twenty-Five, a block theme; Storefront, WooCommerce's own classic theme; and Kadence. Each test asks for its
 * theme and colours by cookie, which the e2e theme mu-plugin answers for that request alone, so the site's own theme
 * stays the default the other specs expect (D-162).
 *
 * The builder's own box is pictured, the theme's ground behind it included, at a desktop, a tablet and a phone width, on a
 * blank start and on a full build's review. Motion is off, so no picture is taken halfway through a transition.
 *
 * Only `bash tools/visual.sh` runs these, in Playwright's Linux container: the baselines are that container's fonts
 * and Chromium. A baseline changes only on purpose, with `bash tools/visual.sh --update-snapshots`.
 */

const THEMES = [ 'twentytwentyfive', 'storefront', 'kadence' ] as const;
const SCHEMES = [ 'light', 'dark' ] as const;
const WIDTHS = [
	{ name: 'desktop', width: 1280, height: 900 },
	// Milestone 7's plan: the picture at three widths. A tablet held upright, at 48rem, where the phone's bar gives way.
	{ name: 'tablet', width: 768, height: 1024 },
	{ name: 'phone', width: 390, height: 844 },
] as const;

const page = (): string => ( builderFixture() as { page: string } ).page;

/**
 * Wait until the builder is still: its fonts loaded, its photos decoded, and no answer pending.
 *
 * @param on     The page.
 * @param width  The screen's width.
 * @param height The screen's height.
 */
async function still( on: Page, width: number, height: number ) {
	await expect( on.locator( '.cbuild' ) ).toHaveAttribute(
		'aria-busy',
		'false'
	);
	// The stage and the layout are sized by the screen's height (spec: The layout), so before the screen grows to the
	// page's height they keep, in pixels, the heights they have on the screen the test is about. The heights an earlier
	// shot of the same page kept go first: the start's bare stage, a line from 1.15.0 (#429, D-4242), was kept for the
	// review's stage, which then showed its words and not its board.
	await on.setViewportSize( { width, height } );
	await on.evaluate( () => {
		for ( const piece of document.querySelectorAll< HTMLElement >(
			'.cbuild__stage, .cbuild__layout'
		) ) {
			piece.style.removeProperty( 'block-size' );
			piece.style.blockSize = `${
				piece.getBoundingClientRect().height
			}px`;
		}
	} );
	// The whole page in one screen: a picture of a box taller than the screen is taken in pieces, and a theme's fixed
	// bar is drawn into the middle of it. A fixed bar then sits at the page's foot, below the builder.
	await on.setViewportSize( {
		width,
		height: await on.evaluate(
			() => document.documentElement.scrollHeight
		),
	} );
	await on.evaluate( async () => {
		// #317 (D-3277): `document.fonts.ready` holds the faces loading when it is read, and a face the page first asks
		// for at a later layout, as the screen grows to the page's height, is not among them: Storefront dark's start
		// was shot with every word a shade off, then passed alone. The page is laid out and drawn, two frames, before
		// the fonts are awaited, and again while a face is still loading.
		const frames = () =>
			new Promise( ( done ) =>
				requestAnimationFrame( () => requestAnimationFrame( done ) )
			);
		do {
			void document.documentElement.getBoundingClientRect();
			await frames();
			await document.fonts.ready;
		} while ( 'loaded' !== document.fonts.status );
		await Promise.all(
			[
				...document.querySelectorAll< HTMLImageElement >(
					'.cbuild img'
				),
			]
				.filter( ( image ) => ! image.hidden && image.src )
				.map( ( image ) => {
					image.loading = 'eager';
					return image.decode().catch( () => undefined );
				} )
		);
	} );
	// The builder's top on a whole pixel, so what is drawn in it sits on the same pixels whatever the theme's page above
	// it measures to a fraction. The bar's "Show the parts" lay 0.016 pixels above a pixel's edge, and a page 0.02 pixels
	// taller above the builder drew it a pixel lower (129 pixels, CI run 51071670521, Storefront dark phone; a spacer of
	// 0.03 pixels above the builder did it each time; D-4062). The builder's own layout is still compared whole.
	await expect
		.poll(
			() =>
				on.evaluate( () => {
					const builder =
						document.querySelector< HTMLElement >( '.cbuild' );
					if ( ! builder ) {
						return 0;
					}
					const top =
						builder.getBoundingClientRect().top + window.scrollY;
					const off = Math.ceil( top ) - top;
					if ( off > 0.001 ) {
						// Moved by an offset of its own, not a margin, which a margin around it can take in.
						const style = getComputedStyle( builder );
						if ( 'static' === style.position ) {
							builder.style.position = 'relative';
						}
						builder.style.insetBlockStart = `${
							( parseFloat( style.insetBlockStart ) || 0 ) + off
						}px`;
					}
					const now =
						builder.getBoundingClientRect().top + window.scrollY;
					return Math.abs( now - Math.round( now ) );
				} ),
			{ message: "the builder's top on a whole pixel" }
		)
		.toBeLessThan( 0.001 );
	// The bar in the page's flow, where the screen, as tall as the page, has it already: sticky, it was drawn on a layer of
	// its own, and its "Show the parts" a pixel off now and then though its place measured the same (122 and 148 pixels,
	// lane runs of 22 December; #110, D-486; D-4062). Where it sits is measured unchanged, so its look is still compared.
	const moved = await on.evaluate( () => {
		const bar = document.querySelector< HTMLElement >( '.cbuild-bar' );
		if ( ! bar || 'sticky' !== getComputedStyle( bar ).position ) {
			return 0;
		}
		const before = bar.getBoundingClientRect().top;
		bar.style.position = 'static';
		return bar.getBoundingClientRect().top - before;
	} );
	expect( moved, 'the bar where it was, out of its sticky layer' ).toBe( 0 );
}

for ( const theme of THEMES ) {
	for ( const scheme of SCHEMES ) {
		test.describe( `On ${ theme }, ${ scheme }`, () => {
			test.beforeEach( async ( { context } ) => {
				await withLook( context, { theme, scheme } );
			} );

			for ( const size of WIDTHS ) {
				test( `the builder at its start and at the review, ${ size.name }`, async ( {
					page: on,
				} ) => {
					await on.setViewportSize( {
						width: size.width,
						height: size.height,
					} );
					await on.emulateMedia( {
						colorScheme: scheme,
						reducedMotion: 'reduce',
					} );
					await on.goto( page() );
					await still( on, size.width, size.height );
					const builder = on.locator( '.cbuild' );
					await expect( builder ).toHaveScreenshot(
						`${ theme }-${ scheme }-${ size.name }-start.png`,
						{
							animations: 'disabled',
							caret: 'hide',
							// A ready build's picture is composed by a job of its own (D-252), so a tile shows it or its
							// deck's photo as the job has run or not: CI's fresh site and a used one drew Cruiser's
							// differently (PR #71's first visual run). The tile's frame, words and button stay compared.
							mask: [ on.locator( '.cbuild-preset__photo' ) ],
						}
					);

					await on
						.locator( '.cbuild-presets' )
						.getByRole( 'button', { name: 'Start from Street' } )
						.click();
					await expect(
						on.getByRole( 'heading', {
							level: 2,
							name: 'Step 7 of 7: Check your build',
						} )
					).toBeVisible();
					// The pointer off the builder: left where Start from Street was, it was over the bar's "Show the
					// parts" once the review was drawn, and the picture had its hover or not by when the page settled.
					// Moved before the page settles, not after: moved just before the shot, the link's hover was once
					// still leaving it, and its words were drawn a shade off (158 pixels, Kadence dark, tablet).
					await on.mouse.move( 0, 0 );
					// And until the bar's "Show the parts" has let its hover go, transition and all: moved off, it still
					// matched :hover now and then, and its words were drawn a shade off (152 pixels, CI and lane runs of
					// 24 November, Twenty Twenty-Five dark tablet and Storefront light phone).
					await expect
						.poll( () =>
							on.locator( '.cbuild-bar__parts' ).evaluate(
								( parts ) =>
									! parts.matches( ':hover' ) &&
									! parts.querySelector( ':hover' ) &&
									0 ===
										parts.getAnimations( {
											subtree: true,
										} ).length
							)
						)
						.toBe( true );
					// And until the page has done moving, as the moments' shots below wait: the step's crossing over, and
					// the outline the preset's parts draw on the board (#138, D-413) gone. Where motion is calm the outline
					// is held 450 ms by `data-outlined`, a mark no animation shows, and the shot took it or not by when the
					// page settled: 52 of 54 shots began with it, and 2 kept it (Storefront light, tablet and phone, 468
					// and 477 pixels; D-415).
					await expect
						.poll( () =>
							on.evaluate(
								() =>
									! document.documentElement.classList.contains(
										'cbuild-crossing'
									) &&
									! document.querySelector(
										'.cbuild [data-outlined]'
									) &&
									document
										.getAnimations()
										.every(
											( animation ) =>
												'running' !==
													animation.playState ||
												Infinity ===
													animation.effect?.getComputedTiming()
														.iterations
										)
							)
						)
						.toBe( true );
					await still( on, size.width, size.height );
					await expect( builder ).toHaveScreenshot(
						`${ theme }-${ scheme }-${ size.name }-review.png`,
						{
							animations: 'disabled',
							caret: 'hide',
							// The link names the parts by their IDs, which are the site's own: a baseline made on one site
							// failed on CI's where the field is wide enough to show them (CI run 43531285881, Kadence).
							// The bar's "Show the parts" is compared again (#110, D-486): drawn a pixel lower in 2 of 360
							// runs before D-415's wait for a still page, and in none of 920 since.
							mask: [ on.locator( '.cbuild-share__link' ) ],
						}
					);
				} );
			}
		} );
	}
}

// Cowork's 0.8.0 review, F1 (#53): the demo's dark Kadence, its "contrast" preset dark too, with a deck card in focus
// from the keyboard. The ring's two tones are seen on the near-black page (focus.spec.ts measures them).
test( 'a deck card in focus on the demo’s dark Kadence, desktop', async ( {
	page: on,
	context,
} ) => {
	await withLook( context, { theme: 'kadence', scheme: 'demo-dark' } );
	await on.setViewportSize( { width: 1280, height: 900 } );
	await on.emulateMedia( { colorScheme: 'dark', reducedMotion: 'reduce' } );
	// The deck step lists its cards once a width is picked (spec: The deck's width first).
	const widthed = new URL( page() );
	widthed.searchParams.set( 'cbuild[_width]', '8.25in' );
	await on.goto( widthed.toString() );
	await still( on, 1280, 900 );
	for ( let i = 0; i < 120; i++ ) {
		await on.keyboard.press( 'Tab' );
		if (
			await on.evaluate(
				() =>
					document.documentElement.ownerDocument.activeElement?.matches(
						'.cbuild-card__control'
					) ?? false
			)
		) {
			break;
		}
	}
	// The card and the ring around it: a picture of the card's own box would leave out what is drawn outside it.
	const box = await on
		.locator( '.cbuild-card:has(> .cbuild-card__control:focus-visible)' )
		.boundingBox();
	expect( box ).not.toBeNull();
	if ( box ) {
		await expect( on ).toHaveScreenshot(
			'kadence-demo-dark-desktop-card-focus.png',
			{
				animations: 'disabled',
				caret: 'hide',
				clip: {
					x: box.x - 12,
					y: box.y - 12,
					width: box.width + 24,
					height: box.height + 24,
				},
			}
		);
	}
} );

// Cowork's 0.8.0 review, F2 (#54): on a phone, with the deck picked and the trucks' step shown, the bar gives the
// estimate under its amount, as the summary does on a wider screen. Kadence, light and dark.
for ( const scheme of SCHEMES ) {
	test( `the phone bar with an estimate on Kadence, ${ scheme }`, async ( {
		page: on,
		context,
	} ) => {
		await withLook( context, { theme: 'kadence', scheme } );
		const fixture = builderFixture() as { parts: Record< string, number > };
		await on.setViewportSize( { width: 390, height: 844 } );
		await on.emulateMedia( {
			colorScheme: scheme,
			reducedMotion: 'reduce',
		} );
		const link = new URL( page() );
		link.searchParams.set(
			'cbuild[deck]',
			String( fixture.parts[ 'builder-test-deck-8-25' ] )
		);
		link.searchParams.set( 'cbuild[step]', 'trucks' );
		await on.goto( link.toString() );
		await expect( on.locator( '.cbuild-bar__estimate' ) ).toBeVisible();
		await still( on, 390, 844 );
		await expect( on.locator( '.cbuild-bar' ) ).toHaveScreenshot(
			`kadence-${ scheme }-phone-bar-estimate.png`,
			{ animations: 'disabled', caret: 'hide' }
		);
	} );
}

// Cowork's 1.0.0 review, F11 (#96): the deck step with a width picked on Kadence, whose plain rules for a fieldset,
// a button and a heading once outranked the builder's resets. The width line, the brand chips and the cards are each a
// fieldset, the step's heading is under Back to the shop, and on a phone Filters waits above the folded chips.
for ( const size of [ WIDTHS[ 0 ], WIDTHS[ 2 ] ] ) {
	test( `the deck step with a width picked on Kadence, light, ${ size.name }`, async ( {
		page: on,
		context,
	} ) => {
		await withLook( context, { theme: 'kadence', scheme: 'light' } );
		await on.setViewportSize( { width: size.width, height: size.height } );
		await on.emulateMedia( {
			colorScheme: 'light',
			reducedMotion: 'reduce',
		} );
		const link = new URL( page() );
		link.searchParams.set( 'cbuild[_width]', '8in' );
		await on.goto( link.toString() );
		await expect( on.locator( '.cbuild-step__fieldset' ) ).toBeVisible();
		await still( on, size.width, size.height );
		await expect( on.locator( '.cbuild' ) ).toHaveScreenshot(
			`kadence-light-${ size.name }-deck.png`,
			{ animations: 'disabled', caret: 'hide' }
		);
	} );
}

// Milestone 11 (ROADMAP: "Each moment: its end state as a visual baseline"; M11 audit, finding 1): each moment of the
// spec's table played with motion on, and pictured once every animation it started has finished. One theme, light,
// at a desktop's width: the moments are the builder's own, the same on every theme.
test.describe( 'The end state of each moment, Twenty Twenty-Five, light, desktop', () => {
	const fixture = (): { page: string; parts: Record< string, number > } =>
		builderFixture();
	const part = ( sku: string ): number => {
		const found = fixture().parts[ sku ];
		if ( undefined === found ) {
			throw new Error( `The fixture has no part ${ sku }.` );
		}
		return found;
	};
	const linkTo = ( build: Record< string, string | number > ): string => {
		const url = new URL( fixture().page );
		for ( const [ key, value ] of Object.entries( build ) ) {
			url.searchParams.set( `cbuild[${ key }]`, String( value ) );
		}
		return url.toString();
	};
	// A press's answer awaited and drawn, not only aria-busy: busy is still false in the moment between the press and the
	// request, and CI once took the trucks' picture there (#173, D-542). The answer's arrival is not its drawing either:
	// a run under load took the trucks' picture with the pick ticked and the board and total still the deck's, and with
	// each answer held a second the step and No risers were shot before theirs (D-2792). So each waits for the state
	// route's answer and then for the `cbuild:rendered` the builder sends once it has drawn one.
	const drawn = ( on: Page, press: () => Promise< unknown > ) =>
		answerDrawn( on, () => stateAnswered( on, press ) );
	const choose = ( on: Page, name: string ) =>
		drawn( on, () =>
			on.getByRole( 'radio', { name: `Choose ${ name }` } ).check()
		);
	const parts = () => ( {
		deck: part( 'builder-test-deck-8-0' ),
		trucks: part( 'builder-test-trucks-139' ),
		wheels: part( 'builder-test-wheels-54' ),
		bearings: part( 'builder-test-bearings' ),
		hardware: part( 'builder-test-bolts-1' ),
	} );
	const moments: [
		string,
		() => Record< string, string | number > | null,
		( on: Page ) => Promise< unknown >,
	][] = [
		[
			'deck',
			() => ( { _width: '8in' } ),
			( on ) => choose( on, 'Builder test deck 8.0' ),
		],
		[
			'step',
			() => ( { deck: parts().deck, step: 'deck' } ),
			( on ) =>
				drawn( on, () =>
					on
						.locator( '.cbuild' )
						.getByRole( 'button', { name: 'Next: Trucks' } )
						.first()
						.click()
				),
		],
		[
			'trucks',
			() => ( { deck: parts().deck, step: 'trucks' } ),
			( on ) => choose( on, 'Builder test trucks 139' ),
		],
		[
			'wheels',
			() => ( {
				deck: parts().deck,
				trucks: parts().trucks,
				step: 'wheels',
			} ),
			( on ) => choose( on, 'Builder test wheels 54' ),
		],
		[
			'swapped',
			() => ( { ...parts(), step: 'wheels' } ),
			( on ) => choose( on, 'Builder test wheels 52' ),
		],
		[
			'grip',
			() => ( { ...parts(), step: 'grip' } ),
			( on ) => choose( on, 'Builder test grip' ),
		],
		[
			'removed',
			() => ( {
				...parts(),
				risers: part( 'builder-test-risers-1-4' ),
				step: 'risers',
			} ),
			( on ) =>
				drawn( on, () =>
					on
						.locator( '.cbuild' )
						.getByRole( 'radio', { name: 'No risers' } )
						.check()
				),
		],
		[
			'turn',
			() => ( { deck: parts().deck, step: 'trucks' } ),
			async ( on ) => {
				const turn = on
					.locator( '#cbuild-picture' )
					.getByRole( 'button', { name: 'Top', exact: true } );
				await turn.click();
				await expect( turn ).toHaveAttribute( 'aria-pressed', 'true' );
			},
		],
		[
			'cart',
			() => ( {
				...parts(),
				grip: part( 'builder-test-grip' ),
				step: 'review',
			} ),
			async ( on ) => {
				await on
					.locator( '.cbuild' )
					.getByRole( 'button', { name: 'Add to cart' } )
					.first()
					.click();
				await expect(
					on.locator( '.cbuild-review__added' )
				).toBeVisible();
			},
		],
	];

	test.beforeEach( async ( { context } ) => {
		await withLook( context, {
			theme: 'twentytwentyfive',
			scheme: 'light',
		} );
	} );

	for ( const [ name, link, act ] of moments ) {
		test( `the end state of each moment: ${ name }`, async ( {
			page: on,
		} ) => {
			await on.setViewportSize( { width: 1280, height: 900 } );
			// Motion on, so the moment plays as a shopper sees it.
			await on.emulateMedia( {
				colorScheme: 'light',
				reducedMotion: 'no-preference',
			} );
			const at = link();
			await on.goto( null === at ? page() : linkTo( at ) );
			await expect( on.locator( '.cbuild' ) ).toHaveAttribute(
				'data-ready',
				''
			);
			await act( on );
			await expect( on.locator( '.cbuild' ) ).toHaveAttribute(
				'aria-busy',
				'false'
			);
			// Every animation the moment started has finished, the view transition's too.
			await on.waitForFunction( () =>
				document
					.getAnimations()
					.every(
						( animation ) =>
							'running' !== animation.playState ||
							Infinity ===
								animation.effect?.getComputedTiming().iterations
					)
			);
			await on.mouse.move( 0, 0 );
			await still( on, 1280, 900 );
			await expect( on.locator( '.cbuild' ) ).toHaveScreenshot(
				`twentytwentyfive-light-desktop-moment-${ name }.png`,
				{
					animations: 'disabled',
					caret: 'hide',
					// As in the shots above: the review's link names the site's own IDs, and a preset's tile is drawn
					// by a job of its own.
					mask: [
						on.locator( '.cbuild-share__link' ),
						on.locator( '.cbuild-preset__photo' ),
					],
				}
			);
		} );
	}
} );
