<?php
/**
 * Whether anything of an order goes ahead beside a refused deck.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Order;

use CreativeBranding\SkateboardBuilder\Order\RefusedDeckRest;
use PHPUnit\Framework\TestCase;

/**
 * The M23 walkthrough, W5 (D-4040): a deck refused before goes ahead no more than the one just refused.
 */
final class RefusedDeckRestTest extends TestCase {

	public function test_a_deck_refused_before_does_not_go_ahead(): void {
		self::assertFalse( RefusedDeckRest::of( 10, array( self::line( 10, '' ), self::line( 11, '', false, false, true ) ) ), 'two loose decks, both refused' );
		self::assertTrue( RefusedDeckRest::of( 10, array( self::line( 10, '' ), self::line( 11, '' ) ) ), 'the other deck waits for its review' );
		self::assertTrue( RefusedDeckRest::of( 10, array( self::line( 10, '' ), self::line( 11, '', false, false, true ), self::line( 12, '' ) ) ), 'a line besides the two' );
		self::assertTrue( RefusedDeckRest::of( 10, array( self::line( 10, '' ), array( 'id' => 11, 'build' => '', 'kit' => false, 'assembled' => false ) ) ), 'a line read without the flag goes ahead' );
	}

	public function test_an_assembled_build_whose_deck_was_refused_before_waits(): void {
		$deck = self::line( 10, '' );
		self::assertFalse( RefusedDeckRest::of( 10, array( $deck, self::line( 11, 'b2', false, false, true ), self::line( 12, 'b2', true, true ), self::line( 13, 'b2' ) ) ), 'its kit and parts wait' );
		self::assertTrue( RefusedDeckRest::of( 10, array( $deck, self::line( 11, 'b2', false, false, true ), self::line( 12, 'b2', true ), self::line( 13, 'b2' ) ) ), 'not assembled: its parts go ahead' );
		self::assertTrue( RefusedDeckRest::of( 10, array( $deck, self::line( 11, 'b2', false, false, true ), self::line( 12, 'b3', true, true ), self::line( 13, 'b3' ) ) ), 'another build\'s assembly is not its own' );
		self::assertTrue( RefusedDeckRest::of( 10, array( $deck, self::line( 11, '', false, false, true ), self::line( 12, '', true, true ) ) ), 'outside a build, no build waits' );
	}

	public function test_the_decks_own_assembled_build_waits_and_any_other_goes_ahead(): void {
		self::assertFalse( RefusedDeckRest::of( 10, array( self::line( 10, 'b1' ), self::line( 11, 'b1', true, true ), self::line( 12, 'b1' ) ) ), 'the build alone' );
		self::assertTrue( RefusedDeckRest::of( 10, array( self::line( 10, 'b1' ), self::line( 11, 'b1', true ), self::line( 12, 'b1' ) ) ), 'not assembled' );
		self::assertTrue( RefusedDeckRest::of( 10, array( self::line( 10, 'b1' ), self::line( 11, 'b1', true, true ), self::line( 12, 'b2' ) ) ), 'another build' );
		self::assertFalse( RefusedDeckRest::of( 10, array( self::line( 10, 'b1' ) ) ), 'the deck alone' );
		self::assertFalse( RefusedDeckRest::of( 10, array() ), 'no line' );
	}

	/**
	 * One line of the order.
	 *
	 * @param int    $id        Its ID.
	 * @param string $build     Its build.
	 * @param bool   $kit       Whether it is the build's kit line.
	 * @param bool   $assembled Whether its snapshot says assembled.
	 * @param bool   $refused   Whether its graphic is refused.
	 * @return array{id: int, build: string, kit: bool, assembled: bool, refused: bool}
	 */
	private static function line( int $id, string $build, bool $kit = false, bool $assembled = false, bool $refused = false ): array {
		return array(
			'id'        => $id,
			'build'     => $build,
			'kit'       => $kit,
			'assembled' => $assembled,
			'refused'   => $refused,
		);
	}
}
