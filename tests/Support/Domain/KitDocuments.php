<?php
/**
 * A complete skateboard's four documents, for the domain's tests.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support\Domain;

use CreativeBranding\SkateboardBuilder\Domain\Kit\Kit;
use CreativeBranding\SkateboardBuilder\Domain\Kit\KitSettings;
use CreativeBranding\SkateboardBuilder\Domain\Kit\RuleSettings;

/**
 * The kit the spec describes: deck, trucks, wheels, risers, bearings, hardware and grip, in that order, with R7's
 * units. Each method returns a fresh decoded document a test can bend before building from it.
 */
final class KitDocuments {

	/**
	 * @return array<string, mixed>
	 */
	public static function slots(): array {
		$slot = static fn( string $key, string $label, bool $required, int $units ): array => array(
			'key'      => $key,
			'label'    => $label,
			'required' => $required,
			'units'    => $units,
		);
		return array(
			'schema_version' => 1,
			'slots'          => array(
				$slot( 'deck', 'Deck', true, 1 ),
				$slot( 'trucks', 'Trucks', true, 2 ),
				$slot( 'wheels', 'Wheels', true, 4 ),
				$slot( 'risers', 'Risers', false, 2 ),
				$slot( 'bearings', 'Bearings', true, 8 ),
				$slot( 'hardware', 'Hardware', true, 8 ),
				$slot( 'grip', 'Grip', true, 1 ),
			),
		);
	}

	/**
	 * @return array<string, mixed>
	 */
	public static function rules(): array {
		return RuleSettings::DEFAULTS;
	}

	/**
	 * @return array<string, mixed>
	 */
	public static function presets(): array {
		return array(
			'schema_version' => 1,
			'presets'        => array(),
		);
	}

	/**
	 * A slots' document of the keys given alone, each labelled by its key, whatever the key: the reserved slot keys'
	 * tests each wrote it (the 1.11.0 release audit's ALL-K4-14).
	 *
	 * @param string ...$keys The slots' keys, in order.
	 * @return array{schema_version: int, slots: list<array{key: string, label: string}>}
	 */
	public static function slotsKeyed( string ...$keys ): array {
		return array(
			'schema_version' => 1,
			'slots'          => array_map(
				static fn( string $key ): array => array(
					'key'   => $key,
					'label' => ucfirst( $key ),
				),
				$keys
			),
		);
	}

	/**
	 * The slots' document with these default parts, by slot key: Shop::kit()'s and RecommenderTest's.
	 *
	 * @param array<string, int> $defaults The default part by slot key.
	 * @return array<string, mixed>
	 */
	public static function slotsDefaulting( array $defaults ): array {
		$slots = self::slots();
		foreach ( $slots['slots'] as $at => $slot ) {
			if ( isset( $defaults[ $slot['key'] ] ) ) {
				$slots['slots'][ $at ]['default'] = $defaults[ $slot['key'] ];
			}
		}
		return $slots;
	}

	/**
	 * The slots' document with its rows in the order given, by key (the 1.11.0 release audit's ALL-K3-11).
	 *
	 * @param string ...$keys The slots' keys, in order.
	 * @return array<string, mixed>
	 */
	public static function slotsIn( string ...$keys ): array {
		$document = self::slots();
		$rows     = array_column( $document['slots'], null, 'key' );
		return array( 'slots' => array_map( static fn( string $key ): array => $rows[ $key ], $keys ) ) + $document;
	}

	/**
	 * The slots' document with a skate tool last, a slot no rule reads and no size names (the 1.11.0 release audit's
	 * ALL-K3-11).
	 *
	 * @return array<string, mixed>
	 */
	public static function withTool(): array {
		$document            = self::slots();
		$document['slots'][] = array(
			'key'      => 'tool',
			'label'    => 'Skate tool',
			'required' => false,
			'units'    => 1,
		);
		return $document;
	}

	/**
	 * @return array<string, mixed>
	 */
	public static function assembly(): array {
		return array(
			'schema_version' => 1,
			'default_on'     => true,
			'fee'            => '0',
			'lead_time'      => '',
			'returns_notice' => '',
		);
	}

	/**
	 * The kit, with any document replaced; the picture, the layout and the settings none unless given, as a kit saved
	 * before each has none (the 1.11.0 release audit's ALL-K3-11).
	 *
	 * @param array<string, mixed>|null $slots    Slots.
	 * @param array<string, mixed>|null $rules    Rules.
	 * @param array<string, mixed>|null $presets  Presets.
	 * @param array<string, mixed>|null $assembly Assembly.
	 * @param mixed                     $picture  The picture's document, or null.
	 * @param mixed                     $layout   The layout's document, or null.
	 * @param mixed                     $settings The settings' document, or null.
	 */
	public static function kit( ?array $slots = null, ?array $rules = null, ?array $presets = null, ?array $assembly = null, mixed $picture = null, mixed $layout = null, mixed $settings = null ): Kit {
		return Kit::fromDocuments( $slots ?? self::slots(), $rules ?? self::rules(), $presets ?? self::presets(), $assembly ?? self::assembly(), $picture, $layout, $settings );
	}

	/**
	 * A kit's settings from a document of these keys beside the version, which the settings' tests each wrote inline
	 * (the 1.14.0 audit's TDOM-D4).
	 *
	 * @param array<string, mixed> $keys The keys.
	 */
	public static function settings( array $keys = array() ): KitSettings {
		return KitSettings::fromDocument( array( 'schema_version' => 1 ) + $keys );
	}
}
