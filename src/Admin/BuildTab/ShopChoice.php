<?php
/**
 * A kit switch's choice on the Build tab: the shop's default, or the kit's own.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\BuildTab;

use CreativeBranding\SkateboardBuilder\Admin\Form\Field;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicSwitch;
use CreativeBranding\SkateboardBuilder\Domain\Kit\BoardView;
use CreativeBranding\SkateboardBuilder\Domain\Kit\ShopSwitches;
use CreativeBranding\SkateboardBuilder\Service\KitEditor\Codes;
use CreativeBranding\SkateboardBuilder\Support\Options;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * From 1.10.0 each kit switch the shop sets a default for is a choice, as WooCommerce's product says "Store-wide
 * threshold" until it sets its own (D-2492): **Shop default (On)** or **Shop default (Off)**, naming what the shop's
 * default is now, then the kit's own **On** and **Off**; the board's view names its view in place of On. The kit's
 * documents are read with the shop's values in place, so what follows the shop is drawn as the builder shows it.
 *
 * @since 1.10.0
 */
final class ShopChoice {

	/**
	 * The shop's defaults, as the settings screen saved them.
	 *
	 * @since 1.10.0
	 */
	public static function shop(): ShopSwitches {
		return ShopSwitches::read( get_option( Options::SETTINGS, array() ) );
	}

	/**
	 * One of a kit's documents as the kit is read: the settings with the shop's value for each switch that follows
	 * it, as `Adapter\KitDocuments` reads and writes them, and any other document as it is. The Build tab shows and
	 * saves the kit on the product WooCommerce hands it, past that adapter, so it puts the shop's values in here: what
	 * it draws is what the builder shows, and what it stores is what 1.9.0 reads after a rollback (ALL-A-1, D-2902).
	 *
	 * @since 1.10.0
	 *
	 * @param string               $name     The document's name, a key of `Options::kitDocumentNames()`.
	 * @param array<string, mixed> $document The document.
	 * @return array<string, mixed>
	 */
	public static function followed( string $name, array $document ): array {
		return Codes::SETTINGS === $name ? self::shop()->applied( $document ) : $document;
	}

	/**
	 * Whether a switch is one the shop sets a default for.
	 *
	 * @since 1.10.0
	 *
	 * @param string $key The switch's key in the settings.
	 */
	public static function has( string $key ): bool {
		return in_array( $key, ShopSwitches::SWITCHES, true );
	}

	/**
	 * The switch's value as its control holds it: `shop` where the kit follows the shop, else the kit's own, `1` or `0`,
	 * or the board's view.
	 *
	 * @since 1.10.0
	 *
	 * @param array<mixed> $settings The settings document to show.
	 * @param string       $key      The switch's key in the settings.
	 */
	public static function value( array $settings, string $key ): string {
		if ( in_array( $key, ShopSwitches::follows( $settings ), true ) ) {
			return ShopSwitches::SHOP;
		}
		if ( ShopSwitches::BOARD === $key ) {
			return Switches::board( $settings )->value;
		}
		// Your own graphic is on only where the kit says so (D-2076); every other switch unless it says off.
		$on = GraphicSwitch::KEY === $key ? GraphicSwitch::on( $settings ) : '1' === SwitchBox::value( $settings, $key );
		return $on ? '1' : '0';
	}

	/**
	 * The switch's choices, by the value each sends: the shop's default first, naming what it is now.
	 *
	 * @since 1.10.0
	 *
	 * @param string                   $key   The switch's key in the settings.
	 * @param array<array-key, string> $own  The kit's own choices, by value; none for On and Off, `1` and `0`, which PHP
	 *                                       keys as numbers.
	 * @param ShopSwitches|null        $shop The shop's defaults; null to read them.
	 * @return array<array-key, string>
	 */
	public static function choices( string $key, array $own = array(), ?ShopSwitches $shop = null ): array {
		$own     = array() === $own ? self::onOff() : $own;
		$default = ( $shop ?? self::shop() )->value( $key );
		$named   = is_bool( $default ) ? $own[ $default ? 1 : 0 ] ?? '' : $own[ $default ] ?? '';
		return array(
			/* translators: %s: what the shop's default for a kit switch is now, such as On, Off or a board view's name. */
			ShopSwitches::SHOP => sprintf( __( 'Shop default (%s)', 'creative-skateboard-builder' ), $named ),
		) + $own;
	}

	/**
	 * The values of the switch's control that turn it on, as `Field::visibleWhen()` takes them: the kit's own On, and
	 * the shop's default where that is on. For the board's view, the views that offer 3D.
	 *
	 * @since 1.10.0
	 *
	 * @param string            $key  The switch's key in the settings.
	 * @param ShopSwitches|null $shop The shop's defaults; null to read them.
	 * @return list<string>
	 */
	public static function on( string $key, ?ShopSwitches $shop = null ): array {
		$default = ( $shop ?? self::shop() )->value( $key );
		$on      = ShopSwitches::BOARD === $key ? Cards::SOLID : array( '1' );
		$follows = ShopSwitches::BOARD === $key ? is_string( $default ) && BoardView::Flat->value !== $default : true === $default;
		return $follows ? array( ...$on, ShopSwitches::SHOP ) : $on;
	}

	/**
	 * A switch in the admin kit's form: a list of its choices.
	 *
	 * @since 1.10.0
	 *
	 * @param string       $key      The switch's key in the settings.
	 * @param string       $label    Its label.
	 * @param array<mixed> $settings The settings document to show.
	 */
	public static function field( string $key, string $label, array $settings ): Field {
		// From 1.11.0 the list gives way to the Layout card's Use the shop's defaults while it is ticked (#347, D-3270),
		// by FollowShop's one rule (the 1.14.0 audit's ADM-212).
		return FollowShop::hidden(
			Field::of( $key, Cards::name( 'settings.' . $key ), $label, 'text' )
				->control( 'select' )
				->choices( self::choices( $key ) )
				->value( self::value( $settings, $key ) )
				->at( Cards::at( 'settings.' . $key ) )
		);
	}

	/**
	 * On and Off, the kit's own.
	 *
	 * @return array<int, string>
	 */
	private static function onOff(): array {
		return array(
			'1' => _x( 'On', 'a kit switch, the kit\'s own choice', 'creative-skateboard-builder' ),
			'0' => _x( 'Off', 'a kit switch, the kit\'s own choice', 'creative-skateboard-builder' ),
		);
	}
}
