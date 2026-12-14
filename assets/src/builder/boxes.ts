/**
 * Slides a whole box from where it was to where it goes: the stage's photos into their new places once a part is
 * removed, the board into the Mini-Cart.
 */
import { play } from './motion';
import { root } from './root';

/**
 * Where each of the stage's photos is, so a part removed can be closed over once the view is drawn.
 *
 * @param items The stage's photos.
 */
export function measured( items: Element[] ): Map< Element, DOMRect > {
	return new Map(
		items.map( ( item ) => [ item, item.getBoundingClientRect() ] )
	);
}

/**
 * Where each of the builder's stage photos is now, before a part comes off the stage, for an answer's view and No
 * risers' press alike (D-2783); nothing outside a builder.
 */
export function photoBoxes(): Map< Element, DOMRect > | undefined {
	return root
		? measured( [
				...root.querySelectorAll(
					'.cbuild-picture .cbuild-picture__item'
				),
			] )
		: undefined;
}

/**
 * A part removed: the stage's photos still shown slide from where they were into their new places.
 *
 * @param was   Where each photo was.
 * @param quiet Whether moments only fade: then the photos are put in their places at once.
 */
export function close( was: Map< Element, DOMRect >, quiet: boolean ): void {
	for ( const [ item, then ] of was ) {
		if ( ! item.isConnected ) {
			continue;
		}
		const now = item.getBoundingClientRect();
		const x = then.left - now.left;
		const y = then.top - now.top;
		if ( Math.abs( x ) >= 1 || Math.abs( y ) >= 1 ) {
			play(
				item,
				'removed',
				[
					{ transform: `translate(${ x }px, ${ y }px)` },
					{ transform: 'none' },
				],
				quiet,
				0,
				'none'
			);
		}
	}
}

/**
 * Add to cart: the board shrinks toward the Mini-Cart's button where the page has one, and otherwise fades in place.
 * Where moments only fade, the Mini-Cart's count changing is the moment.
 *
 * @param board The board's element.
 * @param quiet Whether moments only fade.
 */
export function carted( board: Element | null, quiet: boolean ): void {
	if ( ! board ) {
		return;
	}
	const cart = document.querySelector( '.wc-block-mini-cart__button' );
	const from = board.getBoundingClientRect();
	const to = cart?.getBoundingClientRect();
	const frames: Keyframe[] =
		to && to.width > 0
			? [
					{ opacity: 1, transform: 'none' },
					{
						opacity: 0,
						transform: `translate(${
							to.left +
							to.width / 2 -
							( from.left + from.width / 2 )
						}px, ${
							to.top +
							to.height / 2 -
							( from.top + from.height / 2 )
						}px) scale(0.1)`,
					},
				]
			: [ { opacity: 1 }, { opacity: 0.2 }, { opacity: 1 } ];
	play( board, 'cart', frames, quiet, 0, 'none' );
}
