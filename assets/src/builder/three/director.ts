/**
 * The 3D view's camera director: sends the camera to a place, eased where motion is allowed and at once where it is
 * reduced, takes it a step at a key's or a button's press, and gives way to the shopper's own drag.
 */
import { Vector3, type PerspectiveCamera } from 'three';
import type { OrbitControls } from 'three/addons/controls/OrbitControls.js';
import type { Place } from '../picture';
import { aim, distance } from './aim';
import type { Deck } from './scene';
import { ends, mm } from './shapes';
import { steps, type Step } from './steps';

/** How long a camera move takes where motion is allowed, in milliseconds. */
export const MOVE = 500;

/**
 * An ease in and out, from 0 to 1.
 *
 * @param t The time, from 0 to 1.
 */
export function ease( t: number ): number {
	// Stryker disable next-line EqualityOperator: both halves meet at 0.5, where each gives 0.5.
	return t < 0.5 ? 2 * t * t : 1 - ( -2 * t + 2 ) ** 2 / 2;
}

/**
 * How far a move or a trick is at a frame, from 0 to 1: none before it starts, and whole once its time is up (C-21).
 *
 * @param now      The frame's time.
 * @param start    When it started.
 * @param duration How long it takes.
 */
export function progress(
	now: number,
	start: number,
	duration: number
): number {
	return Math.max( Math.min( ( now - start ) / duration, 1 ), 0 );
}

/** A camera move under way: when it started, and where the camera and the point it turns about go from and to. */
interface Move {
	start: number;
	from: Vector3;
	to: Vector3;
	at: Vector3;
	target: Vector3;
}

export class Director {
	/** The deck's length, in millimetres, which the camera fits the canvas to. */
	length = 800;

	/** Whether the step shows the top, for the reset's place. */
	// Stryker disable next-line BooleanLiteral: the first view sets it before anything is placed.
	top = false;

	private move: Move | undefined;

	/** Where the camera was last sent. */
	// Stryker disable next-line StringLiteral: the first view's move sets it before anything reads it.
	private sentTo: Place = 'reset';

	/** Whether the shopper has moved the camera since it was last sent. */
	// Stryker disable next-line BooleanLiteral: the first view's move sets it before anything reads it.
	private touched = false;

	private readonly steps: Record< Step, () => void >;

	/**
	 * Direct a camera.
	 *
	 * @param camera     The camera.
	 * @param controls   Its controls.
	 * @param view       The canvas's window, for the time.
	 * @param reduced    Whether the shopper's device asks for reduced motion, read at each move.
	 * @param invalidate Ask for a frame.
	 */
	constructor(
		private readonly camera: PerspectiveCamera,
		private readonly controls: OrbitControls,
		private readonly view: Window,
		private readonly reduced: () => boolean,
		private readonly invalidate: () => void
	) {
		this.steps = steps( controls );
	}

	/**
	 * Where the camera goes for a place.
	 *
	 * @param place The place.
	 */
	private placed( place: Place ): { position: Vector3; target: Vector3 } {
		const { from, at, near } = aim( place, this.top );
		const along = ( this.length / 2 ) * at;
		const target = new Vector3( along, -20, 0 );
		const far = distance( this.length * near, this.camera.aspect );
		return {
			position: new Vector3( ...from )
				.normalize()
				.multiplyScalar( far )
				.add( target ),
			target,
		};
	}

	/**
	 * Send the camera to a place: eased where motion is allowed, at once where it is reduced or nothing is shown yet.
	 *
	 * @param place The place.
	 * @param now   Whether to go at once.
	 */
	go( place: Place, now = false ): void {
		this.sentTo = place;
		this.touched = false;
		const { position, target } = this.placed( place );
		if ( now || this.reduced() ) {
			this.move = undefined;
			this.camera.position.copy( position );
			this.controls.target.copy( target );
			// The controls say a camera that moved has changed, which asks for the frame.
			this.controls.update();
			return;
		}
		this.move = {
			start: this.view.performance.now(),
			from: this.camera.position.clone(),
			to: position,
			at: this.controls.target.clone(),
			target,
		};
		this.invalidate();
	}

	/**
	 * Move the camera on to this frame.
	 *
	 * @param now The frame's time.
	 * @return Whether it is still moving.
	 */
	step( now: number ): boolean {
		const move = this.move;
		if ( ! move ) {
			return false;
		}
		const t = progress( now, move.start, MOVE );
		const k = ease( t );
		this.camera.position.lerpVectors( move.from, move.to, k );
		this.controls.target.lerpVectors( move.at, move.target, k );
		this.controls.update();
		const moving = t < 1;
		if ( ! moving ) {
			this.move = undefined;
		}
		return moving;
	}

	/**
	 * Take the camera a step, as a key or a turn and zoom button does. The controls' own steps update them, and say a
	 * camera that moved has changed, which asks for the frame.
	 *
	 * @param which The step.
	 */
	nudge( which: Step ): void {
		this.yields();
		this.steps[ which ]();
	}

	/**
	 * The shopper's own move ends the camera's.
	 */
	readonly yields = (): void => {
		this.move = undefined;
		this.touched = true;
	};

	/**
	 * Fit the camera to a deck: its length, or its width where that is the more, is what the canvas holds (C-14).
	 *
	 * @param deck The deck.
	 */
	fit( deck: Deck ): void {
		const { nose, tail } = ends( deck );
		this.length = Math.max( nose - tail, mm( deck.width ) );
	}

	/**
	 * The canvas changed its shape: the camera takes it, and where a scene is drawn and the shopper has not moved the
	 * camera since it was last sent somewhere, it goes there again at once, fitted to the new shape.
	 *
	 * @param aspect The canvas's width over its height.
	 * @param shown  Whether a scene is drawn yet.
	 */
	shape( aspect: number, shown: boolean ): void {
		this.camera.aspect = aspect;
		this.camera.updateProjectionMatrix();
		if ( shown && ! this.touched && ! this.move ) {
			this.go( this.sentTo, true );
		}
	}
}
