/**
 * The editor's keys (spec: The editor (A2)): the arrows move the graphic, plus and minus scale it, and [ and ] turn it
 * 1°. In the store's own bundle, so a key the editor takes is held from the page at once, before its chunk is in.
 */

/**
 * Every move a control or a key asks of the graphic, by the name a control's `data-move` gives it (graphic.php), said
 * once: the type, the controls' names and the turns are made from it (COH-C-2, D-2354).
 */
export const MOVES = [
	'up',
	'down',
	'left',
	'right',
	'larger',
	'smaller',
	'left90',
	'right90',
	'left1',
	'right1',
] as const;

/** What a control or a key asks of the graphic. */
export type Move = ( typeof MOVES )[ number ];

/** A move that turns the graphic. */
export type Turn = Exclude<
	Move,
	'up' | 'down' | 'left' | 'right' | 'larger' | 'smaller'
>;

/** How far each turn turns the graphic, in degrees: below 0 to the left. */
export const TURNS: Readonly< Record< Turn, number > > = {
	left90: -90,
	right90: 90,
	left1: -1,
	right1: 1,
};

const KEYS: Readonly< Partial< Record< string, Move > > > = {
	ArrowUp: 'up',
	ArrowDown: 'down',
	ArrowLeft: 'left',
	ArrowRight: 'right',
	'+': 'larger',
	'=': 'larger',
	'-': 'smaller',
	'[': 'left1',
	']': 'right1',
};

/**
 * The move a key asks for, or null for a key the editor leaves to the page.
 *
 * @param key The key's value, as `KeyboardEvent.key` gives it.
 */
export function keyed( key: string ): Move | null {
	return ( Object.hasOwn( KEYS, key ) && KEYS[ key ] ) || null;
}

/**
 * The move a control names in its `data-move`, or null for none the editor knows.
 *
 * @param asked What the control names.
 */
export function named( asked: string | undefined ): Move | null {
	return MOVES.find( ( move ) => move === asked ) ?? null;
}
