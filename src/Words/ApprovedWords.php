<?php
/**
 * What the deck's order line says of a graphic the shop approved.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Words;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Once approved, the deck's line on the order's own page and in its emails says it goes to print, or that it goes to
 * print once the payment is received on an order not paid, as the approval email's lead does (#349, D-3255); and the
 * days it adds are the print's, as the shop's check is done (the pre-audit walkthrough's defects 6 and 14, D-3291).
 * `ProofWords` is 1.10.0's, so the words are on a class of their own (D-1351).
 *
 * @since 1.11.0
 */
final class ApprovedWords {

	/**
	 * The approved deck's line: where it stands, the returns notice and the days it adds, none where it adds none.
	 *
	 * @since 1.11.0
	 *
	 * @param bool   $paid    Whether the order is paid.
	 * @param string $returns The returns notice.
	 * @param int    $days    The days a one-off deck adds.
	 */
	public static function line( bool $paid, string $returns, int $days ): string {
		$said = array(
			$paid
				? __( 'The shop approved it, and it goes to print.', 'creative-skateboard-builder' )
				: __( 'The shop approved it. It goes to print once your payment is received.', 'creative-skateboard-builder' ),
			$returns,
		);
		if ( $days > 0 ) {
			$said[] = sprintf(
				// Under the line's label, "Your own graphic", so it doesn't name it again (Cowork's 1.11.0 review, #366, D-3711).
				/* translators: %s: the days printing a deck with the shopper's own graphic adds, such as 21. Said after the label "Your own graphic". */
				_n( 'The graphic adds %s day, for the shop to print the deck.', 'The graphic adds %s days, for the shop to print the deck.', $days, 'creative-skateboard-builder' ),
				number_format_i18n( $days )
			);
		}
		return ListWords::sentencesOf( $said );
	}
}
