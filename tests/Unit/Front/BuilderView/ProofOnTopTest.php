<?php
/**
 * The review's board opens on its top where the proof shows the graphic.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Front\BuilderView;

use CreativeBranding\SkateboardBuilder\Front\BuilderView\ProofOnTop;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * #442 (D-4273): the review drew the shopper's graphic twice, on the stage's board seen from underneath and in the proof
 * beside it. Where the proof shows it, the board opens on its top, so the graphic is seen once, as it prints.
 */
#[CoversClass( ProofOnTop::class )]
final class ProofOnTopTest extends TestCase {

	public function test_the_review_with_a_proof_opens_the_board_on_its_top(): void {
		self::assertTrue( ProofOnTop::onto( self::view( true, true ), true )['picture']['turned'] );
	}

	public function test_the_board_keeps_its_side_without_a_proof_off_the_review_or_with_no_top(): void {
		self::assertSame( self::view( false, true ), ProofOnTop::onto( self::view( false, true ), true ), 'no graphic placed' );
		self::assertSame( self::view( true, true ), ProofOnTop::onto( self::view( true, true ), false ), 'deck-alone mode\'s deck step, whose editor is the proof' );
		self::assertSame( self::view( true, false ), ProofOnTop::onto( self::view( true, false ), true ), 'a deck with no top to draw' );
		self::assertSame( array( 'title' => 'Review' ), ProofOnTop::onto( array( 'title' => 'Review' ), true ), 'no picture' );
	}

	/**
	 * A view with its proof shown or not and its board turnable or not, underneath.
	 *
	 * @param bool $shown    Whether the proof shows.
	 * @param bool $turnable Whether the board has a top.
	 * @return array<string, mixed>
	 */
	private static function view( bool $shown, bool $turnable ): array {
		return array(
			'proof'   => array( 'shown' => $shown ),
			'picture' => array(
				'turnable' => $turnable,
				'turned'   => false,
			),
		);
	}
}
