<?php
/**
 * The Builder block's sidebar links to the controls the forms draw.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Admin\BlockLinks;
use CreativeBranding\SkateboardBuilder\Admin\BuilderHooks;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;

/**
 * The 1.10.0 cohesion review's COH-T-9 (D-3105): the block's editor script wrote the IDs of the kit's first feature on
 * its Build tab and of the shop's default for it, which the server owns. They are handed to it before it runs.
 */
final class BlockLinksTest extends IntegrationTestCase {

	public function test_the_blocks_editor_script_is_handed_the_ids_the_two_forms_draw(): void {
		$handle = generate_block_asset_handle( Options::BLOCK, 'editorScript' );
		self::assertTrue( wp_script_is( $handle, 'registered' ), 'The build wrote build/builder/block.json, whose editor script is registered with the block.' );
		$was   = wp_scripts()->get_data( $handle, 'before' );
		$hooks = new BuilderHooks( static fn(): object => new \stdClass(), static fn(): object => new \stdClass(), static fn(): object => new \stdClass() );
		try {
			$hooks->register();
			self::assertSame( 10, has_action( 'enqueue_block_editor_assets', array( BlockLinks::class, 'hand' ) ), 'handed as the block editor\'s assets are enqueued, by the builder\'s admin hooks' );
			BlockLinks::hand();
			$before = implode( "\n", array_filter( (array) wp_scripts()->get_data( $handle, 'before' ), 'is_string' ) );
			self::assertStringContainsString( 'var ' . BlockLinks::GLOBAL . ' = {"kit":"cbuild-kit-settings-start_button","shop":"cbuild-terms-switch_start_button","types":["' . Options::PRODUCT_TYPE_KIT . '"],"edit":' . wp_json_encode( admin_url( 'post.php?post=%d&action=edit' ) ) . ',"defaults":' . wp_json_encode( admin_url( 'admin.php?page=wc-settings&tab=cbuild' ) ) . '};', $before, 'the Build tab\'s Show "Build a complete" control and the settings\' default for it, and the kits\' types the chooser searches for (ALL-H-2, D-3348)' );
		} finally {
			remove_action( 'enqueue_block_editor_assets', array( BlockLinks::class, 'hand' ) );
			remove_action( 'admin_menu', array( $hooks, 'menu' ), 60 );
			wp_scripts()->add_data( $handle, 'before', $was );
		}
	}
}
