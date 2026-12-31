<?php
/**
 * Deck-alone mode's step while it asks a deck's width.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front\BuilderView;

use CreativeBranding\SkateboardBuilder\Support\Cast;
use CreativeBranding\SkateboardBuilder\Words\AloneWidthWords;
use CreativeBranding\SkateboardBuilder\Words\TitleWords;
use WC_Product;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * #446 (D-4292): with no width chosen, Add artwork to this board opens the deck step in deck-alone mode for the deck
 * (#430, D-4247), which read as a complete's first step. Here it names the deck and asks its width: the heading and
 * the page's title "Choose a width for" the deck, with no step count and no lead of later steps, and the board's place
 * naming the deck. The ready builds and the guided start are a complete's start's alone (`BuildStart`).
 *
 * @since 1.16.0
 */
final class AloneAsking {

	/**
	 * The view with the step naming the deck, or as it is where the deck has no name to give.
	 *
	 * @since 1.16.0
	 *
	 * @param array<string, mixed> $view    The builder's view.
	 * @param int                  $product The deck's product.
	 * @return array<string, mixed>
	 */
	public static function onto( array $view, int $product ): array {
		$deck = wc_get_product( $product );
		$name = $deck instanceof WC_Product ? $deck->get_name() : '';
		if ( '' === $name ) {
			return $view;
		}
		$heading         = AloneWidthWords::heading( $name );
		$view['heading'] = $heading;
		$view['count']   = '';
		$view['title']   = true === ( Cast::map( $view['errors'] ?? null )['shown'] ?? null ) ? TitleWords::erred( $heading ) : $heading;
		$step            = Cast::map( $view['step'] ?? null );
		$step['lead']    = '';
		$step['hasLead'] = false;
		$view['step']    = $step;
		$picture         = Cast::map( $view['picture'] ?? null );
		// The deck bought alone, in the deck's words, as the picture says of a build that is a deck alone (D-2825).
		$picture['heading'] = __( 'Your deck', 'creative-skateboard-builder' );
		$picture['empty']   = $name;
		$view['picture']    = $picture;
		return $view;
	}
}
