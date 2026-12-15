<?php
/**
 * Which decisions the review box offers on a graphic's line.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Order;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The decisions the Your own graphic box offers on a line, each a form `order-graphic-forms.php` prints and a button
 * of `order-graphic.php` submits: approve and refuse while it waits, again once approved, and paid back while the
 * shop owes the deck by hand (D-2208, D-3176). Both templates read this one list, where each tested the line's state
 * itself (the 1.11.0 audit's ALL-D-3, D-3410).
 *
 * @since 1.11.0
 */
final class ReviewForms {

	/**
	 * The decision that marks a refusal paid back by hand: the form's name, the button's value and the notice's code,
	 * each of which wrote it out (the 1.11.0 release audit's A-8, D-3548).
	 *
	 * @since 1.11.0
	 */
	public const string PAID_BACK = 'paid_back';

	/**
	 * The decision that approves the graphic for print: the form's name, the button's value, the notice's code and the
	 * key of the button's words in the line's view (the 1.11.0 release audit's after-fixes N-1, D-3620).
	 *
	 * @since 1.11.0
	 */
	public const string APPROVE = 'approve';

	/**
	 * The decision that refuses the graphic with a reason, which refunds the deck where the order was paid; as above.
	 *
	 * @since 1.11.0
	 */
	public const string REFUSE = 'refuse';

	/**
	 * The decision that makes an approved graphic's print file again; as above.
	 *
	 * @since 1.11.0
	 */
	public const string AGAIN = 'again';

	/**
	 * The line's decisions, in the order the box shows them.
	 *
	 * @since 1.11.0
	 *
	 * @param bool $decided   Whether staff decided it.
	 * @param bool $printable Whether it was approved, so its print file can be made again.
	 * @param bool $owed      Whether the shop owes the deck back by hand.
	 * @return list<string>
	 */
	public static function of( bool $decided, bool $printable, bool $owed ): array {
		$forms = $decided ? array() : array( self::APPROVE, self::REFUSE );
		if ( $printable ) {
			$forms[] = self::AGAIN;
		}
		if ( $owed ) {
			$forms[] = self::PAID_BACK;
		}
		return $forms;
	}
}
