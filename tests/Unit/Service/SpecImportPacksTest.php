<?php
/**
 * The specs import: the pack wheels column.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service;

use CreativeBranding\SkateboardBuilder\Service\SpecImport;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryWheelPacks;
use CreativeBranding\SkateboardBuilder\Tests\Support\SpecImportFixture;
use PHPUnit\Framework\TestCase;

/**
 * Spec, Admin, Import and export: a row per part, keyed on the product or variation ID, or on the SKU. An import first shows what it would change and any rows it can't read, and writes nothing until confirmed.
 */
final class SpecImportPacksTest extends TestCase {

	use SpecImportFixture;

	/**
	 * Two wheel parts and a pack, 30, the import built as this release's container builds it.
	 *
	 * @return array{0: SpecImport, 1: InMemoryWheelPacks}
	 */
	private function packed(): array {
		$packs         = new InMemoryWheelPacks();
		$packs->wheels = array( 21, 22, 30 );
		$packs->skus   = array(
			21 => 'WH-A',
			22 => '',
			30 => 'PK-1',
		);
		$this->parts->add( 21, 'WH-A', array(), 0, '', 'Wheel A' );
		$this->parts->add( 22, '', array(), 0, '', 'Wheel B' );
		$this->parts->add( 30, 'PK-1', array(), 0, '', 'Pack' );
		return array( $this->import->withPacks( $packs ), $packs );
	}

	// L2-3, D-1902: the sheet's pack_wheels column, read by SKU or id:, planned as a change and written in the job; a row
	// without it, or an import built without the packs, leaves every pack as it is.
	public function test_the_pack_wheels_column_is_planned_and_written_and_left_where_it_is_not_read(): void {
		[ $packed, $packs ] = $this->packed();
		$plain              = $this->import;
		$this->import       = $packed;
		$packed->read( "id,pack_wheels\n30,\"WH-A, id:22\"\n7,\n" );
		$plan = $this->plan();
		self::assertSame(
			array(
				array(
					'key'  => 'pack_wheels',
					'from' => '',
					'to'   => 'WH-A, id:22',
				),
			),
			$plan[0]['changes']
		);
		self::assertSame( array( 21, 22 ), $plan[0]['pack'] );
		self::assertNull( $plan[1]['pack'], 'an empty cell leaves the pack' );
		$this->confirmAndRun();
		self::assertSame( array( array( 30, array( 21, 22 ) ) ), $packs->written, 'the import keeps the tick' );

		$packs->written = array();
		$packed->read( "id,deck_width\n7,8.25\n" );
		$this->confirmAndRun();
		self::assertSame( array(), $packs->written, 'a sheet without the column writes no pack' );

		$this->import = $plain;
		$plain->read( "id,pack_wheels\n30,WH-A\n" );
		self::assertSame( array(), $this->plan()[0]['changes'], 'built without the packs, as 1.7.0\'s container builds it, the column is passed over' );
		$this->confirmAndRun();
		self::assertSame( array(), $packs->written );
	}

	// L2-3, D-1901: a wheel that isn't one, the pack itself and a name no product has refuse the row whole.
	public function test_a_pack_that_lists_what_it_cannot_refuses_the_row(): void {
		[ $packed ] = $this->packed();
		$this->import = $packed;
		$packed->read( "id,pack_wheels\n30,\"WH-A, DK-7750\"\n21,WH-A\n22,NO-SUCH\n" );
		$plan = $this->plan();
		self::assertSame( array( 'pack_wheels:pack_not_wheel' ), self::codes( $plan[0] ) );
		self::assertSame( array( 'pack_wheels:pack_itself' ), self::codes( $plan[1] ) );
		self::assertSame( array( 'pack_wheels:part_missing' ), self::codes( $plan[2] ) );
	}
}
