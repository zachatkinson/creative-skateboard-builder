<?php
/**
 * The 3D view's hint and the name of its moves' group, by the moves the kit leaves on.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Front\BuilderView;

use CreativeBranding\SkateboardBuilder\Front\BuilderView\ThreeWords;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The 1.11.0 audit's ALL-D-7 (D-3409): `three.php` picked one of four hints and four group names by branching on the
 * kit's zoom and pan; the words are decided here, where a unit test reads them, and the template prints them (L1-7,
 * D-1859; WCAG 2.2's 2.5.7, D-2011).
 */
final class ThreeWordsTest extends TestCase {

	/**
	 * @return iterable<string, array{bool, bool, string, string, string}>
	 */
	public static function moves(): iterable {
		yield 'zoom and pan' => array( true, true, 'Drag or use the arrow keys to turn the board, + and − to zoom, and hold Shift while you do either to move it.', 'Swipe sideways to turn the board, pinch to zoom, and drag with two fingers to move it.', 'Turn, zoom and move' );
		yield 'zoom alone' => array( true, false, 'Drag or use the arrow keys to turn the board, and + and − to zoom.', 'Swipe sideways to turn the board, and pinch to zoom.', 'Turn and zoom' );
		yield 'pan alone' => array( false, true, 'Drag or use the arrow keys to turn the board, and hold Shift while you do either to move it.', 'Swipe sideways to turn the board, and drag with two fingers to move it.', 'Turn and move' );
		yield 'neither' => array( false, false, 'Drag or use the arrow keys to turn the board.', 'Swipe sideways to turn the board.', 'Turn the board' );
	}

	#[DataProvider( 'moves' )]
	public function test_the_hint_and_the_group_name_only_the_moves_the_kit_leaves_on( bool $zoom, bool $pan, string $keys, string $touch, string $group ): void {
		self::assertSame( array( $keys, $touch ), ThreeWords::hint( $zoom, $pan ) );
		self::assertSame( $group, ThreeWords::moves( $zoom, $pan ) );
	}

	public function test_the_template_prints_the_words_and_decides_none(): void {
		$template = (string) file_get_contents( dirname( __DIR__, 4 ) . '/templates/builder/three.php' );
		self::assertStringContainsString( 'ThreeWords::hint( $cbuild_zoom, $cbuild_pan )', $template );
		self::assertStringContainsString( 'ThreeWords::moves( $cbuild_zoom, $cbuild_pan )', $template );
		self::assertStringNotContainsString( 'elseif ( $cbuild_pan )', $template );
	}
}
