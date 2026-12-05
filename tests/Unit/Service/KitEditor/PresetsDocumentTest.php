<?php
/**
 * The presets document from the Build tab's rows.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service\KitEditor;

use CreativeBranding\SkateboardBuilder\Service\KitEditor\PresetsDocument;
use PHPUnit\Framework\TestCase;

/**
 * The 1.8.0 release audit's COH-5: a rider photo's ID is read by `Domain\Kit\PostId`, as every other ID is; anything
 * else is kept as sent, for the schema to refuse.
 */
final class PresetsDocumentTest extends TestCase {

	public function test_a_rider_photo_is_an_id_or_kept_as_sent(): void {
		$images = array();
		foreach ( array( '12', '007', '99999999999999999999', 'photo.jpg' ) as $image ) {
			$images[] = PresetsDocument::from(
				array(
					array(
						'name'  => 'Street',
						'image' => $image,
					),
				)
			)['presets'][0]['image'] ?? null;
		}
		self::assertSame( array( 12, '007', '99999999999999999999', 'photo.jpg' ), $images );
	}

	public function test_a_row_with_no_name_and_no_pick_is_no_preset(): void {
		self::assertSame(
			array(
				'schema_version' => 1,
				'presets'        => array(),
			),
			PresetsDocument::from( array( array( 'image' => '12' ), 'row' ) )
		);
	}
}
