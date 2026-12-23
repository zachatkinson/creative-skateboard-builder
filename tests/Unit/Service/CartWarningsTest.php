<?php
/**
 * A cart build's warnings.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service;

use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Domain\Rule\MessageCode;
use CreativeBranding\SkateboardBuilder\Service\Build;
use CreativeBranding\SkateboardBuilder\Service\CartWarnings;
use CreativeBranding\SkateboardBuilder\Service\PicksValidation;
use CreativeBranding\SkateboardBuilder\Service\ShopFit;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Shop;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryKits;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * #410 (D-4095): the warnings of a build in the cart, read as the cart's check reads it; none where its kit no longer
 * reads.
 */
#[CoversClass( CartWarnings::class )]
#[CoversClass( PicksValidation::class )]
final class CartWarningsTest extends TestCase {

	private const int KIT = 77;

	public function test_a_cart_builds_warnings_are_the_engines_and_none_where_its_kit_is_gone(): void {
		$kits = new InMemoryKits();
		$kits->add( self::KIT, Shop::kit(), Shop::parts() );
		$warnings = new CartWarnings( $kits, new ShopFit() );
		$picks    = array( SlotKey::DECK => 101, SlotKey::TRUCKS => 139, SlotKey::WHEELS => 303, SlotKey::BEARINGS => 501, SlotKey::HARDWARE => 601, SlotKey::GRIP => 701 );
		$build    = new Build( 'b-1', self::KIT, $picks, array_map( static fn(): int => 1, $picks ), false );
		$warned   = $warnings->of( $build );
		self::assertSame( array( SlotKey::WHEELS ), array_keys( $warned ) );
		self::assertSame( array( MessageCode::WheelNeedsRiser ), array_column( $warned[ SlotKey::WHEELS ], 'code' ) );
		self::assertSame( array(), $warnings->of( new Build( 'b-2', self::KIT, array( SlotKey::WHEELS => 301 ) + $picks, array_map( static fn(): int => 1, $picks ), false ) ), 'wheels that fit' );
		$kits->hidden = array( self::KIT );
		self::assertSame( array(), $warnings->of( $build ), 'a kit the shop no longer shows' );
		self::assertSame( array(), $warnings->of( new Build( 'b-3', 78, $picks, array(), false ) ), 'a kit that is gone' );
	}
}
