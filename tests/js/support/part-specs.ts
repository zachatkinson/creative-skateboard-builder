import { beforeEach } from 'vitest';
import { type Query } from '../../../assets/src/admin/part-link';
import type { PackQuery } from '../../../assets/src/admin/pack-order';
import { putBack } from './put-back';

/**
 * The product screen's script (D-083, D-086): the Catalogue check's links open the tab or the variation they name.
 * jQuery here is a double with the two things the script asks of it; the browser tests run the real one
 * (tests/e2e/check.spec.ts, tests/e2e/part-specs.spec.ts).
 */

export interface Heard {
	element: Element;
	event: string;
	run: () => void;
}

export interface Promised {
	element: Element;
	finish: () => void;
}

export function jQuery() {
	const heard: Heard[] = [];
	const promised: Promised[] = [];
	const ready: Array< () => void > = [];
	const $ = ( ( target: Element | ( () => void ) ) => {
		if ( typeof target === 'function' ) {
			ready.push( target );
			return undefined;
		}
		return {
			one: ( event: string, run: () => void ) =>
				heard.push( { element: target, event, run } ),
			// Drops what this element waits for under the event's name, as jQuery's `off()` does (ROT-A-603).
			off: ( event: string ) => {
				for ( let at = heard.length - 1; at >= 0; at-- ) {
					if (
						heard[ at ]?.element === target &&
						heard[ at ]?.event === event
					) {
						heard.splice( at, 1 );
					}
				}
			},
			// The Mixed pack's order listens with it (pack-order.ts); part-link.ts never does.
			on: () => undefined,
			promise: () => ( {
				done: ( finish: () => void ) =>
					promised.push( { element: target, finish } ),
			} ),
		};
	} ) as Query & PackQuery;
	return { $, heard, promised, ready };
}

// A variation's row as WooCommerce prints it, with the plugin's fields inside unless left out.
export function variation(
	id: number,
	closed: boolean,
	fields = true,
	content = true
) {
	const inner = `${
		fields
			? `<div class="cbuild-part-specs"><input type="hidden" value="x"><details><summary id="first-${ id }">Deck</summary><input id="field-${ id }"></details></div>`
			: ''
	}<input type="hidden" class="variable_post_id" value="${ id }">`;
	return `<div class="woocommerce_variation wc-metabox${
		closed ? ' closed' : ''
	}" id="row-${ id }">
		<h3>#${ id }</h3>
		${ content ? `<div class="wc-metabox-content">${ inner }</div>` : inner }
	</div>`;
}

export function screen( rows = '', box = true ) {
	document.body.innerHTML = `
		<ul class="wc-tabs">
			<li><a href="#general_product_data">General</a></li>
			<li><a href="#cbuild_part_specs">Part specs</a></li>
			<li><a href="#variable_product_options">Variations</a></li>
		</ul>
		<div ${ box ? 'id="woocommerce-product-data"' : '' }>
			<div id="cbuild_part_specs"><input type="hidden" value="x"><input id="panel-first"><select id="panel-second"></select><details id="group"><summary>Deck</summary><input id="cbuild-spec-deck-width"></details><select id="cbuild-spec-chart"></select></div>
			<div id="variable_product_options">${ rows }</div>
		</div>`;
}

// Every click on the page, by what was clicked.
export function clicks(): string[] {
	const seen: string[] = [];
	document.body.addEventListener( 'click', ( event ) => {
		const target = event.target as HTMLElement;
		seen.push( target.getAttribute( 'href' ) ?? target.tagName );
	} );
	return seen;
}

// Where focus is, asked of the page the fixture drew.
export function focus(): Element | null {
	return document.body.ownerDocument.activeElement;
}

export const scrolled: Array< [ Element, unknown ] > = [];

export function recordScrolling(): void {
	beforeEach( () => {
		scrolled.length = 0;
		putBack( Element.prototype, 'scrollIntoView' );
		Element.prototype.scrollIntoView = function ( how?: unknown ) {
			scrolled.push( [ this, how ] );
		};
	} );
}
