<?php
/**
 * What a kit's shelf searches with.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Kit;

use function array_column;

/**
 * What ranks a step's search, Creative Search where it is active the default. `KitLayout::SEARCHES` kept their
 * values for 1.6.0's callers until 1.8.0 (the 1.6.0 audit's S1-12, D-1632, D-1956).
 *
 * @since 1.7.0
 */
enum ShelfSearch: string {

	/**
	 * Creative Search where it is active, the builder's own otherwise: the default.
	 *
	 * @since 1.7.0
	 */
	case CreativeSearch = 'creative_search';

	/**
	 * The builder's own always.
	 *
	 * @since 1.7.0
	 */
	case Own = 'own';

	/**
	 * Each case's value, in order, the default first: a settings document's field and the route's schema list them.
	 *
	 * @since 1.7.0
	 *
	 * @return non-empty-list<string>
	 */
	public static function values(): array {
		return array_column( self::cases(), 'value' );
	}
}
