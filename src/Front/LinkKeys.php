<?php
/**
 * The build link's own keys.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The keys the build link keeps beside the slots' (D-142), each named once: `BuildLink` reads and writes them, and the
 * step's views name their form fields by them (the 1.9.0 release audit's COH-B3-9, D-2344). A class of its own, as
 * `BuildLink` and the views shipped in 1.8.0 (D-1612).
 *
 * @since 1.9.0
 */
final class LinkKeys {

	/** The step a form was sent from. @since 1.9.0 */
	public const string ON = '_on';

	/** The picks before a change. @since 1.9.0 */
	public const string WAS = '_was';

	/** The step's brand filter. @since 1.9.0 */
	public const string BRAND = '_brand';

	/** The step's size filter. @since 1.9.0 */
	public const string SIZE = '_size';

	/** How many looks the step shows. @since 1.9.0 */
	public const string SHOWN = '_shown';

	/** The saved build a build replaces. @since 1.9.0 */
	public const string REPLACE = '_replace';

	/** The saved build opened. @since 1.9.0 */
	public const string SAVED = '_saved';

	/** The shelf's width. @since 1.9.0 */
	public const string WIDTH = '_width';

	/** The shelf's search. @since 1.9.0 */
	public const string QUERY = '_q';

	/** The shelf's order. @since 1.9.0 */
	public const string SORT = '_sort';

	/** The shelf's chips. @since 1.9.0 */
	public const string CHIPS = '_chips';

	/** The guided start's answers. @since 1.9.0 */
	public const string GUIDE = '_guide';

	/** The picks an undo brings back. @since 1.9.0 */
	public const string UNDO = '_undo';

	/**
	 * A key as a form field's name.
	 *
	 * @since 1.9.0
	 *
	 * @param string $key One of the keys.
	 */
	public static function field( string $key ): string {
		return BuildLink::PARAM . '[' . $key . ']';
	}
}
