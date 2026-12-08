<?php
/**
 * An attribute's taxonomy, as the shop names it.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Spec;

use function str_starts_with;
use function strlen;
use function substr;

/**
 * A global product attribute's taxonomy is its name after `pa_`. The prefix was written where a part's attributes are
 * read, labelled, listed and saved, and the rule that a brand's or an attribute's term is in each part's row by the
 * term hook and the kits apart (the 1.9.0 release audit's COH-B-8, D-2347).
 *
 * @since 1.9.0
 */
final class AttributeTaxonomy {

	/**
	 * What an attribute's taxonomy starts with.
	 *
	 * @since 1.9.0
	 */
	public const string PREFIX = 'pa_';

	/**
	 * Whether a taxonomy is an attribute's.
	 *
	 * @since 1.9.0
	 *
	 * @param string $taxonomy The taxonomy.
	 */
	public static function is( string $taxonomy ): bool {
		return str_starts_with( $taxonomy, self::PREFIX );
	}

	/**
	 * The attribute's name, or '' where the taxonomy is not an attribute's.
	 *
	 * @since 1.9.0
	 *
	 * @param string $taxonomy The taxonomy.
	 */
	public static function name( string $taxonomy ): string {
		return self::is( $taxonomy ) ? substr( $taxonomy, strlen( self::PREFIX ) ) : '';
	}

	/**
	 * Whether a taxonomy's terms are in each part's row: the brand's slug and an attribute's values are, so a term of
	 * theirs that moves ages the rows; no other taxonomy's does (PERF-2, D-1772).
	 *
	 * @since 1.9.0
	 *
	 * @param string $taxonomy The taxonomy.
	 * @param string $brand    The brands' taxonomy, as the shop names it.
	 */
	public static function inRows( string $taxonomy, string $brand ): bool {
		return $brand === $taxonomy || self::is( $taxonomy );
	}
}
