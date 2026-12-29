<?php
/**
 * The builder's script reads the board's layers by the server's key and place.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Front;

use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\LayerKey;
use CreativeBranding\SkateboardBuilder\Support\LayerPlace;
use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * The 1.13.0 whole read's F3-9 (D-3942): the script reads a board layer's key, `<slot>-<n>`, twice, the deck's
 * `deck-1` to preload it (`board-image.ts`) and the slot by stripping `-<n>` to pick a moment (`board-moments.ts`), as
 * the server writes it (`BoardPicture::layer()`) and reads it (`ArtDrawn`); and a wheel's side from the place
 * `LayerPlace::of()` writes in its style (`board-moments.ts`' `side()`). Each is read from the script's source and held
 * to its PHP home, so a format changed on one side fails here before a browser run does.
 */
final class BoardLayerNamesTest extends TestCase {

	public function test_the_layer_key_is_the_slot_and_its_count_on_both_sides(): void {
		self::assertSame( SlotKey::WHEELS . '-3', LayerKey::of( SlotKey::WHEELS, 3 ), 'LayerKey writes the key as the slot, a hyphen and its count from 1' );
		self::assertStringContainsString( "'key'     => LayerKey::of( \$slot, \$times ),", SourceCode::code( 'src/Front/BuilderView/BoardPicture.php' ), 'BoardPicture makes the key there' );
		self::assertStringContainsString( "LayerKey::of( SlotKey::DECK, 1 ) === ( \$layer['key'] ?? null )", SourceCode::code( 'src/Front/BuilderView/ArtDrawn.php' ), 'ArtDrawn finds the deck by its first layer' );
		self::assertSame( 1, preg_match( "/LAYER_DECK = '(\\w+)-1'/", SourceCode::code( 'assets/src/builder/board-image.ts' ), $deck ), 'board-image.ts finds the deck by its first layer' );
		self::assertSame( SlotKey::DECK, $deck[1] );
		$moments = SourceCode::code( 'assets/src/builder/board-moments.ts' );
		self::assertSame( 1, preg_match( '/layer\.key\.replace\( \/(.+?)\/, \'\' \)/', $moments, $strip ), 'board-moments.ts strips the count to find the slot' );
		self::assertSame( SlotKey::WHEELS, preg_replace( '/' . $strip[1] . '/', '', SlotKey::WHEELS . '-12' ), 'the count stripped leaves the slot' );
	}

	public function test_a_wheels_side_is_read_from_the_place_the_server_writes(): void {
		$moments = SourceCode::code( 'assets/src/builder/board-moments.ts' );
		self::assertSame( 1, preg_match( '/layer\.style\?\.match\( \/(.+?)\/ \)/', $moments, $read ), 'board-moments.ts reads the place across the board from the layer\'s style' );
		$pattern = '/' . $read[1] . '/';
		foreach ( array( 10 => 10.0, 62 => 62.0, 0 => 0.0 ) as $x => $share ) {
			self::assertSame( 1, preg_match( $pattern, LayerPlace::of( $x, 5, 20, 20, 100, 400 ), $found ), 'the script finds the share across in LayerPlace\'s style' );
			self::assertSame( $share, (float) $found[1] );
		}
		self::assertSame( 1, preg_match( $pattern, LayerPlace::of( 1, 5, 20, 20, 3, 400 ), $found ) );
		self::assertEqualsWithDelta( 100 / 3, (float) $found[1], 0.01, 'a share with decimals is read whole' );
	}
}
