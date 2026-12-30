<?php
/**
 * The state route's settings, read from the shop's settings.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service;

use CreativeBranding\SkateboardBuilder\Domain\Kit\BuildTerms;
use CreativeBranding\SkateboardBuilder\Port\ShopSettings;
use CreativeBranding\SkateboardBuilder\Service\RouteTerms;
use CreativeBranding\SkateboardBuilder\Service\ShopRoute;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryShopSettings;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * D-4240: the route reads its rate limit and proxy header from the settings' own store, not through the build terms,
 * which hold neither from 1.15.0 (D-4120); settings that cannot answer for the route, 1.14.0's object in the request
 * that replaces the files, read as the defaults.
 */
#[CoversClass( ShopRoute::class )]
final class ShopRouteTest extends TestCase {

	public function test_the_route_reads_its_own_settings_as_stored(): void {
		$settings        = new InMemoryShopSettings();
		$settings->route = array(
			RouteTerms::RATE  => 300,
			RouteTerms::PROXY => 'X-Forwarded-For',
		);
		$route           = ShopRoute::of( $settings );
		self::assertSame( array( 300, 'X-Forwarded-For' ), array( $route->rateLimit, $route->proxyHeader ) );
		$settings->route = array( RouteTerms::RATE => 9 );
		self::assertSame( RouteTerms::RATE_DEFAULT, ShopRoute::of( $settings )->rateLimit, 'one it does not take is the default' );
	}

	public function test_settings_that_cannot_answer_for_the_route_read_as_the_defaults(): void {
		$settings = $this->createStub( ShopSettings::class );
		$settings->method( 'terms' )->willReturn( BuildTerms::read( array( 'rate_limit' => 300 ) ) );
		$route = ShopRoute::of( $settings );
		self::assertSame( array( RouteTerms::RATE_DEFAULT, '' ), array( $route->rateLimit, $route->proxyHeader ) );
	}
}
