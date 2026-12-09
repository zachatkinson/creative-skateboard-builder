<?php
/**
 * The builder's script module, first among the page's.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Front\BuilderPage;
use CreativeBranding\SkateboardBuilder\Front\PageHooks;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;
use WP_Script_Modules;

/**
 * The modules enqueued before the builder's are printed after it, and in a block theme it goes in the head, so the
 * Interactivity API runs as part of the builder's module and the builder's store is there before any region is
 * hydrated (#93, D-2080). A page with no builder keeps its order.
 */
final class StoreFirstTest extends IntegrationTestCase {

	/**
	 * The page's modules as WordPress held them before the test.
	 *
	 * @var mixed
	 */
	private mixed $held;

	public function set_up(): void {
		parent::set_up();
		$this->held                    = $GLOBALS['wp_script_modules'] ?? null;
		$GLOBALS['wp_script_modules'] = new WP_Script_Modules();
		foreach ( array( 'theme/header', 'shop/mini-cart' ) as $id ) {
			wp_register_script_module( $id, 'https://example.com/' . $id . '.js', array( '@wordpress/interactivity' ) );
		}
		wp_register_script_module( '@wordpress/interactivity', 'https://example.com/interactivity.js' );
		// As wp-includes/blocks.php:212 registers a block's view module: low, in the footer.
		wp_register_script_module(
			BuilderPage::MODULE,
			'https://example.com/view.js',
			array( '@wordpress/interactivity' ),
			false,
			array(
				'in_footer'     => true,
				'fetchpriority' => 'low',
			)
		);
	}

	public function tear_down(): void {
		$GLOBALS['wp_script_modules'] = $this->held;
		parent::tear_down();
	}

	/**
	 * The builder page's hooks, as the plugin builds them.
	 */
	private function hooks(): PageHooks {
		/** @var PageHooks */
		return $this->service( PageHooks::class );
	}

	public function test_the_modules_enqueued_before_the_builders_are_printed_after_it_and_it_goes_in_the_head(): void {
		wp_enqueue_script_module( 'theme/header' );
		wp_enqueue_script_module( 'shop/mini-cart' );
		wp_enqueue_script_module( BuilderPage::MODULE );

		$this->hooks()->storeFirst();

		self::assertSame( array( BuilderPage::MODULE, 'theme/header', 'shop/mini-cart' ), wp_script_modules()->get_queue() );
		self::assertFalse( wp_script_modules()->get_registered( BuilderPage::MODULE )['in_footer'] ?? null, 'A block theme prints it in the head, before the head\'s others.' );
		ob_start();
		wp_script_modules()->print_head_enqueued_script_modules();
		$head = (string) ob_get_clean();
		preg_match_all( '/<script[^>]* id="([^"]+)-js-module"/', $head, $printed );
		self::assertSame( array( BuilderPage::MODULE, 'theme/header', 'shop/mini-cart' ), $printed[1], 'The first module script on the page is the builder\'s.' );
	}

	public function test_a_page_with_no_builder_keeps_its_modules_as_they_were(): void {
		wp_enqueue_script_module( 'theme/header' );
		wp_enqueue_script_module( 'shop/mini-cart' );

		$this->hooks()->storeFirst();

		self::assertSame( array( 'theme/header', 'shop/mini-cart' ), wp_script_modules()->get_queue() );
		self::assertTrue( wp_script_modules()->get_registered( BuilderPage::MODULE )['in_footer'] ?? null );
	}

	public function test_it_runs_before_wordpress_prints_the_modules_in_the_head_and_the_footer(): void {
		$hooks = $this->hooks();
		$hooks->register();

		self::assertSame( 9, has_action( 'wp_head', array( $hooks, 'storeFirst' ) ) );
		self::assertSame( 9, has_action( 'wp_footer', array( $hooks, 'storeFirst' ) ) );
		self::assertSame( 10, has_action( 'wp_footer', array( $this->held, 'print_enqueued_script_modules' ) ), 'WordPress prints them at 10 (class-wp-script-modules.php:433-447).' );
	}
}
