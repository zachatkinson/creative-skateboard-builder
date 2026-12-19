/**
 * The kit's own settings on the builder: the review's Save build and link switched off, who decides assembly, and a slot's question.
 */
import { fullBuild } from './support/builds';
import { kitSettings } from './support/kit-settings';
import { test, expect, Page } from './support/test';
import {
	fixture,
	id,
	linkTo,
	heading,
	next,
	choose,
	build,
} from './support/builder';

/**
 * The kit's Save build and Link to this build (the options audit's S1 and S2, D-650), each set as said, or its key
 * taken out with null, as a kit saved before 1.5.0 has it. The kit's other settings are kept.
 *
 * @param save Whether the review offers Save build.
 * @param link Whether the review offers the build's link.
 */
function reviewSwitches( save: boolean | null, link: boolean | null ): void {
	kitSettings( fixture().kit, { save_build: save, build_link: link } );
}

/**
 * Who decides the kit's assembly (the options audit's B6, D-651), or its key taken out with null, as a kit saved before
 * 1.5.0 has it. The kit's other settings are kept.
 *
 * @param choice `shopper`, `always` or `never`.
 */
function assemblyChoice( choice: string | null ): void {
	kitSettings( fixture().kit, { assembly: choice } );
}

/**
 * Gives the test kit's slots their own questions (C1, D-652), or none.
 *
 * @param questions Each slot's question by its key, or null for none.
 */
function slotQuestions( questions: Record< string, string > | null ): void {
	kitSettings( fixture().kit, { slot_questions: questions } );
}

// #136 (D-411): up to three saved builds side by side under My builds, chosen by keyboard, in a real table whose
// columns and rows are headed; on a phone a build a column, the table scrolling sideways in its own region and never
// the page. The rows that differ and the gap between the totals are said in words. With JavaScript and without, at
// each width, in French on the fr-ca project.
/**
 * The options audit's S1 and S2 (D-650): a kit may leave Save build, and with it "Sign in to save this build", and the
 * build's link with Copy link out of the review. Off, they are not shown, on the page the server draws or on the
 * review the store draws from the state route; a build link, shared or not, still opens the build.
 */
test.describe( "The review's Save build and link, each switched off (S1, S2)", () => {
	test.afterAll( () => reviewSwitches( null, null ) );
	const full = () =>
		linkTo( {
			...fullBuild(),
			step: 'review',
		} );
	// The review by a build link, then, with the script, as the store draws it after a press.
	const reviews = async (
		page: Page,
		javaScriptEnabled: boolean,
		check: () => Promise< void >
	): Promise< void > => {
		await page.goto( full() );
		await expect( heading( page ) ).toHaveText( /: Check your build$/ );
		await check();
		if ( javaScriptEnabled ) {
			await page.goto( fixture().page );
			await page
				.locator( '.cbuild-presets' )
				.getByRole( 'button', { name: 'Start from Street' } )
				.click();
			await expect( heading( page ) ).toHaveText( /: Check your build$/ );
			await check();
		}
	};

	test( 'Save build off: neither Save build nor the way to sign in, and the link stays', async ( {
		page,
		javaScriptEnabled,
	} ) => {
		reviewSwitches( false, null );
		const review = page.locator( '.cbuild-review' );
		await reviews( page, javaScriptEnabled, async () => {
			await expect(
				review.getByRole( 'link', {
					name: 'Sign in to save this build',
				} )
			).toBeHidden();
			await expect(
				review.getByRole( 'button', { name: 'Save build' } )
			).toBeHidden();
			await expect(
				review.getByLabel( 'Link to this build' )
			).toBeVisible();
		} );
	} );

	test( 'Link to this build off: no link and no Copy link, the way to sign in stays, and a link still opens', async ( {
		page,
		javaScriptEnabled,
	} ) => {
		reviewSwitches( null, false );
		const review = page.locator( '.cbuild-review' );
		await reviews( page, javaScriptEnabled, async () => {
			await expect(
				review.getByLabel( 'Link to this build' )
			).toBeHidden();
			await expect(
				review.getByRole( 'button', { name: 'Copy link' } )
			).toBeHidden();
			await expect(
				review.getByRole( 'link', {
					name: 'Sign in to save this build',
				} )
			).toBeVisible();
		} );
		// A link shared before the switch went off opens the build, for anyone: a page of this test's own context
		// (ALL-M-11), with the session's cookies gone.
		await page.context().clearCookies();
		const other = await page.context().newPage();
		try {
			await other.goto( full() );
			await expect( other.locator( '.cbuild-review' ) ).toBeVisible();
			await expect(
				other.locator( '.cbuild-review__items > li' )
			).toHaveCount( 6 );
		} finally {
			await other.close();
		}
	} );
} );

/**
 * The options audit's B6 (D-651): who decides assembly. The test kit starts a build assembled, with a fee, a lead time
 * and a returns notice. Always: the review keeps assembly and its fee, with no toggle. Never: it says nothing of
 * assembly, its fee, its lead time or the returns notice. With the script, and as the store draws the review.
 */
