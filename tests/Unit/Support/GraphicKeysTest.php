<?php
/**
 * The graphics' keys the network's must-use file is written with.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Support;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicToken;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\PrintFile;
use CreativeBranding\SkateboardBuilder\Support\GraphicKeys;
use CreativeBranding\SkateboardBuilder\Support\GraphicLineKeys;
use PHPUnit\Framework\TestCase;

/**
 * D-2272: uninstall.php loads the must-use file's writer below the floor, where the domain's token can't be, so the
 * writer reads these, held here to the domain's.
 */
final class GraphicKeysTest extends TestCase {

	public function test_the_token_and_endings_are_the_domains(): void {
		self::assertSame( GraphicToken::ROUTE, GraphicKeys::TOKEN );
		self::assertSame( GraphicToken::files( '' ), GraphicKeys::ENDINGS );
		// A4's audit, A-2 (D-2685): a line's print file, which the must-use file finds by its pattern.
		self::assertSame( PrintFile::PRINTED, GraphicLineKeys::PRINTED );
	}
}
