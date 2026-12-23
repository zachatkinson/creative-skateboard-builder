<?php
/**
 * GraphicsFreed.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain\Graphic;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\Graphic;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicRefused;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicsFreed;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\UploadRefusal;
use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use CreativeBranding\SkateboardBuilder\Tests\Support\KeptGraphics;

/**
 * The lane audit's should-fix 7 and 10 (D-2745): an upload frees the oldest graphics that neither an order nor a saved
 * build holds, as many as bring the shopper back under the count with the new one, a sign-in's carry past it
 * included; where too few are free, it is refused, with the at-the-limit words.
 */
#[CoversClass( GraphicsFreed::class )]
final class GraphicsFreedTest extends TestCase {

	public function test_a_shopper_with_room_frees_nothing(): void {
		self::assertSame( array(), GraphicsFreed::of( array(), 5, array() ) );
		self::assertSame( array(), GraphicsFreed::of( self::kept( 4 ), 5, array() ) );
		self::assertSame( array(), GraphicsFreed::of( self::kept( 2 ), 4, array() ), 'two under it' );
	}

	public function test_one_at_the_count_frees_the_oldest(): void {
		self::assertSame( array( 'g0' ), GraphicsFreed::of( array_reverse( self::kept( 5 ) ), 5, array() ) );
	}

	public function test_one_a_sign_in_carried_past_the_count_frees_enough_to_be_back_under_it(): void {
		self::assertSame( array( 'g0', 'g1', 'g2' ), GraphicsFreed::of( array_reverse( self::kept( 7 ) ), 5, array() ) );
	}

	public function test_one_a_saved_build_or_an_order_holds_is_never_freed(): void {
		$kept    = self::kept( 5 );
		$kept[1] = self::graphic( 'g1', 1, 12 );
		self::assertSame( array( 'g2', 'g3' ), GraphicsFreed::of( $kept, 4, array( 'g0' ) ) );
	}

	// #409: a refused graphic, or one whose order ended, is held by no order, and its order's line still names it. It is
	// on its retention's clock from when it was let go (D-2496, D-2448), which an upload does not cut short (D-4096).
	public function test_one_an_order_let_go_of_is_never_freed(): void {
		$kept    = self::kept( 5 );
		$g0      = $kept[0];
		$kept[0] = new Graphic( $g0->token, $g0->owner, $g0->type, $g0->width, $g0->height, $g0->bytes, $g0->uploaded, 0, array(), $g0->uploaded->modify( '+30 minutes' ) );
		self::assertSame( array( 'g1' ), GraphicsFreed::of( $kept, 5, array() ), 'the next oldest goes in its place' );
	}

	// Uploads are kept to the second: two of the same go by the order the store kept them in.
	public function test_two_of_the_same_second_go_by_the_order_they_were_kept(): void {
		$kept = array( self::graphic( 'b', 0 ), self::graphic( 'a', 0 ), self::graphic( 'c', 0 ) );
		self::assertSame( array( 'b' ), GraphicsFreed::of( $kept, 3, array() ) );
		self::assertSame( array( 'c' ), GraphicsFreed::of( array_reverse( $kept ), 3, array() ) );
	}

	public function test_too_few_free_is_full(): void {
		foreach ( array( array( array( 'g0', 'g1' ), 2 ), array( array( 'g0' ), 1 ), array( array(), 0 ) ) as [ $held, $most ] ) {
			try {
				GraphicsFreed::of( self::kept( 2 ), $most, $held );
				self::fail( 'A full shopper took another graphic.' );
			} catch ( GraphicRefused $refused ) {
				self::assertSame( UploadRefusal::Full, $refused->reason );
			}
		}
		self::assertSame( array( 'g1' ), GraphicsFreed::of( self::kept( 2 ), 2, array( 'g0' ) ), 'one free is enough at the count' );
	}

	/**
	 * Graphics uploaded a minute apart, the oldest first, named g0 on.
	 *
	 * @param int $count How many.
	 * @return list<Graphic>
	 */
	private static function kept( int $count ): array {
		$kept = array();
		for ( $i = 0; $i < $count; ++$i ) {
			$kept[] = self::graphic( 'g' . $i, $i );
		}
		return $kept;
	}

	private static function graphic( string $token, int $minute, int $order = 0 ): Graphic {
		return KeptGraphics::png( $token, 'user:5', 10, 10, 10, uploaded: new DateTimeImmutable( '2026-12-01 00:00:00', new DateTimeZone( 'UTC' ) )->modify( '+' . $minute . ' minutes' ), order: $order );
	}
}
