<?php
/**
 * The editors a graphic is saved with, and the memory's room worked out for them.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Adapter\WpGdRoom;
use CreativeBranding\SkateboardBuilder\Port\GraphicTerms;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;
use WP_Image_Editor_GD;

/**
 * COH-4 and PERF-2 of the 1.9.0 release audit (D-2291): the room GD's memory leaves is worked out for the editor that
 * saves, chosen once, from the list the save uses.
 */
final class GraphicEditorsTest extends IntegrationTestCase {

	// A shop's own editor first in its list and no Imagick: the save leaves that editor out and saves with GD, so the
	// room must be GD's, not none.
	public function test_a_shops_own_editor_first_is_not_taken_for_the_one_that_saves(): void {
		require_once ABSPATH . WPINC . '/class-wp-image-editor.php';
		require_once ABSPATH . WPINC . '/class-wp-image-editor-gd.php';
		$own     = ( new class( '' ) extends WP_Image_Editor_GD {} )::class;
		$editors = static fn(): array => array( $own, WP_Image_Editor_GD::class );
		$given   = static fn(): string => '64M';
		$before  = (string) ini_get( 'memory_limit' );
		add_filter( 'wp_image_editors', $editors );
		add_filter( 'image_memory_limit', $given );
		ini_set( 'memory_limit', (string) ( memory_get_usage( true ) + 64 * 1048576 ) ); // phpcs:ignore WordPress.PHP.IniSet.memory_limit_Disallowed -- The request's memory, held for the test.
		try {
			self::assertSame( $own, _wp_image_editor_choose( array( 'mime_type' => 'image/png' ) ), 'the shop\'s own editor is first' );
			$room = WpGdRoom::pixels();
			self::assertNotNull( $room, 'GD saves, so its room holds' );
			self::assertLessThan( 8000000, $room );
			// The same room the deck step's limits hold, read a moment later: PHP's memory may have taken one more 2 MB chunk.
			self::assertEqualsWithDelta( $room, $this->service( GraphicTerms::class )->limits()->memory, intdiv( 2097152, 9 ) );
		} finally {
			ini_set( 'memory_limit', $before ); // phpcs:ignore WordPress.PHP.IniSet.memory_limit_Disallowed -- Restored.
			remove_filter( 'image_memory_limit', $given );
			remove_filter( 'wp_image_editors', $editors );
		}
	}
}
