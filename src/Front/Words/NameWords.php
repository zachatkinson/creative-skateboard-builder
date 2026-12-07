<?php
/**
 * `Words\NameWords`, kept at its 1.7.0 name.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front\Words;

use CreativeBranding\SkateboardBuilder\Words\NameWords as Moved;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * `Words\NameWords` at the name 1.7.0 gave it.
 *
 * @since 1.7.0
 *
 * @deprecated 1.8.0 Use `Words\NameWords` (SPEC-12, D-2001). It stays, each method asking the moved class,
 *             for 1.7.0's callers (`tests/Fixtures/previous-release/reaches.json`): a request that began on
 *             1.7.0 can still reach it while the files are replaced (D-208). 1.11.0 removes it.
 */
final class NameWords {

	/**
	 * `Words\NameWords::boxed()`.
	 *
	 * @since 0.6.0
	 * @api 1.7.0's classes reach it (reaches.json, D-2001).
	 *
	 * @param string $label The slot's label.
	 * @param string $brand The brand's name, or empty.
	 * @param string $size  The part's size as a person reads it, or empty.
	 */
	public static function boxed( string $label, string $brand, string $size ): string {
		return Moved::boxed( $label, $brand, $size );
	}

	/**
	 * `Words\NameWords::branded()`.
	 *
	 * @since 0.7.0
	 * @api 1.7.0's classes reach it (reaches.json, D-2001).
	 *
	 * @param string $brand The brand's name, or empty.
	 * @param string $size  The part's size as a person reads it, or empty.
	 */
	public static function branded( string $brand, string $size ): string {
		return Moved::branded( $brand, $size );
	}

	/**
	 * `Words\NameWords::complete()`.
	 *
	 * @since 0.7.0
	 * @api 1.7.0's classes reach it (reaches.json, D-2001).
	 *
	 * @param string       $width The deck's width as a person reads it, or empty.
	 * @param list<string> $parts The parts a complete is known by, each as branded() names it.
	 */
	public static function complete( string $width, array $parts ): string {
		return Moved::complete( $width, $parts );
	}

	/**
	 * `Words\NameWords::built()`.
	 *
	 * @since 0.6.0
	 * @api 1.7.0's classes reach it (reaches.json, D-2001).
	 *
	 * @param list<array{0: string, 1: string}> $parts Each part's slot label and name, in step order.
	 */
	public static function built( array $parts ): string {
		return Moved::built( $parts );
	}

	/**
	 * `Words\NameWords::inSentence()`.
	 *
	 * @since 0.6.0
	 * @api 1.7.0's classes reach it (reaches.json, D-2001).
	 *
	 * @param string $label The slot's label, as the shop wrote it.
	 */
	public static function inSentence( string $label ): string {
		return Moved::inSentence( $label );
	}
}
