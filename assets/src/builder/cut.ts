/**
 * Cuts every running moment short at its end: a new pick, a press, or an answer that came.
 */
import { dropOutlines } from './board-moments';
import { landCount } from './count';
import { stopPlaying } from './motion';

/**
 * Cut every running moment short: the animations and the view transition finish, the count lands, and the calm
 * outlines go.
 */
export function cut(): void {
	stopPlaying();
	landCount();
	dropOutlines();
}
