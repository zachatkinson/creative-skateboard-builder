<?php
/**
 * Parts in stock for a kit: a published part, indexed, and the decks and trucks the builder's tests offer.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support;

use CreativeBranding\SkateboardBuilder\Service\SpecIndexer;
use CreativeBranding\SkateboardBuilder\Support\GraphicKeys;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\KitDocuments;
use PHPUnit\Framework\Assert;
use WC_Product_Simple;

/**
 * For an IntegrationTestCase: one home for the parts the builder's, the state route's, the abilities' and the start
 * button's tests stock (the duplication gate on the tests, D-2882, D-3512).
 */
trait StocksDecksAndTrucks {

	/**
	 * A published part in a category, indexed.
	 *
	 * @param array<string, string> $specs Its specs.
	 */
	private function part( string $name, string $price, array $specs, int $category ): int {
		$product = new WC_Product_Simple();
		$product->set_name( $name );
		$product->set_status( 'publish' );
		$product->set_regular_price( $price );
		$product->update_meta_data( Options::META_SPECS, $specs );
		$product->save();
		wp_set_object_terms( $product->get_id(), array( $category ), 'product_cat' );
		$this->service( SpecIndexer::class )->index( $product->get_id() );
		return $product->get_id();
	}

	/**
	 * Two new product categories: the decks' and the trucks'.
	 *
	 * @return array{0: int, 1: int}
	 */
	private static function deckAndTruckCategories(): array {
		return array(
			self::factory()->term->create( array( 'taxonomy' => 'product_cat' ) ),
			self::factory()->term->create( array( 'taxonomy' => 'product_cat' ) ),
		);
	}

	/**
	 * Two decks, 8.0 and 8.5, at 60 and 70, and a pair of trucks that fits each, 139 at 25 and 149 at 27.
	 *
	 * @param string $first  The 8.0 deck's name.
	 * @param int    $decks  The decks' category.
	 * @param int    $trucks The trucks' category.
	 * @return array{'deck 8.0': int, 'deck 8.5': int, 'truck 139': int, 'truck 149': int}
	 */
	private function decksAndTrucks( string $first, int $decks, int $trucks ): array {
		$truck = array(
			'baseplate'     => 'new_school',
			'max_wheel'     => '56.0000',
			'axle_diameter' => '8.0000',
			'set_size'      => '2',
		);
		return array(
			'deck 8.0'  => $this->part( $first, '60', array( 'deck_width' => '8.0000' ), $decks ),
			'deck 8.5'  => $this->part( 'Deck 8.5', '70', array( 'deck_width' => '8.5000' ), $decks ),
			'truck 139' => $this->part(
				'Truck 139',
				'25',
				array(
					'axle_width' => '8.0000',
					'deck_min'   => '7.8000',
					'deck_max'   => '8.2000',
				) + $truck,
				$trucks
			),
			'truck 149' => $this->part(
				'Truck 149',
				'27',
				array(
					'axle_width' => '8.5000',
					'deck_min'   => '8.3750',
					'deck_max'   => '8.6000',
				) + $truck,
				$trucks
			),
		);
	}

	/**
	 * The usual kit's slots, its deck slot offering one category and its trucks slot another.
	 *
	 * @return array<string, mixed>
	 */
	private static function deckAndTruckSlots( int $decks, int $trucks ): array {
		$slots                        = KitDocuments::slots();
		$slots['slots'][0]['sources'] = array( 'categories' => array( $decks ) );
		$slots['slots'][1]['sources'] = array( 'categories' => array( $trucks ) );
		return $slots;
	}

	/**
	 * Two decks of the category, indexed: an 8.25 in blank that takes the shopper's graphic, and a plain 8.5 in.
	 *
	 * @param int $decks The decks' category.
	 * @return array{int, int} The blank's ID and the plain deck's.
	 */
	private function takingAndPlain( int $decks ): array {
		$taking = $this->part( 'Blank deck 8.25', '50', array( 'deck_width' => '8.2500' ), $decks );
		$plain  = $this->part( 'Deck 8.5', '50', array( 'deck_width' => '8.5000' ), $decks );
		$deck   = wc_get_product( $taking );
		Assert::assertNotFalse( $deck );
		$deck->update_meta_data( GraphicKeys::DECK, 'yes' );
		$deck->save();
		return array( $taking, $plain );
	}
}
