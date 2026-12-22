<?php
/**
 * A graphic's display copy: its size and its quality.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Adapter;

use CreativeBranding\SkateboardBuilder\Adapter\DisplayCopy;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use WP_Image_Editor;

/**
 * The whole read's W3-4 (D-3906): the page's display copy and the email's shrank and saved at 80 each in its own class.
 */
#[CoversClass( DisplayCopy::class )]
final class DisplayCopyTest extends TestCase {

	public function test_a_display_copy_is_saved_at_the_screens_quality(): void {
		self::assertSame( 80, DisplayCopy::QUALITY );
	}

	/**
	 * Images at or within the side, by their longest side.
	 *
	 * @return iterable<string, array{int, int}>
	 */
	public static function within(): iterable {
		yield 'wide, at the side' => array( 600, 400 );
		yield 'tall, at the side' => array( 400, 600 );
		yield 'smaller' => array( 10, 20 );
	}

	#[DataProvider( 'within' )]
	public function test_an_image_within_the_side_is_left_as_it_is( int $width, int $height ): void {
		$editor = $this->createMock( WP_Image_Editor::class );
		$editor->method( 'get_size' )->willReturn(
			array(
				'width'  => $width,
				'height' => $height,
			)
		);
		$editor->expects( self::never() )->method( 'resize' );
		self::assertTrue( DisplayCopy::fitted( $editor, 600 ) );
	}

	/**
	 * Images past the side, by either side.
	 *
	 * @return iterable<string, array{int, int}>
	 */
	public static function past(): iterable {
		yield 'wide' => array( 601, 400 );
		yield 'tall' => array( 400, 601 );
	}

	#[DataProvider( 'past' )]
	public function test_an_image_past_the_side_is_resized_to_it_without_a_crop( int $width, int $height ): void {
		$editor = $this->createMock( WP_Image_Editor::class );
		$editor->method( 'get_size' )->willReturn(
			array(
				'width'  => $width,
				'height' => $height,
			)
		);
		$editor->expects( self::once() )->method( 'resize' )->with( 600, 600, false )->willReturn( true );
		self::assertTrue( DisplayCopy::fitted( $editor, 600 ) );
	}

	public function test_a_resize_the_editor_refuses_is_said(): void {
		$editor = $this->createStub( WP_Image_Editor::class );
		$editor->method( 'get_size' )->willReturn(
			array(
				'width'  => 1200,
				'height' => 800,
			)
		);
		$editor->method( 'resize' )->willReturn( new \stdClass() );
		self::assertFalse( DisplayCopy::fitted( $editor, 600 ), 'anything but true is a refusal, as a WP_Error is' );
	}
}
