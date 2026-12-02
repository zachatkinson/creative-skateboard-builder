/**
 * Forgets what the builder's modules hold of a page: for tests, which give each its own page.
 */
import { release } from './held-control';
import { resetBoards } from './board-image';
import { resetCards } from './card-actions';
import { forgetSwap } from './board-swap';
import { resetNav } from './nav';
import { resetThree } from './three-view';
import { forgetSide } from './turn';
import { rooted } from './root';

/**
 * Forget the navigator, the builder's element, the press held, the side kept, the board images, the 3D view and AR,
 * the deck drawn at a press and the card pressed.
 */
export function reset(): void {
	resetNav();
	rooted( null );
	release();
	forgetSide();
	resetBoards();
	resetThree();
	forgetSwap();
	resetCards();
}
