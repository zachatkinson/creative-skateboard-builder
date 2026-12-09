<?php
/**
 * What a new kit's Build tab starts from.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\BuildTab;

use CreativeBranding\SkateboardBuilder\Domain\Kit\RuleSettings;
use CreativeBranding\SkateboardBuilder\Domain\Kit\ShopSwitches;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Service\KitEditor\Codes;
use CreativeBranding\SkateboardBuilder\Support\Options;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Gives the documents a kit's tab shows where the kit has none stored: the seven parts of a complete, the rules as
 * seeded, no presets, assembly as the shop's settings have it for a new kit, and the 3D view on where the kit is new
 * (D-476; the cohesion review's C-91, D-1227); from 1.10.0 every switch following the shop's defaults (D-2492).
 *
 * @since 1.7.0 From 0.4.0 to 1.6.0, in `BuildTab` and `Slots`.
 */
final class Fresh {

	/**
	 * A document a kit has none of stored, as the tab starts it.
	 *
	 * @since 1.7.0
	 *
	 * @param string               $name     The document's name.
	 * @param bool                 $unsaved  Whether the kit has none of its tab saved: no slots stored.
	 * @param array<string, mixed> $assembly Assembly as the shop's settings have it for a new kit.
	 * @return array<string, mixed>
	 */
	public static function document( string $name, bool $unsaved, array $assembly ): array {
		return match ( true ) {
			Codes::RULES === $name    => RuleSettings::DEFAULTS,
			Codes::ASSEMBLY === $name => $assembly,
			// On for new kits, Zach said on 26 Nov (D-476); from 1.10.0 every switch follows the shop's defaults, the 3D
			// view's both and Your own graphic on unless the shop sets them otherwise (D-2492, D-2495).
			Codes::SETTINGS === $name && $unsaved => ShopSwitches::read( get_option( Options::SETTINGS, array() ) )->fresh(),
			in_array( $name, array( Codes::PICTURE, Codes::LAYOUT, Codes::SETTINGS ), true ) => array( 'schema_version' => 1 ),
			Codes::SLOTS === $name    => self::slots(),
			default                   => array(),
		};
	}

	/**
	 * The slots a new kit's tab starts from: the seven parts of a complete.
	 *
	 * @since 1.7.0 From `Slots::fresh()` (1.6.0).
	 *
	 * @return array{slots: list<array{key: string, label: string, required: bool, units: int}>}
	 */
	public static function slots(): array {
		$labels = Cards::kinds();
		$slots  = array();
		foreach ( array(
			SlotKey::DECK     => array( true, 1 ),
			SlotKey::TRUCKS   => array( true, 2 ),
			SlotKey::WHEELS   => array( true, 4 ),
			SlotKey::RISERS   => array( false, 2 ),
			SlotKey::BEARINGS => array( true, 8 ),
			SlotKey::HARDWARE => array( true, 8 ),
			SlotKey::GRIP     => array( true, 1 ),
		) as $key => $slot ) {
			$slots[] = array(
				'key'      => $key,
				'label'    => $labels[ $key ],
				'required' => $slot[0],
				'units'    => $slot[1],
			);
		}
		return array( 'slots' => $slots );
	}
}
