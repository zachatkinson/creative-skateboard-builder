<?php
/**
 * The parts' looks, kept for each price context.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Adapter;

use CreativeBranding\SkateboardBuilder\Adapter\Products;
use CreativeBranding\SkateboardBuilder\Adapter\WooPartLooks;
use CreativeBranding\SkateboardBuilder\Port\PartFacts;
use CreativeBranding\SkateboardBuilder\Port\PriceContext;
use CreativeBranding\SkateboardBuilder\Port\ProductMeta;
use PHPUnit\Framework\Attributes\CoversMethod;
use PHPUnit\Framework\TestCase;

/**
 * D-208: the container's additions give the looks the price context a request runs in. The integration suite's
 * WooPartLooksTest proves the looks themselves against WooCommerce's products, so this covers withPrices() alone.
 */
#[CoversMethod( WooPartLooks::class, 'withPrices' )]
final class WooPartLooksTest extends TestCase {

	public function test_each_copy_reads_its_own_price_context_and_leaves_the_looks_it_came_from_as_they_were(): void {
		$context = static fn( string $key ): PriceContext => new class( $key ) implements PriceContext {
			public int $asked = 0;

			public function __construct( private string $key ) {}

			public function key(): string {
				++$this->asked;
				return $this->key;
			}
		};
		$retail    = $context( 'retail' );
		$wholesale = $context( 'wholesale' );
		$looks     = ( new WooPartLooks( new Products(), $this->createStub( ProductMeta::class ), $this->createStub( PartFacts::class ) ) )->withPrices( $retail );
		$trade     = $looks->withPrices( $wholesale );

		self::assertSame( array(), $looks->looks( array() ) );
		self::assertSame( array(), $trade->looks( array() ) );
		self::assertSame( array( 1, 1 ), array( $retail->asked, $wholesale->asked ), 'each copy its own context' );
	}
}
