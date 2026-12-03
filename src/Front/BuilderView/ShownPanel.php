<?php
/**
 * Which of the step, the change panel and the review the page shows (C-11, D-1282).
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front\BuilderView;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Which of the step, the change panel and the review the page shows: one of the three, the panel before the review.
 * The builder's view and a saved build that changed both ask it, so the three flags cannot disagree.
 *
 * @since 1.7.0
 */
final class ShownPanel {

	/**
	 * The change panel shown, and neither the step nor the review, whatever step the build is at.
	 *
	 * @return array{isStep: bool, isChanges: bool, isReview: bool}
	 */
	public static function changes(): array {
		return array(
			'isStep'    => false,
			'isChanges' => true,
			'isReview'  => false,
		);
	}

	/**
	 * Which of the step, the change panel and the review the page shows.
	 *
	 * @param bool $panel  Whether the change panel shows.
	 * @param bool $review Whether the state is at the review.
	 * @return array{isStep: bool, isChanges: bool, isReview: bool}
	 */
	public static function of( bool $panel, bool $review ): array {
		return array(
			'isStep'    => ! $panel && ! $review,
			'isChanges' => $panel,
			'isReview'  => ! $panel && $review,
		);
	}
}
