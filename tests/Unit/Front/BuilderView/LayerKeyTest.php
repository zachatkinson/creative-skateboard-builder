<?php
/**
 * A board layer's key and classes, said once.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Front\BuilderView;

use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\LayerKey;
use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * The 1.14.0 audit's FRT-307: the deck's layer key and the graphic's, and the graphic layer's classes, were written
 * again by hand beside the picture's own rule, in PHP and in the builder's script. `LayerKey` makes them, and the
 * script's two keys are written once, beside the deck's layer it finds. It covers the plugin's PHP and the builder's
 * script; the tests' fixtures keep their literal keys.
 */
final class LayerKeyTest extends TestCase {

	public function test_a_layer_s_key_and_classes(): void {
		self::assertSame( 'deck-1', LayerKey::of( SlotKey::DECK, 1 ) );
		self::assertSame( 'wheels-2', LayerKey::of( SlotKey::WHEELS, 2 ) );
		self::assertSame( array( 'cbuild-board__layer', 'cbuild-board__layer--graphic' ), LayerKey::classes( LayerKey::GRAPHIC ) );
	}

	public function test_the_deck_s_and_the_graphic_s_layer_keys_are_written_once(): void {
		$found = array();
		foreach ( array_merge( SourceCode::files( 'src' ), SourceCode::files( 'assets/src/builder', array( 'ts' ) ) ) as $file ) {
			if ( 1 === preg_match( '/[\'"](deck|graphic)-1[\'"]|layer--graphic/', SourceCode::code( $file ) ) ) {
				$found[] = $file;
			}
		}
		self::assertSame( array( 'assets/src/builder/board-image.ts' ), $found );
		$script = SourceCode::code( 'assets/src/builder/board-image.ts' );
		self::assertStringContainsString( "LAYER_DECK = '" . LayerKey::of( SlotKey::DECK, 1 ) . "'", $script );
		self::assertStringContainsString( "LAYER_GRAPHIC = '" . LayerKey::of( LayerKey::GRAPHIC, 1 ) . "'", $script );
	}
}
