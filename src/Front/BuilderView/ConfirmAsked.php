<?php
/**
 * The review's error summary, with one more thing to fix.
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
 * From 1.16.0 (#442, D-4271): where this request's plain form add was refused for the one box unticked, the review
 * names the box in its error summary, linked to it, the summary taking focus as it stopped the add, and the title says
 * Error first. Add to cart is not held: ticking the box is the fix. The summary's added line is written here once, for
 * this and for a graphic under the shop's floor (`GraphicHeld`, D-3300).
 *
 * @since 1.16.0
 */
final class ConfirmAsked {

	/**
	 * The box's ID on the review, which the summary links to.
	 *
	 * @since 1.16.0
	 */
	public const string BOX = 'cbuild-proof-confirm';

	/**
	 * The view, with the box named in its summary where the proof asks for it; as it was otherwise.
	 *
	 * @since 1.16.0
	 *
	 * @param array<string, mixed> $view   The builder's view, with its proof.
	 * @param string               $review The review's address.
	 * @return array<string, mixed>
	 */
	public static function onto( array $view, string $review ): array {
		$asked = Cast::str( Cast::map( $view['proof'] ?? null )['asked'] ?? null );
		return '' === $asked ? $view : self::said( $view, $asked, $review . '#' . self::BOX, true );
	}

	/**
	 * The view with a line added to its error summary, after the step's own, and the title saying Error first.
	 *
	 * @since 1.16.0
	 *
	 * @param array<string, mixed> $view  The builder's view.
	 * @param string               $text What to fix.
	 * @param string               $url  Where it is fixed.
	 * @param bool                 $focus Whether the summary takes focus for it; it keeps the step's where it does not.
	 * @return array<string, mixed>
	 */
	public static function said( array $view, string $text, string $url, bool $focus ): array {
		$summary = Cast::map( $view['errors'] ?? null );
		$errors  = array();
		foreach ( Cast::items( $summary['items'] ?? null ) as $error ) {
			$error    = Cast::map( $error );
			$errors[] = array(
				'text' => Cast::str( $error['text'] ?? null ),
				'url'  => Cast::str( $error['url'] ?? null ),
			);
		}
		$errors[]       = array(
			'text' => $text,
			'url'  => $url,
		);
		$view['errors'] = ErrorsView::shown( $errors, $focus || true === ( $summary['focus'] ?? false ) );
		$view['title']  = TitleWords::erred( Cast::str( $view['title'] ?? null ) );
		return $view;
	}
}
