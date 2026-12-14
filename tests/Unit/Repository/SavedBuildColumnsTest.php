<?php
/**
 * The saved builds' columns, named once.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Repository;

use CreativeBranding\SkateboardBuilder\Repository\SavedBuildColumns;
use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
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
		// Read by tokens, where one spelling of two names was (the 1.11.0 release audit's ALL-K4-6): no literal of the
		// repository writes a list of three of the columns or more, in any order or spacing, and each SELECT or INSERT of
		// the row's columns joins in the list. A WHERE's or an UPDATE's `name = %s` pairs are not a list.
		$name    = '(?:' . str_replace( ', ', '|', SavedBuildColumns::LIST ) . ')';
		$written = array();
		foreach ( \PhpToken::tokenize( SourceCode::code( 'src/Repository/SavedBuildRepository.php' ) ) as $token ) {
			if ( $token->is( array( T_CONSTANT_ENCAPSED_STRING, T_ENCAPSED_AND_WHITESPACE ) ) && 1 === preg_match( '/\b' . $name . '\s*,\s*' . $name . '\s*,\s*' . $name . '\b/', $token->text ) ) {
				$written[] = $token->text;
			}
		}
		self::assertSame( array(), $written );
		self::assertSame( 3, substr_count( SourceCode::code( 'src/Repository/SavedBuildRepository.php' ), 'SavedBuildColumns::LIST . ' ), 'the two reads and the write' );
	}
}
