<?php
/**
 * What a test leaves for the next one.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;

/**
 * The 1.11.0 audit's ALL-L2-6: WordPress's test case puts `$_SERVER` and the taxonomies back for core's own tests
 * alone, so an address or a taxonomy a test set, a failed test's too, outlived it. The test case puts both back.
 */
final class LeftStateTest extends IntegrationTestCase {

	public function test_an_address_and_a_taxonomy_a_test_set_are_gone_from_the_next(): void {
		$before                 = $_SERVER['REMOTE_ADDR'] ?? null;
		$_SERVER['REMOTE_ADDR'] = '203.0.113.99';
		$this->registerTaxonomy( 'pa_cbuild_left', 'product' );
		self::assertTrue( taxonomy_exists( 'pa_cbuild_left' ) );
		// One test's end and the next one's start, as the runner calls them.
		$this->tear_down();
		$this->set_up();
		self::assertSame( $before, $_SERVER['REMOTE_ADDR'] ?? null, 'the address is the one before' );
		self::assertFalse( taxonomy_exists( 'pa_cbuild_left' ), 'the taxonomy is gone' );
	}
}
