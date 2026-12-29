/**
 * The picture's renderers behind one interface (SPEC: The picture, "Ready for 3D"). The 2D board is drawn by the
 * server's template and re-rendered by the store, so its renderer has nothing to do; the 3D view, loaded on the press
 * of "View in 3D", draws the same view's scene. The store holds one renderer at a time, and goes back to the board's
 * when the 3D view closes or fails. The interface's inputs are here too: the places the camera goes to, its nudges and
 * the board's tricks, and `scened()`, the store's reader of a view's scene (F3-16, D-3943).
 */
import type { Object3D } from 'three';
import type { Shown } from './shape';
import type { Scene } from './three/scene';

/**
 * Where the camera can be sent: the step's side, the top, the underside, level with the deck's edge (1.4.0, #171), or
 * close to the deck's graphic.
 */
export type Place = 'reset' | 'top' | 'under' | 'side' | 'graphic';

/**
 * The name of what the 3D view's opening throws where its renderer was made but the stage was not: an error, which the
 * next press may not meet, not a browser that cannot draw WebGL 2 (ROT-F-603).
 */
// Stryker disable next-line StringLiteral: equivalent, as the name is only ever compared with itself, and three throws none empty.
export const UNSTAGED = 'CbuildUnstaged';

/** The places, as the server's buttons name them. */
export const PLACES: readonly Place[] = [
	'reset',
	'top',
	'under',
	'side',
	'graphic',
];

/**
 * The camera's steps from the turn and zoom buttons, as the canvas's arrow keys and + and − make them (F49, D-589), and
 * the pan buttons' moves, where the kit offers pan (D-2011): as the server's buttons name them, the one list each type
 * of a step is read from (the 1.11.0 release audit's D-12, D-3542).
 */
export const NUDGES = [
	'left',
	'right',
	'in',
	'out',
	'pan-left',
	'pan-right',
	'pan-up',
	'pan-down',
] as const;

/** A step of the camera from the turn and zoom buttons, or a pan button's move. */
export type Nudge = ( typeof NUDGES )[ number ];

/** The tricks, as the server's buttons name them, in their order (1.4.0, #139). */
export const TRICKS = [
	'ollie',
	'kickflip',
	'heelflip',
	'pop-shove-it',
	'360-flip',
] as const;

export type TrickName = ( typeof TRICKS )[ number ];

/**
 * A trick, as the tricks are given to `play()`: how long it lasts, in milliseconds, and the board's pose at each
 * moment of it, from 0 to 1. The pose moves the board's group from its rest, and the renderer puts it back when the
 * trick ends.
 */
export interface Trick {
	duration: number;
	pose: ( board: Object3D, progress: number ) => void;
}

/** A renderer of the picture. */
export interface Renderer {
	/** Draw a view's scene, on its step's side: the top, or the underside. */
	show: ( scene: Scene | null | undefined, top: boolean ) => void;
	/** Send the camera somewhere. */
	look: ( place: Place ) => void;
	/** Move the camera a step, as a key does. */
	nudge: ( step: Nudge ) => void;
	/** Play a trick once any before it has ended: false where motion is reduced, or nothing plays. */
	play: ( trick: Trick ) => Promise< boolean >;
	/** Give everything back. */
	close: () => void;
}

/** The 2D board's renderer: the template draws it, so nothing here draws, moves or plays. */
export const flat: Renderer = {
	show: () => undefined,
	look: () => undefined,
	nudge: () => undefined,
	play: () => Promise.resolve( false ),
	close: () => undefined,
};

/**
 * Whether a button names one of the places.
 *
 * @param value The button's value.
 */
export function placeOf( value: string | undefined ): Place | null {
	return PLACES.find( ( one ) => one === value ) ?? null;
}

/**
 * Whether a button names one of the camera's steps.
 *
 * @param value The button's value.
 */
export function nudgeOf( value: string | undefined ): Nudge | null {
	return NUDGES.find( ( one ) => one === value ) ?? null;
}

/**
 * Whether a button names one of the tricks.
 *
 * @param value The button's value.
 */
export function trickOf( value: string | undefined ): TrickName | null {
	return TRICKS.find( ( one ) => one === value ) ?? null;
}

/**
 * The scene the server measured for a view, where the kit offers 3D and a deck is picked: the store's and AR's one
 * reader of `view.scene`, kept for the nine places that ask it (the graphic editor reads its deck's alone).
 *
 * @param view The view.
 */
export function scened( view: Shown ): Scene | null {
	return view.scene ?? null;
}
