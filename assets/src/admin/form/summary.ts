/**
 * The summary of the server's refusals (src/Admin/Form/Mount.php): one notice that names each refused field and links
 * to it, printed first in the mount. As the page loads it takes focus, so a keyboard starts from what went wrong, as
 * GOV.UK's error summary does after a submit. Each link moves focus to DataForm's own control for the field, found by
 * its label, since DataForm names its controls with ids of its own (docs/research/admin-handbooks-2026.md, finding
 * 4.2). With no script the links go to the server's controls by their ids (`Mount::controlId()`).
 */
import { control } from './labelled';
import { reach } from './reach';
import { SUMMARY } from './classes';

/**
 * The server's control a summary's link names by its address, where it is in this mount (`Mount::controlId()`).
 *
 * @param kit  The mount.
 * @param link The link.
 */
function serverControl(
	kit: HTMLElement,
	link: HTMLElement | null
): HTMLElement | null {
	// Stryker disable next-line OptionalChaining,StringLiteral: no link has no label, so none is asked of it; a link with no address finds nothing by '' or by a word no control is named.
	const href = link?.getAttribute( 'href' ) ?? '';
	// Stryker disable next-line Regex: an address is one # and an id, so the first # is its start.
	const server = kit.ownerDocument.getElementById( href.replace( /^#/, '' ) );
	return server && kit.contains( server ) ? server : null;
}

/**
 * Gives the summary focus and its links their way to DataForm's controls.
 *
 * @param kit    The mount.
 * @param app    DataForm's box.
 * @param labels Each field's label, by its id.
 * @return What takes the links' handling away.
 */
export function summarise(
	kit: HTMLElement,
	app: HTMLElement,
	labels: ReadonlyMap< string, string >
): () => void {
	const summary = kit.querySelector< HTMLElement >( `:scope > ${ SUMMARY }` );
	if ( null === summary ) {
		return () => {};
	}
	const onClick = ( event: MouseEvent ): void => {
		// A click's target is an element of the summary: a click on its words is its element's.
		const link = ( event.target as Element ).closest< HTMLElement >(
			'a[data-cbuild-field]'
		);
		// Stryker disable next-line StringLiteral: a link that names no field finds no label by '', nor by any word that is not a field's id.
		const label = labels.get( link?.dataset.cbuildField ?? '' );
		const found = undefined === label ? null : control( app, label );
		if ( null === found ) {
			// A field in a card the staff shut has no control drawn: the link goes to the server's control, which
			// reach() opens the card for and waits on, as the page's own route to an address does (F4-3, D-3938).
			// A field DataForm isn't showing at all is left where the page would take it.
			const server =
				undefined === label ? null : serverControl( kit, link );
			if ( null !== server ) {
				event.preventDefault();
				void reach( server );
			}
			return;
		}
		event.preventDefault();
		found.focus();
	};
	summary.addEventListener( 'click', onClick );
	summary.focus();
	return () => summary.removeEventListener( 'click', onClick );
}
