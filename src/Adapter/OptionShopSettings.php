<?php
/**
 * The shop's settings, from their option.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Domain\Kit\BuildTerms;
use CreativeBranding\SkateboardBuilder\Domain\Spec\AttributeMap;
use CreativeBranding\SkateboardBuilder\Domain\Spec\SourceOrder;
use CreativeBranding\SkateboardBuilder\Port\RouteSettings;
use CreativeBranding\SkateboardBuilder\Port\ShopSettings;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Support\PluginException;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reads `cbuild_settings`. Whatever the option holds, the answer is a valid setting: a key that is missing or
 * malformed reads as its default, and a line of the mapping that is not one is left out. The settings screen checks
 * what a person saves; this guards what another plugin, an import or an older version left there. From 1.15.0 it
 * answers for the state route's own two settings too, which the build terms no longer hold (D-4240).
 *
 * @since 0.3.0
 * @since 1.15.0 The route's settings.
 */
final class OptionShopSettings implements ShopSettings, RouteSettings {

	/**
	 * Which source wins where two disagree.
	 *
	 * @since 0.3.0
	 */
	public function sourceOrder(): SourceOrder {
		return SourceOrder::read( StoredSettings::read()[ Options::SETTING_SOURCE_ORDER ] ?? null );
	}

	/**
	 * Which attribute feeds which spec.
	 *
	 * @since 0.3.0
	 *
	 * @return list<AttributeMap>
	 */
	public function attributeMapping(): array {
		return self::mapping( StoredSettings::read() );
	}

	/**
	 * The terms every build is sold on.
	 *
	 * @since 0.4.0
	 */
	public function terms(): BuildTerms {
		return BuildTerms::read( StoredSettings::read() );
	}

	/**
	 * The settings as stored, of which `Service\RouteTerms` reads the route's own.
	 *
	 * @since 1.15.0
	 *
	 * @return array<mixed>
	 */
	public function route(): array {
		return StoredSettings::read();
	}

	/**
	 * Store the route's settings over the option's others, which stay as they are: each in its place, as `save()`
	 * sets its own, so the option keeps the order of its keys.
	 *
	 * @since 1.15.0
	 *
	 * @param array<string, mixed> $route The route's settings, by key.
	 * @throws PluginException When the schema refuses the settings.
	 */
	public function saveRoute( array $route ): void {
		SettingsOption::write( array_replace( StoredSettings::read(), $route ) );
	}

	/**
	 * What of a stored settings value the index is built from.
	 *
	 * @since 0.4.0
	 *
	 * @param mixed $stored The option's value, or anything else when there was none.
	 * @return array{0: list<array<string, string>>, 1: list<string>}
	 */
	public function indexedFrom( mixed $stored ): array {
		return self::indexed( $stored );
	}

	/**
	 * The same, without a shop: the unit tests' settings read a stored value through it.
	 *
	 * @since 0.4.0
	 *
	 * @param mixed $stored The option's value.
	 * @return array{0: list<array<string, string>>, 1: list<string>}
	 */
	public static function indexed( mixed $stored ): array {
		$stored = is_array( $stored ) ? $stored : array();
		return array(
			array_map( static fn( AttributeMap $map ): array => $map->toArray(), self::mapping( $stored ) ),
			SourceOrder::read( $stored[ Options::SETTING_SOURCE_ORDER ] ?? null )->names(),
		);
	}

	/**
	 * The mapping's lines that read, from the option.
	 *
	 * @param array<mixed> $stored The option.
	 * @return list<AttributeMap>
	 */
	private static function mapping( array $stored ): array {
		$lines   = $stored[ Options::SETTING_ATTRIBUTE_MAPPING ] ?? null;
		$mapping = array();
		foreach ( is_array( $lines ) ? $lines : array() as $line ) {
			$map = AttributeMap::read( $line );
			if ( null !== $map ) {
				$mapping[] = $map;
			}
		}
		return $mapping;
	}

	/**
	 * Save the mapping and the order, and the terms where they are given, leaving the option's other keys as they
	 * are. What is stored is checked against `schema/settings.json` first: the screen's own checks should have
	 * caught anything it refuses.
	 *
	 * @since 0.3.0
	 * @since 0.4.0 Takes the terms.
	 *
	 * @param list<AttributeMap> $mapping The mapping.
	 * @param SourceOrder        $order   Which source wins.
	 * @param BuildTerms|null    $terms   The terms, or null to leave them as they are.
	 * @throws PluginException When the schema refuses the document.
	 */
	public function save( array $mapping, SourceOrder $order, ?BuildTerms $terms = null ): void {
		// Its own keys set in place, so the option keeps the order of its keys; the three adapters of one group of keys
		// each lay theirs over the rest (`StoredSettings::over()`).
		$stored                                       = StoredSettings::read();
		$stored[ Options::SETTING_ATTRIBUTE_MAPPING ] = array_map( static fn( AttributeMap $map ): array => $map->toArray(), $mapping );
		$stored[ Options::SETTING_SOURCE_ORDER ]      = $order->names();
		if ( null !== $terms ) {
			$stored = $terms->toArray() + $stored;
		}

		SettingsOption::write( $stored );
	}
}
