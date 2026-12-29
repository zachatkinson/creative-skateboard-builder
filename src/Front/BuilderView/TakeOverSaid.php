<?php
/**
 * The review's words once the add is done, where the complete takes over the deck bought alone.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front\BuilderView;

use Closure;
use CreativeBranding\SkateboardBuilder\Service\State;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use CreativeBranding\SkateboardBuilder\Words\TakeOverWords;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * #415 (D-4077): at the review, where the cart holds the deck bought alone with the graphic placed on the build's deck,
 * the complete takes its line over as it is added (D-3810), and the words the builder says and focuses once the add is
 * done (D-155) say so. Not for Save changes, whose words say the cart's build is replaced. A class of its own, as the
 * classes that shipped before it gain no method (D-1351).
 *
 * @since 1.14.0
 */
final class TakeOverSaid {

	/**
	 * The view with the review's words for a takeover, where the add would make one.
	 *
	 * @since 1.14.0
	 *
	 * @param array<string, mixed>      $view  The builder's view.
	 * @param State                     $state The build's state, at its step.
	 * @param array<string, mixed>|null $art   The graphic placed on the build's deck, as `ArtView::of()` gives it, or null.
	 * @param Closure(string): bool     $held  Whether the cart holds a deck bought alone with a graphic, by its token
	 *                                         (`Cart\AloneInCart::of()`).
	 * @return array<string, mixed>
	 */
	public static function onto( array $view, State $state, ?array $art, Closure $held ): array {
		$review = Cast::map( $view['review'] ?? null );
		$token  = Cast::str( $art['token'] ?? null );
		if ( State::REVIEW !== $state->step || '' === $token || true === ( $review['replacing'] ?? null ) || ! $held( $token ) ) {
			return $view;
		}
		$review['added'] = TakeOverWords::added( Cast::str( $review['added'] ?? null ) );
		$view['review']  = $review;
		return $view;
	}
}
