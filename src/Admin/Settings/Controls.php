<?php
/**
 * The IDs and names of the Settings tab's controls on the page with no script.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The templates draw their controls with these IDs and names, and the admin kit's fields write back to them and its
 * summary links to them, so a renamed control moves in both (S6-6, D-1175; the 1.6.0 cohesion review's §4, D-1181).
 *
 * @since 1.7.0 From 1.7.0's first split, `Settings\Ids` with `Terms::id()` and `Terms::name()`.
 */
final class Controls {

	/**
	 * The attribute mapping's lines, as the page sends them (the cohesion review's C-44).
	 *
	 * @since 1.7.0
	 */
	public const string MAPPING = 'cbuild_mapping';

	/**
	 * Which source wins, as the page sends it.
	 *
	 * @since 1.7.0
	 */
	public const string ORDER = 'cbuild_order';

	/**
	 * The terms, as the page sends them.
	 *
	 * @since 1.7.0
	 */
	public const string TERMS = 'cbuild_terms';


	/**
	 * A line of the attribute mapping, by its number from 1: its fields' IDs add `-attribute`, `-spec` or `-unit`.
	 *
	 * @since 1.7.0
	 *
	 * @param int $number The line's number.
	 */
	public static function mapping( int $number ): string {
		return 'cbuild-mapping-' . $number;
	}

	/**
	 * A place in which source wins, from 0.
	 *
	 * @since 1.7.0
	 *
	 * @param int $place The place.
	 */
	public static function order( int $place ): string {
		return 'cbuild-order-' . $place;
	}

	/**
	 * A term's control's ID.
	 *
	 * @since 1.7.0
	 *
	 * @param string $name The term.
	 */
	public static function term( string $name ): string {
		return 'cbuild-terms-' . $name;
	}

	/**
	 * A term's field name as the page sends it.
	 *
	 * @since 1.7.0
	 *
	 * @param string $name The term.
	 */
	public static function termName( string $name ): string {
		return self::TERMS . '[' . $name . ']';
	}
}
