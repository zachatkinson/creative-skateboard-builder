<?php
/**
 * BuildLinkReader.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Front;

use CreativeBranding\SkateboardBuilder\Front\BuildLink;
use CreativeBranding\SkateboardBuilder\Front\BuildLinkReader;
use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * The 1.12.0 release audit's finding 14 (D-3730): a request is read into a link by a class of its own, which
 * `BuildLink::read()` passes on to, and BuildLinkTest holds what is read.
 */
#[CoversClass( BuildLinkReader::class )]
final class BuildLinkReaderTest extends TestCase {

	public function test_the_link_reads_through_the_reader_and_untrusted_input_is_left_out(): void {
		$sent = array(
			'deck'     => '103',
			'trucks'   => '012',
			'grip'     => '0',
			'_shown'   => '999999',
			'assembly' => '1',
			'_q'       => "  a\x01b ",
			'bad key'  => '5',
		);
		$link = BuildLinkReader::read( $sent );
		self::assertEquals( BuildLink::read( $sent ), $link );
		self::assertSame( array( 'deck' => 103 ), $link->picks, 'a leading zero is no ID, and a key with a space is no slot' );
		self::assertSame( array( 'grip' ), $link->none, 'a 0 is a slot left empty by choice' );
		self::assertTrue( $link->assembly );
		self::assertSame( 'a b', $link->shelf->query, 'a control character is a space, the ends trimmed' );
		self::assertEquals( new BuildLink(), BuildLinkReader::read( 'not an array' ) );
	}

	public function test_the_parsing_is_written_in_the_reader_alone(): void {
		self::assertSame( array( 'Front/BuildLinkReader.php' ), SourceCode::holding( 'function chips( mixed $sent' ) );
		self::assertLessThan( 450, count( file( __DIR__ . '/../../../src/Front/BuildLink.php' ) ?: array() ), 'BuildLink is writers and withers' );
	}
}
