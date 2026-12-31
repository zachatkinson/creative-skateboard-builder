import type { Page } from '@playwright/test';

/**
 * Brings any control cut by the edge of a sticky cover into view, as a shopper scrolls to it, until none is; shared by
 * every spec that runs axe on the builder's stacked layout (D-527, D-2475).
 *
 * Stacked, the bar sticks at the window's foot and the stage at its top, so wherever the page happens to stand a
 * control can be cut by one's edge, and axe counts a target it covers in part as too small (D-288, D-380, D-527).
 * `scrollIntoView( { block: 'nearest' } )` leaves it clear of both by the page's scroll padding, at most 8 tries. What
 * this holds is a control cut in part: one the bar or the stage covers whole is neither moved here nor failed by axe,
 * whose target-size passes it as obscured, and one still cut after the tries fails axe only where axe counts it a
 * target, as it does no link inside a line of text (the 1.15.0 audit's T-2, D-4266).
 *
 * @param page The page.
 */
export const uncovered = ( page: Page ): Promise< void > =>
	page.evaluate( () => {
		const covers = [ '.cbuild-bar', '.cbuild__stage' ]
			.map( ( selector ) =>
				document.querySelector< HTMLElement >( selector )
			)
			.filter(
				( cover ): cover is HTMLElement =>
					null !== cover &&
					cover.checkVisibility() &&
					'sticky' === getComputedStyle( cover ).position
			);
		const cut = () =>
			Array.from(
				document.querySelectorAll< HTMLElement >(
					'.cbuild :is(a[href], button, input, select, textarea, summary, [tabindex]:not([tabindex="-1"]))'
				)
			).find( ( target ) => {
				if (
					! target.checkVisibility() ||
					covers.some( ( cover ) => cover.contains( target ) )
				) {
					return false;
				}
				const box = target.getBoundingClientRect();
				return covers.some( ( cover ) => {
					const edge = cover.getBoundingClientRect();
					const across =
						box.left < edge.right && box.right > edge.left;
					return (
						across &&
						( ( box.top < edge.top && box.bottom > edge.top ) ||
							( box.top < edge.bottom &&
								box.bottom > edge.bottom ) )
					);
				} );
			} );
		for ( let tries = 0; tries < 8; tries++ ) {
			const target = cut();
			if ( ! target ) {
				return;
			}
			target.scrollIntoView( { block: 'nearest' } );
		}
	} );
