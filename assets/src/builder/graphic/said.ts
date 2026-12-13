/**
 * What the editor says, politely and at most once a second (spec: The editor (A2)): the last of what came in the
 * meantime (COH-T-5, D-3104).
 */
import type { State } from '../shape';

/** The least time between two things the editor says. */
export const SAYING = 1000;

let saying: ReturnType< typeof setTimeout > | undefined;
let said = Number.NEGATIVE_INFINITY;

/**
 * Say something politely, at most once a second: the last of what came in the meantime.
 *
 * @param state The store's state.
 * @param words What to say.
 */
export function say( state: State, words: string ): void {
	clearTimeout( saying );
	saying = setTimeout(
		() => {
			state.graphicSaid = words;
			said = Date.now();
		},
		Math.max( 0, said + SAYING - Date.now() )
	);
}
