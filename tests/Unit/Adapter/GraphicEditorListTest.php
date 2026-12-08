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
 * COH-4 (D-2291): the one list the save and the memory's room choose from.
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
}
