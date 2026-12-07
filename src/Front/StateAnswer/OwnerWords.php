<?php
/**
 * `Words\OwnerWords`, kept at its 1.7.0 name.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front\StateAnswer;

use CreativeBranding\SkateboardBuilder\Words\OwnerWords as Moved;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * `Words\OwnerWords` at the name 1.7.0 gave it.
 *
 * @since 1.7.0
 *
 * @deprecated 1.8.0 Use `Words\OwnerWords` (COH-13, D-2055). It stays, each method asking the moved class, for 1.7.0's
 *             callers (`tests/Fixtures/previous-release/reaches.json`): a request that began on 1.7.0 can still reach
 *             it while the files are replaced (D-208). 1.11.0 removes it.
 */
final class OwnerWords {

	/**
	 * `Words\OwnerWords::label()`.
	 *
	 * @since 0.5.0
	 * @api 1.7.0's classes reach it (reaches.json, D-2055).
	 *
	 * @param string $label The owner's label.
	 * @param string $slot  The slot's key.
	 * @param int    $kit   The kit product's ID.
	 */
	public static function label( string $label, string $slot, int $kit ): string {
		return Moved::label( $label, $slot, $kit );
	}

	/**
	 * `Words\OwnerWords::preset()`.
	 *
	 * @since 1.7.0
	 * @api 1.7.0's classes reach it (reaches.json, D-2055).
	 *
	 * @param string $name     The owner's name for it.
	 * @param int    $position Where the preset stands among the kit's, from 0.
	 * @param int    $kit      The kit product's ID.
	 */
	public static function preset( string $name, int $position, int $kit ): string {
		return Moved::preset( $name, $position, $kit );
	}

	/**
	 * `Words\OwnerWords::text()`.
	 *
	 * @since 1.7.0
	 * @api 1.7.0's classes reach it (reaches.json, D-2055).
	 *
	 * @param string $text  The owner's words.
	 * @param string $field Which text it is.
	 * @param int    $kit   The kit product's ID.
	 * @param string $of    The slot's key or the preset's position, for a text that belongs to one.
	 */
	public static function text( string $text, string $field, int $kit, string $of = '' ): string {
		return Moved::text( $text, $field, $kit, $of );
	}
}
