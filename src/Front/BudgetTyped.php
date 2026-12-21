<?php
/**
 * How much of a typed budget Help me choose reads.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The most characters of a budget Help me choose reads, which its field lets a shopper type (the 1.13.0 whole read's
 * F7-3): one number for `GuideAnswers` and `templates/builder/guide.php`. A class of its own, as `GuideAnswers` shipped
 * before it and gains no public member (D-1351).
 *
 * @since 1.13.0
 */
final class BudgetTyped {

	/**
	 * Room for a sign, separators, decimals and spaces around six digits.
	 *
	 * @since 1.13.0
	 */
	public const int MOST = 20;
}
