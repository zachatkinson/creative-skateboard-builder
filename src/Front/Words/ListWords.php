<?php
/**
 * `Words\ListWords`, kept at its 1.7.0 name.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front\Words;

use CreativeBranding\SkateboardBuilder\Words\ListWords as Moved;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * `Words\ListWords` at the name 1.7.0 gave it.
 *
 * @since 1.7.0
 *
 * @deprecated 1.8.0 Use `Words\ListWords` (SPEC-12, D-2001). It stays, each method asking the moved class,
 *             for 1.7.0's callers (`tests/Fixtures/previous-release/reaches.json`): a request that began on
 *             1.7.0 can still reach it while the files are replaced (D-208). 1.11.0 removes it.
 */
final class ListWords {

	/**
	 * `Words\ListWords::either()`.
	 *
	 * @since 1.0.0
	 * @api 1.7.0's classes reach it (reaches.json, D-2001).
	 *
	 * @param list<string> $values The values, in order.
	 */
	public static function either( array $values ): string {
		return Moved::either( $values );
	}

	/**
	 * `Words\ListWords::joined()`.
	 *
	 * @since 1.3.0
	 * @api 1.7.0's classes reach it (reaches.json, D-2001).
	 *
	 * @param list<string> $items The items, in order.
	 */
	public static function joined( array $items ): string {
		return Moved::joined( $items );
	}

	/**
	 * `Words\ListWords::sentences()`.
	 *
	 * @since 1.7.0
	 * @api 1.7.0's classes reach it (reaches.json, D-2001).
	 *
	 * @param string $first  The first sentence, translated.
	 * @param string $second The sentence after it, translated.
	 */
	public static function sentences( string $first, string $second ): string {
		return Moved::sentences( $first, $second );
	}

	/**
	 * `Words\ListWords::sentencesOf()`.
	 *
	 * @since 1.7.0
	 * @api 1.7.0's classes reach it (reaches.json, D-2001).
	 *
	 * @param list<string> $sentences The sentences, translated, in order.
	 */
	public static function sentencesOf( array $sentences ): string {
		return Moved::sentencesOf( $sentences );
	}
}
