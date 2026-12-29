/**
 * Places and turns the board in the room for one WebXR session: at the floor's last hit, held there by an anchor where
 * the device offers one, and turned by Turn left and Turn right or by a drag across the overlay (D-906, D-907).
 */
import { Matrix4 } from 'three';
import type { Room } from './room';

/** The anchor's pose read each XR frame, into one matrix kept for it: the frame loop makes nothing (ROT-F-605). */
const HELD = new Matrix4();

/** How far a drag turns the board for each CSS pixel across: a swipe over a phone's width turns it about a half turn. */
export const DRAG = Math.PI / 360;

/** How far, in CSS pixels, a press moves before it is a drag and no longer a tap. */
export const SLOP = 10;

/** The board in one session's room. */
export class Held {
	/** The last hit on the floor, where a tap places the board; none while the floor isn't found or seen. */
	private hit: XRHitTestResult | null = null;

	private anchor: XRAnchor | null = null;

	/** The latest placement, so an anchor that arrives after a later one, or after the end, is given back. */
	private placing: object = {};

	/** Whether the session has ended. */
	private over = false;

	/** The press a drag is measured from, and whether it has passed the slop. */
	private drag: { from: number; over: boolean } | null = null;

	/** Whether the last press turned the board, so its tap places nothing. */
	private dragged = false;

	/**
	 * Hold the board for a session.
	 *
	 * @param session The session.
	 * @param room    Its room.
	 */
	constructor(
		readonly session: XRSession,
		private readonly room: Room
	) {}

	/**
	 * Whether the session is seen: while it is not, as under the system's own dialog, no hit is read and the controls
	 * do nothing (D-906).
	 */
	get seen(): boolean {
		return 'visible' === this.session.visibilityState;
	}

	/**
	 * Put the board where the last hit was, and hold it there by an anchor where the device offers one: a tap on the
	 * floor. True where it was put; a tap that ends a drag puts it nowhere.
	 */
	place(): boolean {
		const { hit, room } = this;
		if ( ! this.seen || ! hit ) {
			return false;
		}
		if ( this.dragged ) {
			this.dragged = false;
			return false;
		}
		room.holder.position.setFromMatrixPosition( room.reticle.matrix );
		room.holder.visible = true;
		this.anchor?.delete();
		this.anchor = null;
		const placing = {};
		this.placing = placing;
		hit.createAnchor?.().then(
			( anchor ) => {
				if ( this.over || placing !== this.placing ) {
					anchor.delete();
					return;
				}
				this.anchor = anchor;
			},
			() => {
				// Refused: the board stays where it was put.
			}
		);
		return true;
	}

	/**
	 * Turn the board about its upright.
	 *
	 * @param by How far, in radians.
	 */
	turn( by: number ): void {
		if ( this.seen ) {
			this.room.holder.rotation.y += by;
		}
	}

	/**
	 * A press on the overlay: a drag may start from it.
	 *
	 * @param x Where it went down, across.
	 */
	press( x: number ): void {
		if ( this.seen ) {
			this.drag = { from: x, over: false };
			this.dragged = false;
		}
	}

	/**
	 * The press moved: past the slop, it is a drag, which turns the board and places nothing.
	 *
	 * @param x Where it is, across.
	 */
	move( x: number ): void {
		const drag = this.seen ? this.drag : null;
		if ( ! drag ) {
			return;
		}
		const by = x - drag.from;
		if ( ! drag.over && Math.abs( by ) < SLOP ) {
			return;
		}
		drag.over = true;
		drag.from = x;
		this.dragged = true;
		this.turn( -by * DRAG );
	}

	/** The press came up or was cancelled. */
	lift(): void {
		this.drag = null;
	}

	/**
	 * Read a frame: where the floor is hit, while the session is seen, and where the anchor holds the board.
	 *
	 * @param frame  The frame.
	 * @param floor  The renderer's reference space, if it has one yet.
	 * @param source The session's hit test.
	 */
	read(
		frame: XRFrame,
		floor: XRReferenceSpace | null,
		source: XRHitTestSource
	): void {
		const { reticle, holder } = this.room;
		const hit =
			floor && this.seen ? frame.getHitTestResults( source )[ 0 ] : null;
		const pose = floor && hit?.getPose( floor );
		this.hit = pose ? ( hit as XRHitTestResult ) : null;
		reticle.visible = !! pose;
		if ( pose ) {
			reticle.matrix.fromArray( pose.transform.matrix );
		}
		const held =
			floor && this.anchor
				? frame.getPose( this.anchor.anchorSpace, floor )
				: null;
		if ( held ) {
			holder.position.setFromMatrixPosition(
				HELD.fromArray( held.transform.matrix )
			);
		}
	}

	/** The session ended: its anchor is given back, and one still to come with it. */
	end(): void {
		this.over = true;
		this.anchor?.delete();
	}
}
