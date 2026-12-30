<?php
/**
 * The addresses "Build a complete with this deck" opens.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front;

use CreativeBranding\SkateboardBuilder\Domain\Kit\Kit;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Slot;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Slots;
use CreativeBranding\SkateboardBuilder\Port\Kits;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What the start button opens, from the button a shop's filter answered with: its address, with the part picked, on the
 * step the filter names (#373, D-3808), and each of a variable deck's variations' own, each in deck-alone mode where
 * the filter asks for it (#374, D-3812). `StartButton::place()`, the `wp` callback, built them, after D-2141 had moved
 * its rules to `StartChoice`, and `StartChoice::variations()` wrote the same address again (the 1.14.0 rotation read's
 * ROT-F-202 and whole read's FRT-210). A class of its own, as the classes that shipped before it gain no static method
 * (D-1351).
 *
 * @since 1.14.0
 */
final class StartLink {

	/**
	 * The builder's address with a part picked, on the step named, or on the step after the part's where none is.
	 *
	 * @since 1.14.0
	 *
	 * @param string $slot  The slot's key the part is picked in.
	 * @param int    $part  The part.
	 * @param string $step  The step it opens on, or empty.
	 * @param string $base  The builder's address for the kit.
	 * @param Slots  $slots The kit's slots.
	 */
	public static function of( string $slot, int $part, string $step, string $base, Slots $slots ): string {
		$link = ( new BuildLink() )->pick( $slot, $part );
		return ( '' === $step ? $link : $link->at( $step ) )->address( $base, $slots );
	}

	/**
	 * The button's address and, on a variable deck's page, each variation's, by its ID.
	 *
	 * @since 1.14.0
	 * @since 1.15.0 In deck-alone mode on a variable deck's page, the button's own address, which the page keeps while
	 *               no variation is chosen, picks no deck, so the builder asks for the width (#430, D-4235), and
	 *               names the product, so the builder asks its widths alone and picks its deck at the one chosen
	 *               (D-4247).
	 *
	 * @param array{kit: int, read: Kit, slot: Slot, part: int, text: string, hook: string, priority: int, step: string, alone: bool} $chosen     The button, as `StartChoice::chosen()` reads it.
	 * @param Kits                                                                                                                    $kits       The kits.
	 * @param array<int>|null                                                                                                         $variations A variable deck's variations' IDs, or null for any other product.
	 * @param string                                                                                                                  $base       The builder's address for the kit.
	 * @param int                                                                                                                     $product    From 1.15.0, the product the page is of, or 0.
	 * @return array{url: string, starts: array<int, string>}
	 */
	public static function placed( array $chosen, Kits $kits, ?array $variations, string $base, int $product = 0 ): array {
		$url    = self::of( $chosen['slot']->key, $chosen['part'], $chosen['step'], $base, $chosen['read']->slots );
		$starts = null === $variations ? array() : StartChoice::variations( $kits, $variations, $chosen['kit'], $chosen['slot'], $chosen['read'], $base, $chosen['step'] );
		if ( ! $chosen['alone'] ) {
			return array(
				'url'    => $url,
				'starts' => $starts,
			);
		}
		if ( null !== $variations ) {
			// With no width chosen in the form, the deck step with no deck picked, which asks for the width, as Add to cart
			// waits for an option (#430, D-4235); a width chosen takes its variation's link. The product goes with it, so
			// the builder stays on its deck (D-4247).
			$link = new BuildLink( board: $product );
			$url  = ( '' === $chosen['step'] ? $link : $link->at( $chosen['step'] ) )->address( $base, $chosen['read']->slots );
		}
		return array(
			'url'    => AloneMode::onto( $url ),
			'starts' => array_map( AloneMode::onto( ... ), $starts ),
		);
	}
}
