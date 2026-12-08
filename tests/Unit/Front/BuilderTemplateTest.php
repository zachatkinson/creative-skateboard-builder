<?php
/**
 * The builder's template says what it is given.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Front;

use CreativeBranding\SkateboardBuilder\Tests\Support\TemplateScopes;
use CreativeBranding\SkateboardBuilder\Tests\Support\TemplateTypes;
use PHPUnit\Framework\TestCase;

/**
 * ALL-C-3 (D-2397): `builder.php` read `$shown` and `$head`, which `BuilderPage::render()` sets, with only `$root`
 * declared. Each variable the template reads of its own is declared with `@var`, so its reader and PHPStan's
 * template-aware tools know its type.
 */
final class BuilderTemplateTest extends TestCase {

	private const TEMPLATE = 'templates/builder/builder.php';

	public function test_the_builder_template_declares_each_variable_it_reads(): void {
		$root     = dirname( __DIR__, 3 );
		$declared = array_keys( TemplateTypes::declared( (string) file_get_contents( $root . '/' . self::TEMPLATE ) ) );
		$own      = array_values(
			array_filter(
				TemplateScopes::unset( $root, self::TEMPLATE, $declared ),
				static fn( string $read ): bool => str_starts_with( $read, self::TEMPLATE . ': ' )
			)
		);
		self::assertSame( array(), $own );
	}
}
