/**
 * The shelf of cards a step lists: a width pressed whose answer is late, an element added above the cards, and the rendered event on a search (F30, F39, #143).
 */
import { withLook } from './support/look';
import { test, expect, settled, WAIT_POLLING } from './support/test';
import {
	holdAnswers,
	now,
	painted,
	shiftsSince,
	themeHeader,
	watchShifts,
	type Answer,
} from './support/held';
import { at, cards, shelf } from './support/shelf';

// Cowork's review of 1.2.0, F30: on the demo a width's answer came 0.9 to 1.3 s after the press, past the 500 ms CLS
// leaves out after an input, and the deck step moved up as it came: the step's lead went then (D-360), 97 px on an
// iPhone 13, where it takes two lines, and 73 px at 1440 by 900, and on the desktop the brand chips showed two lines
// for a frame or two before they folded to one row. 0.130 and 0.099, against M12's gate of under 0.1. Here the answer
// is held a second, the shelf kit's deck step has its four brands and "Help me choose" at its start (#134), and the
// shifts CLS counts (no recent input) are read from the press (D-405).
test.describe( 'A width pressed, its answer a second late (F30)', () => {
	for ( const theme of [ 'twentytwentyfive', 'kadence' ] ) {
		test( `moves nothing when the answer comes, on ${ theme }`, async ( {
			page,
			context,
		}, info ) => {
			test.skip(
				! info.project.name.startsWith( 'chromium' ) ||
					info.project.name.includes( 'tablet' ),
				'Only Chromium reports layout shift (the Layout Instability API); a phone and a desktop.'
			);
			test.setTimeout( 90_000 );
			const phone = info.project.name.includes( 'phone' );
			await withLook( context, { theme } );
			// An iPhone 13's window, where the lead takes two lines, or the desktop Cowork measured.
			await page.setViewportSize(
				phone
					? { width: 390, height: 664 }
					: { width: 1440, height: 900 }
			);
			const builder = page.locator( '.cbuild' );
			await page.goto( shelf().page );
			await expect( builder ).toHaveAttribute( 'data-ready', '' );
			const lead = page.locator( '.cbuild-step__lead' );
			await expect( lead ).toBeVisible();
			if ( phone ) {
				const lines = await lead.evaluate(
					( shown ) =>
						shown.getBoundingClientRect().height /
						parseFloat( getComputedStyle( shown ).lineHeight )
				);
				expect(
					Math.round( lines ),
					'the lead on two lines'
				).toBeGreaterThanOrEqual( 2 );
			}
			// The guided start sits at the builder's start, as the width is asked (#134, D-402).
			await expect( page.locator( '.cbuild-guide' ) ).toBeVisible();
			// The demo's brands are more than a desktop's row holds: here each is 12rem wide, so the row folds behind
			// "N more", as D-314's tests make it.
			if ( ! phone ) {
				await page.addStyleTag( {
					content:
						'.cbuild .cbuild-chips__group:first-of-type .cbuild-chip { min-inline-size: 12rem; }',
				} );
			}
			await page.waitForLoadState( 'networkidle' );
			// The demo's theme header above the builder, its rail at 129 px (F31).
			await themeHeader( page, 129 );
			// On the demo the width's answer brings brands the row has not measured, which the shelf kit's four, in
			// stock at both widths, never do: on a desktop the answer here brings a fifth.
			await holdAnswers( page, {
				edit: ( answer ) => {
					const view = answer.view as {
						step?: {
							shelf?: {
								chips?: {
									groups?: { inputs?: Answer[] }[];
								};
							};
						};
					};
					const inputs =
						view?.step?.shelf?.chips?.groups?.[ 0 ]?.inputs;
					if ( ! phone && inputs?.[ 0 ] ) {
						inputs.push( {
							...inputs[ 0 ],
							id: 'cbuild-chip-deck-new-brand',
							value: 'shelf-new-brand',
							text: 'Elm',
							said: 'Elm, 1 part',
							count: '1',
							checked: false,
						} );
					}
				},
			} );
			await watchShifts( page );
			// The brands' row, as each frame draws it, for the four seconds after the press.
			await page.evaluate( () => {
				const seen = window as unknown as {
					rows: number[];
					rowsDone: boolean;
				};
				seen.rows = [];
				seen.rowsDone = false;
				const from = performance.now();
				const frame = () => {
					const row = document.querySelector(
						'.cbuild-chips__options--row'
					);
					if ( row?.checkVisibility() ) {
						seen.rows.push(
							Math.round( row.getBoundingClientRect().height )
						);
					}
					if ( performance.now() - from < 4000 ) {
						requestAnimationFrame( frame );
					} else {
						seen.rowsDone = true;
					}
				};
				requestAnimationFrame( frame );
			} );
			const from = await now( page );
			await page
				.locator( '.cbuild-width__option', {
					has: page.locator( '.cbuild-chip__text', {
						hasText: /^8\.25″$/,
					} ),
				} )
				.click();
			// The lead and the guide go at the press, while the answer is held, so it finds neither to take away.
			await expect( builder ).toHaveAttribute( 'aria-busy', 'true' );
			// Read once, not polled: the answer would hide them a second later.
			expect
				.soft( await lead.isVisible(), 'the lead, at the press' )
				.toBe( false );
			expect
				.soft(
					await page.locator( '.cbuild-guide' ).isVisible(),
					'the guide, at the press'
				)
				.toBe( false );
			await expect
				.poll( () => page.url(), { timeout: 10_000 } )
				.toContain( 'cbuild%5B_width%5D=8.25in' );
			await expect( builder ).toHaveAttribute( 'aria-busy', 'false' );
			await expect( cards( page ) ).toHaveCount( 30 );
			// The row's frames read for their four seconds, then the answer's pictures painted: a fixed 3.5 s stood here
			// (TEST-3, D-3201).
			await page.waitForFunction(
				() => ( window as unknown as { rowsDone: boolean } ).rowsDone,
				undefined,
				{ polling: WAIT_POLLING }
			);
			await painted( page, from, 600 );
			const { counted, said } = await shiftsSince( page, from );
			const rows = await page.evaluate(
				() => ( window as unknown as { rows: number[] } ).rows
			);
			info.annotations.push( {
				type: 'layout shift, a width answered a second late',
				description: said,
			} );
			// eslint-disable-next-line no-console
			console.log( `${ info.project.name } ${ theme }: ${ said }` );
			expect
				.soft( counted, `the width's layout shift: ${ said }` )
				.toBeLessThan( 0.1 );
			// On a desktop the brands' row is one line in every frame, the answer's first included (D-314).
			if ( ! phone ) {
				const folded = rows[ rows.length - 1 ] ?? 0;
				expect( folded, 'the row is drawn' ).toBeGreaterThan( 0 );
				expect(
					Math.max( ...rows ),
					`the brands' row, frame by frame: ${ rows.join( ' ' ) }`
				).toBeLessThanOrEqual( folded + 1 );
			}
		} );
	}
} );

