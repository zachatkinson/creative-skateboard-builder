<?php
/**
 * What the order screen's Your own graphic box shows.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Order;

use Closure;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\ArtSize;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicLine;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\PlacedArt;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\Review;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\ReviewState;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\ArtView;
use CreativeBranding\SkateboardBuilder\Port\GraphicReviews;
use CreativeBranding\SkateboardBuilder\Port\GraphicStore;
use CreativeBranding\SkateboardBuilder\Port\PrintTerms;
use CreativeBranding\SkateboardBuilder\Rest\RestNamespace;
use CreativeBranding\SkateboardBuilder\Service\PlacedGraphic;
use CreativeBranding\SkateboardBuilder\Words\ReviewWords;
use WC_Order;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Each deck line with the shopper's own graphic (D-2206): the proof, drawn as the shopper saw it, with the original
 * and its resolution; where its review stands; the forms to approve it or refuse it with a reason; and once approved,
 * the print file to download or to make again.
 *
 * @since 1.10.0
 */
final class GraphicReviewView {

	/**
	 * Constructor.
	 *
	 * @since 1.10.0
	 *
	 * @param Closure(): GraphicReviews $reviews The orders' graphics.
	 * @param Closure(): GraphicStore   $store   The graphics' records.
	 * @param Closure(): PrintTerms     $terms   The shop's printing settings.
	 */
	public function __construct( private Closure $reviews, private Closure $store, private Closure $terms ) {}

	/**
	 * Each line's part of the box, in the order's order.
	 *
	 * @since 1.10.0
	 *
	 * @param WC_Order $order The order.
	 * @return list<array<string, mixed>>
	 */
	public function of( WC_Order $order ): array {
		$reasons = ReviewWords::reasons( ( $this->terms )()->settings() );
		$lines   = array();
		foreach ( ( $this->reviews )()->lines( $order->get_id() ) as $item => $found ) {
			$lines[] = $this->line( $order, $item, $found['line'], $found['review'], $found['print'], $reasons );
		}
		return $lines;
	}

	/**
	 * One line's part.
	 *
	 * @param WC_Order     $order   The order.
	 * @param int          $item    The line's ID.
	 * @param GraphicLine  $line    Its graphic.
	 * @param Review       $review  Its review.
	 * @param string       $file    Its print file's name, or empty.
	 * @param list<string> $reasons The reasons to refuse it for.
	 * @return array<string, mixed>
	 */
	private function line( WC_Order $order, int $item, GraphicLine $line, Review $review, string $file, array $reasons ): array {
		$product = $order->get_item( $item );
		$graphic = ( $this->store )()->find( $line->token );
		$art     = null;
		if ( null !== $graphic ) {
			$size = $line->size();
			$art  = ArtView::of( new PlacedGraphic( $line->kit, $line->deck, $graphic, $size, PlacedArt::check( $size, new ArtSize( $graphic->width, $graphic->height ), $line->placement ) ) );
		}
		$approved = ReviewState::Approved === $review->state;
		return array(
			'item'      => $item,
			'deck'      => false === $product ? '' : $product->get_name(),
			'state'     => ReviewWords::state( $review->state ),
			'reason'    => $review->reason,
			'decided'   => $review->decided(),
			'approved'  => $approved,
			'reasons'   => $reasons,
			'original'  => null === $graphic ? '' : add_query_arg( '_wpnonce', wp_create_nonce( 'wp_rest' ), rest_url( RestNamespace::NAME . '/graphics/' . $line->token ) ),
			'art'       => $art,
			'dpi'       => $line->dpi,
			'action'    => admin_url( 'admin-post.php' ),
			'nonce'     => wp_create_nonce( GraphicReviewActions::nonce( $order->get_id(), $item ) ),
			'download'  => $approved && '' !== $file ? GraphicReviewActions::download( $order->get_id(), $item ) : '',
			'printable' => $approved,
		);
	}
}
