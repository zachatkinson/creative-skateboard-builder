<?php
/**
 * Each kit saved before 1.10.0 keeps its switches as its own.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Install;

use CreativeBranding\SkateboardBuilder\Domain\Kit\KitSettings;
use CreativeBranding\SkateboardBuilder\Domain\Kit\ShopSwitches;
use CreativeBranding\SkateboardBuilder\Install\Migrations\Cursor;
use CreativeBranding\SkateboardBuilder\Install\Migrations\KitSwitchesMigration;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryKitMeta;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * D-2492: the update writes each kit's current switch values as its own, so no shop's builder changes, and the shop's
 * defaults reach only the kits set to follow them. D-2495: "Your own graphic" stays off on a kit saved before 1.10.0.
 * The rollback: 1.9.0 reads every kit as before (its KitSettings is this release's, which gains no member, D-1351).
 */
final class KitSwitchesMigrationTest extends TestCase {

	private const SLOTS = array(
		'schema_version' => 1,
		'slots'          => array( array( 'key' => 'deck', 'label' => 'Deck' ) ),
	);

	/**
	 * The kits after the migration has run.
	 *
	 * @param array<int, array<string, array<string, mixed>>> $kits The kits' documents, by kit and meta key.
	 */
	private static function migrated( array $kits ): InMemoryKitMeta {
		$meta      = new InMemoryKitMeta( $kits );
		$migration = new KitSwitchesMigration( $meta );
		self::assertSame( 'kit_switches_1', $migration->key() );
		self::assertTrue( $migration->run( Cursor::start() )->done );
		return $meta;
	}

	public function test_each_set_up_kit_is_written_and_the_others_are_left(): void {
		$follows = array(
			'schema_version' => 1,
			'shop_switches'  => array( 'guide' ),
			'guide'          => true,
		);
		$meta    = self::migrated(
			array(
				3 => array( Options::META_KIT_SLOTS => self::SLOTS ),
				4 => array(),
				5 => array(
					Options::META_KIT_SLOTS    => self::SLOTS,
					Options::META_KIT_SETTINGS => $follows,
				),
				6 => array(
					Options::META_KIT_SLOTS    => self::SLOTS,
					Options::META_KIT_SETTINGS => array( 'schema_version' => 1, 'guide' => 'yes' ),
				),
				7 => array(
					Options::META_KIT_SLOTS    => self::SLOTS,
					Options::META_KIT_SETTINGS => array( 'schema_version' => 1, 'picks' => false ),
				),
			)
		);
		self::assertSame( array( array( 3, Options::META_KIT_SETTINGS ), array( 7, Options::META_KIT_SETTINGS ) ), $meta->writes, 'kit 4 has no slots, so it is new; kit 5 was saved by 1.10.0; kit 6 is refused as 1.9.0 refuses it' );
		self::assertSame( $follows, $meta->read( 5, Options::META_KIT_SETTINGS ) );
		self::assertSame( array(), $meta->read( 3, Options::META_KIT_SETTINGS )['shop_switches'] ?? null );
		self::assertFalse( $meta->read( 7, Options::META_KIT_SETTINGS )['picks'] ?? null );

		$again = new KitSwitchesMigration( $meta );
		$meta->writes = array();
		$again->run( Cursor::start() );
		self::assertSame( array(), $meta->writes, 'run again, it writes nothing' );
	}

	/**
	 * Each switch, with what a kit that leaves it out reads and a value that kit may have set.
	 *
	 * @return iterable<string, array{string, bool|string, bool|string}>
	 */
	public static function switches(): iterable {
		foreach ( ShopSwitches::SWITCHES as $key ) {
			yield $key => match ( $key ) {
				'board_view'  => array( $key, '2d', '3d' ),
				'own_graphic' => array( $key, false, true ),
				default       => array( $key, true, false ),
			};
		}
	}

	#[DataProvider( 'switches' )]
	public function test_each_switch_keeps_what_the_kit_reads_and_follows_no_shop_default( string $key, bool|string $left, bool|string $set ): void {
		$before = array(
			'schema_version' => 1,
			$key             => $set,
		);
		if ( 'board_view' === $key ) {
			$before['view_3d'] = true;
		}
		$meta = self::migrated(
			array(
				1 => array( Options::META_KIT_SLOTS => self::SLOTS ),
				2 => array(
					Options::META_KIT_SLOTS    => self::SLOTS,
					Options::META_KIT_SETTINGS => $before,
				),
			)
		);
		$none = $meta->read( 1, Options::META_KIT_SETTINGS ) ?? array();
		$own  = $meta->read( 2, Options::META_KIT_SETTINGS ) ?? array();
		self::assertSame( $left, $none[ $key ], 'a kit with no settings: as it read' );
		self::assertSame( $set, $own[ $key ], 'a kit that set it: as it set it' );
		foreach ( array( 'Your own graphic on, the board in 3D' => array( 'own_graphic' => true, 'board_view' => '3d' ), 'each off' => array_fill_keys( ShopSwitches::SWITCHES, false ) + array( 'board_view' => '2d' ) ) as $case => $defaults ) {
			$shop = ShopSwitches::read( array( 'switch_defaults' => $defaults ) );
			self::assertSame( $none, $shop->applied( $none ), $case . ': no shop default reaches the kit with no settings' );
			self::assertSame( $own, $shop->applied( $own ), $case . ': nor the kit that set it' );
		}
		// The rollback: 1.9.0 reads each kit as it did before the update.
		self::assertEquals( KitSettings::fromDocument( null ), KitSettings::fromDocument( $none ) );
		self::assertEquals( KitSettings::fromDocument( $before ), KitSettings::fromDocument( $own ) );
	}
}
