/**
 * The editor's keys (spec: The editor (A2)): the arrows move the graphic, plus and minus scale it, and [ and ] turn it
 * 1°; with Shift the arrows move it eight times as far and [ and ] turn it 15° (#377, D-3821). In the store's own
 * bundle, beside the store's actions, so a key the editor takes is held from the page at once, before the editor's
 * chunk is in; the chunk reads its types alone (F2-18).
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
	'left15',
	'right15',
] as const;

/** What a control or a key asks of the graphic. */
export type Move = ( typeof MOVES )[ number ];

/** A move that turns the graphic. */
export type Turn = Exclude<
	Move,
	'up' | 'down' | 'left' | 'right' | 'larger' | 'smaller'
>;

/** Each key the editor takes, and its move: read by the tests too, which check every one (F2-21). */
export const KEYS: Readonly< Partial< Record< string, Move > > > = {
	ArrowUp: 'up',
	ArrowDown: 'down',
	ArrowLeft: 'left',
	ArrowRight: 'right',
	'+': 'larger',
	'=': 'larger',
	'-': 'smaller',
	'[': 'left1',
	']': 'right1',
	// Shift with [ and ] types { and } on most keyboards.
	'{': 'left15',
	'}': 'right15',
};

/**
 * The move a key asks for, or null for a key the editor leaves to the page. Shift's further moves are the chunk's
 * (`place.ts`' `moved()`, #377).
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
