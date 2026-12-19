<?php
/**
 * The cart drawn on the page that edits a build in it.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Cart;

use CreativeBranding\SkateboardBuilder\Cart\EditedBuild;
use CreativeBranding\SkateboardBuilder\Port\CartLine;
use CreativeBranding\SkateboardBuilder\Service\Build;
use CreativeBranding\SkateboardBuilder\Service\CartRefusal;
use CreativeBranding\SkateboardBuilder\Service\Tidied;
use CreativeBranding\SkateboardBuilder\Service\Verdict;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryCart;
use PHPUnit\Framework\TestCase;

/**
 * Cowork's 1.11.0 review, #362 (D-3701): the Mini-Cart drawn on the page Edit build opens kept the cart's errors once
 * Save changes had replaced the refused build. On that page the edited build is left out of the cart's refusals, and its
 * own refusal out of the answer drawn; every other build and error is said as ever.
 */
final class EditedBuildTest extends TestCase {

	private const EDITED = '6f1c2a5e-0b7d-4c3a-9e21-3d4b5c6a7f80';

	public function test_the_edited_build_alone_is_left_out_of_the_refusals(): void {
		$refused = Verdict::refused( CartRefusal::BuildRefused );
		$tidied  = new Tidied( 1, array( 'mine' => $refused, 'other' => $refused, '12' => $refused ) );
		$cart    = new InMemoryCart();
		$cart->lines['mine']  = new CartLine( 'mine', 7, 1, self::stored( self::EDITED ) );
		$cart->lines['other'] = new CartLine( 'other', 7, 1, self::stored( '0b6f3a52-6a3c-4f4e-9d2a-2a8c1c0c5f7e' ) );
		$cart->lines['12']    = new CartLine( '12', 7, 1 );
		$left    = EditedBuild::left( $tidied, $cart, self::EDITED );
		self::assertSame( array( 'other', 12 ), array_keys( $left->refused ), 'the others, a numeric key among them' );
		self::assertSame( 1, $left->dropped, 'a build that came apart is still said' );
		$numbered = new InMemoryCart();
		$numbered->lines['12'] = new CartLine( '12', 7, 1, self::stored( self::EDITED ) );
		self::assertSame( array( 'mine', 'other' ), array_keys( EditedBuild::left( $tidied, $numbered, self::EDITED )->refused ), 'a numeric key is the edited build\'s line too' );
		self::assertSame( $tidied, EditedBuild::left( $tidied, $cart, '' ), 'a page that edits none leaves all' );
		self::assertSame( array( 'mine', 'other', 12 ), array_keys( EditedBuild::left( $tidied, new InMemoryCart(), self::EDITED )->refused ), 'a line with no build is kept' );
	}

	public function test_only_the_edited_builds_own_refused_line_is_told_apart(): void {
		$refused = Verdict::refused( CartRefusal::BuildRefused );
		$cart    = new InMemoryCart();
		$cart->lines['mine']  = new CartLine( 'mine', 7, 1, self::stored( self::EDITED ) );
		$cart->lines['bare']  = new CartLine( 'bare', 7, 1 );
		$cart->lines['other'] = new CartLine( 'other', 7, 1, self::stored( '0b6f3a52-6a3c-4f4e-9d2a-2a8c1c0c5f7e' ) );
		$asked   = 0;
		$edited  = new EditedBuild(
			static function () use ( &$asked, $refused ): Tidied {
				++$asked;
				return new Tidied( 0, array( 'mine' => $refused, 'bare' => $refused, 'other' => $refused, 'gone' => $refused ) );
			},
			static fn(): InMemoryCart => $cart
		);
		self::assertTrue( $edited->refused( 'mine', self::EDITED ) );
		self::assertFalse( $edited->refused( 'other', self::EDITED ), 'another build' );
		self::assertFalse( $edited->refused( 'bare', '' ), 'a line with no build, on a page that edits none' );
		self::assertFalse( $edited->refused( 'gone', self::EDITED ), 'a line the cart no longer holds' );
		self::assertSame( 1, $asked, 'the cart looked over only for the edited build\'s line' );
	}

	public function test_the_answer_drawn_leaves_out_the_edited_builds_refusal_alone(): void {
		self::assertSame(
			array(
				'items'  => array( 'one' ),
				'errors' => array(
					array( 'code' => 'cbuild_build_refused' ),
					'odd',
				),
			),
			EditedBuild::unsaid(
				array(
					'items'  => array( 'one' ),
					'errors' => array(
						array( 'code' => EditedBuild::CODE ),
						array( 'code' => 'cbuild_build_refused' ),
						'odd',
					),
				)
			)
		);
		self::assertSame( 'cbuild_build_edited', EditedBuild::CODE );
		self::assertSame( array( 'items' => array() ), EditedBuild::unsaid( array( 'items' => array() ) ), 'no errors key is added' );
		self::assertSame( array( 'errors' => 'x' ), EditedBuild::unsaid( array( 'errors' => 'x' ) ), 'errors that are no list are passed on' );
		self::assertNull( EditedBuild::unsaid( null ), 'an answer with no data is passed on' );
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
