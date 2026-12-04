<?php
/**
 * My builds' hooks, as the container builds them.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Front;

use CreativeBranding\SkateboardBuilder\Front\SavedBuildHooks;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeClock;
use LogicException;
use PHPUnit\Framework\TestCase;

/**
 * S3-9 (D-1128): this release's container gives the hooks the customer's session, for Undo. An earlier release's
 * container may hold the object it was given, which must keep none (D-208).
 */
final class SavedBuildHooksTest extends TestCase {

	public function test_hooks_given_the_session_are_a_copy_and_the_ones_before_are_left_as_they_were(): void {
		$never = static fn(): never => throw new LogicException( 'nothing is read' );
		$plain = new SavedBuildHooks( $never, $never, new FakeClock(), $never, $never );
		self::assertNotSame( $plain, $plain->withSession( $never ) );
	}
}
