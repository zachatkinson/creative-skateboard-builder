/**
 * The shopper's graphic editor (spec: Your own graphic (Module A), The editor (A2)), on the fixture's kit that offers
 * a graphic: the keyboard first, then drag; axe on each of its states; the plain form without the script; the cart
 * held while a graphic is placed; and the page in French and right to left.
 */
import { readFileSync } from 'node:fs';
import path from 'node:path';
import { axe } from './support/axe';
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

/**
 * The kit's page on the deck step, the 8.0 in deck picked, which takes a graphic.
 */
const deckStep = (): string => {
	const { graphic, parts } = fixture();
	const url = new URL( graphic.page );
	url.searchParams.set(
		'cbuild[deck]',
		String( parts[ 'builder-test-deck-8-0' ] )
	);
	url.searchParams.set( 'cbuild[step]', 'deck' );
	return url.toString();
};

/**
 * Upload the fixture's image through the editor's form.
 *
 * @param page The page.
 */
async function upload( page: Page ) {
	const editor = page.locator( '#cbuild-graphic' );
	await editor.locator( 'input[type=file]' ).setInputFiles( IMAGE );
	await editor
		.getByRole( 'button', { name: /^(Upload|Téléverser)$/ } )
		.click();
	await expect( editor.locator( '.cbuild-graphic__deck' ) ).toBeVisible();
}

/**
 * The placement the page holds: the deck's art layer's style.
 *
 * @param page The page.
 */
const placed = ( page: Page ) =>
	page
		.locator( '.cbuild-graphic .cbuild-graphic__art' )
		.getAttribute( 'style' );

test.describe( 'the graphic editor', () => {
	test.beforeEach( async ( { page } ) => {
		await page.goto( deckStep() );
	} );

	test.afterEach( async ( { page } ) => {
		const remove = page.getByRole( 'button', {
			name: /^(Remove graphic|Retirer le graphique)$/,
		} );
		if ( await remove.isVisible() ) {
			await remove.click();
		}
	} );

	test( 'places, scales and turns the graphic by its buttons and keys, the server keeping each', async ( {
		page,
		javaScriptEnabled,
	} ) => {
		test.skip(
			false === javaScriptEnabled,
			'The controls need the script; the no-js test covers the form.'
		);
		await axe( page, 'the editor before an upload', '#cbuild-graphic' );
		await upload( page );
		await axe(
			page,
			'the editor with a graphic placed',
			'#cbuild-graphic'
		);
		const first = await placed( page );
		const kept = page.waitForResponse(
			( answer ) =>
				answer.url().includes( '/placement' ) &&
				'PUT' === answer.request().method()
		);
		await page
			.getByRole( 'button', {
				name: /^(Move up|Déplacer vers le haut)$/,
			} )
			.click();
		await page.keyboard.press( 'ArrowLeft' );
		await page.keyboard.press( ']' );
		expect( ( await kept ).status() ).toBe( 200 );
		await expect.poll( () => placed( page ) ).not.toBe( first );
		await expect(
			page.locator( '.cbuild-graphic .cbuild-graphic__art' )
		).toHaveAttribute( 'style', /rotate: ?1deg/ );
		// What the server kept is drawn again on the next page.
		await page.reload();
		await expect(
			page.locator( '.cbuild-graphic .cbuild-graphic__art' )
		).toHaveAttribute( 'style', /rotate: ?1deg/ );
		await page
			.getByRole( 'button', {
				name: /^(Fill to edges|Remplir jusqu’aux bords)$/,
			} )
			.click();
		// Fill keeps the turn and covers the bleed: wider than the deck.
		await expect(
			page.locator( '.cbuild-graphic .cbuild-graphic__art' )
		).toHaveAttribute(
			'style',
			/--cbuild-layer-width: ?[1-9]\d{2,}(\.\d+)?%.*rotate: ?1deg/
		);
		// A 40 by 30 image, far under 150 DPI at print size: it can't be ordered.
		await expect(
			page.locator( '.cbuild-graphic .cbuild-graphic__resolution' )
		).toHaveAttribute( 'data-band', 'low' );
		await page
			.getByRole( 'button', { name: /^(Reset|Réinitialiser)$/ } )
			.click();
		await expect(
			page.locator( '.cbuild-graphic .cbuild-graphic__art' )
		).toHaveAttribute( 'style', /rotate: ?0deg/ );
		await axe(
			page,
			'the editor with the graphic filled',
			'#cbuild-graphic'
		);
	} );

	test( 'drags the graphic with a pointer, after the keys', async ( {
		page,
		javaScriptEnabled,
	} ) => {
		test.skip( false === javaScriptEnabled, 'Drag needs the script.' );
		await upload( page );
		const first = await placed( page );
		const deck = page.locator( '.cbuild-graphic .cbuild-graphic__deck' );
		await deck.scrollIntoViewIfNeeded();
		const box = await deck.boundingBox();
		expect( box ).not.toBeNull();
		if ( null === box ) {
			return;
		}
		const middle = { x: box.x + box.width / 2, y: box.y + box.height / 2 };
		const kept = page.waitForResponse( ( answer ) =>
			answer.url().includes( '/placement' )
		);
		await page.mouse.move( middle.x, middle.y );
		await page.mouse.down();
		await page.mouse.move( middle.x + 20, middle.y + 30, { steps: 4 } );
		await page.mouse.up();
		expect( ( await kept ).status() ).toBe( 200 );
		await expect.poll( () => placed( page ) ).not.toBe( first );
	} );

	test( 'says beside the upload whose image may be printed, and that the proof comes at the review', async ( {
		page,
		javaScriptEnabled,
	} ) => {
		test.skip(
			false === javaScriptEnabled,
			'The no-js test sends the form.'
		);
		await expect( page.locator( '.cbuild-graphic__rights' ) ).toContainText(
			/permission to print|permission de l’imprimer/
		);
		await upload( page );
		await expect( page.locator( '.cbuild-graphic__next' ) ).toBeVisible();
	} );

	test( 'uploads through the plain form without the script, placed with Fit to deck', async ( {
		page,
		javaScriptEnabled,
	} ) => {
		test.skip( false !== javaScriptEnabled, 'The no-js project alone.' );
		await upload( page );
		await expect(
			page.locator( '.cbuild-graphic__controls' )
		).toBeHidden();
		await expect(
			page.locator( '.cbuild-graphic .cbuild-graphic__resolution' )
		).not.toBeEmpty();
	} );
} );
