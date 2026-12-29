<?php
/**
 * What a part does to the total, as words (S3-8, D-1145).
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Words;

use CreativeBranding\SkateboardBuilder\Domain\Pricing\PriceChange;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What a part does to the total, as words.
 *
 * @since 1.8.0 Replaces `Front\Words\PriceWords`, its 1.7.0 name, an alias of this class from 1.10.0 until 1.12.0, when the alias was removed (D-2001, D-2581, D-3686).
 */
final class PriceWords {

	/**
	 * What taking a part does to the total, as its card says it (spec: A step, P4): "+$12.00", "−$5.00", "Same price"
	 * for a part that costs no more and no less, and "Included" for the part the total counts already.
	 *
	 * @since 0.6.0
	 *
	 * @param string $kind   Which: `more`, `less`, `free` or `included`. Anything else has no words.
	 * @param string $amount How much, without a sign, as the shop writes money.
	 */
	public static function delta( string $kind, string $amount ): string {
		switch ( $kind ) {
			case PriceChange::More->value:
				/* translators: %s: an amount of money, such as $12.00. The plus sign says it is added to the total. */
				return sprintf( _x( '+%s', 'added to the total', 'creative-skateboard-builder' ), $amount );
			case PriceChange::Less->value:
				/* translators: %s: an amount of money, such as $5.00. The minus sign says it comes off the total. */
				return sprintf( _x( '−%s', 'taken off the total', 'creative-skateboard-builder' ), $amount );
			case PriceChange::Free->value:
				// Cowork's review, should-fix 8: "Free" read as no charge (P4, as Zach changed it).
				return _x( 'Same price', 'a part that costs the same as the one picked', 'creative-skateboard-builder' );
			case PriceChange::Included->value:
				return _x( 'Included', 'a part the total counts already', 'creative-skateboard-builder' );
			default:
				return '';
		}
	}

	/**
	 * The change a card's part makes to the total, against the step's pick, said under its full price (D-249):
	 * "+$12.00 over your pick", "Same price", "$8.00 less", or "Included" for the pick itself.
	 *
	 * @since 1.0.0
	 *
	 * @param string $kind   `more`, `less`, `free` or `included`; any other kind says nothing.
	 * @param string $amount The change as an amount of money, without a sign.
	 */
	public static function change( string $kind, string $amount ): string {
		switch ( $kind ) {
			case PriceChange::More->value:
				/* translators: %s: an amount of money, such as $12.00. What a part adds to the total, against the part picked. */
				return sprintf( __( '+%s over your pick', 'creative-skateboard-builder' ), $amount );
			case PriceChange::Less->value:
				/* translators: %s: an amount of money, such as $8.00. What a part takes off the total, against the part picked. */
				return sprintf( __( '%s less', 'creative-skateboard-builder' ), $amount );
			default:
				// Same price, Included, or nothing: the delta's own words (S3-20, D-1295).
				return self::delta( $kind, $amount );
		}
	}
}
