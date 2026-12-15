<?php
/**
 * How many parts a dry run would change.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\Import;

use CreativeBranding\SkateboardBuilder\Admin\Import\DryRunWords;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * D-3565: the Import screen and `wp cbuild specs import --dry-run` read it, so it is called here from outside.
 */
#[CoversClass( DryRunWords::class )]
final class DryRunWordsTest extends TestCase {

	public function test_the_count_is_said_grouped(): void {
		self::assertSame( array( '1 part would change.', '2,500 parts would change.' ), array( DryRunWords::changed( 1 ), DryRunWords::changed( 2500 ) ) );
	}
}
