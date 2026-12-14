<?php
/**
 * A part's card has its shape written once.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Port;

use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * The release audit's ALL-D-6 (D-3026): the card's array shape was written 13 times in 10 files, so a key added to it
 * was added in each or missed. It is `Port\PartCards`' `Card`, and what takes a card imports the name.
 */
final class CardShapeTest extends TestCase {

	public function test_the_cards_shape_is_written_on_the_port_alone(): void {
		$homes = array();
		// The files by SourceCode (the 1.11.0 release audit's ALL-K4-11), read whole: the shape is a docblock's type.
		foreach ( SourceCode::files() as $file ) {
			$written = substr_count( (string) file_get_contents( SourceCode::path( $file ) ), 'stock_class: string, image: array{' );
			if ( $written > 0 ) {
				$homes[ substr( $file, strlen( 'src/' ) ) ] = $written;
			}
		}
		self::assertSame( array( 'Port/PartCards.php' => 1 ), $homes );
	}
}
