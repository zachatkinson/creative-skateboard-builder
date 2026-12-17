<?php
/**
 * No line of docs/HOOKS.md runs past 400 characters.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Docs;

use PHPUnit\Framework\TestCase;

/**
 * D-3696: a table row of docs/HOOKS.md had grown to 5,839 characters, 154 lines ran past 400, and a reader could neither
 * scan the table nor see in a diff which fact changed. A row now holds the name, the version and a short summary, and
 * the detail sits under the table in a section of its own that the row links to. A line may pass the limit only
 * where one URL or one code span cannot be broken.
 */
final class HooksLineLengthTest extends TestCase {

	private const ROOT = __DIR__ . '/../../../';

	/** The most characters a line may hold. */
	private const LIMIT = 400;

	public function test_no_line_of_hooks_md_is_past_the_limit(): void {
		$lines = explode( "\n", (string) file_get_contents( self::ROOT . 'docs/HOOKS.md' ) );
		$long  = array();
		foreach ( $lines as $at => $line ) {
			if ( mb_strlen( $line ) > self::LIMIT && 1 !== preg_match( '/^\S*$/', $line ) ) {
				$long[] = ( $at + 1 ) . ': ' . mb_strlen( $line ) . ' characters';
			}
		}
		self::assertSame( array(), $long, 'move the detail under the table, in a section the row links to' );
	}
}
