<?php
/**
 * The shop's defaults for the kits' switches, as the settings screen's terms.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\Settings;

use CreativeBranding\SkateboardBuilder\Admin\BuildTab\Layout;
use CreativeBranding\SkateboardBuilder\Admin\BuildTab\BoardViews;
use CreativeBranding\SkateboardBuilder\Admin\BuildTab\ThreeCard;
use CreativeBranding\SkateboardBuilder\Domain\Kit\ShopSwitches;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SettingsKeys;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Each switch the shop sets a default for (1.10.0, D-2492), as `Terms` describes a term: named as the kit's Build tab
 * names it, On or Off, and the board's view one of its views. The term's name is the switch's key after `switch_`.
 *
 * @since 1.10.0
 */
final class SwitchTermFields {

	/**
	 * The settings screen's card that holds them, in `Cards::all()`.
	 *
	 * @since 1.10.0
	 */
	public const string CARD = 'switches';

	/**
	 * Each term's name before its switch's key.
	 *
	 * @since 1.10.0
	 */
	public const string PREFIX = 'switch_';

	/**
	 * Each switch's term's name, in the switches' order.
	 *
	 * @since 1.10.0
	 *
	 * @return list<string>
	 */
	public static function names(): array {
		return array_map( static fn( string $key ): string => self::PREFIX . $key, ShopSwitches::SWITCHES );
	}

	/**
	 * Each term's description, by its name.
	 *
	 * @since 1.10.0
	 *
	 * @return array<string, array{label: string, type: string, note: string, help: string, options?: array<array-key, string>, max?: int, min?: int, most?: int, mode?: string, unit?: string}>
	 */
	public static function described(): array {
		$on        = array(
			'1' => _x( 'On', 'a kit switch, the shop\'s default', 'creative-skateboard-builder' ),
			'0' => _x( 'Off', 'a kit switch, the shop\'s default', 'creative-skateboard-builder' ),
		);
		$described = array();
		foreach ( ShopSwitches::SWITCHES as $key ) {
			$described[ self::PREFIX . $key ] = array(
				'label'   => self::label( $key ),
				'type'    => 'select',
				'note'    => '',
				'help'    => '',
				'options' => ShopSwitches::BOARD === $key ? BoardViews::named() : $on,
			);
		}
		return $described;
	}

	/**
	 * Each term as its field shows it: `1` or `0`, or the board's view.
	 *
	 * @since 1.10.0
	 *
	 * @param ShopSwitches $switches The shop's defaults.
	 * @return array<string, string>
	 */
	public static function shown( ShopSwitches $switches ): array {
		$shown = array();
		foreach ( $switches->toArray() as $key => $value ) {
			$shown[ self::PREFIX . $key ] = is_bool( $value ) ? ( $value ? '1' : '0' ) : $value;
		}
		return $shown;
	}

	/**
	 * What the shut card says it holds: how many of the switches are on, the board's view left out.
	 *
	 * @since 1.10.0
	 *
	 * @param array<string, string> $terms The terms as shown.
	 */
	public static function summary( array $terms ): string {
		$names = array_values( array_diff( self::names(), array( self::PREFIX . ShopSwitches::BOARD ) ) );
		$on    = count( array_filter( $names, static fn( string $name ): bool => '0' !== ( $terms[ $name ] ?? '1' ) ) );
		return sprintf(
			/* translators: 1: how many of the shop's default features are on, such as 10. 2: how many there are, such as 11. */
			_n( '%1$s of %2$s feature on', '%1$s of %2$s features on', count( $names ), 'creative-skateboard-builder' ),
			number_format_i18n( $on ),
			number_format_i18n( count( $names ) )
		);
	}

	/**
	 * A switch's label, as the kit's Build tab names it.
	 *
	 * @param string $key The switch.
	 */
	private static function label( string $key ): string {
		return in_array( $key, array( SettingsKeys::START_BUTTON, SettingsKeys::SWAPS ), true ) ? Layout::label( $key ) : ThreeCard::label( $key );
	}
}
