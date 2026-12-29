import { beforeEach, vi } from 'vitest';
import { putBack } from './put-back';

/**
 * The Build tab's script (spec: Admin, The kit's Build tab): a slot's row moves by its buttons as well as by
 * dragging (WCAG 2.5.7), and a notice's link opens the tab and moves to its field. The browser tests run it on the
 * real screen (tests/e2e/build-tab-*.spec.ts).
 */

// A slot's row as the tab prints it.
export function row( at: number, label: string ) {
	return `<fieldset id="cbuild-kit-slots-${ at }" class="cbuild-kit-row">
		<legend>Slot: ${ label }</legend>
		<p class="cbuild-kit-moves">
			<span class="cbuild-kit-handle"></span>
			<button type="button" data-cbuild-move="up">Move up</button>
			<button type="button" data-cbuild-move="down">Move down</button>
		</p>
		<details class="cbuild-kit-fold"><summary><span class="cbuild-kit-slot__name">${ label }</span> <span class="cbuild-kit-slot__count">1 per build</span></summary>
			<input type="hidden" name="cbuild_kit[slots][${ at }][key]" value="k${ at }">
			<input id="cbuild-kit-slots-${ at }-label" name="cbuild_kit[slots][${ at }][label]" value="${ label }">
			<input id="cbuild-kit-slots-${ at }-units" name="cbuild_kit[slots][${ at }][units]" value="1">
			<select id="cbuild-kit-slots-${ at }-sources-brands" multiple></select>
			<details class="inner"><summary>Attribute values</summary><select id="cbuild-kit-slots-${ at }-sources-attributes-pa_width"></select></details>
		</details>
	</fieldset>`;
}

export function screen( labels = [ 'Deck', 'Trucks', 'Wheels' ] ) {
	document.body.innerHTML = `
		<ul class="wc-tabs"><li><a href="#general">General</a></li><li><a href="#cbuild_build">Build</a></li></ul>
		<form><div id="cbuild_build">
			<div id="cbuild-kit-slots">
				<h3>Slots</h3>
				<div class="cbuild-kit-rows" data-cbuild-moved="%1$s is now slot %2$d of %3$d." data-cbuild-per="%s per build">
					${ labels.map( ( label, at ) => row( at, label ) ).join( '' ) }
				</div>
			</div>
			<div id="cbuild-kit-presets"><div><fieldset id="cbuild-kit-presets-0"><input id="cbuild-kit-presets-0-name"></fieldset></div></div>
			<div id="cbuild-kit-empty"><p>Nothing to hold focus.</p></div>
		</div></form>`;
	const list = document.querySelector( '.cbuild-kit-rows' ) as HTMLElement;
	return { list };
}

// Where focus is, asked of the page the fixture drew.
export function focus(): Element | null {
	return document.body.ownerDocument.activeElement;
}

export function order() {
	return Array.from(
		document.querySelectorAll< HTMLInputElement >( 'input[id$="-label"]' )
	).map( ( input ) => input.value );
}

export function press( at: number, direction: 'up' | 'down' ) {
	const pressed = document.querySelector< HTMLButtonElement >(
		`#cbuild-kit-slots-${ at } button[data-cbuild-move="${ direction }"]`
	) as HTMLButtonElement;
	pressed.focus();
	return pressed;
}

export function disabled() {
	return Array.from(
		document.querySelectorAll< HTMLButtonElement >(
			'button[data-cbuild-move]'
		)
	)
		.filter( ( button ) => button.disabled )
		.map(
			( button ) =>
				`${ button.closest( 'fieldset' )?.id }:${
					button.dataset.cbuildMove
				}`
		);
}

export function cleanScreen(): void {
	beforeEach( () => {
		document.body.innerHTML = '';
		putBack( Element.prototype, 'scrollIntoView' );
		Element.prototype.scrollIntoView = vi.fn();
	} );
}
