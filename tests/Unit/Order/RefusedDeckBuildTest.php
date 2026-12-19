<?php
/**
 * What waits on a refused deck.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Order;

use CreativeBranding\SkateboardBuilder\Order\RefusedDeckBuild;
use PHPUnit\Framework\TestCase;

/**
 * Cowork's 1.11.0 review, #365 (D-3713): an assembled board waits for its deck, and only the lines outside its build go
 * ahead; a build that isn't assembled, or a deck outside a build, leaves every other line to go ahead, as before.
 */
final class RefusedDeckBuildTest extends TestCase {

	public function test_an_assembled_build_waits_and_only_lines_outside_it_go_ahead(): void {
		$deck = self::line( 10, 'b1' );
		$kit  = self::line( 11, 'b1', true, true );
		self::assertSame( array( 'assembled' => true, 'rest' => false ), RefusedDeckBuild::of( 10, array( $deck, $kit ) ), 'the build alone' );
		self::assertSame( array( 'assembled' => true, 'rest' => false ), RefusedDeckBuild::of( 10, array( $kit, $deck, self::line( 12, 'b1' ) ) ), 'its other parts wait with it' );
		self::assertSame( array( 'assembled' => true, 'rest' => true ), RefusedDeckBuild::of( 10, array( $deck, $kit, self::line( 13, '' ) ) ), 'a line outside any build' );
		self::assertSame( array( 'assembled' => true, 'rest' => true ), RefusedDeckBuild::of( 10, array( $deck, $kit, self::line( 14, 'b2', true ) ) ), 'another build' );
	}

	public function test_a_build_not_assembled_or_a_deck_alone_leaves_the_rest_to_go_ahead(): void {
		$deck = self::line( 10, 'b1' );
		self::assertSame( array( 'assembled' => false, 'rest' => true ), RefusedDeckBuild::of( 10, array( $deck, self::line( 11, 'b1', true ) ) ), 'not assembled: its kit goes ahead' );
		self::assertSame( array( 'assembled' => false, 'rest' => false ), RefusedDeckBuild::of( 10, array( $deck ) ), 'the deck alone' );
		self::assertSame( array( 'assembled' => false, 'rest' => true ), RefusedDeckBuild::of( 10, array( self::line( 10, '' ), self::line( 11, '', true, true ) ) ), 'outside a build, another build\'s kit is not its own' );
		self::assertSame( array( 'assembled' => false, 'rest' => true ), RefusedDeckBuild::of( 10, array( $deck, self::line( 11, 'b2', true, true ) ) ), 'an assembled build that isn\'t the deck\'s' );
		self::assertSame( array( 'assembled' => false, 'rest' => true ), RefusedDeckBuild::of( 10, array( $deck, self::line( 11, 'b1', false, true ) ) ), 'a part line\'s snapshot isn\'t read' );
	}

	/**
	 * One line of the order.
	 *
	 * @param int    $id        Its ID.
	 * @param string $build     Its build.
	 * @param bool   $kit       Whether it is the build's kit line.
	 * @param bool   $assembled Whether its snapshot says assembled.
	 * @return array{id: int, build: string, kit: bool, assembled: bool}
	 */
	private static function line( int $id, string $build, bool $kit = false, bool $assembled = false ): array {
		return array(
			'id'        => $id,
			'build'     => $build,
			'kit'       => $kit,
			'assembled' => $assembled,
		);
	}
}
