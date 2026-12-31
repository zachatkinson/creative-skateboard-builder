<?php
/**
 * The shopper's confirmations an add sends, and the checkout's verdict on them.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Cart;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicLine;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\OrderRefusal;
use CreativeBranding\SkateboardBuilder\Service\GraphicCheckout;
use CreativeBranding\SkateboardBuilder\Service\PlacedGraphic;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use CreativeBranding\SkateboardBuilder\Support\GraphicConfirmation;
use CreativeBranding\SkateboardBuilder\Support\GraphicLineKeys;
use CreativeBranding\SkateboardBuilder\Support\GraphicSoftKey;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The proof, the rights and the soft print's ticks under `cbuild`, read as each add sends them: taken off a form from
 * another site (SEC-9, D-2838), and judged with the graphic placed on the deck by `GraphicCheckout::refusal()`, else
 * the deck's line. A complete's add (`GraphicCartAnswer`) and a deck's added alone (`DeckAloneAnswer`, which D-3810
 * judges "by the complete's own rule") each wrote it (the 1.13.0 release audit's SRV-1, D-3872). A class of its own, as
 * `GraphicCartAnswer` is 1.11.0's (D-1351).
 *
 * @since 1.13.0
 */
final readonly class SentConfirmations {

	/**
	 * Constructor.
	 *
	 * @since 1.13.0
	 *
	 * @param GraphicCheckout $checkout Judges the graphic placed on a deck, and makes its line.
	 */
	public function __construct( private GraphicCheckout $checkout ) {}

	/**
	 * Why the graphic can't go to the cart on the deck with the confirmations sent, or the line the deck carries where it
	 * can.
	 *
	 * @since 1.13.0
	 *
	 * @param PlacedGraphic $placed The graphic as placed on the deck, worked out once.
	 * @param int           $deck   The deck the add counts.
	 * @param mixed         $sent   The add's `cbuild`, with its confirmations.
	 */
	public function judged( PlacedGraphic $placed, int $deck, mixed $sent ): GraphicLine|OrderRefusal {
		// From 1.16.0 one box answers for the rights where they are not sent (#442, D-4270).
		$said = GraphicConfirmation::read( $sent );
		return $this->checkout->refusal( $placed, $deck, $said['proof'], $said['rights'], $said['soft'] ) ?? $this->checkout->line( $placed );
	}

	/**
	 * The add sent with no confirmation, as a form that did not come from the shop's own pages is read: from 1.11.0
	 * the soft print's too (#323).
	 *
	 * @since 1.13.0
	 *
	 * @param mixed $sent The add's `cbuild`.
	 * @return array<string, mixed>
	 */
	public static function unticked( mixed $sent ): array {
		$sent = Cast::map( $sent );
		unset( $sent[ GraphicLineKeys::PROOF ], $sent[ GraphicLineKeys::RIGHTS ], $sent[ GraphicSoftKey::SOFT ] );
		return $sent;
	}
}
