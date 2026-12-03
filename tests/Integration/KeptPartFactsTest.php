<?php
/**
 * The parts' rows forgotten when the request ends.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Adapter\KeptPartFacts;
use CreativeBranding\SkateboardBuilder\Port\PartFacts;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;

/**
 * C-68 (D-1353): the rows' delete is the kept facts' job, so they ask for it at shutdown, not their owner.
 */
final class KeptPartFactsTest extends IntegrationTestCase {

	public function test_a_forget_settles_when_the_request_ends(): void {
		$kept = new KeptPartFacts( $this->service( PartFacts::class ) );
		self::assertFalse( has_action( 'shutdown', array( $kept, 'settle' ) ), 'nothing to settle yet' );
		$kept->forget( 41 );
		$kept->forget( 42 );
		$kept->forget();
		try {
			self::assertSame( 10, has_action( 'shutdown', array( $kept, 'settle' ) ) );
		} finally {
			remove_action( 'shutdown', array( $kept, 'settle' ), 10 );
		}
	}
}
