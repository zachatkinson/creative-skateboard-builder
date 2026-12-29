/**
 * The admin kit's hold on the server's form (docs/ADMIN-KIT.md). The server renders the form as it always has; the
 * script draws DataForm beside it and writes each changed value into the server's own control, so the form posts the
 * same names, with the same nonce, to the same checks (M15's principle 1).
 *
 * Each write fires a bubbling `change` on the control. WooCommerce's Settings turn their Save button on at one, and a
 * variation is saved only once a `change` inside it has marked it (docs/research/admin-handbooks-2026.md).
 */
import type { Value } from './describe';

/**
 * The server form's controls of a name, inside the kit's part of the page.
 *
 * @param root The kit's part of the server form.
 * @param name The input name.
 */
function controls( root: HTMLElement, name: string ): HTMLElement[] {
	return Array.from(
		root.querySelectorAll< HTMLElement >(
			`[name="${ CSS.escape( name ) }"]`
		)
	);
}

/**
 * Sets one control to a value, and says whether that changed it.
 *
 * @param control The control.
 * @param value   The value.
 */
function set( control: HTMLElement, value: Value ): boolean {
	if ( control instanceof HTMLInputElement ) {
		if ( 'checkbox' === control.type ) {
			const checked = true === value;
			const changed = control.checked !== checked;
			control.checked = checked;
			return changed;
		}
		if ( 'radio' === control.type ) {
			const checked = control.value === String( value );
			const changed = checked && ! control.checked;
			if ( checked ) {
				control.checked = true;
			}
			return changed;
		}
		if ( 'hidden' === control.type ) {
			// A checkbox's hidden 0 beside it, as the server wrote it: the box decides.
			return false;
		}
	}
	if (
		control instanceof HTMLInputElement ||
		control instanceof HTMLSelectElement ||
		control instanceof HTMLTextAreaElement
	) {
		const text = String( value );
		const changed = control.value !== text;
		control.value = text;
		return changed;
	}
	return false;
}

/**
 * A control a script has written: turned on, so the form sends it, and a bubbling change fired, as WooCommerce's
 * Settings and its variations wait for one. The kit's writes and the media modal's each do it (the 1.14.0 audit's
 * ADM-605).
 *
 * @param control The control written.
 */
export function sent(
	control: HTMLInputElement | HTMLSelectElement | HTMLTextAreaElement
): void {
	control.disabled = false;
	control.dispatchEvent( new Event( 'change', { bubbles: true } ) );
}

/**
 * Writes a value into the server form's control of a name, firing a bubbling change on each control it changed.
 *
 * @param  root  The kit's part of the server form.
 * @param  name  The input name, as the field's description gives it.
 * @param  value The value.
 * @throws {Error} A name the server form has not: the description and the template disagree.
 */
export function write( root: HTMLElement, name: string, value: Value ): void {
	const found = controls( root, name );
	if ( 0 === found.length ) {
		throw new Error( `The form has no control named ${ name }.` );
	}
	for ( const control of found ) {
		if ( set( control, value ) ) {
			// A control the server drew turned off sends nothing, as a closed group's on Part specs (issue #23): one
			// the kit has written is sent (D-620).
			// Only an input, a select or a textarea is changed, and each can be turned off.
			sent( control as HTMLInputElement );
		}
	}
}

/**
 * Writes a value as `write()` does into the server form's controls of a name, where it drew any: for a form that
 * draws a field only some of the time, as Spec tables' Add chart (COH-C-8, D-2360).
 *
 * @param root  The server form, or the kit's part of it.
 * @param name  The input name, as the field's description gives it.
 * @param value The value.
 */
export function writeWhereDrawn(
	root: HTMLElement,
	name: string,
	value: Value
): void {
	if ( 0 !== controls( root, name ).length ) {
		write( root, name, value );
	}
}
