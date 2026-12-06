<?php
/**
 * What each adapter's reader keeps of the grid PhotoReading samples for it.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Adapter;

use Closure;
use CreativeBranding\SkateboardBuilder\Adapter\PhotoFaces;
use CreativeBranding\SkateboardBuilder\Adapter\WpPartColours;
use CreativeBranding\SkateboardBuilder\Adapter\WpWheelFaces;
use CreativeBranding\SkateboardBuilder\Adapter\WpWheelPacks;
use CreativeBranding\SkateboardBuilder\Domain\Scene\GridSplit;
use CreativeBranding\SkateboardBuilder\Domain\Scene\PartColour;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

/**
 * Each reader (COH-1, D-2012) asks PhotoReading's grid for the samples its domain reader needs and keeps what that
 * reader says, in the shape the adapter reads back. PhotoReadingTest holds the cap and the refusals; these hold the
 * answers given once the grid is read, and the one given where it is not, with grids made here (D-2041).
 */
final class PhotoReadersTest extends TestCase {

	private const WHITE = array( 255, 255, 255, 255 );

	/**
	 * An adapter's reader.
	 *
	 * @param class-string $owner  The adapter.
	 * @param string       $method Its reader.
	 */
	private static function reader( string $owner, string $method ): Closure {
		$reader = ( new ReflectionMethod( $owner, $method ) )->getClosure();
		self::assertInstanceOf( Closure::class, $reader );
		return $reader;
	}

	/**
	 * A pack's photo in a row of four: in each 64-sample cell a wheel, its tread in that cell's colour around a grey
	 * core, on white.
	 *
	 * @return list<list<array{int, int, int, int}>>
	 */
	private static function row(): array {
		$treads = array( array( 200, 30, 40, 255 ), array( 30, 80, 200, 255 ), array( 40, 160, 60, 255 ), array( 230, 200, 30, 255 ) );
		$grid   = array();
		for ( $y = 0; $y < 64; $y++ ) {
			$samples = array();
			for ( $x = 0; $x < 256; $x++ ) {
				$d         = ( ( $x % 64 - 32 ) ** 2 + ( $y - 32 ) ** 2 ) / ( 28 ** 2 );
				$samples[] = $d > 1 ? self::WHITE : ( $d > 0.6 ? $treads[ intdiv( $x, 64 ) ] : array( 60, 60, 60, 255 ) );
			}
			$grid[] = $samples;
		}
		return $grid;
	}

	public function test_a_wheels_photo_that_no_library_reads_is_refused_as_unreadable(): void {
		$face = self::reader( PhotoFaces::class, 'face' );
		self::assertSame( array( 'refused' => WpWheelFaces::UNREADABLE ), $face( 1200, 1200, static fn(): ?array => null ) );
	}

	public function test_a_pack_asks_the_grid_its_split_needs_and_keeps_each_wheels_face(): void {
		$read  = self::reader( WpWheelPacks::class, 'read' );
		$photo = self::row();
		$asked = array();
		$split = $read(
			2400,
			600,
			static function ( int $across, int $down ) use ( &$asked, $photo ): array {
				$asked[] = array( $across, $down );
				return $photo;
			}
		);
		self::assertSame( array( array( 256, 64 ) ), $asked, 'a row of four: four cells across, one down' );
		$faces = GridSplit::faces( 2400, 600, $photo );
		self::assertIsArray( $faces );
		self::assertCount( 4, $faces );
		self::assertSame( array( 'faces' => $faces ), $split );

		self::assertSame( array( 'faces' => array() ), $read( 2400, 600, static fn(): ?array => null ), 'a grid not read gives no face' );
	}

	public function test_a_parts_colour_is_kept_as_its_finish_and_its_colour(): void {
		$read  = self::reader( WpPartColours::class, 'read' );
		$photo = array();
		for ( $y = 0; $y < 64; $y++ ) {
			$photo[] = array_map( static fn( int $x ): array => $y >= 20 && $y < 44 && $x >= 6 && $x < 58 ? array( 40, 90, 200, 255 ) : self::WHITE, range( 0, 63 ) );
		}
		$colour = PartColour::read( $photo );
		self::assertNotNull( $colour );
		self::assertSame( '#285ac8', $colour->color );
		self::assertSame(
			array(
				'finish' => $colour->finish->value,
				'color'  => '#285ac8',
			),
			$read( 1200, 1200, static fn(): array => $photo )
		);

		self::assertSame( array(), $read( 1200, 1200, static fn(): ?array => null ), 'a grid not read gives no colour' );
	}
}