test.describe( 'Who decides assembly (B6)', () => {
	test.afterAll( () => assemblyChoice( null ) );
	const full = ( assembly: string ) =>
		linkTo( {
			...fullBuild(),
			assembly,
			step: 'review',
		} );
	const toggle = ( page: Page ) =>
		page
			.locator( '.cbuild-review' )
			.getByRole( 'button', { name: /^(Add|Remove) assembly$/ } );

	test( 'always: assembly and its fee stay, whatever the link asks, and there is no toggle', async ( {
		page,
	} ) => {
		assemblyChoice( 'always' );
		for ( const asked of [ '0', '1' ] ) {
			await page.goto( full( asked ) );
			await expect( heading( page ) ).toHaveText( /: Check your build$/ );
			await expect(
				page.locator( '.cbuild-review__assembly > p' )
			).toHaveText( /^Assembly: \$15[.,]00$/ );
			await expect( toggle( page ) ).toBeHidden();
			await expect( page.locator( '.cbuild-review__lead' ) ).toHaveText(
				'Assembly time: Two business days'
			);
			await expect( page.locator( '.cbuild-review__notice' ) ).toHaveText(
				'An assembled board comes back as parts.'
			);
		}
	} );

	// D-1288: the returns notice is about an assembled build alone. A shopper who leaves assembly off is not told it,
	// and taking assembly off at the review takes the notice with it.
	test( 'the shopper: the returns notice only while the build is assembled', async ( {
		page,
	} ) => {
		assemblyChoice( null );
		const notice = page.locator( '.cbuild-review__notice' );
		await page.goto( full( '0' ) );
		await expect( heading( page ) ).toHaveText( /: Check your build$/ );
		await expect( notice ).toBeHidden();
		await page.goto( full( '1' ) );
		await expect( notice ).toHaveText(
			'An assembled board comes back as parts.'
		);
		await toggle( page ).click();
		await expect(
			page.locator( '.cbuild-review__assembly > p' )
		).toHaveText( 'Assembly: not added' );
		await expect( notice ).toBeHidden();
	} );

	test( 'never: nothing of assembly, its fee, its lead time or the returns notice, whatever the link asks', async ( {
		page,
		javaScriptEnabled,
	} ) => {
		assemblyChoice( 'never' );
		const nothing = async () => {
			await expect( heading( page ) ).toHaveText( /: Check your build$/ );
			await expect(
				page.locator( '.cbuild-review__assembly' )
			).toBeHidden();
			await expect( toggle( page ) ).toBeHidden();
			await expect( page.locator( '.cbuild-review__lead' ) ).toBeHidden();
			await expect(
				page.locator( '.cbuild-review__notice' )
			).toBeHidden();
		};
		for ( const asked of [ '1', '0' ] ) {
			await page.goto( full( asked ) );
			await nothing();
		}
		if ( javaScriptEnabled ) {
			// As the store draws the review from the state route's answer.
			await page.goto( fixture().page );
			await page
				.locator( '.cbuild-presets' )
				.getByRole( 'button', { name: 'Start from Street' } )
				.click();
			await nothing();
		}
	} );
} );

/**
 * The options audit's C1 (D-652): a step's heading is its slot's own question where the kit gives one, as the server
 * draws it and as the store draws the next step, and the builder's words where it gives none.
 */
test.describe( "A slot's question (C1)", () => {
	test.afterAll( () => slotQuestions( null ) );

	test( "the step's heading asks the kit's question, and a slot with none asks in the builder's words", async ( {
		page,
		javaScriptEnabled,
	} ) => {
		slotQuestions( {
			trucks: 'Which trucks do you ride?',
			wheels: 'How big are your wheels?',
		} );
		await page.goto(
			linkTo( { deck: id( 'builder-test-deck-8-0' ), step: 'trucks' } )
		);
		await expect( heading( page ) ).toHaveText(
			/^Step 2 of \d+: Which trucks do you ride\?$/
		);
		await expect( page ).toHaveTitle( /^Step 2 of \d+: Trucks/ );
		await choose( page, 'Builder test trucks 139' );
		if ( javaScriptEnabled ) {
			// As the store draws the next step from the state route's answer.
			// The pick answered first, so Next is pressed where it stays.
			await expect
				.poll( () => build( page ) )
				.toContain( 'cbuild[trucks]' );
			await page
				.locator( '.cbuild' )
				.getByRole( 'button', { name: 'Next: Wheels' } )
				.filter( { visible: true } )
				.click();
		} else {
			await next( page, 'Next: Wheels' );
		}
		await expect( heading( page ) ).toHaveText(
			/^Step 3 of \d+: How big are your wheels\?$/
		);
		await page.goto( linkTo( { step: 'deck' } ) );
		await expect( heading( page ) ).toHaveText(
			/^Step 1 of \d+: Choose your deck$/
		);
	} );
} );
