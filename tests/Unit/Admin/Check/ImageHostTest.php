<?php
/**
 * Where the shop's images are served from, named where it is not the shop's own address and a kit offers the 3D view.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\Check;

use CreativeBranding\SkateboardBuilder\Admin\Check\ImageHost;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Kit;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\KitDocuments;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * TEST-1 (D-2018, D-2140): the 3D view reads the images as pixels, which a browser refuses from another origin unless
 * it says it may, so the check names the host where the uploads are served from elsewhere.
 */
#[CoversClass( ImageHost::class )]
final class ImageHostTest extends TestCase {

	protected function tearDown(): void {
		unset( $GLOBALS['cbuild_test_uploads_url'], $GLOBALS['cbuild_test_home_url'] );
	}

	public function test_uploads_served_from_another_origin_are_named_by_their_host_where_a_kit_offers_the_3d_view(): void {
		$GLOBALS['cbuild_test_uploads_url'] = 'https://CDN.example.com/uploads';
		self::assertSame( 'CDN.example.com', ImageHost::elsewhere( array( self::kit( false ), self::kit( true ) ) ) );
		self::assertSame( '', ImageHost::elsewhere( array( self::kit( false ) ) ), 'no kit offers the 3D view' );
		self::assertSame( '', ImageHost::elsewhere( array() ) );
	}

	public function test_the_shops_own_origin_is_no_other_whatever_its_case(): void {
		$GLOBALS['cbuild_test_uploads_url'] = 'https://SHOP.test/wp-content/uploads';
		self::assertSame( '', ImageHost::elsewhere( array( self::kit( true ) ) ) );
		$GLOBALS['cbuild_test_uploads_url'] = 'https://shop.test/wp-content/uploads';
		self::assertSame( '', ImageHost::elsewhere( array( self::kit( true ) ) ) );
	}

	public function test_another_scheme_or_port_is_another_origin_and_one_with_no_host_is_none(): void {
		$GLOBALS['cbuild_test_uploads_url'] = 'http://shop.test/wp-content/uploads';
		self::assertSame( 'shop.test', ImageHost::elsewhere( array( self::kit( true ) ) ) );
		$GLOBALS['cbuild_test_uploads_url'] = 'https://shop.test:8443/wp-content/uploads';
		self::assertSame( 'shop.test', ImageHost::elsewhere( array( self::kit( true ) ) ) );
		$GLOBALS['cbuild_test_uploads_url'] = '//shop.test/uploads';
		self::assertSame( '', ImageHost::elsewhere( array( self::kit( true ) ) ), 'no scheme is https, as the shop\'s own' );
		$GLOBALS['cbuild_test_uploads_url'] = '//cdn.example.com/uploads';
		self::assertSame( 'cdn.example.com', ImageHost::elsewhere( array( self::kit( true ) ) ) );
		$GLOBALS['cbuild_test_uploads_url'] = '/wp-content/uploads';
		self::assertSame( '', ImageHost::elsewhere( array( self::kit( true ) ) ) );
	}

	public function test_an_origin_is_its_host_and_its_port_apart(): void {
		$GLOBALS['cbuild_test_home_url']    = 'https://a.test:12';
		$GLOBALS['cbuild_test_uploads_url'] = 'https://a.test1:2/uploads';
		self::assertSame( 'a.test1', ImageHost::elsewhere( array( self::kit( true ) ) ) );
		$GLOBALS['cbuild_test_uploads_url'] = 'https://a.test:13/uploads';
		self::assertSame( 'a.test', ImageHost::elsewhere( array( self::kit( true ) ) ), 'another port' );
		$GLOBALS['cbuild_test_uploads_url'] = 'https://a.test:12/uploads';
		self::assertSame( '', ImageHost::elsewhere( array( self::kit( true ) ) ), 'the same port' );
	}

	/**
	 * A kit, offering the 3D view or not, as the check is given it.
	 *
	 * @return array{name: string, kit: Kit}
	 */
	private static function kit( bool $view3d ): array {
		return array(
			'name' => 'Street kit',
			'kit'  => Kit::fromDocuments(
				KitDocuments::slots(),
				KitDocuments::rules(),
				KitDocuments::presets(),
				KitDocuments::assembly(),
				null,
				null,
				array(
					'schema_version' => 1,
					'view_3d'        => $view3d,
				)
			),
		);
	}
}
