<?php
/**
 * Deck-alone mode's total: the deck's own.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front\BuilderView;

use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Front\BuildLink;
use CreativeBranding\SkateboardBuilder\Support\Cast;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * In deck-alone mode the shopper buys the deck on its own, at the deck's price (#374, D-3814), but the bar's total was
 * the build's, with the kit's assembly in it: $75.00 beside a parts list of the $60.00 deck alone, and Add this deck to
 * cart adding $60.00 (the M23 walkthrough's W2, D-4033). The bar, the summary and the status region say the deck's line
 * from the server's answer instead, and no assembly, which a deck alone never has. A class of its own, as `BarView`,
 * `SummaryView` and `StatusLine` shipped in 1.12.0 (D-1351). From 1.14.0 the deck's line is said at the deck's own
 * price, one of it, as the add charges it: its total is the deck as a part of the complete, less the build discount
 * ($80.99 beside an add of $89.99, #401, D-4076).
 *
 * @since 1.13.0
 */
final class AloneTotal {

	/**
	 * The view with the deck's own total where the build's was.
	 *
	 * @since 1.13.0
	 *
	 * @param array<string, mixed> $view   The builder's view, in the mode on the deck step.
	 * @param array<string, mixed> $answer The state's answer.
	 * @param BuildLink            $link   The address shown.
	 * @return array<string, mixed>
	 */
	public static function onto( array $view, array $answer, BuildLink $link ): array {
		$total = Cast::map( $answer['total'] ?? null );
		$deck  = AloneDeckLine::of( $answer );
		if ( null === $deck ) {
			return $view;
		}
		$deck                   = Cast::map( $deck['price'] ?? null );
		$total['total']         = $deck;
		$answer['total']        = $total;
		$summary                = Cast::map( $view['summary'] ?? null );
		$summary['total']       = Cast::str( $deck['text'] ?? null );
		$summary['hasAssembly'] = false;
		// No build discount on a deck bought alone, and its row at the price the total says (#401, D-4076).
		$summary['hasSaved'] = false;
		$summary['rows']     = self::rows( Cast::items( $summary['rows'] ?? null ), $summary['total'] );
		$bar                 = Cast::map( $view['bar'] ?? null );
		$bar['amount']       = $summary['total'];
		$bar['total']        = SummaryView::total( $summary );
		$view['summary']     = $summary;
		$view['bar']         = $bar;
		if ( isset( $view['money'] ) ) {
			// The counting total's frames start from the deck's own, as its last frame says (D-257).
			$view['money'] = array( 'amount' => Cast::int( $deck['amount'] ?? null ) ) + Cast::map( $view['money'] );
		}
		// The build in a sentence with the deck's total, and where its upload is, as the view first said it.
		$view['status'] = UploadLink::said( StatusLine::status( $answer, Cast::map( $answer['changes'] ?? null ), '' ), Cast::map( $view['graphic'] ?? null ), $link );
		return $view;
	}

	/**
	 * The summary's rows with the deck's at its own price (FRT-309).
	 *
	 * @param list<mixed> $rows  The summary's rows.
	 * @param string      $price The deck's own price, as the shop writes it.
	 * @return list<mixed>
	 */
	private static function rows( array $rows, string $price ): array {
		return array_map( static fn( mixed $row ): mixed => is_array( $row ) && SlotKey::DECK === ( $row['key'] ?? null ) ? array_merge( $row, array( 'amount' => $price ) ) : $row, $rows );
	}
}
