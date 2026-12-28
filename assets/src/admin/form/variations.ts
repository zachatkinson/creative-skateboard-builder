/**
 * The admin kit in a panel WooCommerce fills later (docs/ADMIN-KIT.md): the product's variations, which it loads by
 * Ajax and, on each page and each save, empties and fills again, with no event before it empties them
 * (`meta-boxes-product-variation.js:798` in WooCommerce 11.3.1). So the panel is watched, not WooCommerce's events:
 * each kit the panel gains is mounted, and each it loses is given back, so no React root or window listener outlives
 * its markup. A kit that can't be mounted is left as the server drew it, and the others are mounted.
 */

import { tried } from './each-kit';
import { KIT } from './classes';

/**
 * Watches a panel. A kit is mounted once it is ready, as a variation's is once its row is opened (D-620), and stays
 * mounted until the panel loses it.
 *
 * @param panel    The panel: `.woocommerce_variations`.
 * @param mountOne What mounts one kit, and gives back what gives it back.
 * @param ready    Whether a kit is to be mounted now; every kit is, where none is given.
 * @return What gives every kit back and stops watching.
 */
export function watch(
	panel: HTMLElement,
	mountOne: ( kit: HTMLElement ) => () => void,
	ready: ( kit: HTMLElement ) => boolean = () => true
): () => void {
	const mounted = new Map< HTMLElement, () => void >();
	const look = () => {
		for ( const [ kit, giveBack ] of mounted ) {
			if ( ! panel.contains( kit ) ) {
				giveBack();
				mounted.delete( kit );
			}
		}
		for ( const kit of Array.from(
			panel.querySelectorAll< HTMLElement >( KIT )
		) ) {
			if ( mounted.has( kit ) || ! ready( kit ) ) {
				continue;
			}
			// Left as the server drew it where it throws, which works alone (principle 1), and why reported, not
			// dropped (ALL-F2-5, D-2425).
			const giveBack = tried( kit, mountOne );
			if ( null !== giveBack ) {
				mounted.set( kit, giveBack );
			}
		}
	};
	const observer = new MutationObserver( look );
	// A row opens by a class (WooCommerce's meta-boxes.js:104), and Expand shows every row by its style (:172), so
	// both are watched too.
	observer.observe( panel, {
		childList: true,
		subtree: true,
		attributes: true,
		attributeFilter: [ 'class', 'style' ],
	} );
	look();
	return () => {
		observer.disconnect();
		mounted.forEach( ( giveBack ) => giveBack() );
		mounted.clear();
	};
}
