<?php
/**
 * What a test makes on disk goes with it (#284, #289).
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Install\NetworkFile;
use CreativeBranding\SkateboardBuilder\Port\GraphicFiles;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;

/**
 * A lane's integration site lives for days, and what a test leaves on it is met by the tests after, in that run and the
 * next: the network's must-use file, written by every activation on a network, loaded twice by the next process and
 * found by `PrivacyTest`'s single-site case (#289); and shoppers' graphic files, counted by the purge's benchmark (#284).
 * The base class takes away what a test made, of both, after it (D-2609), and WooCommerce's mark that a product's boxes
 * were saved, a static a later save would be stopped by (ALL-T-9, D-2968). The second test depends on the first, so it
 * runs after it in any order.
 */
final class LeftoversTest extends IntegrationTestCase {

	/**
	 * A test that writes the network's must-use file and a graphic's file, as an activation and an upload do.
	 *
	 * @return array{0: string, 1: bool}
	 */
	public function test_a_test_makes_the_network_file_and_a_graphic_file(): array {
		$had = is_file( NetworkFile::path() );
		self::assertTrue( NetworkFile::ensure(), 'the must-use folder is writable here' );
		$file = (string) $this->service( GraphicFiles::class )->path( 'leftovers-test-' . bin2hex( random_bytes( 4 ) ) . '.png' );
		self::assertNotSame( '', $file );
		file_put_contents( $file, 'x' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- the test's own file.
		self::assertFileExists( $file );
		// And saves a product's boxes, as the Build tab's tests do: WooCommerce marks the request as having saved them.
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'shop_manager' ) ) );
		$product = new \WC_Product_Simple();
		$product->save();
		$_POST = array(
			'woocommerce_meta_nonce' => wp_create_nonce( 'woocommerce_save_data' ),
			'post_ID'                => (string) $product->get_id(),
		);
		try {
			( new \WC_Admin_Meta_Boxes() )->save_meta_boxes( $product->get_id(), get_post( $product->get_id() ) );
		} finally {
			$_POST = array();
		}
		self::assertTrue( ( new \ReflectionProperty( \WC_Admin_Meta_Boxes::class, 'saved_meta_boxes' ) )->getValue(), 'marked as saved' );
		return array( $file, $had );
	}

	/**
	 * The next test finds neither.
	 *
	 * @depends test_a_test_makes_the_network_file_and_a_graphic_file
	 *
	 * @param array{0: string, 1: bool} $made The graphic file the first test wrote, and whether the network file was there before it.
	 */
	public function test_the_next_test_finds_neither( array $made ): void {
		[ $file, $had ] = $made;
		self::assertFileDoesNotExist( $file, 'a graphic file a test wrote goes with it' );
		if ( ! $had ) {
			self::assertFileDoesNotExist( NetworkFile::path(), 'the network file a test wrote goes with it' );
		}
		self::assertFalse( ( new \ReflectionProperty( \WC_Admin_Meta_Boxes::class, 'saved_meta_boxes' ) )->getValue(), 'WooCommerce\'s mark that the boxes were saved goes with it (ALL-T-9)' );
	}
}
