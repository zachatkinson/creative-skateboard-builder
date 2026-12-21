<?php
/**
 * Covering's size floor, written for the editor's script.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain\Graphic;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\ArtSize;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\Covering;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\DeckSize;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\Placement;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Decks;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * The 1.13.0 whole read's F2-13 (D-3945), as COH-T-4's art styles are (D-3106): the editor's script draws a corner
 * dragged or a pinch no narrower than the size floor before the server answers (`graphic/handles.ts`' `least()`), by
 * restating `Covering`'s floor. This writes the width the server keeps a graphic sent at its narrowest at, for decks and
 * graphics of each shape, to `tests/js/fixtures/graphic-floor.json`, and fails where the server's no longer match the
 * file (`CBUILD_WRITE_GRAPHIC_FLOOR=1` writes it again, on purpose only); `tests/js/graphic-handles.test.ts` holds
 * `least()` to it. The cap, `Placement::WIDEST` times the deck's length, needs a graphic over 150 times as wide as it is
 * tall to bind, which no case here is: the script doesn't restate it (D-3945).
 */
#[CoversClass( Covering::class )]
final class CoveringFloorTest extends TestCase {

	private const FILE = __DIR__ . '/../../../js/fixtures/graphic-floor.json';

	public function test_the_floor_the_script_draws_is_the_servers(): void {
		$cases = array();
		foreach ( self::cases() as $name => [ $deck, $art ] ) {
			$cases[ $name ] = array(
				'deck'   => $deck->width,
				'pixels' => array(
					'width'  => $art->width,
					'height' => $art->height,
				),
				'least'  => Covering::kept( $deck, $art, new Placement( 0, 0, 1, 0 ) )->width,
			);
		}
		// Indented by tabs, as Prettier keeps the tests' JSON.
		$json = (string) preg_replace_callback(
			'/^(?: {4})+/m',
			static fn( array $indent ): string => str_repeat( "\t", intdiv( strlen( $indent[0] ), 4 ) ),
			json_encode( $cases, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR )
		) . "\n";
		if ( '1' === getenv( 'CBUILD_WRITE_GRAPHIC_FLOOR' ) ) {
			file_put_contents( self::FILE, $json );
		}
		self::assertFileExists( self::FILE, 'CBUILD_WRITE_GRAPHIC_FLOOR=1 writes it' );
		self::assertSame( file_get_contents( self::FILE ), $json, 'The server\'s floor changed: CBUILD_WRITE_GRAPHIC_FLOOR=1 writes the file again, and tests/js/graphic-handles.test.ts holds the editor\'s script to it' );
	}

	/**
	 * Decks and graphics: upright, square, wide, a width that rounds, a deck whose tenth rounds up, and a narrower deck.
	 *
	 * @return array<string, array{DeckSize, ArtSize}>
	 */
	private static function cases(): array {
		return array(
			'an upright poster on the usual deck' => array( Decks::usual(), new ArtSize( 5976, 8496 ) ),
			'a square logo'                       => array( Decks::usual(), new ArtSize( 500, 500 ) ),
			'a graphic twice as wide as it is tall' => array( Decks::usual(), new ArtSize( 2000, 1000 ) ),
			'a wide graphic whose width rounds up' => array( Decks::usual(), new ArtSize( 2001, 1000 ) ),
			'a deck whose tenth rounds up'        => array( new DeckSize( Decks::WIDTH + 1, Decks::LENGTH, array() ), new ArtSize( 1, 1 ) ),
			'a banner on a 7.5 in deck'           => array( new DeckSize( 190500, 787400, array() ), new ArtSize( 9000, 1000 ) ),
		);
	}
}
