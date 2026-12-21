<?php
/**
 * The size the builder's picture draws a part at.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service;

use CreativeBranding\SkateboardBuilder\Domain\Measure\Measure;
use CreativeBranding\SkateboardBuilder\Domain\Spec\Origin;
use CreativeBranding\SkateboardBuilder\Domain\Spec\Reading;
use CreativeBranding\SkateboardBuilder\Domain\Spec\SpecKey;
use CreativeBranding\SkateboardBuilder\Service\DrawnSize;
use CreativeBranding\SkateboardBuilder\Service\SpecIndexer;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeClock;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryShopSettings;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemorySpecIndex;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemorySpecSource;
use PHPUnit\Framework\TestCase;

/**
 * The whole service read's W2-2 (D-3927): the import's page, the Part specs panel and the cut-out's rule each worked out
 * the first drawn slot, and two of them the size from it; `DrawnSize` is the one home.
 */
final class DrawnSizeTest extends TestCase {

	public function test_the_first_slot_is_the_first_the_picture_draws_in_its_order(): void {
		self::assertSame( 'deck', DrawnSize::slot( array( 'bearings', 'trucks', 'deck' ) ), 'the deck, drawn before the trucks' );
		self::assertSame( 'trucks', DrawnSize::slot( array( 'bearings', 'trucks' ) ) );
		self::assertNull( DrawnSize::slot( array( 'bearings', 'hardware' ) ) );
		self::assertNull( DrawnSize::slot( array() ) );
	}

	public function test_the_size_is_read_from_the_parts_specs_in_use(): void {
		$indexer = new SpecIndexer(
			new InMemorySpecIndex(),
			new InMemoryShopSettings(),
			new FakeClock(),
			new InMemorySpecSource(
				array(
					7 => array(
						Reading::of( SpecKey::DeckWidth, Measure::inches( 85000 ), Origin::Field ),
						Reading::of( SpecKey::DeckLength, Measure::inches( 320000 ), Origin::Field ),
						Reading::of( SpecKey::AxleWidth, Measure::inches( 80000 ), Origin::Field ),
					),
				)
			)
		);
		$sourced = $indexer->resolve( 7, 8 );
		self::assertSame( array( 2159000, 8128000 ), DrawnSize::of( 'deck', $sourced[7] ) );
		self::assertSame( 2032000, DrawnSize::of( 'trucks', $sourced[7] )[0] ?? null );
		self::assertNull( DrawnSize::of( 'deck', $sourced[8] ), 'no spec, no size' );
	}
}
