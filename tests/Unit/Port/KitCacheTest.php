<?php
/**
 * What is kept of the kits' parts, a port of its own.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Port;

use CreativeBranding\SkateboardBuilder\Container;
use CreativeBranding\SkateboardBuilder\Hooks\CardHooks;
use CreativeBranding\SkateboardBuilder\Port\KitCache;
use CreativeBranding\SkateboardBuilder\Port\Kits;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionProperty;

/**
 * The 1.6.0 audit's S2-19: `Port\Kits` had 14 methods, three of them telling what is kept of the parts that a part or a
 * term moved. They are `Port\KitCache` (D-1823). Kits keeps the two the previous release's container still reaches
 * through `Adapter\WooKits`, `@api` until they go in 1.14.0 (src/Port/Kits.php; D-1610, D-2015, D-3686).
 */
final class KitCacheTest extends TestCase {

	public function test_the_cache_is_a_port_of_its_own(): void {
		$methods = array_map( static fn( \ReflectionMethod $method ): string => $method->getName(), ( new ReflectionClass( KitCache::class ) )->getMethods() );
		self::assertSame( array( 'forget', 'warm', 'termMoved' ), $methods );
	}

	public function test_kits_keeps_only_what_the_previous_release_calls_through_it(): void {
		$kits = new ReflectionClass( Kits::class );
		self::assertFalse( $kits->hasMethod( 'termMoved' ), '1.6.0 never asked Port\Kits for it' );
		foreach ( array( 'forget', 'warm' ) as $method ) {
			self::assertStringContainsString( '@api', (string) $kits->getMethod( $method )->getDocComment(), $method );
		}
	}

	public function test_the_kits_and_their_cache_are_one_object(): void {
		$container = new Container();
		self::assertSame( $container->get( Kits::class ), $container->get( KitCache::class ) );
	}

	public function test_the_card_hooks_are_given_the_cache(): void {
		$container = new Container();
		$hooks     = $container->get( CardHooks::class );
		$kits      = ( new ReflectionProperty( CardHooks::class, 'kits' ) )->getValue( $hooks );
		self::assertIsCallable( $kits );
		self::assertSame( $container->get( KitCache::class ), $kits() );
	}
}
