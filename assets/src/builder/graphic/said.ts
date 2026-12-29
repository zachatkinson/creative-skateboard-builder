/**
 * What the editor says, politely and at most once a second (spec: The editor (A2)): the last of what came in the
 * meantime (COH-T-5, D-3104).
 */
import type { State } from '../shape';
import { sayAgain } from '../say-again';

/** The least time between two things the editor says. */
export const SAYING = 1000;

let saying: ReturnType< typeof setTimeout > | undefined;
let said = Number.NEGATIVE_INFINITY;

/** What waits to be said, until it is said or hushed. */
let waiting: string | null = null;

/**
 * Say something politely, at most once a second: the last of what came in the meantime.
 *
 * @param state The store's state.
 * @param words What to say.
 */
export function say( state: State, words: string ): void {
	clearTimeout( saying );
	waiting = words;
	saying = setTimeout(
		() => {
			waiting = null;
			sayAgain( state, 'graphicSaid', words );
			said = Date.now();
		},
		Math.max( 0, said + SAYING - Date.now() )
	);
}

/**
 * Leave unsaid what waits to be said: anything, or only the words given. A refusal's alert is not followed by a quarter
 * of the upload, nor an upload's answer by the words that said it was on its way (F2-17).
 *
 * @param words Only these words, where given.
 */
export function hush( words?: string ): void {
	if ( undefined === words || words === waiting ) {
		clearTimeout( saying );
		waiting = null;
	}
}
