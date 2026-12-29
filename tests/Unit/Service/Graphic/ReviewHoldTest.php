<?php
/**
 * ReviewHold.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service\Graphic;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\PayBackRefusal;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\ReviewRefusal;
use CreativeBranding\SkateboardBuilder\Service\ReviewHold;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeClock;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryGraphicReviews;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * The 1.11.0 audit's ALL-C-6 (D-3334): the approval's decisions and the mark paid back each took the line's hold,
 * said Busy where another request had it, and let go of it after, whatever happened. That is written once.
 */
#[CoversClass( ReviewHold::class )]
final class ReviewHoldTest extends TestCase {

	public function test_the_work_runs_held_and_the_hold_is_let_go_after_even_when_it_throws(): void {
		$locks = new InMemoryGraphicReviews();
		$clock = new FakeClock();
		self::assertNull( ReviewHold::during( $locks, $clock, 40, 7, static fn (): ?ReviewRefusal => null, ReviewRefusal::Busy ) );
		self::assertSame( array( 'lock', 'unlock' ), $locks->locks );
		try {
			ReviewHold::during( $locks, $clock, 40, 7, static fn (): never => throw new \RuntimeException( 'failed' ), ReviewRefusal::Busy );
			self::fail( 'the work\'s failure is let through' );
		} catch ( \RuntimeException $failed ) {
			self::assertSame( 'failed', $failed->getMessage() );
		}
		self::assertSame( array(), $locks->locked, 'let go after a failure' );
	}

	public function test_a_line_another_request_holds_is_busy_and_its_work_never_runs(): void {
		$locks                 = new InMemoryGraphicReviews();
		$locks->locked['40:7'] = true;
		$ran                   = false;
		$work                  = static function () use ( &$ran ): ?PayBackRefusal {
			$ran = true;
			return null;
		};
		self::assertSame( PayBackRefusal::Busy, ReviewHold::during( $locks, new FakeClock(), 40, 7, $work, PayBackRefusal::Busy ) );
		self::assertFalse( $ran );
		self::assertTrue( $locks->locked['40:7'], 'the other request keeps it' );
	}

	public function test_no_other_service_takes_a_lines_hold(): void {
		$copies = array();
		foreach ( glob( __DIR__ . '/../../../../src/Service/*.php' ) ?: array() as $file ) {
			if ( 'ReviewHold.php' !== basename( $file ) && str_contains( (string) file_get_contents( $file ), 'locks->lock(' ) ) {
				$copies[] = basename( $file );
			}
		}
		self::assertSame( array(), $copies );
	}
}