// Cowork's review of 1.3.0, F39 (#162): another plugin that puts its notice above the cards when it hears
// `cbuild:rendered` moved a width's late answer by 0.062 on an iPhone 13 and 0.015 at 1440 by 900, as the event came
// a frame after the cards were laid out. Sent in the task that draws the answer, the notice is laid out with them.
test.describe( 'An element added above the cards on cbuild:rendered (F39)', () => {
	test( 'moves nothing when a width answered a second late brings the cards', async ( {
		page,
	}, info ) => {
		test.skip(
			! info.project.name.startsWith( 'chromium' ) ||
				info.project.name.includes( 'tablet' ),
			'Only Chromium reports layout shift (the Layout Instability API); a phone and a desktop.'
		);
		test.setTimeout( 90_000 );
		const phone = info.project.name.includes( 'phone' );
		await page.setViewportSize(
			phone ? { width: 390, height: 664 } : { width: 1440, height: 900 }
		);
		// Cowork's element: 118 px, put in the place above the cards on each event after the first, as a notice for
		// the decks a width lists.
		await page.addInitScript( () => {
			let heard = 0;
			const record = window as unknown as { f39Cards: number[] };
			record.f39Cards = [];
			document.addEventListener( 'cbuild:rendered', () => {
				heard++;
				// The cards the page holds as the event is heard: the answer's, drawn before it is sent.
				record.f39Cards.push(
					document.querySelectorAll( '.cbuild-cards > li' ).length
				);
				const place = document.querySelector(
					'.cbuild-step__above-cards'
				);
				if ( heard < 2 || ! place || place.querySelector( '.f39' ) ) {
					return;
				}
				const notice = document.createElement( 'div' );
				notice.className = 'f39';
				notice.style.blockSize = '118px';
				notice.textContent = 'Another plugin';
				place.append( notice );
			} );
		} );
		const builder = page.locator( '.cbuild' );
		await page.goto( shelf().page );
		await expect( builder ).toHaveAttribute( 'data-ready', '' );
		await page.waitForLoadState( 'networkidle' );
		await holdAnswers( page );
		await watchShifts( page );
		const from = await now( page );
		await page
			.locator( '.cbuild-width__option', {
				has: page.locator( '.cbuild-chip__text', {
					hasText: /^8\.25″$/,
				} ),
			} )
			.click();
		await expect( builder ).toHaveAttribute( 'aria-busy', 'true' );
		await expect( builder ).toHaveAttribute( 'aria-busy', 'false', {
			timeout: 10_000,
		} );
		await expect( page.locator( '.f39' ) ).toHaveCount( 1 );
		// The event for the width's answer is heard with its cards drawn: as many as the step shows once it is still.
		const drawn = await page.locator( '.cbuild-cards > li' ).count();
		expect( drawn, 'the width lists decks' ).toBeGreaterThan( 0 );
		expect(
			await page.evaluate(
				() => ( window as unknown as { f39Cards: number[] } ).f39Cards
			),
			'the cards drawn at each event: the start, then the width'
		).toEqual( [ expect.any( Number ), drawn ] );
		// The notice and the answer's pictures painted, past the 500 ms after the press that CLS leaves out: a fixed 2 s
		// stood here (TEST-3, D-3201).
		await painted( page, from, 600 );
		const { counted, said } = await shiftsSince( page, from );
		// eslint-disable-next-line no-console
		console.log( `${ info.project.name } F39: ${ said }` );
		expect( counted, `the answer's layout shift: ${ said }` ).toBeLessThan(
			0.001
		);
	} );
} );

