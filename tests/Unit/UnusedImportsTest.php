<?php
/**
 * Every class a file imports is named in it.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * The M17 second pass's ADMIN-4 (D-1634): M17 left four imports that nothing used, and neither PHPCS's ruleset nor
 * PHPStan reports one. A class import whose short name appears nowhere else in the file, code or docblock, fails.
 */
final class UnusedImportsTest extends TestCase {

	private const ROOT = __DIR__ . '/../../';

	/**
	 * Held for the lead: taking this import out reshapes the file-head clones `tools/duplication-baseline.json` lists
	 * (ChangePlanner beside ClosestPart, RiserClearance, SizePicker and Swapper), and the baseline is not this lane's.
	 * The lead removes it with `node tools/duplication.mjs --update` and empties this list (D-1634).
	 */
	private const HELD = array();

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
		foreach ( array( 'src', 'templates' ) as $folder ) {
			foreach ( new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( self::ROOT . $folder, \FilesystemIterator::SKIP_DOTS ) ) as $file ) {
				$name = str_replace( '\\', '/', substr( (string) $file, strlen( self::ROOT ) ) );
				if ( ! str_ends_with( $name, '.php' ) ) {
					continue;
				}
				$code = (string) file_get_contents( (string) $file );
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
