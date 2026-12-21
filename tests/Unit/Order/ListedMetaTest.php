<?php
/**
 * ListedMeta.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Order;

use CreativeBranding\SkateboardBuilder\Order\ListedMeta;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * The 1.13.0 audit's W4-3 (D-3917): the order screen lists every key, the plugin's underscored role too, where the
 * shopper's pages and emails leave it out (D-181); `OrderLineWords` and `GraphicLineSaid` tell them apart one way.
 */
final class ListedMetaTest extends TestCase {

	public function test_a_listed_metas_key_is_its_stored_key_and_empty_where_it_has_none(): void {
		self::assertSame( '_cbuild_line_assembly', ListedMeta::key( (object) array( 'key' => '_cbuild_line_assembly' ) ) );
		self::assertSame( '7', ListedMeta::key( (object) array( 'key' => 7 ) ) );
		self::assertSame( '', ListedMeta::key( (object) array( 'key' => array( 'a' ) ) ) );
		self::assertSame( '', ListedMeta::key( (object) array( 'value' => 'yes' ) ) );
		self::assertSame( '', ListedMeta::key( array( 'key' => 'yes' ) ) );
		self::assertSame( '', ListedMeta::key( null ) );
	}

	public function test_the_keys_keep_each_metas_id_and_the_order_screen_is_the_one_listing_the_role(): void {
		$keys = ListedMeta::keys(
			array(
				12 => (object) array( 'key' => Options::ORDER_ROLE ),
				15 => 'not a meta',
			)
		);
		self::assertSame(
			array(
				12 => Options::ORDER_ROLE,
				15 => '',
			),
			$keys
		);
		self::assertTrue( ListedMeta::onScreen( $keys ) );
		self::assertFalse( ListedMeta::onScreen( array( 3 => '_cbuild_line_assembly', 4 => 'pa_size' ) ) );
		self::assertFalse( ListedMeta::onScreen( array() ) );
	}

	public function test_one_class_tells_the_order_screen_by_its_keys(): void {
		$telling = array();
		foreach ( SourceCode::files( 'src' ) as $file ) {
			if ( str_contains( SourceCode::code( $file ), 'in_array( Options::ORDER_ROLE' ) ) {
				$telling[] = $file;
			}
		}
		self::assertSame( array( 'src/Order/ListedMeta.php' ), $telling );
	}
}
