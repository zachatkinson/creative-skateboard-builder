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
use CreativeBranding\SkateboardBuilder\Domain\Graphic\Graphic;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicLine;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\PaidBack;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\PlacedArt;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\PrintBand;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\PrintFloor;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\Review;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\ReviewState;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\UnorderedDays;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\ArtView;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\GraphicShown;
use CreativeBranding\SkateboardBuilder\Port\GraphicReviews;
use CreativeBranding\SkateboardBuilder\Port\GraphicStore;
use CreativeBranding\SkateboardBuilder\Port\GraphicTerms;
use CreativeBranding\SkateboardBuilder\Port\PrintJobs;
use CreativeBranding\SkateboardBuilder\Port\PrintTerms;
use CreativeBranding\SkateboardBuilder\Service\GraphicApproval;
use CreativeBranding\SkateboardBuilder\Service\PlacedGraphic;
use CreativeBranding\SkateboardBuilder\Support\ShopDate;
use CreativeBranding\SkateboardBuilder\Words\PaidBackWords;
use CreativeBranding\SkateboardBuilder\Words\PrintsAtWords;
use CreativeBranding\SkateboardBuilder\Words\RefusedKeptWords;
use CreativeBranding\SkateboardBuilder\Words\ReviewWords;
use CreativeBranding\SkateboardBuilder\Words\UnpaidWords;
use WC_Order;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Each deck line with the shopper's own graphic (D-2206): the proof, drawn as the shopper saw it, with the original
 * and its resolution; where its review stands; the forms to approve it or refuse it with a reason; once approved, the
 * print file to download or to make again; and from 1.11.0, once refused and owed by hand, the mark paid back.
 *
 * @since 1.10.0
 */
final class GraphicReviewView {

	/**
	 * The shop's graphic terms, for how long a refused graphic is kept (1.14.0, #409): none in a copy an earlier
	 * release's container built, which says nothing of it (D-208).
	 *
	 * @var (Closure(): GraphicTerms)|null
	 */
	private ?Closure $graphics = null;

	/**
	 * Constructor.
	 *
	 * @since 1.10.0
	 *
	 * @param Closure(): GraphicReviews  $reviews  The orders' graphics.
	 * @param Closure(): GraphicStore    $store    The graphics' records.
	 * @param Closure(): PrintTerms      $terms    The shop's printing settings.
	 * @param Closure(): PrintJobs       $jobs     Whether a line's print file is being made (D-2835).
	 * @param Closure(): GraphicApproval $approval How a refusal would pay the deck back, which its button says (D-3161).
	 */
	public function __construct( private Closure $reviews, private Closure $store, private Closure $terms, private Closure $jobs, private Closure $approval ) {}

	/**
	 * The same, a refused line saying when its graphic is deleted, and once it is gone, why (#409, D-4096). Only this
	 * release's container calls it (D-208).
	 *
	 * @since 1.14.0
	 *
	 * @param Closure(): GraphicTerms $graphics The shop's graphic terms.
	 */
	public function withRetention( Closure $graphics ): self {
		$copy           = clone $this;
		$copy->graphics = $graphics;
		return $copy;
	}

	/**
	 * Each line's part of the box, in the order's order.
	 *
	 * @since 1.10.0
	 *
	 * @param WC_Order $order The order.
	 * @return list<array<string, mixed>>
	 */
	public function of( WC_Order $order ): array {
		$settings = ( $this->terms )()->settings();
		$reasons  = ReviewWords::reasons( $settings );
		$lines    = array();
		foreach ( ( $this->reviews )()->lines( $order->get_id() ) as $item => $found ) {
			// Whether white prints, so the proof shows the wood where it doesn't, as the shopper's did (D-2827).
			$lines[] = array( 'white' => $settings->whitePrints() ) + $this->line( $order, $item, $found, $reasons, $settings->bleedMicrometres(), PrintFloor::of( $settings ) );
		}
		return $lines;
	}

