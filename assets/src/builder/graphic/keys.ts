/**
 * The editor's keys (spec: The editor (A2)): the arrows move the graphic, plus and minus scale it, and [ and ] turn it
 * 1°. In the store's own bundle, so a key the editor takes is held from the page at once, before its chunk is in.
 */

/** What a control or a key asks of the graphic. */
export type Move =
	| 'up'
	| 'down'
	| 'left'
	| 'right'
	| 'larger'
	| 'smaller'
	| 'left90'
	| 'right90'
	| 'left1'
	| 'right1';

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
	const moves: readonly string[] = [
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
	];
	return moves.includes( String( asked ) ) ? ( asked as Move ) : null;
}
