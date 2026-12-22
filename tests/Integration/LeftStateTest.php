<?php
/**
 * What a test leaves for the next one.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Front\BuilderPage;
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

	// CI run 50947182885, seed 1797903966: WordPress keeps the Interactivity API's server state in one global for the
	// process, and `wp_interactivity_state()` merges into it (class-wp-interactivity-api.php:255, array_replace_recursive),
	// so an earlier test's deck step of 14 cards left cards 2 to 14 past the next render's one card, none of them away,
	// and GraphicEditorTest's summary counted 14 cards shown. A request starts with no state; each test does too (D-4043).
	public function test_the_builders_store_state_a_test_drew_is_gone_from_the_next(): void {
		wp_interactivity_state( BuilderPage::STORE, array( 'view' => array( 'step' => array( 'options' => array( array( 'id' => 1 ), array( 'id' => 2 ) ) ) ) ) );
		$this->tear_down();
		$this->set_up();
		self::assertSame( array(), wp_interactivity_state( BuilderPage::STORE ), 'no state from the test before' );
	}
}
