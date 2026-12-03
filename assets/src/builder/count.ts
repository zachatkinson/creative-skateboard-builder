/**
 * Counts the bar's total from its old amount to its new, frame by frame, as a moment (D-257).
 */
import { TIMES } from './motion';
import { money } from './money';
import type { Currency } from '../types/state';

/** What lands the count running at once, while one runs. */
let counting: ( () => void ) | undefined;

/**
 * Land the count running, if any, at once: a moment cut short.
 */
export function landCount(): void {
	counting?.();
	counting = undefined;
}

/**
 * Count a total from the old amount to the new: each frame written by `show`, and the last the server's own string.
 * Where moments only fade, or the browser has no frames, the total changes at once. Cut short, it lands at once. The
 * frames are written from the shop's settings, not through WooCommerce's filters, so where the server's string isn't
 * what they would write for it (a shop that trims zeros, a plugin that reformats prices), the total changes at once
 * too, never counting in another shape than it lands in (S5-13).
 *
 * @param from     The amount before, in minor units.
 * @param to       The amount now.
 * @param last     The server's string for it.
 * @param currency The shop's way of writing it.
 * @param show     Writes a frame.
 * @param quiet    Whether moments only fade.
 */
export function count(
	from: number,
	to: number,
	last: string,
	currency: Currency,
	show: ( text: string ) => void,
	quiet: boolean
): void {
	landCount();
	if (
		quiet ||
		from === to ||
		money( to, currency ) !== last ||
		'function' !== typeof window.requestAnimationFrame
	) {
		show( last );
		return;
	}
	let start: number | undefined;
	let frame = 0;
	const land = () => {
		window.cancelAnimationFrame( frame );
		counting = undefined;
		show( last );
	};
	const step = ( now: number ) => {
		start ??= now;
		const done = Math.min( 1, ( now - start ) / TIMES.total );
		if ( done >= 1 ) {
			land();
			return;
		}
		// Easing out, as the parts do.
		const eased = 1 - ( 1 - done ) ** 3;
		show( money( Math.round( from + ( to - from ) * eased ), currency ) );
		frame = window.requestAnimationFrame( step );
	};
	counting = land;
	show( money( from, currency ) );
	frame = window.requestAnimationFrame( step );
}