	/**
	 * One line's part.
	 *
	 * @param WC_Order                                                $order   The order.
	 * @param int                                                     $item    The line's ID.
	 * @param array{line: GraphicLine, review: Review, print: string} $found   Its graphic, its review and its print
	 *                                                                         file's name, or empty.
	 * @param array<string, string>                                   $reasons The reasons to refuse it for, by key.
	 * @param int                                                     $bleed   The shop's bleed, in micrometres, which
	 *                                                                         the proof draws (D-2511).
	 * @param int                                                     $floor   The shop's least DPI, which the art's
	 *                                                                         band is worked out against (D-3329).
	 * @return array<string, mixed>
	 */
	private function line( WC_Order $order, int $item, array $found, array $reasons, int $bleed, int $floor ): array {
		[ 'line' => $line, 'review' => $review, 'print' => $file ] = $found;
		$product  = $order->get_item( $item );
		$graphic  = ( $this->store )()->find( $line->token );
		$art      = null === $graphic ? null : self::art( $line, $graphic, $bleed, $floor );
		$approved = ReviewState::Approved === $review->state;
		$decided  = $review->decided();
		// Asked once, for the mark and for the forms (the 1.11.0 release audit's A-5, D-3550).
		$owed = PaidBack::owed( $review, PaidBackLine::of( $product ) );
		$soft = PrintBand::Sharp !== PrintBand::of( $line->dpi );
		// Whether the order is paid and how a refusal pays the deck back, asked only while the decision is offered.
		[ $paid, $byHand ] = $decided ? array( true, false ) : ( $this->approval )()->payBack( $order->get_id(), $item );
		return array(
			'item'               => $item,
			'deck'               => false === $product ? '' : $product->get_name(),
			// Paid back by hand on a day, once staff mark it (#331, D-3252).
			'state'              => ReviewWords::state( $review->state, $review->refunded, $review->byHand, PaidBackLine::day( $product ) ),
			// The mark is offered while the shop owes the deck by hand (#330, D-3176).
			'owed'               => $owed,
			// Ticked before the mark is sent, as WooCommerce's own refund asks first (D-3295).
			'confirm'            => PaidBackWords::confirm(),
			'reason'             => ReviewWords::told( $review->reason ),
			// A refused line's graphic: when it is deleted, and once it is gone, why (#409, D-4096).
			'kept'               => $this->kept( $review, $graphic ),
			'decided'            => $decided,
			// The refusal button says how the deck is paid back, asked only while it is offered (D-3161).
			ReviewForms::REFUSE  => $decided ? '' : ReviewWords::refuse( $paid, $byHand ),
			// Approve for print stays on an order not paid, said on the button with a warning before it (#349, D-3255).
			ReviewForms::APPROVE => UnpaidWords::approve( $paid ),
			'unpaid'             => UnpaidWords::warning( $paid ),
			'approved'           => $approved,
			'reasons'            => $reasons,
			'original'           => null === $graphic ? '' : GraphicShown::original( $line->token, $order->get_id() ),
			// The proof draws the display copy, as the builder does, not the original of up to 30 megapixels (F12, D-2695).
			'shown'              => null === $graphic ? '' : GraphicShown::address( $line->token, $order->get_id() ),
			'art'                => $art,
			'dpi'                => $line->dpi,
			// Under the sharp line, the cart ordered it once the shopper confirmed it may print a little soft, as one under
			// the floor isn't ordered (#323, D-3182; the pre-audit walkthrough's defect 12, D-3293); by the band's one rule
			// (the 1.11.0 release audit's A-1, D-3540).
			'soft'               => $soft,
			'action'             => admin_url( 'admin-post.php' ),
			'nonce'              => wp_create_nonce( GraphicReviewActions::nonce( $order->get_id(), $item ) ),
			'download'           => $approved && '' !== $file ? GraphicReviewActions::download( $order->get_id(), $item ) : '',
			'printable'          => $approved,
			// Being made only while its job waits or runs: one that failed or was cancelled says so (UPD-3, D-2835).
			'making'             => $approved && '' === $file && ( $this->jobs )()->making( $order->get_id(), $item ),
			// From 1.11.0 the forms the line's buttons submit, and what it prints at, which the templates chose themselves
			// (the 1.11.0 audit's ALL-D-3 and ALL-D-7, D-3410, D-3409).
			'forms'              => ReviewForms::of( $decided, $approved, $owed ),
			'prints'             => PrintsAtWords::of( $approved, $decided, $line->dpi, $soft ),
		);
	}

	/**
	 * The line's art as the proof draws it: with its truck holes as sold, as the shopper's proof drew them (D-2827).
	 * Out of `line()`, which drew it in place, past the 1.14.0 diff audit's ceiling for a method (A-16).
	 *
	 * @param GraphicLine $line    The line.
	 * @param Graphic     $graphic Its graphic.
	 * @param int         $bleed   The shop's bleed, in micrometres.
	 * @param int         $floor   The shop's least DPI.
	 * @return array<string, mixed>
	 */
	private static function art( GraphicLine $line, Graphic $graphic, int $bleed, int $floor ): array {
		$size = $line->size( $bleed );
		return ArtView::of( new PlacedGraphic( $line->kit, $line->deck, $graphic, $size, PlacedArt::check( $size, new ArtSize( $graphic->width, $graphic->height ), $line->placement, $floor ) ) );
	}

	/**
	 * How long the shop keeps a refused line's graphic, and so once it is gone, why (#409, D-4096): the shop's unordered
	 * days from the refusal (D-2496). Nothing where the line isn't refused, where another order holds the graphic again,
	 * which keeps it, or in a copy an earlier release's container built.
	 *
	 * @param Review       $review  The line's review.
	 * @param Graphic|null $graphic The line's graphic, or null where it is gone.
	 */
	private function kept( Review $review, ?Graphic $graphic ): string {
		if ( null === $this->graphics || ReviewState::Refused !== $review->state || null === $review->at || true === $graphic?->ordered() ) {
			return '';
		}
		$retention = ( $this->graphics )()->retention();
		return RefusedKeptWords::of( $retention->unorderedDays, ShopDate::of( UnorderedDays::end( $retention, $review->at ) ) );
	}
}
