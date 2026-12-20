<?php
/**
 * The layer images the parts' kept cards hold.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Adapter\KeptByStamp;
use CreativeBranding\SkateboardBuilder\Adapter\KeptLayers;
use CreativeBranding\SkateboardBuilder\Adapter\PartPosts;
use CreativeBranding\SkateboardBuilder\Port\LayerImages;
use CreativeBranding\SkateboardBuilder\Port\PartCards;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;
use CreativeBranding\SkateboardBuilder\Tests\Support\LayerFiles;
use WC_Product_Simple;
use WC_Product_Variable;
use WC_Product_Variation;

/**
 * `Adapter\KeptLayers`: a part's layer image from its card as the object cache holds it, where the deck step's boards
 * read it in place of building the part again (D-3785).
 */
final class KeptLayersTest extends IntegrationTestCase {

	/**
	 * A product, with a layer image of its own or none.
	 *
	 * @param int $layer Its layer image, or 0 for none.
	 */
	private static function part( string $name, int $layer = 0 ): int {
		$product = new WC_Product_Simple();
		$product->set_name( $name );
		$product->set_regular_price( '50' );
		if ( $layer > 0 ) {
			$product->update_meta_data( Options::META_LAYER, (string) $layer );
		}
		return $product->save();
	}

	private function kept(): KeptLayers {
		return $this->service( KeptLayers::class );
	}

	/**
	 * The products WooCommerce builds while the work runs, counted by the class filter it runs for each
	 * (`woocommerce_product_class`, includes/class-wc-product-factory.php:91).
	 */
	private static function built( \Closure $work ): int {
		$built = 0;
		$count = static function ( string $class ) use ( &$built ): string {
			++$built;
			return $class;
		};
		add_filter( 'woocommerce_product_class', $count );
		try {
			$work();
		} finally {
			remove_filter( 'woocommerce_product_class', $count );
		}
		return $built;
	}

	public function test_a_carded_part_gives_its_layer_image_and_one_with_none_gives_0(): void {
		$image = LayerFiles::attachment( 54, 204 );
		$drawn = self::part( 'Drawn', $image );
		$plain = self::part( 'Plain' );
		$this->service( PartCards::class )->cards( array( $drawn, $plain ) );
		self::assertSame(
			array(
				$drawn => $image,
				$plain => 0,
			),
			$this->kept()->of( $drawn, $plain )
		);
	}

	public function test_a_part_with_no_card_kept_is_left_out_and_nothing_is_kept_for_it(): void {
		$part = self::part( 'Never listed', LayerFiles::attachment( 54, 204 ) );
		self::assertSame( array(), $this->kept()->of( $part ) );
		self::assertFalse( wp_cache_get( KeptByStamp::key( 'card', $part ), Options::CACHE_GROUP ), 'nothing kept' );
		self::assertSame( array(), $this->kept()->of(), 'no part asked, none given' );
		self::assertSame( array(), $this->kept()->of( self::factory()->post->create() ), 'a post that is no part' );
	}

	public function test_a_card_kept_before_its_part_changed_gives_nothing(): void {
		$part = self::part( 'Changed', LayerFiles::attachment( 54, 204 ) );
		$this->service( PartCards::class )->cards( array( $part ) );
		$key   = KeptByStamp::key( 'card', $part );
		$entry = wp_cache_get( $key, Options::CACHE_GROUP );
		self::assertIsArray( $entry );
		$entry['stamp'] = 'an earlier stamp';
		wp_cache_set( $key, $entry, Options::CACHE_GROUP );
		self::assertSame( array(), $this->kept()->of( $part ) );
	}

