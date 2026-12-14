<?php
/**
 * GraphicLine.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain\Graphic;

use ArrayObject;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\ArtSize;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\DeckSize;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicLine;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\PlacedArt;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\Placement;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The deck's own line carries its graphic from the cart to the print file, the deck's size kept as it was ordered
 * (D-2205).
 */
final class GraphicLineTest extends TestCase {

	private const TOKEN = 'aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa';

	private const STORED = array(
		'token'  => self::TOKEN,
		'kit'    => 900,
		'deck'   => 103,
		'at'     => '1000,-2000,203200,90',
		'dpi'    => 300,
		'width'  => 215900,
		'length' => 812800,
		'holes'  => array( array( 1, 2 ) ),
	);

	public function test_a_placed_graphic_is_written_as_the_line_keeps_it_and_read_back(): void {
		$size   = new DeckSize( 215900, 812800, array( array( 1, 2 ) ) );
		$placed = PlacedArt::check( $size, new ArtSize( 2400, 9600 ), new Placement( 1000, -2000, 203200, 90 ) );
		$line   = GraphicLine::of( 900, 103, self::TOKEN, $placed, $size );
		self::assertSame( self::STORED, $line->toArray() );
		self::assertEquals( $line, GraphicLine::read( self::STORED ) );
		self::assertEquals( $size, $line->size(), 'the deck as sold, its holes with it (D-2827)' );
	}

	/**
	 * @return array<string, array{mixed}>
	 */
	public static function wrongs(): array {
		$wrongs = array(
			'not an array' => array( 'x' ),
			'array-like'   => array( new ArrayObject( self::STORED ) ),
			'no token'     => array( array_diff_key( self::STORED, array( 'token' => 0 ) ) ),
			'a bad token'  => array( array( 'token' => 'AAAA' ) + self::STORED ),
			'a bad place'  => array( array( 'at' => '0,0,0,0' ) + self::STORED ),
			'a text kit'   => array( array( 'kit' => '900' ) + self::STORED ),
			'a token int'  => array( array( 'token' => 5 ) + self::STORED ),
			'narrower'     => array( array( 'width' => 25399 ) + self::STORED ),
			'shorter'      => array( array( 'length' => 25399 ) + self::STORED ),
		);
		foreach ( array( 'kit', 'deck', 'dpi', 'width', 'length' ) as $key ) {
			$wrongs[ "{$key} zero" ]    = array( array( $key => 0 ) + self::STORED );
			$wrongs[ "{$key} missing" ] = array( array_diff_key( self::STORED, array( $key => 0 ) ) );
		}
		return $wrongs;
	}

	#[DataProvider( 'wrongs' )]
	public function test_a_line_stored_wrong_reads_as_none( mixed $stored ): void {
		self::assertNull( GraphicLine::read( $stored ) );
	}

	// Walkthrough D-8 (D-2827): the line keeps the deck's truck holes as sold, so staff's proof draws them as the
	// shopper's did; a line kept before them, or with them written wrong, reads with none.
	public function test_the_holes_are_kept_as_sold_for_the_proof(): void {
		$line = GraphicLine::read( self::STORED );
		self::assertNotNull( $line );
		self::assertEquals( new DeckSize( 215900, 812800, array( array( 1, 2 ) ), 6350 ), $line->size( 6350 ) );
		self::assertEquals( new DeckSize( 215900, 812800, array( array( 1, 2 ) ) ), $line->size() );
		self::assertSame( array(), GraphicLine::read( array_diff_key( self::STORED, array( 'holes' => 0 ) ) )?->holes, 'kept before them' );
		foreach ( array( 'x', array( 'x' ), array( array( 1 ) ), array( array( 1, '2' ) ), array( array( '1', 2 ) ), array( array( 1, 2, 3 ) ), array( 'a' => array( 1, 2 ) ), array_fill( 0, 17, array( 1, 2 ) ) ) as $wrong ) {
			self::assertSame( array(), GraphicLine::read( array( 'holes' => $wrong ) + self::STORED )?->holes, (string) json_encode( $wrong ) );
		}
		self::assertCount( 16, GraphicLine::read( array( 'holes' => array_fill( 0, 16, array( -1, 0 ) ) ) + self::STORED )?->holes ?? array(), 'as many as a deck has' );
	}

	public function test_the_least_deck_and_the_least_numbers_are_taken(): void {
		$least = array_merge(
			self::STORED,
			array(
				'kit'    => 1,
				'deck'   => 1,
				'dpi'    => 1,
				'width'  => 25400,
				'length' => 25400,
			)
		);
		self::assertSame( $least, GraphicLine::read( $least )?->toArray() );
	}
}
