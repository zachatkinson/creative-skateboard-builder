/**
 * The admin kit's 24 pixel outline icon: the frame its icons share, drawn once. WordPress's icons are a package the kit
 * imports none of for three (D-1000, D-1063): Edit's pencil and the two arrows of a move are drawn here, each with its
 * own paths (the 1.12.0 release audit's DRY finding 17, D-3730).
 */
import { createElement } from '@wordpress/element';

/** One thing drawn in an icon's frame, as `createElement` makes it. */
type Drawn = ReturnType< typeof createElement >;

/**
 * An icon in the shared frame: 24 by 24, an outline in the text's colour, hidden from a screen reader and not focusable.
 *
 * @param paths The paths of the icon.
 * @param extra What else the icon's svg carries, such as the name of the icon.
 */
export function icon(
	paths: Drawn[],
	extra: Record< string, string > = {}
): Drawn {
	return createElement(
		'svg',
		{
			xmlns: 'http://www.w3.org/2000/svg',
			viewBox: '0 0 24 24',
			width: 24,
			height: 24,
			fill: 'none',
			stroke: 'currentColor',
			strokeWidth: '1.5',
			'aria-hidden': true,
			focusable: false,
			...extra,
		},
		...paths
	);
}
