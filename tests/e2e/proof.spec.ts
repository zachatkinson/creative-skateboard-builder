/**
 * The proof of the shopper's own graphic and its confirmations at the review, and staff's approval on the order (spec:
 * Your own graphic (Module A), Proof, rights, approval and the print file (A3); D-2203, D-2204, D-2206): axe on each,
 * the confirmations by keyboard, and a picture of each for the milestone's review, at the project's width.
 */
import { mkdirSync, readFileSync } from 'node:fs';
import path from 'node:path';
import { axe } from './support/axe';
import { expectGuidesShow, guideTones } from './support/guides';
import { wp } from './support/cli';
import { login } from './support/login';
import { expect, test, Page } from './support/test';

interface Fixture {
	parts: Record< string, number >;
	graphic: { kit: number; page: string };
}

const fixture = (): Fixture =>
	JSON.parse(
		readFileSync(
			path.join( process.cwd(), 'tmp', 'e2e-builder.json' ),
			'utf8'
		)
	);

const IMAGE = path.join(
	process.cwd(),
	'tests',
	'Fixtures',
	'graphics',
	'plain.png'
);

const SHOTS = path.join( process.cwd(), 'tmp', 'a3-shots' );

/**
 * The kit's page at a step, a whole build picked on the 8.0 in deck, which takes a graphic, so the review shows.
 *
 * @param step The step.
 * @param deck The deck's SKU: the 8.0 in deck, drawn by its layer, or the 8.25 in deck, whose photo is the picture.
 */
const at = ( step: string, deck = 'builder-test-deck-8-0' ): string => {
	const { graphic, parts } = fixture();
	const url = new URL( graphic.page );
	for ( const [ slot, sku ] of Object.entries( {
		deck,
		trucks: 'builder-test-trucks-139',
		wheels: 'builder-test-wheels-52',
		bearings: 'builder-test-bearings',
		hardware: 'builder-test-bolts-1',
		grip: 'builder-test-grip',
	} ) ) {
		url.searchParams.set( `cbuild[${ slot }]`, String( parts[ sku ] ) );
	}
	url.searchParams.set( 'cbuild[step]', step );
	return url.toString();
};

/**
 * A picture of the page for the review, named by what it shows and the project.
 *
 * @param page    The page.
 * @param name    What it shows.
 * @param project The project's name.
 */
async function shot( page: Page, name: string, project: string ) {
	mkdirSync( SHOTS, { recursive: true } );
	await page.screenshot( {
		path: path.join( SHOTS, `${ name }-${ project }.png` ),
		fullPage: false,
	} );
}

/**
 * The test image uploaded in the editor, and with the script placed left of the deck's middle, off centre, as the
 * right-to-left checks need (the audit's UX-3 and ALL-H-1, D-2827, D-2828).
 *
 * @param page              The page, at the deck step.
 * @param javaScriptEnabled Whether the page has its script.
 */
async function placedLeft( page: Page, javaScriptEnabled: boolean ) {
	const editor = page.locator( '#cbuild-graphic' );
	await editor.locator( 'input[type=file]' ).setInputFiles( IMAGE );
	// With the script the file is sent as it is chosen (D-2749); without it Upload sends the form.
	if ( false === javaScriptEnabled ) {
		await editor
			.getByRole( 'button', { name: /^(Upload|Téléverser)$/ } )
			.click();
	}
	await expect( editor.locator( '.cbuild-graphic__deck' ) ).toBeVisible();
	if ( ! javaScriptEnabled ) {
		return;
	}
	const left = editor.getByRole( 'button', {
		name: /^(Move graphic left|Déplacer l’image à gauche)$/,
	} );
	for ( let press = 0; press < 3; press++ ) {
		await left.click();
	}
	const kept = page.waitForResponse(
		( answer ) =>
			answer.url().includes( '/placement' ) &&
			'PUT' === answer.request().method()
	);
	await left.click();
	expect( ( await kept ).status() ).toBe( 200 );
	await page.waitForLoadState( 'networkidle' );
}

/**
 * The graphic removed, where one is placed on the deck.
 *
 * @param page The page.
 * @param deck The deck's SKU.
 */
