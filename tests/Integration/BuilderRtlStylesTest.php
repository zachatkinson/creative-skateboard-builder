<?php
/**
 * The builder's right-to-left styles, served where SCRIPT_DEBUG is off.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Front\PageHooks;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;
use WP_Block_Type_Registry;

/**
 * Right to left, WordPress marks the block's styles to be replaced by their `-rtl` copy, with the suffix `.min` where
 * SCRIPT_DEBUG is off (wp-includes/blocks.php:402, :431-433), and the replacement looks for `.min.css` in an address a
 * plugin's block file never has (wp-includes/class-wp-styles.php:275-277): a live shop in Hebrew was served the left to
 * right styles, and the rail's step name hung past the screen's edge (CI run 50538672884, D-3773).
 */
final class BuilderRtlStylesTest extends IntegrationTestCase {

	public function test_the_blocks_styles_right_to_left_are_the_rtl_copy_where_script_debug_is_off(): void {
		$block = WP_Block_Type_Registry::get_instance()->get_registered( PageHooks::BLOCK );
		self::assertNotNull( $block, 'the builder block is registered' );
		$handle = $block->style_handles[0] ?? '';
		self::assertNotSame( '', $handle );
		// As WordPress marks it in a right to left locale with SCRIPT_DEBUG off (the integration site runs it on). The
		// handle is the process's, so what is marked here is taken back after (the 1.13.0 audit's T1-14).
		$styles    = wp_styles();
		$kept      = array_intersect_key( $styles->registered[ $handle ]->extra, array_flip( array( 'rtl', 'suffix' ) ) );
		$direction = $styles->text_direction;
		try {
			wp_style_add_data( $handle, 'rtl', 'replace' );
			wp_style_add_data( $handle, 'suffix', '.min' );

			/** @var PageHooks $hooks */
			$hooks = $this->service( PageHooks::class );
			$hooks->rtlStyles();

			$styles->text_direction = 'rtl';
			ob_start();
			$styles->do_item( $handle );
			$printed = (string) ob_get_clean();
		} finally {
			$styles->text_direction = $direction;
			unset( $styles->registered[ $handle ]->extra['rtl'], $styles->registered[ $handle ]->extra['suffix'] );
			$styles->registered[ $handle ]->extra += $kept;
		}
		self::assertStringContainsString( 'build/builder/style-index-rtl.css', $printed );
		self::assertStringNotContainsString( 'build/builder/style-index.css', $printed );
	}
}
