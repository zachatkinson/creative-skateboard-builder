import type { Page } from '@playwright/test';

/**
 * WordPress's own words as the page says them. The admin kit's DataViews and DataForm ask for theirs in core's domain
 * (D-582), so on the fr-ca project they are core's French while the plugin's stay English (D-234): "Filter" is
 * "Filtrer" there. Read from the page's own `wp.i18n`, where DataViews reads them, so a test names what a person sees.
 * A format's `%s` and `%1$s`, `%2$s` are filled in order, and its tags (DataViews' `<Name>`) taken out, as the
 * accessible name has none.
 *
 * @param page        The page, with core's i18n loaded.
 * @param text        Core's words, in English.
 * @param how         Their context, for `_x()`; their plural and count, for `_n()`; and what fills the format.
 * @param how.context The context.
 * @param how.plural  The plural.
 * @param how.count   The count.
 * @param how.fill    What fills the format, in order.
 */
export async function core(
	page: Page,
	text: string,
	how: {
		context?: string;
		plural?: string;
		count?: number;
		fill?: string[];
	} = {}
): Promise< string > {
	// Core's words are read once the page has its translations: a page still loading has no wp yet.
	await page.waitForFunction(
		() => undefined !== ( window as { wp?: { i18n?: unknown } } ).wp?.i18n
	);
	const said = await page.evaluate(
		( [ words, { context, plural, count } ] ) => {
			const { i18n } = (
				window as unknown as {
					wp: {
						i18n: {
							__: ( text: string ) => string;
							_x: ( text: string, context: string ) => string;
							_n: (
								single: string,
								plural: string,
								count: number
							) => string;
						};
					};
				}
			 ).wp;
			// The words are a test's, read back as the page translates them; no string here is the plugin's to extract.
			if ( undefined !== plural ) {
				// eslint-disable-next-line @wordpress/i18n-no-variables -- core's words, named by the test
				return i18n._n( words, plural, count ?? 1 );
			}
			if ( undefined !== context ) {
				// eslint-disable-next-line @wordpress/i18n-no-variables -- core's words, named by the test
				return i18n._x( words, context );
			}
			// eslint-disable-next-line @wordpress/i18n-no-variables -- core's words, named by the test
			return i18n.__( words );
		},
		[ text, how ] as const
	);
	let next = 0;
	let read = said.replace( /%(?:(\d+)\$)?s/g, ( _, at: string | undefined ) =>
		String( how.fill?.[ at ? Number( at ) - 1 : next++ ] ?? '' )
	);
	// The words' tags come off until none is left, so a tag that taking another off would make is not kept (CodeQL,
	// js/incomplete-multi-character-sanitization).
	for ( let was = ''; was !== read; ) {
		was = read;
		read = read.replace( /<\/?[A-Za-z]+>/g, '' );
	}
	return read;
}
