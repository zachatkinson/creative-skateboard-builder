<?php
/**
 * Every class a file imports is named in it.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit;

use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * The M17 second pass's ADMIN-4 (D-1634): M17 left four imports that nothing used, and neither PHPCS's ruleset nor
 * PHPStan reports one. A class import whose short name appears nowhere else in the file, code or docblock, fails.
 */
final class UnusedImportsTest extends TestCase {

	/**
	 * Held for the lead: taking these imports out reshapes file-head clones `tools/duplication-tests-baseline.json`
	 * lists (the rule tests' heads beside each other; StateAnswerDetailTest's beside BuilderShelfTest's and
	 * CompareViewTableTest's), and the baseline only shrinks. They go with the rule tests' shared `check()` (the 1.11.0
	 * release audit's ALL-K3-11) and the test factories (ALL-K4-2), which take those heads apart, and this list empties.
	 */
	private const HELD = array(
		'tests/Unit/Domain/Rule/BearingRuleTest.php: DataProvider',
		'tests/Unit/Domain/Rule/GripRuleTest.php: DataProvider',
		'tests/Unit/Front/StateAnswerDetailTest.php: SizeWords',
	);

	/**
	 * The tests too, which PHPCS leaves out (the 1.11.0 release audit's ALL-K5-19); each read by SourceCode, as a
	 * docblock that names an import uses it.
	 */
	public function test_each_imported_class_is_named_in_its_file(): void {
		self::assertSame( self::HELD, self::unused( '(?!function |const )', static fn( string $short ): string => '/(?<![\w$\\\\])' . $short . '(?!\w)/' ) );
	}

	/**
	 * The 1.11.0 audit's ALL-B-9 (D-3325): the pattern above skips `use function`, so seven imported functions nothing
	 * called passed. A function import whose name is called nowhere else in the file fails.
	 */
	public function test_each_imported_function_is_called_in_its_file(): void {
		self::assertSame( array(), self::unused( 'function ', static fn( string $short ): string => '/(?<![\w$\\\\>:])' . $short . '\s*\(/' ) );
	}

	/**
	 * Each import of a kind that its file names nowhere else, as `file: name`.
	 *
	 * @param string                   $kind  What follows `use ` for the kind: a lookahead for classes, `function ` for functions.
	 * @param \Closure(string): string $named The pattern that finds a use of the short name in the rest of the file.
	 * @return list<string>
	 */
	private static function unused( string $kind, \Closure $named ): array {
		$unused = array();
		foreach ( array( 'src', 'templates', 'tests' ) as $folder ) {
			foreach ( SourceCode::files( $folder ) as $name ) {
				$code = (string) file_get_contents( SourceCode::path( $name ) );
				preg_match_all( '/^use ' . $kind . '[\w\\\\]*?(\w+)(?: as (\w+))?;$/m', $code, $imports, PREG_SET_ORDER );
				$rest = (string) preg_replace( '/^use [^;]+;$/m', '', $code );
				foreach ( $imports as $import ) {
					$short = $import[2] ?? $import[1];
					if ( 1 !== preg_match( $named( $short ), $rest ) ) {
						$unused[] = $name . ': ' . $short;
					}
				}
			}
		}
		return $unused;
	}
}
