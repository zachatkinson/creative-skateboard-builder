<?php
/**
 * A graphic's item in a personal data export.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Privacy;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\Graphic;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicType;
use CreativeBranding\SkateboardBuilder\Privacy\GraphicExportItem;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

/**
 * I18N-6 (the 1.12.0 release audit, D-3742): the export's `export.json` is the item's values encoded as they are, so a
 * French size carries the no-break space, not WordPress's `&nbsp;` entity.
 */
final class GraphicExportItemTest extends TestCase {

	protected function tearDown(): void {
		unset( $GLOBALS['cbuild_test_thousands'] );
	}

	public function test_the_size_in_pixels_has_no_entity_in_french(): void {
		$GLOBALS['cbuild_test_thousands'] = '&nbsp;';
		$graphic                          = new Graphic( str_repeat( 'a', 32 ), 'user:1', GraphicType::Png, 4800, 3000, 1000, new DateTimeImmutable( '2026-12-01' ), 0 );
		$values                           = array_column( GraphicExportItem::of( $graphic, true )['data'], 'value', 'name' );
		self::assertSame( "4\u{A0}800 by 3\u{A0}000", $values['Size in pixels'] );
	}

	/**
	 * The 1.14.0 audit's ADM-505 (D-4152): the order row shows the shop's number where it is given, its ID otherwise, and
	 * none for the account's own graphic.
	 */
	public function test_the_order_row_shows_the_shops_number_where_given(): void {
		$graphic = new Graphic( str_repeat( 'a', 32 ), 'user:1', GraphicType::Png, 4800, 3000, 1000, new DateTimeImmutable( '2026-12-01' ), 0 );
		self::assertSame( 'SH-14', array_column( GraphicExportItem::of( $graphic, true, 14, 'SH-14' )['data'], 'value', 'name' )['Order'] ?? null );
		self::assertSame( '14', array_column( GraphicExportItem::of( $graphic, true, 14 )['data'], 'value', 'name' )['Order'] ?? null );
		self::assertArrayNotHasKey( 'Order', array_column( GraphicExportItem::of( $graphic, true )['data'], 'value', 'name' ) );
	}
}
