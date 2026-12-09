<?php
/**
 * SavedBuild.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain\Saved;

use CreativeBranding\SkateboardBuilder\Domain\Saved\KeptBuild;
use CreativeBranding\SkateboardBuilder\Domain\Saved\SavedArt;
use CreativeBranding\SkateboardBuilder\Domain\Saved\SavedBuild;
use CreativeBranding\SkateboardBuilder\Domain\Saved\SavedPrices;
use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\TestCase;

/**
 * Spec (configurator): A saved build that has changed (D-254), "What's kept": each part's price and its currency.
 */
final class SavedBuildTest extends TestCase {

	public function test_a_build_saved_again_takes_its_new_prices_and_one_renamed_keeps_its_own(): void {
		$then   = new DateTimeImmutable( '2026-11-01', new DateTimeZone( 'UTC' ) );
		$now    = new DateTimeImmutable( '2026-11-19', new DateTimeZone( 'UTC' ) );
		$prices = new SavedPrices( 'CAD', array( 'deck' => 6000 ), 6000 );
		$build  = new SavedBuild( 'a', 7, 9, array( 'deck' => 101 ), true, 'Mine', $then, $then, $prices );
		self::assertSame( $prices, $build->with( 9, array( 'deck' => 101 ), true, 'Renamed', $now )->prices, 'kept' );
		$again = new SavedPrices( 'CAD', array( 'deck' => 6500 ), 6500 );
		self::assertSame( $again, $build->with( 9, array( 'deck' => 102 ), true, 'Mine', $now, $again )->prices, 'saved again' );
		self::assertNull( ( new SavedBuild( 'b', 7, 9, array(), true, '', $then, $then ) )->prices, 'saved before 1.0.0' );
	}

	public function test_prices_are_kept_as_a_plain_array_and_read_back_only_when_whole(): void {
		$prices = new SavedPrices( 'CAD', array( 'deck' => 6000 ), 6900 );
		self::assertSame( array( 'currency' => 'CAD', 'lines' => array( 'deck' => 6000 ), 'total' => 6900 ), $prices->toArray() );
		self::assertEquals( $prices, SavedPrices::fromArray( $prices->toArray() ) );
		self::assertEquals( new SavedPrices( 'CAD', array(), 0 ), SavedPrices::fromArray( array( 'currency' => 'CAD', 'total' => 0 ) ), 'a build of no lines' );
		foreach ( array(
			'none'                 => null,
			'not an array'         => 'CAD',
			'no currency'          => array( 'lines' => array(), 'total' => 1 ),
			'an empty currency'    => array( 'currency' => '', 'lines' => array(), 'total' => 1 ),
			'a total in text'      => array( 'currency' => 'CAD', 'lines' => array(), 'total' => '1' ),
			'a line in text'       => array( 'currency' => 'CAD', 'lines' => array( 'deck' => '60' ), 'total' => 60 ),
			'a line by number'     => array( 'currency' => 'CAD', 'lines' => array( 6000 ), 'total' => 6000 ),
			'lines that are none'  => array( 'currency' => 'CAD', 'lines' => 'deck', 'total' => 6000 ),
		) as $why => $kept ) {
			self::assertNull( SavedPrices::fromArray( $kept ), $why );
		}
	}

	// SEC-13 (D-1771): from 1.7.0 the decimals go with the prices; one saved before has none.
	public function test_the_decimals_are_kept_with_the_prices_where_known(): void {
		$prices = new SavedPrices( 'JPY', array( 'deck' => 6000 ), 6900, 0 );
		self::assertSame( array( 'currency' => 'JPY', 'lines' => array( 'deck' => 6000 ), 'total' => 6900, 'decimals' => 0 ), $prices->toArray() );
		self::assertSame( 0, SavedPrices::fromArray( $prices->toArray() )?->decimals );
		self::assertSame( 3, SavedPrices::fromArray( array( 'currency' => 'BHD', 'total' => 1, 'decimals' => 3 ) )?->decimals );
		self::assertNull( ( new SavedPrices( 'CAD', array(), 0 ) )->decimals, 'saved before 1.7.0' );
		foreach ( array(
			'none'     => array( 'currency' => 'CAD', 'total' => 1 ),
			'text'     => array( 'currency' => 'CAD', 'total' => 1, 'decimals' => '2' ),
			'negative' => array( 'currency' => 'CAD', 'total' => 1, 'decimals' => -1 ),
		) as $why => $kept ) {
			$read = SavedPrices::fromArray( $kept );
			self::assertNotNull( $read, $why );
			self::assertNull( $read->decimals, $why );
		}
	}

	public function test_a_price_is_compared_only_in_the_currency_it_was_kept_in(): void {
		$prices = new SavedPrices( 'CAD', array( 'deck' => 6000 ), 6900 );
		self::assertSame( 6000, $prices->of( 'deck', 'CAD' ) );
		self::assertNull( $prices->of( 'deck', 'USD' ), 'another currency' );
		self::assertNull( $prices->of( 'trucks', 'CAD' ), 'a slot with none' );
		self::assertSame( 6900, $prices->total( 'CAD' ) );
		self::assertNull( $prices->total( 'EUR' ) );
	}

