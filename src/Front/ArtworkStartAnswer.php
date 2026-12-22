<?php
/**
 * What a deck's page does when the deck is sold only with artwork.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front;

use Closure;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use CreativeBranding\SkateboardBuilder\Words\ArtRequiredWords;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The rule `ArtworkStart`'s hooks act on (#373, #374, D-3808, D-3812), in a class that takes plain values, so hooks
 * hold none (the M23 audit's F4, D-4013): which of WooCommerce's forms a deck's page loses its button from, and what
 * "Build a complete with this deck" says and opens on a deck sold only with artwork.
 *
 * @since 1.13.0
 */
final class ArtworkStartAnswer {

	/**
	 * The page keeps WooCommerce's form: the deck is not sold only with artwork.
	 *
	 * @since 1.13.0
	 */
	public const string KEPT = 'kept';

	/**
	 * A simple deck's form is left out, its stock line kept.
	 *
	 * @since 1.13.0
	 */
	public const string SIMPLE = 'simple';

	/**
	 * A variable deck's form keeps its choices and loses its button.
	 *
	 * @since 1.13.0
	 */
	public const string VARIABLE = 'variable';

	/**
	 * What the deck's page does with WooCommerce's form.
	 *
	 * @since 1.13.0
	 *
	 * @param bool $bare     Whether the deck is sold only with artwork (`ArtRequired::bare()`).
	 * @param bool $variable Whether it is a variable product.
	 */
	public static function form( bool $bare, bool $variable ): string {
		if ( ! $bare ) {
			return self::KEPT;
		}
		return $variable ? self::VARIABLE : self::SIMPLE;
	}

	/**
	 * The start button on a deck sold only with artwork: Add artwork to this board, opening the kit chosen where it
	 * sells the deck so, else the first that does by the shop's order, on its deck step in deck-alone mode (#374,
	 * D-3812). Any other button, or none, as it was.
	 *
	 * @since 1.13.0
	 *
	 * @param mixed                         $button The button, or false.
	 * @param Closure(int): list<int>       $kits   The kits that sell a part only with artwork (`ArtRequired::kits()`).
	 * @param Closure(list<int>): list<int> $order  Kits in the shop's order (`KitOrder::sort()`).
	 */
	public static function button( mixed $button, Closure $kits, Closure $order ): mixed {
		if ( ! is_array( $button ) ) {
			return $button;
		}
		$selling = $kits( Cast::int( $button['part'] ?? null ) );
		if ( array() === $selling ) {
			return $button;
		}
		if ( ! in_array( Cast::int( $button['kit'] ?? null ), $selling, true ) ) {
			$button['kit']  = $order( $selling )[0];
			$button['slot'] = SlotKey::DECK;
		}
		$button['text']  = ArtRequiredWords::button();
		$button['step']  = SlotKey::DECK;
		$button['alone'] = true;
		return $button;
	}
}
