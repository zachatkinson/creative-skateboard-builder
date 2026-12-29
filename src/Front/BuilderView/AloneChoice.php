<?php
/**
 * Deck-alone mode's choice: the deck on its own or a complete built with it.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front\BuilderView;

use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Domain\Pricing\MinorUnits;
use CreativeBranding\SkateboardBuilder\Front\BuildLink;
use CreativeBranding\SkateboardBuilder\Front\LinkKeys;
use CreativeBranding\SkateboardBuilder\Service\State;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use CreativeBranding\SkateboardBuilder\Support\DeckAloneKeys;
use CreativeBranding\SkateboardBuilder\Support\PlainText;
use WC_Product;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The panel `AloneView` shows once a graphic is placed (#374, D-3813 to D-3815): the deck's name and price, Add this
 * deck to cart, a plain form to the deck's page with exactly the fields the server reads, and Build a complete with it.
 * WooCommerce's alone reads the deck's product, its page and the price's words, so this is the mode's one class bound
 * to it; what it shows is AloneView's, read by its unit tests.
 *
 * @since 1.13.0
 */
final class AloneChoice {

	/**
	 * The choice, once a graphic is placed on the picked deck.
	 *
	 * @since 1.13.0
	 *
	 * @param State                $state  The build's state, at the deck step.
	 * @param array<string, mixed> $answer The state's answer.
	 * @param BuildLink            $link   The address shown.
	 * @param string               $base   The builder page's address.
	 * @return array<string, mixed>
	 */
	public static function of( State $state, array $answer, BuildLink $link, string $base ): array {
		$deck    = $state->counted()[ SlotKey::DECK ] ?? null;
		$product = null === $deck ? null : wc_get_product( $deck->id );
		if ( ! $product instanceof WC_Product ) {
			return AloneView::none( true );
		}
		$line   = AloneDeckLine::of( $answer ) ?? array();
		$amount = static fn( int $minor ): string => PlainText::of( wc_price( (float) MinorUnits::to( $minor, Cast::int( Cast::map( $answer['currency'] ?? null )['decimals'] ?? null ) ) ) );
		// The product the add posts: a variation's parent, else the deck itself (FRT-310).
		$parent = $product->get_parent_id();
		$posted = $parent > 0 ? $parent : $product->get_id();
		$from   = AloneView::from( $state );
		return array(
			'on'       => true,
			'shown'    => true,
			'upload'   => false,
			'action'   => (string) get_permalink( $posted ),
			'fields'   => self::fields( $product, $posted, $state->id ),
			'name'     => Cast::str( $line['name'] ?? null ),
			// The deck's own price, as the add charges it, not the complete's part (#401, D-4076).
			'price'    => Cast::str( Cast::map( $line['price'] ?? null )['text'] ?? null ),
			'add'      => __( 'Add this deck to cart', 'creative-skateboard-builder' ),
			'complete' => array(
				'url'  => AloneView::complete( $state, $link, $deck->id )->address( $base, $state->kit->slots ),
				'text' => __( 'Build a complete with it', 'creative-skateboard-builder' ),
				/* translators: %s: the least the other parts of a complete that fit the deck cost together, such as $86.00. */
				'from' => null === $from ? '' : sprintf( __( 'Parts from %s', 'creative-skateboard-builder' ), $amount( $from ) ),
			),
		);
	}

	/**
	 * The add's fields, as `WC_Form_Handler` and the server's deck-alone add read them (D-3814): the deck, or its parent
	 * and the variation, one of it, and the kit whose graphic it carries. The confirmations are the panel's own fields.
	 *
	 * @param WC_Product $product The deck.
	 * @param int        $posted  The product the add posts: the variation's parent, else the deck.
	 * @param int        $kit     The kit's ID.
	 * @return list<array{name: string, value: string}>
	 */
	private static function fields( WC_Product $product, int $posted, int $kit ): array {
		$fields = array( FormFields::pair( CartFormKeys::ADD, (string) $posted ) );
		if ( $posted !== $product->get_id() ) {
			$fields[] = FormFields::pair( CartFormKeys::VARIATION, (string) $product->get_id() );
		}
		$fields[] = FormFields::pair( CartFormKeys::QUANTITY, '1' );
		$fields[] = FormFields::pair( LinkKeys::field( DeckAloneKeys::REQUEST ), (string) $kit );
		return $fields;
	}
}
