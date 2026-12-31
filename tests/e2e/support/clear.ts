/**
 * Whether the focused control is seen whole: in the viewport and clear of the builder's sticky bar (WCAG 2.2 2.4.11,
 * D-4275), as Tab and the error summary's links leave it.
 */
import { expect, type Page } from '@playwright/test';

/**
 * Wait until the focused control is in the viewport and not under the bar, where the bar is shown.
 *
 * @param page The page.
 * @param what What is focused, for the failure's message.
 */
export async function focusedClear(
	page: Page,
	what: string
): Promise< void > {
	await expect
		.poll(
			async () =>
				page.evaluate( () => {
					const focused = document
						.querySelector( ':focus' )
						?.getBoundingClientRect();
					if ( undefined === focused ) {
						return false;
					}
					const bar = document
						.querySelector( '.cbuild-bar' )
						?.getBoundingClientRect();
					const under =
						undefined !== bar &&
						bar.height > 0 &&
						focused.bottom > bar.top &&
						focused.top < bar.bottom;
					return (
						focused.top >= 0 &&
						focused.bottom <= window.innerHeight &&
						! under
					);
				} ),
			{ message: `${ what }, focused, in view and clear of the bar` }
		)
		.toBe( true );
}
