/**
 * Tells the page what the builder did: a `cbuild:*` event that bubbles from the builder's element, with what happened
 * in its detail (docs/HOOKS.md; C-30).
 */
import { root } from './root';

/**
 * Dispatch one of the builder's events.
 *
 * @param name   The event's name, in full, so each stays a literal the public API's check finds (D-1390).
 * @param detail What happened.
 * @param from   The element it bubbles from: the builder's, as the store found it, by default.
 */
export function tell(
	name: `cbuild:${ string }`,
	detail: Record< string, unknown >,
	from: Element | null = root
): void {
	from?.dispatchEvent( new CustomEvent( name, { bubbles: true, detail } ) );
}
