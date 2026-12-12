<?php
/**
 * The unit tests' double of the print files, held to the folder's own case (ALL-R-5, D-2957).
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare(strict_types=1);

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Support;

use CreativeBranding\SkateboardBuilder\Port\GraphicPrints;
use CreativeBranding\SkateboardBuilder\Port\UnreadGraphic;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryGraphics;
use CreativeBranding\SkateboardBuilder\Tests\Support\PrintsContract;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\TestCase;

/**
 * `GraphicNamesTest` runs the same case on `GraphicFolder`.
 */
#[CoversNothing]
final class InMemoryPrintsTest extends TestCase {

	use PrintsContract;

	protected function printsOf( array $names ): GraphicPrints {
		$graphics        = new InMemoryGraphics();
		$graphics->files = array_fill_keys( $names, 'bytes' );
		return $graphics;
	}

	// As `PostGraphics::unordered()` counts: every record with no order, whether or not it can be read.
	public function test_a_record_that_cannot_be_read_and_has_no_order_counts_as_unordered(): void {
		$graphics            = new InMemoryGraphics();
		$graphics->unread[3] = new UnreadGraphic( 3, null, 0 );
		$graphics->unread[4] = new UnreadGraphic( 4, null, 9 );
		self::assertSame( 1, $graphics->unordered() );
	}
}