	// The cohesion review's C-80 (D-1128): the Undo copy and the table each had a serialiser of their own. A build
	// is kept as a plain array, its times in UTC to the second, and read back whole or not at all.
	// Spec review S6 (D-2150): a build keeps its placed graphic, written only where one is placed, and saving it again
	// keeps it unless the save says otherwise: false keeps it, null takes it off, another replaces it.
	public function test_a_build_keeps_its_placed_graphic_and_a_save_keeps_replaces_or_drops_it(): void {
		$then  = new DateTimeImmutable( '2026-11-01', new DateTimeZone( 'UTC' ) );
		$now   = new DateTimeImmutable( '2026-11-19', new DateTimeZone( 'UTC' ) );
		$art   = new SavedArt( 'bbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbb', '0,0,150000,0' );
		$build = new SavedBuild( '6f1c2b8e-1d5a-4c3b-9e7f-0a1b2c3d4e5f', 7, 9, array( 'deck' => 101 ), true, 'Mine', $then, $then, null, $art );
		$kept  = KeptBuild::write( $build );
		self::assertSame( array( 'token' => 'bbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbb', 'at' => '0,0,150000,0' ), $kept['art'] ?? null );
		self::assertEquals( $art, KeptBuild::read( $kept )?->art, 'read back' );
		self::assertArrayNotHasKey( 'art', KeptBuild::write( new SavedBuild( 'b', 7, 9, array(), true, '', $then, $then ) ), 'none placed, none written' );
		self::assertSame( $art, $build->with( 9, array(), true, 'Mine', $now )->art, 'kept' );
		self::assertNull( $build->with( 9, array(), true, 'Mine', $now, null, null )->art, 'taken off' );
		$other = new SavedArt( 'new', '1,2,3,4' );
		self::assertSame( $other, $build->with( 9, array(), true, 'Mine', $now, null, $other )->art, 'replaced' );
	}

	public function test_a_build_is_kept_as_a_plain_array_and_read_back_only_when_whole(): void {
		$then   = new DateTimeImmutable( '2026-11-01 08:30:15', new DateTimeZone( 'America/Toronto' ) );
		$prices = new SavedPrices( 'CAD', array( 'deck' => 6000 ), 6000 );
		$build  = new SavedBuild( '6f1c2b8e-1d5a-4c3b-9e7f-0a1b2c3d4e5f', 7, 9, array( 'deck' => 101, 'wheels' => 303 ), true, 'Mine', $then, $then->modify( '+1 hour' ), $prices );
		$kept   = KeptBuild::write( $build );
		self::assertSame(
			array(
				'uuid'     => '6f1c2b8e-1d5a-4c3b-9e7f-0a1b2c3d4e5f',
				'user'     => 7,
				'kit'      => 9,
				'picks'    => array( 'deck' => 101, 'wheels' => 303 ),
				'assembly' => true,
				'name'     => 'Mine',
				'created'  => '2026-11-01 13:30:15',
				'updated'  => '2026-11-01 14:30:15',
				'prices'   => $prices->toArray(),
			),
			$kept
		);
		$back = KeptBuild::read( $kept );
		self::assertNotNull( $back );
		self::assertSame( $kept, KeptBuild::write( $back ), 'the same build back' );
		self::assertSame( 'UTC', $back->created->getTimezone()->getName() );
		self::assertSame( '2026-11-01T13:30:15.000000+00:00', $back->created->format( 'Y-m-d\\TH:i:s.uP' ), 'to the second, nothing taken from the clock' );
		self::assertEquals( $prices, $back->prices );
		$bare = KeptBuild::read( array( 'prices' => null, 'picks' => array( 'deck' => 101, 3 => 4, 'grip' => 0, 'bolts' => '5' ) ) + $kept );
		self::assertNotNull( $bare );
		self::assertNull( $bare->prices, 'saved before 1.0.0' );
		self::assertSame( array( 'deck' => 101 ), $bare->picks, 'a pick that is no slot key to a part\'s ID is left out' );
		self::assertNull( KeptBuild::write( new SavedBuild( 'b', 7, 9, array(), false, '', $then, $then ) )['prices'] );
		foreach ( array(
			'none'                => null,
			'not an array'        => 'b',
			'no uuid'             => array( 'uuid' => '' ) + $kept,
			'a uuid by number'    => array( 'uuid' => 5 ) + $kept,
			'a user in text'      => array( 'user' => '7' ) + $kept,
			'a kit in text'       => array( 'kit' => '9' ) + $kept,
			'picks that are none' => array( 'picks' => 'deck' ) + $kept,
			'assembly in text'    => array( 'assembly' => '1' ) + $kept,
			'a name by number'    => array( 'name' => 5 ) + $kept,
			'a time unread'       => array( 'created' => 'yesterday' ) + $kept,
			'a time by number'    => array( 'updated' => 1700000000 ) + $kept,
			'a time with a zone'  => array( 'updated' => '2026-11-01 13:30:15+02:00' ) + $kept,
		) as $why => $broken ) {
			self::assertNull( KeptBuild::read( $broken ), $why );
		}
	}
}
