<?php
/**
 * What a kit's slots offer, a port of its own.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Port;

use CreativeBranding\SkateboardBuilder\Adapter\WooKitOffers;
use CreativeBranding\SkateboardBuilder\Adapter\WooKits;
use CreativeBranding\SkateboardBuilder\Port\KitOffers;
use CreativeBranding\SkateboardBuilder\Port\Kits;
use CreativeBranding\SkateboardBuilder\Service\KitEditor\Notes;
use CreativeBranding\SkateboardBuilder\Service\KitEditor\PresetCheck;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

/**
 * The 1.8.0 release audit's COH-16 (D-2051): `Port\Kits` held three jobs, reading the kits, what their slots offer,
 * and what is kept of the parts, and `WooKits` answered all three in 583 lines. The cache is `Port\KitCache` (D-1823);
 * the offers are `Port\KitOffers`, answered by `Adapter\WooKitOffers`. `Kits` extends `KitOffers`, so it keeps every
 * method a caller of the previous release reaches through it (its container, `tests/Fixtures/previous-release`, lists
 * `Adapter\WooKits` as `Kits`), and a caller that needs only the offers is given the narrower port.
 */
final class KitOffersTest extends TestCase {

	private const OFFERS = array( 'candidates', 'parts', 'offered', 'together', 'picked' );

	public function test_the_offers_are_a_port_of_their_own(): void {
		$methods = array_map( static fn( \ReflectionMethod $method ): string => $method->getName(), ( new ReflectionClass( KitOffers::class ) )->getMethods() );
		self::assertSame( self::OFFERS, $methods );
	}

	public function test_kits_stays_whole_for_the_previous_releases_container_and_is_the_narrower_port_too(): void {
		$kits = new ReflectionClass( Kits::class );
		self::assertTrue( $kits->isSubclassOf( KitOffers::class ) );
		foreach ( self::OFFERS as $method ) {
			self::assertTrue( $kits->hasMethod( $method ), $method . ' is still a method of Kits, which the previous release\'s callers reach it through' );
		}
	}

	public function test_the_adapters_offers_are_a_class_of_their_own(): void {
		self::assertTrue( ( new ReflectionClass( WooKitOffers::class ) )->implementsInterface( KitOffers::class ) );
		$kits = new ReflectionClass( WooKits::class );
		self::assertFalse( $kits->hasProperty( 'held' ), 'the slots\' parts held while work is done together are the offers\' own' );
		self::assertFalse( $kits->hasMethod( 'offeredNow' ) );
	}

	public function test_the_kit_editors_checks_that_read_only_offers_are_given_the_offers(): void {
		foreach ( array( PresetCheck::class, Notes::class ) as $check ) {
			$type = ( new \ReflectionMethod( $check, '__construct' ) )->getParameters()[0]->getType();
			self::assertSame( KitOffers::class, $type instanceof \ReflectionNamedType ? $type->getName() : '', $check );
		}
	}
}
