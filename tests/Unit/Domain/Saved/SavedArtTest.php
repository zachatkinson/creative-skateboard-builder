<?php
/**
 * The graphic a saved build keeps.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain\Saved;

use CreativeBranding\SkateboardBuilder\Domain\Saved\SavedArt;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A saved build keeps its graphic's token and placement, and reads back only that (spec review S6, D-2150).
 */
final class SavedArtTest extends TestCase {

	private const string TOKEN = '0123456789abcdef0123456789abcdef';

	public function test_it_reads_back_what_it_wrote(): void {
		$art = new SavedArt( self::TOKEN, '-12,340,215900,90' );
		self::assertSame(
			array(
				'token' => self::TOKEN,
				'at'    => '-12,340,215900,90',
			),
			$art->toArray()
		);
		self::assertEquals( $art, SavedArt::fromArray( $art->toArray() ) );
		self::assertSame( '_art', SavedArt::KEY );
	}

	/**
	 * What reads as no graphic.
	 *
	 * @return iterable<string, array{0: mixed}>
	 */
	public static function unread(): iterable {
		yield 'not an array' => array( self::TOKEN );
		yield 'no token' => array( array( 'at' => '0,0,1000,0' ) );
		yield 'a token not text' => array(
			array(
				'token' => 7,
				'at'    => '0,0,1000,0',
			),
		);
		yield 'a token of another shape' => array(
			array(
				'token' => 'x' . self::TOKEN,
				'at'    => '0,0,1000,0',
			),
		);
		yield 'no placement' => array( array( 'token' => self::TOKEN ) );
		yield 'a placement of another shape' => array(
			array(
				'token' => self::TOKEN,
				'at'    => '0,0,0,0',
			),
		);
	}

	#[DataProvider( 'unread' )]
	public function test_anything_else_is_no_graphic( mixed $kept ): void {
		self::assertNull( SavedArt::fromArray( $kept ) );
	}
}
