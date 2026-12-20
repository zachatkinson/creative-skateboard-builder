<?php
/**
 * The admin's counts are written through number_format_i18n().
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin;

use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * The 1.11.0 release audit's U-2 (D-3569): AUDIT.md asks a number through `number_format_i18n()`, but seven plurals of
 * the admin took their count as `%d`, which prints 1000 where the shop's language groups it (1,000, 1 000). A count a
 * plural says is `%s`, given `number_format_i18n()`. The 1.12.0 release audit's I18N-9 (D-3742) took the ordinals and IDs outside a plural
 * (Row %d, Page %d) the same way: NoIntegerPlaceholdersTest holds every string.
 */
final class CountsGroupedTest extends TestCase {

	public function test_no_plural_of_the_admin_takes_its_count_as_a_bare_integer(): void {
		$bare = array();
		foreach ( array( 'src/Admin', 'src/Health', 'src/Cli', 'templates/admin' ) as $folder ) {
			foreach ( SourceCode::files( $folder ) as $file ) {
				preg_match_all( "/\\b_n\\(\\s*'((?:[^'\\\\]|\\\\.)+)'/", SourceCode::code( $file ), $found );
				foreach ( $found[1] as $singular ) {
					if ( 1 === preg_match( '/%(\d\$)?d/', $singular ) ) {
						$bare[] = $file . ': ' . $singular;
					}
				}
			}
		}
		self::assertSame( array(), $bare );
	}
}
