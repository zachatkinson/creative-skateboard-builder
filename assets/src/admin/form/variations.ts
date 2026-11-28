/**
 * The admin kit in a panel WooCommerce fills later (docs/ADMIN-KIT.md): the product's variations, which it loads by
 * Ajax and, on each page and each save, empties and fills again, with no event before it empties them
 * (`meta-boxes-product-variation.js:798` in WooCommerce 11.3.1). So the panel is watched, not WooCommerce's events:
 * each kit the panel gains is mounted, and each it loses is given back, so no React root or window listener outlives
 * its markup. A kit that can't be mounted is left as the server drew it, and the others are mounted.
 */

/**
 * Watches a panel.
 *
 * @param panel    The panel: `.woocommerce_variations`.
 * @param mountOne What mounts one kit, and gives back what gives it back.
 * @return What gives every kit back and stops watching.
 */
export function watch(
	panel: HTMLElement,
	mountOne: ( kit: HTMLElement ) => () => void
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
			panel.querySelectorAll< HTMLElement >( '.cbuild-form' )
		) ) {
			if ( mounted.has( kit ) ) {
				continue;
			}
			try {
				mounted.set( kit, mountOne( kit ) );
			} catch {
				// Left as the server drew it, which works alone (principle 1).
			}
		}
	};
	const observer = new MutationObserver( look );
	observer.observe( panel, { childList: true, subtree: true } );
	look();
	return () => {
		observer.disconnect();
		mounted.forEach( ( giveBack ) => giveBack() );
		mounted.clear();
	};
}
