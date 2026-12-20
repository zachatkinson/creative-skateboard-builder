<?php
/**
 * The editors a graphic is saved with, and the memory's room worked out for them.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Adapter\WpGdRoom;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\UploadLimits;
use CreativeBranding\SkateboardBuilder\Port\GraphicTerms;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;
use CreativeBranding\SkateboardBuilder\Tests\Support\OwnGdEditor;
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
		$own = ( new class( '' ) extends WP_Image_Editor_GD {} )::class;
		$this->withEditors(
			array( $own, WP_Image_Editor_GD::class ),
			function () use ( $own ): void {
				self::assertSame( $own, _wp_image_editor_choose( array( 'mime_type' => 'image/png' ) ), 'the shop\'s own editor is first' );
				$room = WpGdRoom::pixels();
				self::assertNotNull( $room, 'GD saves, so its room holds' );
				self::assertLessThan( 8000000, $room );
				// The same room the deck step's limits hold, read a moment later: PHP's memory may have taken one more 2 MB chunk.
				// The room is the bytes left over 9, rounded down, so one chunk moves it by 233,016 or 233,017 pixels as the
				// remainders fall: the chunk over 9 rounded up (CI's oldest leg, run 50619369792, read 233,017).
				self::assertEqualsWithDelta( $room, $this->service( GraphicTerms::class )->limits()->memory, intdiv( 2097152 + 8, 9 ) );
			}
		);
	}

	// #294 (D-2730): a plugin's own GD editor in the place of WordPress's, as Interim Fixes for WP Core's is on the demo,
	// saves as WordPress's GD, so the room is still GD's and the deck step and Site Health's note still hold it.
	public function test_a_plugins_gd_editor_in_the_place_of_wordpresss_keeps_gds_room(): void {
		$this->withEditors(
			array( OwnGdEditor::class ),
			function (): void {
				self::assertSame( OwnGdEditor::class, _wp_image_editor_choose( array( 'mime_type' => 'image/png' ) ), 'the plugin\'s editor alone' );
				$room = WpGdRoom::pixels();
				self::assertNotNull( $room, 'it saves as GD, so GD\'s room holds' );
				self::assertLessThan( 8000000, $room );
			}
		);
	}

	// D-3080: the pixels' default is 50 megapixels from 1.10.0. Under GD in a shop's 256 MB the memory still holds the
	// cap below it, the setting kept and said, so a GD server takes no more than before; under Imagick nothing of GD's
	// holds it, and the whole default is taken.
	public function test_at_the_default_gd_is_held_to_its_memory_and_imagick_takes_the_whole_setting(): void {
		// A shop's 256 MB for image work, as WordPress gives it, or the suite's memory and 192 MB where that is more: at
		// most 25 megapixels of room either way.
		$shops  = (string) max( 256 * 1048576, memory_get_usage( true ) + 192 * 1048576 );
		$given  = static fn(): string => $shops;
		$before = (string) ini_get( 'memory_limit' );
		add_filter( 'image_memory_limit', $given );
		ini_set( 'memory_limit', $shops ); // phpcs:ignore WordPress.PHP.IniSet.memory_limit_Disallowed -- A shop's limit, held for the test.
		try {
			$default = UploadLimits::MEGAPIXELS_DEFAULT * UploadLimits::MEGAPIXEL;
			self::assertSame( 50000000, $default, 'the owner\'s default' );
			foreach ( array( WP_Image_Editor_GD::class => true, 'WP_Image_Editor_Imagick' => false ) as $editor => $gd ) {
				$only = static fn(): array => array( $editor );
				add_filter( 'wp_image_editors', $only );
				try {
					$limits = $this->service( GraphicTerms::class )->limits();
					self::assertSame( $default, $limits->pixels, $editor . ': the setting is the default' );
					if ( $gd ) {
						self::assertNotNull( $limits->memory, 'GD is held to its memory' );
						self::assertLessThan( 30000000, $limits->most(), 'below the old default too: a GD server takes no more than before' );
						self::assertSame( $limits->memory, $limits->most() );
					} else {
						self::assertNull( $limits->memory, 'Imagick is never held to GD\'s room' );
						self::assertSame( $default, $limits->most(), 'Imagick takes the whole setting' );
					}
				} finally {
					remove_filter( 'wp_image_editors', $only );
				}
			}
		} finally {
			ini_set( 'memory_limit', $before ); // phpcs:ignore WordPress.PHP.IniSet.memory_limit_Disallowed -- Restored.
			remove_filter( 'image_memory_limit', $given );
		}
	}

	/**
	 * Run a check with these image editors, WordPress's image memory limit at 64 MB, and PHP's memory 64 MB over what
	 * the request has used; each put back after.
	 *
	 * @param list<class-string> $editors The editors, in WordPress's order.
	 * @param \Closure           $check   The check.
	 */
	private function withEditors( array $editors, \Closure $check ): void {
		$given   = static fn(): array => $editors;
		$memory  = static fn(): string => '64M';
		$before  = (string) ini_get( 'memory_limit' );
		add_filter( 'wp_image_editors', $given );
		add_filter( 'image_memory_limit', $memory );
		ini_set( 'memory_limit', (string) ( memory_get_usage( true ) + 64 * 1048576 ) ); // phpcs:ignore WordPress.PHP.IniSet.memory_limit_Disallowed -- The request's memory, held for the test.
		try {
			$check();
		} finally {
			ini_set( 'memory_limit', $before ); // phpcs:ignore WordPress.PHP.IniSet.memory_limit_Disallowed -- Restored.
			remove_filter( 'image_memory_limit', $memory );
			remove_filter( 'wp_image_editors', $given );
		}
	}
}
