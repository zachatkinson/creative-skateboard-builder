<?php
/**
 * The review held where the shopper's own graphic can't be ordered as placed.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front\BuilderView;

use CreativeBranding\SkateboardBuilder\Support\Cast;
use CreativeBranding\SkateboardBuilder\Words\TitleWords;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Where the proof says the cart will refuse the graphic, under the shop's floor (the pre-audit walkthrough's defect 7,
 * D-3300): the review says why in its error summary, linked to the deck step where Smaller and Fit to deck are, the
 * title says Error first, as the rail's errors make it, and Add to cart is held, the review's, the bar's and Quick
 * Look's banner's, with and without the script. Save build is not: a build may be kept to change later. The cart's own
 * check still refuses it, in the same words.
 *
 * @since 1.11.0
 */
final class GraphicHeld {

	/**
	 * The view, held where its proof is refused; as it was otherwise.
	 *
	 * @since 1.11.0
	 *
	 * @param array<string, mixed> $view The builder's view, with its proof.
	 * @param string               $deck The deck step's address.
	 * @return array<string, mixed>
	 */
	public static function onto( array $view, string $deck ): array {
		$said = Cast::str( Cast::map( $view['proof'] ?? null )['refused'] ?? null );
		if ( '' === $said ) {
			return $view;
		}
		$errors = array();
		foreach ( Cast::items( Cast::map( $view['errors'] ?? null )['items'] ?? null ) as $error ) {
			$error    = Cast::map( $error );
			$errors[] = array(
				'text' => Cast::str( $error['text'] ?? null ),
				'url'  => Cast::str( $error['url'] ?? null ),
			);
		}
		$errors[] = array(
			'text' => $said,
			'url'  => $deck,
		);
		// The summary takes focus only where it did before: the refused proof stops no move of the shopper's (D-4132).
		$focus          = Cast::map( $view['errors'] ?? null )['focus'] ?? false;
		$view['errors'] = ErrorsView::shown( $errors, true === $focus );
		$view['title']  = TitleWords::erred( Cast::str( $view['title'] ?? null ) );
		$view['review'] = array(
			'addable' => false,
			'banner'  => null,
		) + Cast::map( $view['review'] ?? null );
		$bar            = Cast::map( $view['bar'] ?? null );
		$bar['next']    = array( 'disabled' => true ) + Cast::map( $bar['next'] ?? null );
		$view['bar']    = $bar;
		return $view;
	}
}
