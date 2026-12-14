/**
 * The 3D view as the store's tests stand it in: each of its calls a spy (ALL-L-1).
 */
import { vi } from 'vitest';

/**
 * A 3D view whose show, look, nudge and close do nothing, and whose trick plays to its end.
 */
export function drawnView() {
	return {
		show: vi.fn(),
		look: vi.fn(),
		nudge: vi.fn(),
		play: vi.fn( () => Promise.resolve( true ) ),
		close: vi.fn(),
	};
}