async function removed( page: Page, deck?: string ) {
	await page.goto( at( 'deck', deck ) );
	const remove = page.getByRole( 'button', {
		name: /^(Remove graphic|Retirer le graphique)$/,
	} );
	if ( await remove.isVisible() ) {
		await remove.click();
	}
}

test.describe( 'the proof at the review', () => {
	test.afterEach( async ( { page } ) => {
		await removed( page );
	} );

	test( 'shows the graphic as it prints, with its notes and both confirmations, which pass axe and take the keyboard', async ( {
		page,
		browserName,
		javaScriptEnabled,
	}, info ) => {
		await page.goto( at( 'deck' ) );
		// The audit's UX-3 (D-2827): placed left of the deck's middle, the proof draws it there on a right-to-left
		// page too, as the editor does: the proof is a picture of the deck, never mirrored (D-203).
		await placedLeft( page, javaScriptEnabled );
		await page.goto( at( 'review' ) );
		const proof = page.locator( '.cbuild-proof' );
		await expect( proof ).toBeVisible();
		await expect( proof.locator( '.cbuild-proof__art' ) ).toHaveAttribute(
			'src',
			/\/graphics\/[0-9a-f]{32}/
		);
		if ( javaScriptEnabled ) {
			const sides = await proof.evaluate( ( shown ) => {
				const box = ( selector: string ) =>
					shown.querySelector( selector )?.getBoundingClientRect();
				const art = box( '.cbuild-proof__art' );
				const deck = box( '.cbuild-proof__deck' );
				return {
					art: ( art?.left ?? 0 ) + ( art?.width ?? 0 ) / 2,
					deck: ( deck?.left ?? 0 ) + ( deck?.width ?? 0 ) / 2,
				};
			} );
			expect(
				sides.art,
				"the graphic left of the deck's middle, as placed"
			).toBeLessThan( sides.deck );
		}
		await expect( proof.locator( '.cbuild-proof__deck' ) ).toHaveClass(
			/cbuild-proof--wood/
		);
		await expect( proof.locator( '.cbuild-proof__returns' ) ).toHaveText(
			/can't be returned|ne peut pas être retournée/
		);
		await proof.scrollIntoViewIfNeeded();
		await shot( page, 'proof', info.project.name );
		const confirm = page.locator( '.cbuild-proof__confirm' );
		await expect( confirm ).toBeVisible();
		const boxes = confirm.getByRole( 'checkbox' );
		await expect( boxes ).toHaveCount( 2 );
		await expect( boxes.nth( 0 ) ).toHaveAttribute(
			'name',
			'cbuild[proof]'
		);
		await expect( boxes.nth( 1 ) ).toHaveAttribute(
			'name',
			'cbuild[rights]'
		);
		await boxes.nth( 0 ).focus();
		await page.keyboard.press( 'Space' );
		// WebKit on macOS moves to a checkbox by Tab only with Option held, as Safari does.
		await page.keyboard.press(
			'webkit' === browserName ? 'Alt+Tab' : 'Tab'
		);
		await page.keyboard.press( 'Space' );
		await expect( boxes.nth( 0 ) ).toBeChecked();
		await expect( boxes.nth( 1 ) ).toBeChecked();
		await confirm.scrollIntoViewIfNeeded();
		await shot( page, 'confirmations', info.project.name );
		// axe runs in the page, which the no-js project gives no script.
		if ( javaScriptEnabled ) {
			await axe( page, 'the review with the proof', '.cbuild' );
		}
	} );
} );

