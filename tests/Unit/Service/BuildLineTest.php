<?php
/**
 * BuildLine.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service;

use CreativeBranding\SkateboardBuilder\Port\CartLine;
use CreativeBranding\SkateboardBuilder\Service\Build;
use CreativeBranding\SkateboardBuilder\Service\BuildLine;
use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * The 1.12.0 release audit's DRY finding 2 (D-3730): the cart line of the build with an ID was found in four places,
 * each looping over the cart's lines. One home, which the held build, the delivery and the edited build ask.
 */
#[CoversClass( BuildLine::class )]
final class BuildLineTest extends TestCase {

	private const ID = '6f1c2a5e-0b7d-4c3a-9e21-3d4b5c6a7f80';

	public function test_the_key_of_the_line_whose_build_has_the_id_and_none_otherwise(): void {
		$lines = array(
			'bare'  => new CartLine( 'bare', 7, 1 ),
			'other' => new CartLine( 'other', 7, 1, self::stored( '0b6f3a52-6a3c-4f4e-9d2a-2a8c1c0c5f7e' ) ),
			'mine'  => new CartLine( 'mine', 7, 1, self::stored( self::ID ) ),
		);
		self::assertSame( 'mine', BuildLine::key( $lines, self::ID ) );
		self::assertNull( BuildLine::key( $lines, '0b6f3a52-6a3c-4f4e-9d2a-2a8c1c0c5f7f' ), 'no line has it' );
		self::assertNull( BuildLine::key( $lines, '' ), 'an empty ID names no build, as a line with none has' );
		self::assertNull( BuildLine::key( array(), self::ID ) );
		// PHP makes a key of digits a number; a cart key is text all the same.
		self::assertSame( '12', BuildLine::key( array( '12' => new CartLine( '12', 7, 1, self::stored( self::ID ) ) ), self::ID ) );
	}

	public function test_a_line_is_matched_to_a_builds_id_in_the_one_class_alone(): void {
		self::assertSame( array( 'Service/BuildLine.php' ), SourceCode::matching( '/Build::read\( \$line->build \)\?->id ===/' ) );
		self::assertSame( array( 'Cart/HeldSentences.php' ), SourceCode::matching( '/Build::read\( \$line->build \)->id \?\? \x27\x27/' ), 'the look-over\'s fingerprint alone reads a line\'s ID besides' );
	}

	/**
	 * A build as the cart keeps it.
	 *
	 * @param string $id The build's UUID.
	 * @return array<string, mixed>
	 */
	private static function stored( string $id ): array {
		return array(
			'schema_version' => Build::VERSION,
			'id'             => $id,
			'kit'            => 7,
			'assembly'       => false,
			'picks'          => array( 'deck' => 11 ),
			'quantities'     => array( 'deck' => 1 ),
		);
	}
}
