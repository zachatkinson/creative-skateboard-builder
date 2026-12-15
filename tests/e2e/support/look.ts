/**
 * The look a browser test asks the site for, by the test cookies the e2e mu-plugins answer: the theme, its scheme,
 * a hostile theme's rules, the classic checkout and the rest (tests/e2e/mu-plugins). One home for the cookie block
 * that 67 tests wrote out by hand (the 1.11.0 audit's ALL-J2-8, D-3437), set on the lane's own site (support/site.ts),
 * never a fallback that names another lane's (ALL-J-6).
 */
import type { BrowserContext } from '@playwright/test';
import { SITE } from './site';

/** Each test cookie by its name after `cbuild_e2e_`, and the value it is set to. */
export type Look = Partial<
	Record<
		| 'theme'
		| 'scheme'
		| 'hostile'
		| 'classic'
		| 'delivery'
		| 'scene'
		| 'veil'
		| 'cdn'
		| 'slow_end'
		| 'template',
		string
	>
>;

/**
 * Set the look's cookies on the site, for every page the context opens after.
 *
 * @param context The browser context.
 * @param asked   Each cookie's value, by its name after `cbuild_e2e_`.
 */
export async function withLook(
	context: BrowserContext,
	asked: Look
): Promise< void > {
	await context.addCookies(
		Object.entries( asked ).map( ( [ name, value ] ) => ( {
			name: `cbuild_e2e_${ name }`,
			value: String( value ),
			url: SITE,
		} ) )
	);
}
