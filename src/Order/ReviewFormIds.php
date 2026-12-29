<?php
/**
 * The IDs of an order graphic's line and its decisions' forms.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Order;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The IDs of an order graphic's line in the review box and of each decision's form, which the box's buttons and fields
 * name and `order-graphic-forms.php` prints outside the order's own form. Two templates built them and had to agree
 * (the 1.14.0 audit's FRT-508); they are made here, beside `GraphicReviewBox::SAID_ID`'s notice.
 *
 * @since 1.14.0
 */
final class ReviewFormIds {

	/**
	 * A line's ID, which names its section and each of its controls.
	 *
	 * @since 1.14.0
	 *
	 * @param int $item The order item's ID.
	 */
	public static function line( int $item ): string {
		return 'cbuild-review-graphic-' . $item;
	}

	/**
	 * A decision's form's ID, on a line.
	 *
	 * @since 1.14.0
	 *
	 * @param int    $item The order item's ID.
	 * @param string $form The decision, one of `ReviewForms`' names.
	 */
	public static function form( int $item, string $form ): string {
		return self::line( $item ) . '-' . $form;
	}
}
