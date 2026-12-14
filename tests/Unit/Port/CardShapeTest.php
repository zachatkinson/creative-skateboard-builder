<?php
/**
 * A part's card has its shape written once.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Port;

use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

/**
 * The release audit's ALL-D-6 (D-3026): the card's array shape was written 13 times in 10 files, so a key added to it
 * was added in each or missed. It is `Port\PartCards`' `Card`, and what takes a card imports the name.
 */
final class CardShapeTest extends TestCase {

	public function test_the_cards_shape_is_written_on_the_port_alone(): void {
		$src   = dirname( __DIR__, 3 ) . '/src';
		$homes = array();
		foreach ( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $src, RecursiveDirectoryIterator::SKIP_DOTS ) ) as $file ) {
			$written = substr_count( (string) file_get_contents( (string) $file ), 'stock_class: string, image: array{' );
			if ( $written > 0 ) {
				$homes[ substr( (string) $file, strlen( $src ) + 1 ) ] = $written;
			}
		}
		self::assertSame( array( 'Port/PartCards.php' => 1 ), $homes );
	}
}
