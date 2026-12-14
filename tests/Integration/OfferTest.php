<?php
/**
 * The Catalogue check's offer reads the parts picked together.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Admin\Check\Offer;
use CreativeBranding\SkateboardBuilder\Port\PartsKeptOut;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;

/**
 * The 1.6.0 audit's S14-5: the parts one press offers, up to a hundred, and their products are read together before
 * each is asked whether the user may edit it, not one query a part.
 */
final class OfferTest extends IntegrationTestCase {

	public function test_the_parts_picked_and_their_products_are_read_together(): void {
		$ids = array();
		for ( $n = 1; $n <= 20; $n++ ) {
			$product = new \WC_Product_Variable();
			$product->set_name( 'Kept trucks ' . $n );
			$product->save();
			$size = new \WC_Product_Variation();
			$size->set_parent_id( $product->get_id() );
			$size->save();
			$ids[] = (string) $size->get_id();
			$ids[] = (string) self::factory()->post->create( array( 'post_type' => 'product' ) );
		}
		$asked = array();
		$kept  = new class( $asked ) implements PartsKeptOut {
			/**
			 * The parts it was asked to offer.
			 *
			 * @param list<int> $asked Filled as it is asked.
			 */
			public function __construct( public array &$asked ) {}

			public function keptOut( int ...$parts ): array {
				return array();
			}

			public function offer( int ...$parts ): array {
				$this->asked = $parts;
				return $parts;
			}
		};
		wp_cache_flush();
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'shop_manager' ) ) );
		$before = get_num_queries();
		$done   = ( new Offer( $kept ) )->picked( $ids );
		$took   = get_num_queries() - $before;

		self::assertSame( array( 'offered' => 40, 'left' => 0 ), $done );
		self::assertSame( array_map( 'intval', $ids ), $asked, 'each part the manager may edit, in the order picked' );
		self::assertLessThan( 20, $took, 'the parts and their products read together, not a query a part' );
		// The 1.10.0 audit's ALL-P-4 (D-3278): under 20 let a query a part back in up to 19 parts. Ten parts and thirty
		// others, each from a cold cache, take the same queries.
		$count = static function ( array $some ) use ( $kept ): int {
			wp_cache_flush();
			$before = get_num_queries();
			( new Offer( $kept ) )->picked( $some );
			return get_num_queries() - $before;
		};
		$ten    = $count( array_slice( $ids, 0, 10 ) );
		$thirty = $count( array_slice( $ids, 10 ) );
		self::assertSame( $ten, $thirty, sprintf( '%d queries for ten parts, %d for thirty', $ten, $thirty ) );

		$asked = array();
		self::assertSame( array( 'offered' => 0, 'left' => 0 ), ( new Offer( $kept ) )->picked( array( $ids[0] . "\n", ' ' . $ids[1], '0', 'x' ) ), 'an ID with anything after its last digit is no part (S2-14)' );
		self::assertSame( array( 'offered' => 0, 'left' => 0 ), ( new Offer( $kept ) )->picked( array( '1000000000000000000', '9999999999999999999' ) ), 'nineteen digits are no part, as Domain\\Kit\\PostId reads one (COH-3)' );
	}
}