test.describe( "the graphic on the deck's photo", () => {
	test.skip(
		( { javaScriptEnabled } ) => ! javaScriptEnabled,
		"The graphic is moved off centre by the editor's buttons."
	);

	const DECK = 'builder-test-deck-8-25';

	test.afterEach( async ( { page, javaScriptEnabled } ) => {
		// A skipped test's hooks still run, and it ticked nothing to untick.
		if ( ! javaScriptEnabled ) {
			return;
		}
		await removed( page, DECK );
		wp(
			`post meta delete ${ fixture().parts[ DECK ] } _cbuild_takes_graphic`
		);
	} );

	// The whole pass's ALL-H-1 (D-2828): on a deck with no layer image, whose photo is the picture, the graphic was
	// placed from the photo's left, which the right-to-left stylesheet turned into its right, so it was mirrored
	// against the placement saved. It is placed from its inline start, in a box that is ltr, as every layer is (D-203).
	test( "places the graphic on the deck's photo where it is saved, on a right-to-left page too", async ( {
		page,
		javaScriptEnabled,
	} ) => {
		wp(
			`post meta update ${ fixture().parts[ DECK ] } _cbuild_takes_graphic yes`
		);
		await page.goto( at( 'deck', DECK ) );
		await placedLeft( page, javaScriptEnabled );
		await page.reload();
		const art = page.locator(
			'.cbuild__stage .cbuild-picture--hero .cbuild-picture__art:not([hidden]) > img'
		);
		await expect( art ).toBeVisible();
		const placed = await art.evaluate( ( img ) => {
			const box = img.getBoundingClientRect();
			const frame = img.parentElement!.getBoundingClientRect();
			const own = getComputedStyle( img );
			const x = parseFloat( own.getPropertyValue( '--cbuild-layer-x' ) );
			const width = parseFloat(
				own.getPropertyValue( '--cbuild-layer-width' )
			);
			return {
				from: box.left - frame.left,
				saved: ( x / 100 ) * frame.width,
				middle: x + width / 2,
			};
		} );
		expect( placed.middle, 'off centre, to the left' ).toBeLessThan( 50 );
		expect(
			Math.abs( placed.from - placed.saved ),
			'the left edge where the placement puts it'
		).toBeLessThan( 1 );
	} );
} );

test.describe( 'the approval on the order', () => {
	test.skip(
		( { javaScriptEnabled } ) => ! javaScriptEnabled,
		'An admin screen, and axe runs in the page.'
	);

	test( 'shows the proof to staff and approves it, passing axe', async ( {
		page,
	}, info ) => {
		const order = Number(
			wp(
				'eval-file wp-content/plugins/creative-skateboard-builder/tests/e2e/fixtures/graphic-order.php'
			)
		);
		expect( order ).toBeGreaterThan( 0 );
		await login( page );
		await page.goto(
			`/wp-admin/admin.php?page=wc-orders&action=edit&id=${ order }`
		);
		const box = page.locator( '#cbuild-graphic-review' );
		await expect( box ).toBeVisible();
		await expect(
			box.locator( '.cbuild-review-graphic__proof' )
		).toBeVisible();
		await expect(
			box.getByRole( 'combobox', {
				name: /Reason to refuse|Raison du refus/,
			} )
		).toBeVisible();
		// Walkthrough D-8 (D-2827): staff's guides are the shopper's, each with its halo (ALL-G-4, D-2413).
		expectGuidesShow(
			await box
				.locator( '.cbuild-graphic__guide' )
				.evaluateAll( guideTones )
		);
		await box.scrollIntoViewIfNeeded();
		await shot( page, 'approval', info.project.name );
		await axe( page, 'the Your own graphic box', '#cbuild-graphic-review' );
		// Each line's buttons are named with its deck (A4's audit, F11, D-2695). The click posts the form and the
		// order's screen comes back with the notice: the test waits for that page to load, however slowly a runner
		// draws it, not for a fixed time (#311, D-2701).
		await Promise.all( [
			page.waitForURL( /cbuild_graphic_said=approve/, {
				waitUntil: 'load',
			} ),
			box
				.getByRole( 'button', {
					name: /^(Approve for print|Approuver pour l’impression) \S.*$/,
				} )
				.click(),
		] );
		const said = page.locator( '#cbuild-graphic-said' );
		await expect( said ).toContainText(
			/Approved\. The print file is being made|Approuvée\. Le fichier/
		);
		// The notice takes focus, so a screen reader reads how it went.
		await expect( said ).toBeFocused();
		await expect(
			page.locator( '#cbuild-graphic-review' ).getByRole( 'button', {
				name: /^(Make the print file again|Préparer de nouveau le fichier d’impression) \S.*$/,
			} )
		).toBeVisible();
		await shot( page, 'approved', info.project.name );
	} );
} );
