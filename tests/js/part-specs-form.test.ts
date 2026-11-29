import { describe, expect, it } from 'vitest';
import { opened } from '../../assets/src/admin/part-specs-form';

/**
 * Part specs on the admin kit (D-621): a variation's forms are mounted once its row is opened by its heading or shown
 * by Expand, and the product's own at once. The mounting itself is the kit's (admin-form-variations.test.ts) and the
 * browser's (tests/e2e/part-specs.spec.ts).
 */

function kit( html: string ): HTMLElement {
	document.body.innerHTML = html;
	return document.querySelector( '.cbuild-form' ) as HTMLElement;
}

const FORM = '<div class="cbuild-form"></div>';

describe( 'a kit of the panel', () => {
	it( 'outside a variation is ready at once', () => {
		expect(
			opened( kit( `<div id="cbuild_part_specs">${ FORM }</div>` ) )
		).toBe( true );
	} );

	it( 'in a variation is ready once its row is opened or shown, and not while it is shut', () => {
		const shut = `<div class="woocommerce_variation wc-metabox closed"><div class="wc-metabox-content" style="display: none;">${ FORM }</div></div>`;
		expect( opened( kit( shut ) ) ).toBe( false );
		expect( opened( kit( shut.replace( ' closed', ' open' ) ) ) ).toBe(
			true
		);
		expect(
			opened( kit( shut.replace( 'display: none;', 'display: block;' ) ) )
		).toBe( true );
		expect(
			opened(
				kit(
					`<div class="woocommerce_variation wc-metabox closed">${ FORM }</div>`
				)
			)
		).toBe( false );
	} );
} );
