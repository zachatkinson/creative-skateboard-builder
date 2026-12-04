<?php
/**
 * Whether the shop keeps a part out of the builder.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Kit;

/**
 * A part's Offer in the builder box, unticked, keeps it out; a variable product's keeps out each of its variations
 * (D-633). It was `Support\NotOffered`'s until 1.7.0, beside the product's reading (the 1.6.0 audit's S2-18, D-1631).
 *
 * @since 1.7.0
 */
final class KeptOut {

	/**
	 * The box's stored value that keeps a part out.
	 *
	 * @since 1.7.0
	 */
	public const string MARK = 'yes';

	/**
	 * Whether a box, as stored, keeps its part out.
	 *
	 * @since 1.7.0
	 *
	 * @param mixed $stored What the box stores.
	 */
	public static function marked( mixed $stored ): bool {
		return self::MARK === $stored;
	}

	/**
	 * Whether the part is kept out: by its own box, or by its product's where it is a variation.
	 *
	 * @since 1.7.0
	 *
	 * @param bool $own     Whether its own box keeps it out.
	 * @param bool $product Whether its variable product's box does; false for a product.
	 */
	public static function of( bool $own, bool $product ): bool {
		return $own || $product;
	}
}
