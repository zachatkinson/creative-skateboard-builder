<?php
/**
 * The builds a request has judged, until their lines are in the cart.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service;

use CreativeBranding\SkateboardBuilder\Service\Build;
use CreativeBranding\SkateboardBuilder\Service\BuildAttach;
use CreativeBranding\SkateboardBuilder\Service\BuildCheck;
use CreativeBranding\SkateboardBuilder\Service\ShopFit;
use CreativeBranding\SkateboardBuilder\Service\TakenBuilds;
use CreativeBranding\SkateboardBuilder\Service\Verdict;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Shop;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeMoney;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\CountingUuids;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryCart;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryKits;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryShopSettings;
use PHPUnit\Framework\TestCase;

/**
 * The cohesion review's C-63 (D-1223): BuildCart judges a build in BuildCheck and attaches its lines in
 * BuildAttach, and the two meet only in TakenBuilds.
 */
final class TakenBuildsTest extends TestCase {

	private static function build( string $id, int $kit = 77 ): Build {
		return new Build( $id, $kit, array( 'deck' => 103 ), array( 'deck' => 1 ), false );
	}

	public function test_a_build_is_held_from_being_taken_until_it_is_claimed_once(): void {
		$taken = new TakenBuilds();
		self::assertFalse( $taken->admits( 77 ) );
		self::assertNull( $taken->claim( self::build( 'a' ) ), 'never taken' );

		$taken->take( self::build( 'a' ), '' );
		$taken->take( self::build( 'b' ), 'old-build' );
		self::assertTrue( $taken->admits( 77 ) );
		self::assertFalse( $taken->admits( 78 ) );
		self::assertSame( 'old-build', $taken->claim( self::build( 'b' ) ), 'with the build it replaces' );
		self::assertNull( $taken->claim( self::build( 'b' ) ), 'once' );
		self::assertTrue( $taken->admits( 77 ), 'a still waits' );
		self::assertSame( '', $taken->claim( self::build( 'a' ) ) );
		self::assertFalse( $taken->admits( 77 ) );
	}

	public function test_a_verdict_is_remembered_for_the_same_asking_until_a_build_is_claimed(): void {
		$taken   = new TakenBuilds();
		$verdict = Verdict::taken( self::build( 'a' ) );
		$asking  = array( 77, array( 'deck' => 103 ), false, 1, '' );
		self::assertNull( $taken->recall( $asking ) );
		$taken->remember( $asking, $verdict );
		self::assertSame( $verdict, $taken->recall( $asking ) );
		self::assertNull( $taken->recall( array( 77, array( 'deck' => 104 ), false, 1, '' ) ) );
		$taken->take( self::build( 'a' ), '' );
		$taken->claim( self::build( 'a' ) );
		self::assertNull( $taken->recall( $asking ), 'the cart changed' );
	}

	public function test_the_check_and_the_attach_share_only_the_builds_taken(): void {
		$kits  = new InMemoryKits();
		$cart  = new InMemoryCart();
		$taken = new TakenBuilds();
		$kits->add( 77, Shop::kit(), Shop::parts() );
		$check  = new BuildCheck( $kits, $cart, new InMemoryShopSettings(), new CountingUuids(), $taken, new FakeMoney(), new ShopFit() );
		$attach = new BuildAttach( $cart, $taken );

		$build = $check->consider( 77, array( 'picks' => BuildCartTest::PICKS ), 1 )->build;
		self::assertNotNull( $build );
		self::assertTrue( $taken->admits( 77 ) );
		$key = $cart->put( 77, 1, $build->toArray() );
		self::assertNull( $attach->attach( $key ) );
		self::assertCount( 7, $cart->lines() );
		self::assertFalse( $taken->admits( 77 ) );
		self::assertNull( $check->recheck( $build ), 'still sold as it is' );
	}
}
