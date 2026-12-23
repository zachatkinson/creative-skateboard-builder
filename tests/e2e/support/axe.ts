import { createRequire } from 'node:module';
import { expect, Page } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';

/**
 * axe for Firefox, told to read `aria-labelledby` from the attribute alone (D-421). Playwright 1.65's Firefox (159,
 * build 1572) crashes its content process, on signal 11, once an element's `ariaLabelledByElements` has been read in
 * both Playwright's utility world and the page's: Playwright reads it there to name roles, since 1.65.0, and axe reads
 * it in the page wherever an element has `aria-labelledby` (microsoft/playwright#43967, Mozilla's bug 2090055). With
 * the property's name taken off axe's standard for the attribute, axe resolves the attribute's IDs itself: the same
 * elements, since the builder sets every reference in its markup and none from script. The source is the one
 * AxeBuilder injects, from its own copy of axe-core.
 */
const FIREFOX_AXE = `${
	(
		createRequire( require.resolve( '@axe-core/playwright' ) )(
			'axe-core'
		) as { source: string }
	 ).source
}
axe.configure( { standards: { ariaAttrs: { 'aria-labelledby': { prop: '' } } } } );`;

/**
 * Fails on any violation of the WCAG 2.0, 2.1 and 2.2 A and AA rules inside a region; shared by every spec.
 *
 * @param page    The page.
 * @param name    What is being checked, for the message.
 * @param include The CSS selector of the region.
 * @param exempt  Rules not run here, each with its reason in docs/DECISIONS.md at the call.
 * @param outside Selectors inside the region that are not ours to check (core's markup), each with its reason at the call.
 */
export async function axe(
	page: Page,
	name: string,
	include = 'body',
	exempt: string[] = [],
	outside: string[] = []
) {
	// Colours read mid-transition are blended with the page, so let every running animation finish before axe
	// measures contrast. Not one on an element that is not drawn, which axe leaves out: Firefox never moves a
	// transition on the widths folded inside a shut `details` on, so waiting for it would wait out the test.
	await page.evaluate( () =>
		Promise.all(
			document
				.getAnimations()
				.filter(
					( a ) =>
						a.effect?.getTiming().iterations !== Infinity &&
						false !==
							(
								( a.effect as KeyframeEffect | null )
									?.target as Element | null | undefined
							 )?.checkVisibility?.()
				)
				.map( ( a ) => a.finished.catch( () => undefined ) )
		)
	);
	const firefox =
		'firefox' === page.context().browser()?.browserType().name();
	const builder = new AxeBuilder(
		firefox ? { page, axeSource: FIREFOX_AXE } : { page }
	)
		.withTags( [ 'wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa' ] )
		.include( include )
		.disableRules( exempt );
	outside.forEach( ( selector ) => builder.exclude( selector ) );
	const results = await builder.analyze();
	// Every violation of the tagged rules, whatever impact axe gives it (docs/AUDIT.md: the A and AA rules). And words
	// the same colour as their ground: axe leaves those for review, not as a violation, as it takes them for words
	// hidden on purpose, so a primary button's white words on its white fill passed (D-2429). The builder hides
	// nothing that way.
	const equal = results.incomplete
		.filter( ( v ) => 'color-contrast' === v.id )
		.map( ( v ) => ( {
			...v,
			nodes: v.nodes.filter( ( n ) =>
				n.any.some(
					( check ) =>
						'equalRatio' ===
						( check.data as { messageKey?: string } | null )
							?.messageKey
				)
			),
		} ) )
		.filter( ( v ) => v.nodes.length > 0 );
	const violations = [ ...results.violations, ...equal ];
	expect(
		violations,
		`${ name }: ${ JSON.stringify(
			violations.map( ( v ) => ( {
				id: v.id,
				impact: v.impact,
				nodes: v.nodes.map( ( n ) => n.html ),
			} ) ),
			null,
			2
		) }`
	).toEqual( [] );
}

/**
 * A region's headings as a screen reader lists them (#413): in order with no level skipped, by axe's heading-order
 * where the page runs a script, and no heading saying what another says, as the review's hidden h3 said the step's
 * h2 again. A heading hidden from everyone is left out, as a screen reader leaves it.
 *
 * @param page    The page.
 * @param name    What is being checked, for the message.
 * @param include The CSS selector of the region.
 * @param script  Whether the page runs a script, which axe runs as.
 */
export async function headingOutline(
	page: Page,
	name: string,
	include: string,
	script: boolean
) {
	const said = (
		await page.locator( include ).getByRole( 'heading' ).allTextContents()
	).map( ( text ) => text.replace( /\s+/g, ' ' ).trim() );
	const twice = said.filter( ( text, at ) =>
		said.some(
			( other, where ) =>
				where !== at && '' !== text && other.includes( text )
		)
	);
	expect( twice, `${ name }: ${ JSON.stringify( said ) }` ).toEqual( [] );
	if ( ! script ) {
		return;
	}
	const firefox =
		'firefox' === page.context().browser()?.browserType().name();
	const results = await new AxeBuilder(
		firefox ? { page, axeSource: FIREFOX_AXE } : { page }
	)
		.withRules( [ 'heading-order' ] )
		.include( include )
		.analyze();
	expect(
		results.violations.flatMap( ( v ) => v.nodes.map( ( n ) => n.html ) ),
		`${ name }: heading-order`
	).toEqual( [] );
}
