<?php
/**
 * SaveQuality.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain\Graphic;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\SaveQuality;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * D-3081: a JPEG is saved again at its own quality, never above 92 and never below 70; one whose quality is not known
 * is saved at 92, as before.
 */
final class SaveQualityTest extends TestCase {

	public function test_the_most_and_the_least(): void {
		self::assertSame( array( 92, 70 ), array( SaveQuality::from( 100 ), SaveQuality::from( 1 ) ) );
	}

	/**
	 * @return iterable<string, array{int, int}>
	 */
	public static function estimates(): iterable {
		yield 'a phone photo at 80 keeps 80' => array( 80, 80 );
		yield 'at 90 keeps 90' => array( 90, 90 );
		yield 'at 92 keeps 92' => array( 92, 92 );
		yield 'at 93 is saved at 92' => array( 93, 92 );
		yield 'at 98 is saved at 92' => array( 98, 92 );
		yield 'at 100 is saved at 92' => array( 100, 92 );
		yield 'at 70 keeps 70' => array( 70, 70 );
		yield 'at 69 is saved at 70' => array( 69, 70 );
		yield 'a damaged estimate of 1 is saved at 70' => array( 1, 70 );
		yield 'none read, 0, is saved at 92' => array( 0, 92 );
		yield 'a negative answer is saved at 92' => array( -1, 92 );
		yield 'past 100 is saved at 92' => array( 101, 92 );
	}

	#[DataProvider( 'estimates' )]
	public function test_a_jpeg_is_saved_at_its_own_quality_within_the_bounds( int $estimate, int $saved ): void {
		self::assertSame( $saved, SaveQuality::from( $estimate ) );
	}
}
