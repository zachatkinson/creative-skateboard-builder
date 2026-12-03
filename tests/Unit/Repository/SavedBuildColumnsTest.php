<?php
/**
 * The saved builds' columns, named once.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Repository;

use CreativeBranding\SkateboardBuilder\Repository\SavedBuildColumns;
use PHPUnit\Framework\TestCase;

/**
 * The 1.6.0 audit's S2-13: `SavedBuildRepository` wrote its column list in both reads and the insert. One list, on a
 * class of its own, since 1.6.0 shipped the repository (D-1351, D-1821), and it names every column the table has but
 * its own ID.
 */
final class SavedBuildColumnsTest extends TestCase {

	private const string SRC = __DIR__ . '/../../../src/';

	public function test_the_list_is_the_tables_columns_but_its_id(): void {
		$schema = (string) file_get_contents( self::SRC . 'Install/Schema.php' );
		self::assertSame( 1, preg_match( '/CREATE TABLE \{\$builds\} \((.*?)\n  (?:PRIMARY|UNIQUE) KEY/s', $schema, $table ) );
		preg_match_all( '/^  ([a-z_]+) /m', $table[1], $columns );
		self::assertSame( array_values( array_diff( $columns[1], array( 'id' ) ) ), explode( ', ', SavedBuildColumns::LIST ) );
	}

	public function test_the_repository_writes_no_list_of_its_own(): void {
		$source = (string) file_get_contents( self::SRC . 'Repository/SavedBuildRepository.php' );
		self::assertStringNotContainsString( 'picks, assembly', $source );
	}
}
