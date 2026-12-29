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
import { forgetUndo } from './press-undo';
import { forgetFold } from './press-fold';
import { forgetEstimate } from './held-room';
import { forgetAdding } from './cart-actions';
import { forgetTyping } from './form-actions';
import { forgetSwapped } from './say';
import { stopPlaying } from './motion';
import { landCount } from './count';
import { dropOutlines } from './board-moments';
import { forgetRow } from './chips';
import { forgetEarly } from './early-press';
import { forgetListeners } from './builder-callbacks';
import { forgetAr } from './ar-view';
import { forgetFitting } from './phone-actions';
import { forgetChunk } from './graphic-actions';
import { forgetSizing } from './sizing';

/**
 * Forget the navigator, the builder's element, the press held, the side kept, the board images, the 3D view and AR,
 * the deck drawn at a press and the card pressed; and each module's own (TEST-3, D-2023): a press's undo, a width
 * folded, an add on its way, a search waiting, a swap's control, the moments and the crossing, a count, the calm
 * outlines, a row of chips waiting, the press noted early and the listeners init put on the builder and its page, AR's
 * opening and the view the 3D view last drew, the phone bar's fit waiting for its frame, the editor's chunk (FRT-609)
 * and the sizing chart opened as a modal (RR-J-7).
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
	forgetUndo();
	forgetFold();
	forgetEstimate();
	forgetAdding();
	forgetTyping();
	forgetSwapped();
	stopPlaying();
	landCount();
	dropOutlines();
	forgetRow();
	forgetEarly();
	forgetListeners();
	forgetAr();
	forgetFitting();
	forgetChunk();
	forgetSizing();
}
