/**
 * The board on the builder's stage: the board in either direction, and on the stage.
 */
import { fullBuild } from './support/builds';
import { withLook } from './support/look';
import { test, expect } from './support/test';
import { fixture, linkTo, heading } from './support/builder';

test.describe( 'The board in either direction', () => {
	// Milestone 7's plan, Internationalisation: "`rtl` asserts the layers unmirrored and the labels mirrored". The
	// board is drawn left to right in every language, as a deck is seen from below, and its layers' edges are its left
	// and top (D-195); the labelled photos beside it follow the page's direction.
	test( 'draws each layer from the left in every direction, and lays the labelled photos out in the page’s', async ( {
		page,
	} ) => {
		// Every part picked: the picture draws the picks alone (D-213).
		await page.goto(
			linkTo( {
				...fullBuild( { hardware: 'builder-test-bolts-1' } ),
				step: 'review',
			} )
		);
		await expect( heading( page ) ).toHaveText(
			'Step 7 of 7: Check your build'
		);
		const board = page.locator( '#cbuild-picture .cbuild-board' ).first();
		await expect( board.locator( '.cbuild-board__layer' ) ).toHaveCount(
			7
		);
		// Measured in the board's own box, before it is turned: on a phone the stage draws the board on its side
		// (D-271), and a mirrored layer is still found from the left of the board.
		const placed = await board.evaluate( ( element ) =>
			Array.from(
				element.querySelectorAll< HTMLElement >(
					'.cbuild-board__layer'
				)
			).map( ( layer ) => ( {
				asked: parseFloat(
					layer.style.getPropertyValue( '--cbuild-layer-x' )
				),
				drawn:
					( ( layer.offsetParent === element
						? layer.offsetLeft
						: layer.getBoundingClientRect().left -
							element.getBoundingClientRect().left ) /
						( element as HTMLElement ).offsetWidth ) *
					100,
				// offsetLeft is in whole pixels: one, as a share of the board, is as close as it can measure.
				pixel: 100 / ( element as HTMLElement ).offsetWidth,
			} ) )
		);
		const sides = placed.map( ( layer ) => layer.asked );
		expect(
			Math.min( ...sides ),
			'the wheels stand out to both sides, so a mirrored layer would be found'
		).toBeLessThan( Math.max( ...sides ) );
		for ( const layer of placed ) {
			expect(
				Math.abs( layer.drawn - layer.asked ),
				'each layer is where its own x says, from the left'
			).toBeLessThan( Math.max( 0.5, layer.pixel ) );
		}

		const labels = page.locator(
			'#cbuild-picture .cbuild-picture__item:visible'
		);
		expect( await labels.count() ).toBeGreaterThan( 1 );
		const first = await labels.nth( 0 ).boundingBox();
		const second = await labels.nth( 1 ).boundingBox();
		const rtl = await page.evaluate(
			() =>
				getComputedStyle(
					document.querySelector( '.cbuild' ) as Element
				).direction === 'rtl'
		);
		expect(
			( ( first?.x ?? 0 ) - ( second?.x ?? 0 ) ) * ( rtl ? 1 : -1 ),
			'the first labelled photo starts the line on the page’s own side'
		).toBeGreaterThan( 0 );
	} );
} );

test.describe( 'The board on the stage', () => {
	for ( const [ theme, width, height ] of [
		[ 'kadence', 390, 844 ],
		[ 'kadence', 820, 1180 ],
		[ 'kadence', 1000, 800 ],
		[ 'kadence', 1280, 900 ],
		// Storefront's content is 786 pixels wide here: the stacked layout on a desktop's short screen.
		[ 'storefront', 1280, 900 ],
	] as const ) {
		test( `is drawn whole inside the stage on ${ theme } at ${ width } by ${ height }`, async ( {
			page,
			context,
		} ) => {
			await withLook( context, { theme } );
			await page.setViewportSize( { width, height } );
			// At the review, with the whole build on the board and the parts that have no layer named above it.
			await page.goto( fixture().page );
			await page
				.locator( '.cbuild-presets' )
				.getByRole( 'button', { name: 'Start from Street' } )
				.click();
			await expect( page.locator( '.cbuild-review' ) ).toBeVisible();
			await expect( page.locator( '.cbuild' ) ).toHaveAttribute(
				'aria-busy',
				'false'
			);
			// The stage and the board measured together, once the picture has settled: measured apart, straight after
			// the answer, the board was once read before the stage's new height (D-288). One that never fits still fails.
			await expect
				.poll( () =>
					page.evaluate( () => {
						const stage = document
							.querySelector( '.cbuild__stage' )
							?.getBoundingClientRect();
						const board = [
							...document.querySelectorAll< HTMLElement >(
								'.cbuild__stage .cbuild-board'
							),
						]
							.find( ( one ) => one.offsetParent !== null )
							?.getBoundingClientRect();
						if ( ! stage || ! board ) {
							return 'no stage or no board';
						}
						const over = {
							top: stage.top - board.top,
							foot: board.bottom - stage.bottom,
							start: stage.left - board.left,
							end: board.right - stage.right,
						};
						return Object.entries( over )
							.filter( ( [ , by ] ) => by > 1 )
							.map( ( [ edge, by ] ) => `${ edge } by ${ by }` );
					} )
				)
				.toEqual( [] );
		} );
	}
} );
