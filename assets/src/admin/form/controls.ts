/**
 * The controls a field reached from a link may land on, in the order the page holds them: what can take focus and
 * type or press. The Build tab's links (build-link.ts), the kit's reach into a part (reach.ts) and the part's panel
 * (part-link.ts, which puts its groups' openers first) read this one list (the front-end whole read's F4-5, D-3937).
 */
export const CONTROLS =
	'input:not([type="hidden"]), select, textarea, button:not(:disabled)';
