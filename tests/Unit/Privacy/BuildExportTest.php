<?php
/**
 * A saved build as an export item, from the build and its parts' names.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Privacy;

use CreativeBranding\SkateboardBuilder\Domain\Saved\SavedBuild;
use CreativeBranding\SkateboardBuilder\Domain\Saved\SavedPrices;
use CreativeBranding\SkateboardBuilder\Privacy\BuildExport;
use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * TEST-1 (D-2141): the build's name, kit, parts, assembly, the prices it was saved at in their decimals, and both
 * times as the site writes them, in its zone (D-2231).
 */
#[CoversClass( BuildExport::class )]
final class BuildExportTest extends TestCase {

	/**
	 * The build as an item.
	 *
	 * @return array<string, mixed>
	 */
	private static function item( ?SavedPrices $prices, bool $assembly = true, int $shop = 2 ): array {
		$utc   = new DateTimeZone( 'UTC' );
		$build = new SavedBuild( 'u-1', 7, 900, array( 'deck' => 101, 'trucks' => 149 ), $assembly, 'Street', new DateTimeImmutable( '2026-11-01 12:00:05', $utc ), new DateTimeImmutable( '2026-11-02 08:30:00', $utc ), $prices );
		return BuildExport::item(
			$build,
			static fn( int $id ): string => 'Product ' . $id,
			static fn( float $amount, string $currency, int $decimals ): string => sprintf( '%s %s/%d', $currency, var_export( $amount, true ), $decimals ),
			$shop
		);
	}

	public function test_a_build_is_its_name_kit_parts_assembly_prices_and_times(): void {
		self::assertSame(
			array(
				'group_id'          => 'cbuild-saved-builds',
				'group_label'       => 'Saved builds',
				'group_description' => 'Builds saved under My builds.',
				'item_id'           => 'cbuild-build-u-1',
				'data'              => array(
					array(
						'name'  => 'Name',
						'value' => 'Street',
					),
					array(
						'name'  => 'Kit',
						'value' => 'Product 900',
					),
					array(
						'name'  => 'Parts',
						'value' => 'Product 101 and Product 149',
					),
					array(
						'name'  => 'Assembly',
						'value' => 'Yes',
					),
					array(
						'name'  => 'Prices when saved',
						'value' => 'Product 101: CAD 60.5/2 and grip: CAD 8.0/2',
					),
					array(
						'name'  => 'Total when saved',
						'value' => 'CAD 68.5/2',
					),
					array(
						'name'  => 'Saved first',
						'value' => '2026-11-01 at 12:00',
					),
					array(
						'name'  => 'Saved last',
						'value' => '2026-11-02 at 08:30',
					),
				),
			),
			self::item(
				new SavedPrices(
					'CAD',
					array(
						'deck' => 6050,
						'grip' => 800,
					),
					6850,
					2
				)
			)
		);
	}

	// Audit #13 (D-2231): the times in the site's own formats and zone, as WordPress's report gives its own.
	public function test_the_times_are_said_in_the_sites_formats_and_zone(): void {
		$GLOBALS['cbuild_test_options']  = array(
			'date_format' => 'F j, Y',
			'time_format' => 'g:i a',
		);
		$GLOBALS['cbuild_test_timezone'] = 'America/Toronto';
		try {
			$data = self::item( null )['data'];
		} finally {
			unset( $GLOBALS['cbuild_test_options'], $GLOBALS['cbuild_test_timezone'] );
		}
		self::assertSame(
			array( 'November 1, 2026 at 7:00 am', 'November 2, 2026 at 3:30 am' ),
			array_column( array_slice( $data, -2 ), 'value' )
		);
	}

	public function test_prices_saved_with_no_decimals_are_read_in_the_shops_and_a_build_with_none_has_none(): void {
		$data = self::item( new SavedPrices( 'JPY', array( 'deck' => 6050 ), 6050 ), false, 0 )['data'];
		self::assertSame( array( 'No', 'Product 101: JPY 6050.0/0', 'JPY 6050.0/0' ), array( $data[3]['value'] ?? null, $data[4]['value'] ?? null, $data[5]['value'] ?? null ) );
		self::assertSame( 'JPY 60.5/2', self::item( new SavedPrices( 'JPY', array(), 6050 ), true, 2 )['data'][5]['value'] ?? null );
		self::assertSame( 'JPY 6.05/3', self::item( new SavedPrices( 'JPY', array(), 6050, 3 ), true, 2 )['data'][5]['value'] ?? null );
		self::assertSame( array( 'Name', 'Kit', 'Parts', 'Assembly', 'Saved first', 'Saved last' ), array_column( self::item( null )['data'], 'name' ) );
	}

	/**
	 * A build saved with decimals below nothing, as only a forged or broken row holds, is read as `MinorUnits::to()`
	 * reads any amount, at none, where the export took it times ten (the 1.14.0 audit's DOM-10; D-1211, one place
	 * applies the currency's decimals). It covers the total and a line; the shop's own decimals are the test above.
	 */
	public function test_prices_saved_with_decimals_below_nothing_are_read_at_none(): void {
		$data = self::item( new SavedPrices( 'JPY', array( 'deck' => 6050 ), 6050, -1 ), true, 2 )['data'];
		self::assertSame( array( 'Product 101: JPY 6050.0/0', 'JPY 6050.0/0' ), array( $data[4]['value'] ?? null, $data[5]['value'] ?? null ) );
	}
}
