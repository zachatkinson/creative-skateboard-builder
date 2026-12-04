<?php
/**
 * The orders a step's shelf can be sorted in.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Look;

/**
 * The orders a step's Sort offers, the first the default: the shop's Recommended order, then by price either way,
 * then the newest first. `ShelfAsk::SORTS` kept their values for 1.6.0's callers until 1.8.0 (the 1.6.0 audit's S1-12, D-1632, D-1956).
 *
 * @since 1.7.0
 */
enum ShelfSort: string {

	/**
	 * The shop's Recommended order, the default.
	 *
	 * @since 1.7.0
	 */
	case Recommended = 'recommended';

	/**
	 * By price, the lowest first.
	 *
	 * @since 1.7.0
	 */
	case PriceUp = 'price-asc';

	/**
	 * By price, the highest first.
	 *
	 * @since 1.7.0
	 */
	case PriceDown = 'price-desc';

	/**
	 * The newest first.
	 *
	 * @since 1.7.0
	 */
	case Newest = 'newest';

	/**
	 * Each case's value, in order, the default first: a settings document's field and the route's schema list them.
	 *
	 * @since 1.7.0
	 *
	 * @return non-empty-list<string>
	 */
	public static function values(): array {
		return array( self::Recommended->value, self::PriceUp->value, self::PriceDown->value, self::Newest->value );
	}
}
