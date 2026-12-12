<?php
/**
 * The image editors a shopper's graphic may be saved with.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Adapter;

use CreativeBranding\SkateboardBuilder\Adapter\GraphicEditorList;
use CreativeBranding\SkateboardBuilder\Adapter\GraphicImagickEditor;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * COH-4 (D-2291): the one list the save and the memory's room choose from. #294 (D-2730): an editor that extends one
 * of WordPress's two stands for it.
 */
#[CoversClass( GraphicEditorList::class )]
final class GraphicEditorListTest extends TestCase {

	public function test_wordpresss_imagick_is_the_plugins_gd_stays_and_any_other_editor_is_left_out(): void {
		self::assertSame(
			array( 'WP_Image_Editor_GD', GraphicImagickEditor::class ),
			GraphicEditorList::kept( array( 'Shop_Editor', 'WP_Image_Editor_GD', 'WP_Image_Editor_Imagick', 7 ) ),
			'in the shop\'s order'
		);
		self::assertSame( array( GraphicImagickEditor::class ), GraphicEditorList::kept( array( 'WP_Image_Editor_Imagick' ) ) );
		self::assertSame( array(), GraphicEditorList::kept( array( 'Shop_Editor' ) ) );
		self::assertSame( array(), GraphicEditorList::kept( 'WP_Image_Editor_GD' ), 'a filter that answers no list' );
	}

	// #294: Interim Fixes for WP Core's `IFWC_GD_Editor` takes the place of WordPress's GD editor in the list, so
	// nothing that saves was left. A subclass of either of WordPress's editors now stands for it, once.
	public function test_a_subclass_of_wordpresss_gd_or_imagick_editor_stands_for_it(): void {
		$parents = static fn( string $editor ): array => match ( $editor ) {
			'IFWC_GD_Editor'      => array( 'WP_Image_Editor_GD', 'WP_Image_Editor' ),
			'Host_Imagick_Editor' => array( 'Media_Imagick_Editor', 'WP_Image_Editor_Imagick', 'WP_Image_Editor' ),
			'Shop_Editor'         => array( 'WP_Image_Editor' ),
			default               => array(),
		};
		self::assertSame( array( 'WP_Image_Editor_GD' ), GraphicEditorList::kept( array( 'IFWC_GD_Editor' ), $parents ), 'GD\'s subclass in its place' );
		self::assertSame(
			array( GraphicImagickEditor::class, 'WP_Image_Editor_GD' ),
			GraphicEditorList::kept( array( 'Host_Imagick_Editor', 'Shop_Editor', 'IFWC_GD_Editor', 'WP_Image_Editor_GD', 'WP_Image_Editor_Imagick' ), $parents ),
			'in the shop\'s order, each once, an editor of neither left out'
		);
		// The milestone's mutation run (D-2951): an editor met twice before another leaves a gap in the keys, and
		// WordPress reads the answer as a list.
		self::assertSame(
			array( GraphicImagickEditor::class, 'WP_Image_Editor_GD' ),
			GraphicEditorList::kept( array( 'WP_Image_Editor_Imagick', 'Host_Imagick_Editor', 'IFWC_GD_Editor' ), $parents ),
			'a list, with no gap where the second Imagick was'
		);
	}

	// Without a lookup given, the classes PHP knows are read: none here, as no WordPress is loaded, so a name it doesn't
	// know is left out and WordPress's own two are still known by name.
	public function test_an_editor_php_does_not_know_is_left_out(): void {
		self::assertSame( array( 'WP_Image_Editor_GD' ), GraphicEditorList::kept( array( 'No_Such_Editor_Class', 'WP_Image_Editor_GD' ) ) );
		self::assertSame( array(), GraphicEditorList::kept( array( self::class ) ), 'a class PHP knows that is no editor' );
	}
}
