<?php
/**
 * What a new kit's tab starts from.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\BuildTab;

use CreativeBranding\SkateboardBuilder\Admin\BuildTab\Fresh;
use CreativeBranding\SkateboardBuilder\Admin\BuildTab\Slots;
use CreativeBranding\SkateboardBuilder\Domain\Kit\RuleSettings;
use CreativeBranding\SkateboardBuilder\Domain\Kit\ShopSwitches;
use CreativeBranding\SkateboardBuilder\Service\KitEditor\Codes;
use PHPUnit\Framework\TestCase;

/**
 * The cohesion review's C-91 (D-1227): the new kit's defaults are a class of their own, not the tab's drawing.
 */
final class FreshTest extends TestCase {

	public function test_a_new_kit_starts_from_a_complete_the_seeded_rules_and_the_shops_assembly(): void {
		$assembly = array( 'schema_version' => 1, 'fee' => '15' );
		self::assertSame( array( 'deck', 'trucks', 'wheels', 'risers', 'bearings', 'hardware', 'grip' ), array_column( Fresh::slots()['slots'], 'key' ) );
		self::assertSame( array( 1, 2, 4, 2, 8, 8, 1 ), array_column( Fresh::slots()['slots'], 'units' ) );
		self::assertSame( array( true, true, true, false, true, true, true ), array_column( Fresh::slots()['slots'], 'required' ) );
		self::assertSame( Fresh::slots(), Fresh::document( Codes::SLOTS, true, $assembly ) );
		self::assertSame( Fresh::slots(), Slots::fresh(), "the previous release's call (D-208)" );
		self::assertSame( RuleSettings::DEFAULTS, Fresh::document( Codes::RULES, false, $assembly ) );
		self::assertSame( $assembly, Fresh::document( Codes::ASSEMBLY, false, $assembly ) );
		self::assertSame( ShopSwitches::read( null )->fresh(), Fresh::document( Codes::SETTINGS, true, $assembly ), 'a new kit: every switch following the shop, the 3D view both and Your own graphic on (D-476, D-2492, D-2495)' );
		foreach ( array( Codes::SETTINGS, Codes::PICTURE, Codes::LAYOUT ) as $name ) {
			self::assertSame( array( 'schema_version' => 1 ), Fresh::document( $name, false, $assembly ), $name );
		}
		self::assertSame( array( 'schema_version' => 1 ), Fresh::document( Codes::PICTURE, true, $assembly ) );
		self::assertSame( array(), Fresh::document( Codes::PRESETS, true, $assembly ) );
	}
}
