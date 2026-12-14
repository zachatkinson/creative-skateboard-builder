<?php
/**
 * A product's or a post's ID, read one way.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain\Kit;

use CreativeBranding\SkateboardBuilder\Domain\Kit\PostId;
use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The 1.6.0 audit's S2-14 and the 1.7.0 release audit's COH-3 and COH-10: one rule for an ID, in the domain, which
 * the services, the Catalogue check's offer, the build's address and Creative Search's answer each ask.
 */
final class PostIdTest extends TestCase {

	/**
	 * @return iterable<string, array{mixed, int}>
	 */
	public static function sent(): iterable {
		yield 'a whole number' => array( 149, 149 );
		yield 'zero' => array( 0, 0 );
		yield 'a negative number' => array( -3, 0 );
		yield 'the largest int' => array( PHP_INT_MAX, PHP_INT_MAX );
		yield 'digits' => array( '149', 149 );
		yield 'eighteen digits' => array( '999999999999999999', 999999999999999999 );
		yield 'nineteen digits, though they fit' => array( '1000000000000000000', 0 );
		yield 'nineteen digits past the largest int' => array( '9999999999999999999', 0 );
		yield 'a leading zero' => array( '0149', 0 );
		yield 'a sign' => array( '+149', 0 );
		yield 'a trailing newline' => array( "149\n", 0 );
		yield 'a decimal' => array( '14.9', 0 );
		yield 'nothing' => array( '', 0 );
		yield 'a float' => array( 149.0, 0 );
		yield 'null' => array( null, 0 );
		yield 'true' => array( true, 0 );
		yield 'a list' => array( array( 12 ), 0 );
		yield 'a leading space' => array( ' 12', 0 );
		yield 'zero as digits' => array( '0', 0 );
		yield 'a negative as digits' => array( '-3', 0 );
		yield 'leading zeros' => array( '007', 0 );
		yield 'twenty digits' => array( '99999999999999999999', 0 );
	}

	#[DataProvider( 'sent' )]
	public function test_an_id_is_a_positive_whole_number_or_its_digits_and_anything_else_is_zero( mixed $value, int $id ): void {
		self::assertSame( $id, PostId::of( $value ) );
	}

	public function test_no_file_but_the_rule_writes_a_copy_of_it(): void {
		// Every file of src/ but the rule's own, read by SourceCode, where a hand list of three was (the 1.11.0 release
		// audit's ALL-K3-12).
		// Each other file that writes the pattern does another job, named: a sent 0 is a slot left empty in the build's
		// link; the state route's path is a pattern WordPress matches; PackMeta cannot reach the domain, and PackMetaTest
		// holds it equal.
		$copies = array_values( array_diff( SourceCode::matching( '/\\[1-9\\]\\[0-9\\]\\{0,1[78]\\}|PositiveId::/' ), array( 'Domain/Kit/PostId.php' ) ) );
		self::assertSame( array( 'Front/BuildLink.php', 'Rest/StateRoute.php', 'Support/PackMeta.php' ), $copies, 'COH-3, COH-10: Domain\\Kit\\PostId::of()' );
		self::assertFileDoesNotExist( __DIR__ . '/../../../../src/Support/PositiveId.php', 'the rule\'s copy in Support, which no service could reach' );
	}

	/**
	 * The 1.11.0 audit's ALL-C-2 (D-3331): the sweep above read three files and `[0-9]` alone, so `SentFields::id()`'s
	 * `\d` copy and `BuildLink`'s passed. No file in src/ writes the rule but PostId, PackMeta, which Support can't reach
	 * the domain from and PackMetaTest holds equal (D-2020), and the state route's pattern, which WordPress reads.
	 */
	public function test_no_file_in_src_writes_the_rule_of_its_own(): void {
		$root   = __DIR__ . '/../../../../src/';
		$kept   = array( 'Domain/Kit/PostId.php', 'Support/PackMeta.php', 'Rest/StateRoute.php' );
		$copies = array();
		foreach ( new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $root, \FilesystemIterator::SKIP_DOTS ) ) as $file ) {
			$name = str_replace( '\\', '/', substr( (string) $file, strlen( $root ) ) );
			if ( ! in_array( $name, $kept, true ) && 1 === preg_match( '/\[1-9\](?:\[0-9\]|\\\\d)\{0,1[78]\}/', (string) file_get_contents( (string) $file ) ) ) {
				$copies[] = $name;
			}
		}
		sort( $copies );
		self::assertSame( array(), $copies );
	}
}