// Issue #143: a search sends `cbuild:rendered` once its answer is drawn, not for each key typed before it.
test.describe( 'The rendered event on a search (#143)', () => {
	test( 'sends cbuild:rendered once for a search, after its answer, not per key', async ( {
		page,
		javaScriptEnabled,
	} ) => {
		test.skip( ! javaScriptEnabled, 'The event is the script’s.' );
		await page.addInitScript( () => {
			const heard: unknown[] = [];
			(
				window as unknown as { cbuildRendered: unknown[] }
			 ).cbuildRendered = heard;
			document.addEventListener( 'cbuild:rendered', ( event ) => {
				heard.push( ( event as CustomEvent ).detail );
			} );
		} );
		const rendered = () =>
			page.evaluate(
				() =>
					( window as unknown as { cbuildRendered: unknown[] } )
						.cbuildRendered
			);
		await page.goto( at() );
		const once = { kit: shelf().kit, step: 'deck' };
		await expect.poll( rendered ).toEqual( [ once ] );
		// Another plugin's elements where Mature Content 1.6.0 puts them: the stage's last child, the step's first.
		await page.evaluate( () => {
			const stage = document.querySelector( '.cbuild__stage' )!;
			const step = document.querySelector( '.cbuild-step' )!;
			const veil = document.createElement( 'div' );
			const notice = document.createElement( 'div' );
			stage.append( veil );
			step.prepend( notice );
			( window as unknown as { cbuildOwn: () => boolean[] } ).cbuildOwn =
				() => [
					veil.isConnected && stage.lastElementChild === veil,
					notice.isConnected && step.firstElementChild === notice,
				];
		} );
		const kept = () =>
			page.evaluate( () =>
				(
					window as unknown as { cbuildOwn: () => boolean[] }
				 ).cbuildOwn()
			);
		await page
			.locator( '#cbuild-search' )
			.pressSequentially( 'Rascals', { delay: 40 } );
		await expect( cards( page ) ).toHaveCount( 1 );
		await expect( page.locator( '.cbuild' ) ).toHaveAttribute(
			'aria-busy',
			'false'
		);
		await expect.poll( rendered ).toEqual( [ once, once ] );
		// Read again once the page has asked for nothing more (ALL-M-17, D-3008): the poll passed at the first
		// moment the list was two long, so a third event after it went unread.
		await settled( page );
		expect( await rendered() ).toEqual( [ once, once ] );
		expect( await kept() ).toEqual( [ true, true ] );
	} );
} );