	public function test_an_entry_with_no_layer_image_in_any_context_gives_nothing(): void {
		$image = LayerFiles::attachment( 54, 204 );
		$part  = self::part( 'Kept by 1.11.0', $image );
		$stamp = PartPosts::stamp( PartPosts::of( array( $part ) )[ $part ] );
		$this->service( PartCards::class )->cards( array( $part ) );
		$key   = KeptByStamp::key( 'card', $part );
		$entry = wp_cache_get( $key, Options::CACHE_GROUP );
		self::assertIsArray( $entry );
		self::assertSame( $stamp, $entry['stamp'] );
		$card = $entry['cards'][ array_key_first( $entry['cards'] ) ];
		self::assertSame( $image, $card['layer'], 'the card keeps its layer image' );
		// As 1.11.0 kept it: the same card without its layer image, and something that is no card in another context.
		unset( $card['layer'] );
		wp_cache_set(
			$key,
			array(
				'stamp' => $stamp,
				'cards' => array(
					'other' => 'no card',
					'ours'  => $card,
				),
			),
			Options::CACHE_GROUP
		);
		self::assertSame( array(), $this->kept()->of( $part ), 'no layer image in any context' );
		wp_cache_set(
			$key,
			array(
				'stamp' => $stamp,
				'cards' => 'no cards',
			),
			Options::CACHE_GROUP
		);
		self::assertSame( array(), $this->kept()->of( $part ), 'no cards at all' );
		wp_cache_set( $key, 'no entry', Options::CACHE_GROUP );
		self::assertSame( array(), $this->kept()->of( $part ), 'no entry' );
	}

	public function test_a_card_of_an_earlier_shape_is_read_again_to_keep_its_layer_image(): void {
		$image = LayerFiles::attachment( 54, 204 );
		$part  = self::part( 'Read again', $image );
		$cards = $this->service( PartCards::class );
		$cards->cards( array( $part ) );
		$key   = KeptByStamp::key( 'card', $part );
		$entry = wp_cache_get( $key, Options::CACHE_GROUP );
		self::assertIsArray( $entry );
		foreach ( $entry['cards'] as $context => $card ) {
			unset( $entry['cards'][ $context ]['layer'] );
		}
		wp_cache_set( $key, $entry, Options::CACHE_GROUP );
		self::assertSame( array(), $this->kept()->of( $part ) );
		self::assertSame( 1, self::built( static fn() => $cards->cards( array( $part ) ) ), 'the card without its layer image is read again' );
		self::assertSame( array( $part => $image ), $this->kept()->of( $part ) );
	}

	public function test_a_variation_with_no_layer_image_gives_its_products(): void {
		$image  = LayerFiles::attachment( 54, 204 );
		$parent = new WC_Product_Variable();
		$parent->set_name( 'Two widths' );
		$parent->update_meta_data( Options::META_LAYER, (string) $image );
		$parent->save();
		$variation = new WC_Product_Variation();
		$variation->set_parent_id( $parent->get_id() );
		$variation->set_regular_price( '65' );
		$variation->set_attributes( array( 'width' => '8.0' ) );
		$id = $variation->save();
		$this->service( PartCards::class )->cards( array( $id ) );
		self::assertSame( array( $id => $image ), $this->kept()->of( $id ) );
	}

	public function test_the_layer_images_are_read_from_kept_cards_and_the_rest_from_the_shop(): void {
		$images = array( LayerFiles::attachment( 54, 204 ), LayerFiles::attachment( 54, 204 ) );
		$carded = self::part( 'Carded', $images[0] );
		$plain  = self::part( 'Carded, none' );
		$other  = self::part( 'Not carded', $images[1] );
		$this->service( PartCards::class )->cards( array( $carded, $plain ) );
		$layers = $this->service( LayerImages::class );
		$found  = array();
		self::assertSame( 1, self::built( static function () use ( $layers, $carded, $plain, $other, &$found ): void {
			$found = $layers->attachments( $carded, $plain, $other );
		} ), 'only the part with no card kept is built' );
		self::assertEqualsCanonicalizing(
			array(
				$carded => $images[0],
				$other  => $images[1],
			),
			$found
		);
	}
}
