<?php
/**
 * No stylesheet is held in a PHP string.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * COH-D-10 (the 1.9.0 release audit; D-2368), finishing the 1.6.0 audit's S6-28 (D-1146) and L2-29 (D-1313): every
 * rule the plugin prints is in a stylesheet under `assets/src/`, which Stylelint reads, printed inline through
 * `Support\Inline::text()`. No class of `src/` writes a rule in a PHP string: 1.10.0 removes the two 1.8.0's code read
 * (D-2582); and the order board's layers are laid out by the builder's own rule, said once (D-2369).
 */
final class PhpStylesheetsTest extends TestCase {

	private const ROOT = __DIR__ . '/../../';

	public function test_no_class_writes_a_rule_in_a_php_string(): void {
		$written = array();
		foreach ( new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( self::ROOT . 'src', \FilesystemIterator::SKIP_DOTS ) ) as $file ) {
			$name = str_replace( '\\', '/', substr( (string) $file, strlen( self::ROOT ) ) );
			if ( ! str_ends_with( $name, '.php' ) ) {
				continue;
			}
			// A selector, its brace, and a declaration inside one quoted string.
			if ( preg_match_all( "/'[^'\\n]*[\\w\\])>*][^'\\n]*\\{ ?[a-z-]+ ?:[^'\\n]*'/", (string) file_get_contents( (string) $file ), $found ) ) {
				foreach ( $found[0] as $rule ) {
					$written[] = $name . ': ' . substr( $rule, 0, 60 );
				}
			}
		}
		self::assertSame( array(), $written );
	}

	public function test_nothing_of_this_release_prints_the_order_boards_old_rules(): void {
		$readers = array();
		foreach ( new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( self::ROOT . 'src', \FilesystemIterator::SKIP_DOTS ) ) as $file ) {
			if ( str_contains( (string) file_get_contents( (string) $file ), 'OrderBoard::STYLES' ) ) {
				$readers[] = basename( (string) $file );
			}
		}
		self::assertSame( array(), $readers );
	}

	public function test_the_order_board_lays_its_layers_out_by_the_builders_rule(): void {
		$shared = (string) file_get_contents( self::ROOT . 'assets/src/inline/board-layer.css' );
		self::assertMatchesRegularExpression( '/:where\(\s*\.cbuild-board__layer,\s*\.cbuild-order__layer,[^)]*\)\s*\{[^}]*--cbuild-layer-x/', $shared );
		self::assertStringContainsString( '@use "../../inline/board-layer"', (string) file_get_contents( self::ROOT . 'assets/src/builder/style/_board.scss' ) );
		self::assertDoesNotMatchRegularExpression( '/:where\(\.cbuild-board__layer\)\s*\{/', (string) file_get_contents( self::ROOT . 'assets/src/builder/style/_board.scss' ) );
	}
}
