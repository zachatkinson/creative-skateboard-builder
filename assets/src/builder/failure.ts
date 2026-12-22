/**
 * Says a failure in the builder: whether focus was in what failed, the server's words for it in the status region, and
 * why in the console.
 */
import { root } from './root';
import { sayAgain } from './say-again';
import type { State } from './shape';

/**
 * Whether focus is in the builder's element a selector finds.
 *
 * @param selector The element's selector.
 */
function focusIn( selector: string ): boolean {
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
 * Say a failure: the status region says the server's words for it, once, again where it holds them already, and the
 * console says why.
 *
 * @param state   The store's state.
 * @param said    The selector of the element whose words say it.
 * @param warning What the console says failed.
 * @param why     What failed.
 */
function failed(
	state: State,
	said: string,
	warning: string,
	why: unknown
): void {
	// The same words twice, as a view restored after a lost context fails again with no view between, are said again
	// (F3-5).
	sayAgain( state, 'status', words( said ) );
	// eslint-disable-next-line no-console
	console.warn( warning, why );
}

/**
 * What failed, as `fail()` says it: the block focus may be in, what failing changes, the server's words and the
 * console's, how the page is told, and where focus goes back to (C-31).
 */
export type Failure = {
	inside: string;
	fall: () => void;
	said: string;
	warning: string;
	why: unknown;
	told: () => void;
	back: () => void;
};

/**
 * Fail one of the builder's views: whether focus was in it is read first, then it falls, the status region and the
 * console say it, the page is told, and focus that was in it goes back where the view says.
 *
 * @param state   The store's state.
 * @param failure What failed.
 */
export function fail( state: State, failure: Failure ): void {
	const within = focusIn( failure.inside );
	failure.fall();
	failed( state, failure.said, failure.warning, failure.why );
	failure.told();
	if ( within ) {
		failure.back();
	}
}
