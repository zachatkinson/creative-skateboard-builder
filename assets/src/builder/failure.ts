/**
 * Says a failure in the builder: whether focus was in what failed, the server's words for it in the status region, and
 * why in the console.
 */
import { root } from './root';
import type { State } from './shape';

/**
 * Whether focus is in the builder's element a selector finds.
 *
 * @param selector The element's selector.
 */
export function focusIn( selector: string ): boolean {
	const block = root?.querySelector( selector );
	return true === block?.contains( block.ownerDocument.activeElement );
}

/**
 * The words of the builder's element a selector finds, as the server wrote them: none where there is no such element.
 *
 * @param selector The element's selector.
 */
export function words( selector: string ): string {
	return ( root?.querySelector( selector )?.textContent ?? '' ).trim();
}

/**
 * Say a failure: the status region says the server's words for it, once, and the console says why.
 *
 * @param state   The store's state.
 * @param said    The selector of the element whose words say it.
 * @param warning What the console says failed.
 * @param why     What failed.
 */
export function failed(
	state: State,
	said: string,
	warning: string,
	why: unknown
): void {
	state.status = words( said );
	// eslint-disable-next-line no-console
	console.warn( warning, why );
}
