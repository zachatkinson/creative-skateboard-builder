<?php
/**
 * The audit's list of `!important` rules against the code's.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit;

use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * COH-D-12 (the 1.9.0 release audit; D-2361): docs/AUDIT.md names how many `!important` rules the plugin has, each
 * against a rule nothing less outweighs, and that is how many its stylesheets and the styles PHP prints hold.
 */
final class AuditImportantTest extends TestCase {

	private const ROOT = __DIR__ . '/../../';

	private const NUMBERS = array(
		'one'   => 1,
		'two'   => 2,
		'three' => 3,
		'four'  => 4,
		'five'  => 5,
		'six'   => 6,
		'seven' => 7,
	);

	public function test_the_audit_counts_every_important_rule_the_code_has(): void {
		$audit = (string) file_get_contents( self::ROOT . 'docs/AUDIT.md' );
		self::assertSame( 1, preg_match( '/\*\*`!important`:\*\* (\w+) rules?/', $audit, $said ) );
		$found = array();
		// Read whole through SourceCode (the 1.11.0 release audit's ALL-K5-3): rules() leaves out the comments of both
		// languages itself. The templates too, where a page's own <style> would print one.
		foreach ( array( 'assets/src', 'src', 'templates' ) as $folder ) {
			foreach ( SourceCode::files( $folder, array( 'css', 'scss', 'php' ) ) as $file ) {
				$hits = self::rules( (string) file_get_contents( SourceCode::path( $file ) ) );
				for ( $hit = 0; $hit < $hits; $hit++ ) {
					$found[] = $file;
				}
			}
		}
		self::assertSame( self::NUMBERS[ strtolower( $said[1] ) ] ?? -1, count( $found ), implode( "\n", $found ) );
	}

	/**
	 * ALL-K3-1 (the 1.11.0 release audit): a line comment ends at its line, so a rule below one is still counted.
	 */
	public function test_a_rule_below_a_line_comment_is_counted(): void {
		$sample = "// A comment.\n * A docblock's line.\n.x { color: red !important; }\n/* !important named in a comment */\n";
		self::assertSame( 1, self::rules( $sample ) );
	}

	/**
	 * How many `!important` rules a file's code holds, its comments left out: comments say why a rule needs it,
	 * and name it.
	 *
	 * @param string $text The file.
	 */
	private static function rules( string $text ): int {
		$code = (string) preg_replace( '~/\*.*?\*/~s', '', $text );
		$code = (string) preg_replace( '~^\s*(?://|\*).*$~m', '', $code );
		return (int) preg_match_all( '/!important/', $code );
	}
}
