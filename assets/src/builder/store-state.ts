/**
 * Holds the builder's store's state once the store is registered, for the modules whose actions, callbacks and
 * getters read it: the store is private and locked, so they cannot ask for it.
 */
import type { State } from './shape';

/**
 * The store's state: set once, as the store is registered, before any of its actions, callbacks or getters runs.
 */
export let state: State;

/**
 * Hold the store's state, as it is registered.
 *
 * @param registered The state the store gave back.
 */
export function hold( registered: State ): void {
	state = registered;
}
