<?php
/**
 * The guide's answers' keys under the build link.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The keys Help me choose's answers travel under in `cbuild[_guide]` (D-402), named once for the form's fields
 * (`BuilderView\GuideView`) and the link's reading and writing (`GuideAnswers`), which each spelt them (the 1.14.0
 * audit's FRT-303). A class of its own, as a release adds no constant to a class the previous one shipped (D-1351).
 *
 * @since 1.14.0
 */
final class GuideKeys {

	/**
	 * The shoe size: the row of the kit's width guide, counted from 0.
	 *
	 * @since 1.14.0
	 */
	public const string SHOE = 'shoe';

	/**
	 * Where the shopper skates, a `RidingStyle` value.
	 *
	 * @since 1.14.0
	 */
	public const string STYLE = 'style';

	/**
	 * The budget, a whole amount of the shop's currency.
	 *
	 * @since 1.14.0
	 */
	public const string BUDGET = 'budget';

	/**
	 * Whether the form was sent.
	 *
	 * @since 1.14.0
	 */
	public const string ASKED = 'asked';
}
