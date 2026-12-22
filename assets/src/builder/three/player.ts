/**
 * The 3D view's trick player (1.4.0, #139): plays each trick once any before it has landed, holds the camera still
 * while one plays, and lands it at rest at once where the canvas is out of sight (D-602).
 */
import type { Group } from 'three';
import type { OrbitControls } from 'three/addons/controls/OrbitControls.js';
import type { Place, Trick } from '../picture';
import { progress } from './director';
import type { Staging } from './needs';

/** How long a trick asked out of sight waits for the canvas to come into view before it lands unplayed, in ms (D-602). */
export const SHOWN = 1500;

/** What the player asks of the stage. */
export interface Played extends Staging {
	/** Whether the shopper's device asks for reduced motion. */
	reduced: () => boolean;
	/** Whether the canvas is on the screen. */
	visible: () => boolean;
	/** Wait to draw until the canvas shows, and bring it into view. */
	bring: () => void;
	/** Send the camera to a place. */
	go: ( place: Place ) => void;
}

/** A trick under way: when it started, or null until the canvas shows, and what to tell once it lands. */
interface Playing {
	start: number | null;
	trick: Trick;
	done: ( played: boolean ) => void;
}

export class Player {
	// A trick asked while the canvas is out of sight starts on the first frame drawn once it shows: `start` is null till
	// then, and `given` lands it where the canvas never shows (D-602).
	private trick: Playing | undefined;

	private given = 0;

	private queue: Promise< unknown > = Promise.resolve();

	/** A camera button pressed while a trick plays, which goes once the board lands. */
	private held: Place | undefined;

	/**
	 * Play tricks on a board.
	 *
	 * @param board    The board's group, which a trick moves.
	 * @param controls The camera's controls, held while a trick plays.
	 * @param view     The canvas's window, for its timers and the time.
	 * @param stage    What the player asks of the stage.
	 */
	constructor(
		private readonly board: Group,
		private readonly controls: OrbitControls,
		private readonly view: Window,
		private readonly stage: Played
	) {}

	/** Whether a trick plays. */
	get playing(): boolean {
		return undefined !== this.trick;
	}

	/**
	 * Play a trick once any before it has landed: false where the stage has closed or motion is reduced.
	 *
	 * @param played The trick.
	 */
	play( played: Trick ): Promise< boolean > {
		const { stage } = this;
		if ( stage.closed() || stage.reduced() ) {
			return Promise.resolve( false );
		}
		const next = this.queue.then(
			() =>
				new Promise< boolean >( ( done ) => {
					if ( stage.closed() || stage.reduced() ) {
						done( false );
						return;
					}
					this.start( played, done );
				} )
		);
		this.queue = next;
		return next;
	}

	/**
	 * Start a trick: at once, or, out of sight, as a phone's buttons can leave it, once the canvas is brought into view.
	 *
	 * @param played The trick.
	 * @param done   What to tell once it lands.
	 */
	private start( played: Trick, done: ( played: boolean ) => void ): void {
		// The shopper's drag waits for the board to land, as a camera button does.
		this.controls.enabled = false;
		if ( ! this.stage.visible() ) {
			this.trick = { start: null, trick: played, done };
			this.given = this.view.setTimeout( this.land, SHOWN );
			this.stage.bring();
			return;
		}
		this.trick = {
			start: this.view.performance.now(),
			trick: played,
			done,
		};
		this.stage.invalidate();
	}

	/**
	 * Move the board on to this frame.
	 *
	 * @param now The frame's time.
	 * @return Whether a trick is still playing.
	 */
	step( now: number ): boolean {
		const trick = this.trick;
		if ( ! trick ) {
			return false;
		}
		if ( null === trick.start ) {
			trick.start = now;
			this.view.clearTimeout( this.given );
		}
		const t = progress( now, trick.start, trick.trick.duration );
		trick.trick.pose( this.board, t );
		const playing = t < 1;
		if ( ! playing ) {
			this.land();
		}
		return playing;
	}

	/**
	 * Put the board back at rest.
	 */
	rest(): void {
		this.board.position.set( 0, 0, 0 );
		this.board.rotation.set( 0, 0, 0 );
	}

	/**
	 * End the trick that is playing, if one is: the board at rest, the camera free again, and sent where a button
	 * pressed meanwhile asked.
	 */
	readonly land = (): void => {
		// Stryker disable next-line ConditionalExpression,BlockStatement: each caller lands a trick it has, and its timer, the one other way, is taken away as it starts or closes.
		if ( ! this.trick ) {
			return;
		}
		this.rest();
		// Its timer is spent: a trick lands with it set only by that timer, since every other way starts it first.
		const { done } = this.trick;
		this.trick = undefined;
		this.controls.enabled = true;
		done( true );
		const place = this.held;
		this.held = undefined;
		if ( place ) {
			this.stage.go( place );
		}
	};

	/**
	 * The canvas left the screen, or the tab hid: a trick under way lands at rest at once.
	 *
	 * @return Whether one landed, so its board at rest waits to be drawn once the canvas shows.
	 */
	lostSight(): boolean {
		if ( this.trick && null !== this.trick.start ) {
			this.land();
			return true;
		}
		return false;
	}

	/**
	 * Hold a camera button's place until the trick that plays has landed.
	 *
	 * @param place The place.
	 * @return Whether it is held: false where no trick plays.
	 */
	wait( place: Place ): boolean {
		if ( ! this.trick ) {
			return false;
		}
		this.held = place;
		return true;
	}

	/**
	 * Stop: the trick that plays, if any, is told it did not land, and its timer is taken away.
	 */
	close(): void {
		this.view.clearTimeout( this.given );
		this.trick?.done( false );
		this.trick = undefined;
	}
}
