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
	private const HELD = array( 'src/Domain/Fit/ChangePlanner.php: SlotKey' );

	public function test_each_imported_class_is_named_in_its_file(): void {
		$unused = array();
		foreach ( array( 'src', 'templates' ) as $folder ) {
			foreach ( new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( self::ROOT . $folder, \FilesystemIterator::SKIP_DOTS ) ) as $file ) {
				$name = str_replace( '\\', '/', substr( (string) $file, strlen( self::ROOT ) ) );
				if ( ! str_ends_with( $name, '.php' ) ) {
					continue;
				}
				$code = (string) file_get_contents( (string) $file );
				preg_match_all( '/^use (?!function |const )[\w\\\\]*?(\w+)(?: as (\w+))?;$/m', $code, $imports, PREG_SET_ORDER );
				$rest = (string) preg_replace( '/^use [^;]+;$/m', '', $code );
				foreach ( $imports as $import ) {
					$short = $import[2] ?? $import[1];
					if ( 1 !== preg_match( '/(?<![\w$\\\\])' . $short . '(?!\w)/', $rest ) ) {
						$unused[] = $name . ': ' . $short;
					}
				}
			}
		}
		self::assertSame( self::HELD, $unused );
	}
}
