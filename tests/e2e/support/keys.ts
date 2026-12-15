/**
 * The keyboard's Tab, as a shopper on each engine presses it (#333, D-3202). Safari's Tab reaches only text fields
 * and the like, and buttons and links with Option-Tab, unless "Press Tab to highlight each item" is on; Playwright's
 * WebKit keeps that default (D-408), so a test that walks to a button or a link presses Option-Tab there. Each spec
 * that walks by Tab wrote the choice out for itself, and one that didn't walked focus out of the page in WebKit
 * (D-3090).
 */
import type { Page } from '@playwright/test';

/**
 * The key that moves focus to the next control on the page's engine, or the one before.
 *
 * @param page The page.
 * @param back Whether it moves back, with Shift.
 */
export function tabKey( page: Page, back = false ): string {
	const key =
		'webkit' === page.context().browser()?.browserType().name()
			? 'Alt+Tab'
			: 'Tab';
	return back ? `Shift+${ key }` : key;
}

/**
 * Press Tab, as the page's engine has a keyboard user press it, or Shift with it to move back.
 *
 * @param page The page.
 * @param back Whether to move back.
 */
export async function tab( page: Page, back = false ): Promise< void > {
	await page.keyboard.press( tabKey( page, back ) );
}
