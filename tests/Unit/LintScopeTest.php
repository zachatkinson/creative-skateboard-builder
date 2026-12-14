<?php
/**
 * The constant type sniff leaves out the files gate 39 reads, and only those.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * D-3464: slevomat's `ClassConstantTypeHint` types every class constant `composer lint` reads, and phpcbf writes the
 * type in. A file the main file or `uninstall.php` loads must parse on PHP 7.4, which has no typed constants, and gate
 * 39 refuses one there, so phpcs.xml leaves those files out of the sniff. The two lists are held to each other: a file
 * loaded below the floor that the sniff reads would be given a type gate 39 refuses, and a file left out that is no
 * longer loaded would go untyped unseen.
 */
final class LintScopeTest extends TestCase {

	private const ROOT = __DIR__ . '/../../';

	public function test_the_constant_type_sniff_leaves_out_the_files_loaded_below_the_floor_and_no_other(): void {
		$loaded = array();
		foreach ( array( 'creative-skateboard-builder.php', 'uninstall.php' ) as $entry ) {
			preg_match_all( '~src/[A-Za-z/]+\.php~', (string) file_get_contents( self::ROOT . $entry ), $found );
			$loaded = array_merge( $loaded, $found[0] );
		}
		$loaded = array_values( array_unique( $loaded ) );
		sort( $loaded );

		$ruleset = (string) file_get_contents( self::ROOT . 'phpcs.xml' );
		self::assertSame( 1, preg_match( '~<rule ref="SlevomatCodingStandard\.TypeHints\.ClassConstantTypeHint">(.*?)</rule>~s', $ruleset, $rule ), 'the sniff is on' );
		preg_match_all( '~<exclude-pattern>(src/[A-Za-z/]+\.php)\$</exclude-pattern>~', $rule[1], $left );
		$out = $left[1];
		sort( $out );

		self::assertNotSame( array(), $loaded );
		self::assertSame( $loaded, $out, 'phpcs.xml leaves out of the constant type sniff exactly the files gate 39 reads' );
	}
}
