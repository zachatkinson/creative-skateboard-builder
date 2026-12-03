/**
 * The descriptions the server printed on the page as JSON, each in its box's own script element: a form's and a
 * table's (M17's cohesion review, C-102). This is the kit's one reader of them from the page, so describe.ts and
 * table.ts, which turn a description into what DataForm and DataViews take, touch no page.
 */
import type { Description } from './describe';
import type { TableDescription } from './table';

/**
 * A description the server printed as JSON in a box's own script element: a form's, a table's or Spec tables' list
 * (the 1.6.0 audit's S6-20: read once, here).
 *
 * @param  box      The box.
 * @param  selector The script element's class, as a selector.
 * @param  what     What the description is of, to name in the error: "The form settings".
 * @throws {Error} A description that can't be read: the server's controls are left as they are.
 */
export function described< T >(
	box: HTMLElement,
	selector: string,
	what: string
): T {
	const json = box.querySelector( `:scope > ${ selector }` );
	try {
		return JSON.parse( json?.textContent ?? '' ) as T;
	} catch {
		throw new Error( `${ what } has no description the script can read.` );
	}
}

/**
 * The form's description, from the JSON the server printed beside it.
 *
 * @param  kit The mount.
 * @throws {Error} A description that can't be read: the server form is left as it is.
 */
export function describe( kit: HTMLElement ): Description {
	return described< Description >(
		kit,
		'.cbuild-form__description',
		`The form ${ kit.dataset.cbuildForm ?? '' }`
	);
}

/**
 * The table's description, from the JSON the server printed beside it.
 *
 * @param  kit The mount: `.cbuild-table`.
 * @throws {Error} A description that can't be read: the server's table is left as it is.
 */
export function describeTable( kit: HTMLElement ): TableDescription {
	return described< TableDescription >(
		kit,
		'.cbuild-table__description',
		`The table ${ kit.dataset.cbuildTable ?? '' }`
	);
}
